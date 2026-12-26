#!/usr/bin/env bash
#
# Throwaway WordPress site in Docker for developing and testing this plugin.
#
#   bin/dev-site.sh up       start MySQL + WordPress, install WordPress, deploy and activate the plugin
#   bin/dev-site.sh deploy   copy the working tree into the site again
#   bin/dev-site.sh test     run the end-to-end tests, or only the groups named after it (new,
#                            judge, look, screen, rights, buttons, addresses). Each group gets
#                            a site of its own, at the same time, removed afterwards; needs no "up"
#   bin/dev-site.sh check    Plugin Check and debug.log
#   bin/dev-site.sh pot      regenerate languages/takumi-advisor.pot
#   bin/dev-site.sh wp ...   run a WP-CLI command against the site
#   bin/dev-site.sh status   show the containers, volumes and network this script created
#   bin/dev-site.sh down     remove the containers, volumes and network (images are kept)
#   bin/dev-site.sh clean    down, then also remove the local state directory
#
# The site listens on 127.0.0.1 only. Everything created is labelled so that
# "down" removes exactly what "up" made and nothing else.
#
set -euo pipefail

SLUG="takumi-advisor"
ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# "test" sets this to run several sites side by side.
INSTANCE="${TKADVISOR_DEV_INSTANCE:+-${TKADVISOR_DEV_INSTANCE}}"
STATE="${XDG_STATE_HOME:-${HOME}/.local/state}/${SLUG}-dev-site${INSTANCE}"
PORT="${TKADVISOR_DEV_PORT:-18090}"
URL="http://127.0.0.1:${PORT}"

LABEL="moriyama.test=${SLUG}${INSTANCE}"
NET="tka-dev${INSTANCE}-net"
DB="tka-dev${INSTANCE}-db"
WP="tka-dev${INSTANCE}-wp"
DB_VOL="tka-dev${INSTANCE}-db-data"
WP_VOL="tka-dev${INSTANCE}-wp-html"

DB_IMAGE="mysql:8.0"
WP_IMAGE="wordpress:php8.3-apache"
CLI_IMAGE="wordpress:cli-php8.3"

DOCROOT="/var/www/html"

log() { printf '==> %s\n' "$*"; }
die() { printf 'error: %s\n' "$*" >&2; exit 1; }

secret() {
	local file="${STATE}/$1"
	if [[ ! -s "${file}" ]]; then
		head -c 24 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 24 > "${file}"
		chmod 600 "${file}"
	fi
	cat "${file}"
}

db_env() {
	printf -- '-e\nWORDPRESS_DB_HOST=%s\n-e\nWORDPRESS_DB_NAME=wordpress\n-e\nWORDPRESS_DB_USER=wp\n-e\nWORDPRESS_DB_PASSWORD=%s\n' \
		"${DB}" "$(secret db-password)"
}

# WP-CLI shares the WordPress container's network namespace, so
# 127.0.0.1:${PORT} is Apache for it too.
wp_cli() {
	local -a env
	mapfile -t env < <(db_env)
	docker run --rm -i \
		--label "${LABEL}" \
		--network "container:${WP}" \
		--volumes-from "${WP}" \
		--user 33:33 \
		--cap-drop ALL \
		--security-opt no-new-privileges \
		--pids-limit 256 \
		--memory 512m \
		-e HOME=/tmp \
		"${env[@]}" \
		"${CLI_IMAGE}" wp "$@"
}

in_wp() { docker exec "${WP}" "$@"; }

# Copy a host directory into the container, owned by www-data.
push_dir() {
	local src="$1" dest="$2"
	in_wp rm -rf "${dest}"
	in_wp mkdir -p "${dest}"
	tar -C "${src}" -cf - . | docker exec -i "${WP}" tar -C "${dest}" -xf -
	in_wp chown -R www-data:www-data "${dest}"
}

require_site() {
	docker container inspect "${WP}" >/dev/null 2>&1 || die "the site is not running; run: bin/dev-site.sh up"
}

deploy() {
	require_site
	local stage="${STATE}/stage/${SLUG}"
	rm -rf "${stage}"
	mkdir -p "${stage}"
	rsync -a \
		--exclude '.git' --exclude '.gitignore' --exclude 'bin/' --exclude 'tests/' \
		--exclude 'dist/' --exclude 'docs/' --exclude '*.md' --exclude 'languages/*.po' --exclude 'languages/*.mo' \
		"${ROOT}/" "${stage}/"
	push_dir "${stage}" "${DOCROOT}/wp-content/plugins/${SLUG}"

	log "Deployed $(git -C "${ROOT}" rev-parse --short HEAD 2>/dev/null || echo 'working tree')"
}

wait_for_db() {
	local i
	for i in $(seq 1 60); do
		if docker exec "${DB}" mysqladmin ping -h 127.0.0.1 -uwp -p"$(secret db-password)" --silent >/dev/null 2>&1; then
			return 0
		fi
		sleep 2
	done
	die "MySQL did not become ready; see: docker logs ${DB}"
}

cmd_up() {
	mkdir -p "${STATE}"
	chmod 700 "${STATE}"

	docker network inspect "${NET}" >/dev/null 2>&1 || docker network create --label "${LABEL}" "${NET}" >/dev/null
	docker volume inspect "${DB_VOL}" >/dev/null 2>&1 || docker volume create --label "${LABEL}" "${DB_VOL}" >/dev/null
	docker volume inspect "${WP_VOL}" >/dev/null 2>&1 || docker volume create --label "${LABEL}" "${WP_VOL}" >/dev/null

	if ! docker container inspect "${DB}" >/dev/null 2>&1; then
		log "Starting MySQL"
		docker run -d --name "${DB}" \
			--label "${LABEL}" \
			--network "${NET}" \
			-v "${DB_VOL}:/var/lib/mysql" \
			--cap-drop ALL \
			--cap-add CHOWN --cap-add SETUID --cap-add SETGID --cap-add DAC_OVERRIDE --cap-add FOWNER \
			--security-opt no-new-privileges \
			--pids-limit 512 \
			--memory 1g \
			-e MYSQL_RANDOM_ROOT_PASSWORD=yes \
			-e MYSQL_DATABASE=wordpress \
			-e MYSQL_USER=wp \
			-e MYSQL_PASSWORD="$(secret db-password)" \
			"${DB_IMAGE}" >/dev/null
	fi
	wait_for_db

	if ! docker container inspect "${WP}" >/dev/null 2>&1; then
		log "Starting WordPress on ${URL}"
		local -a env
		mapfile -t env < <(db_env)
		docker run -d --name "${WP}" \
			--label "${LABEL}" \
			--network "${NET}" \
			-p "127.0.0.1:${PORT}:${PORT}" \
			-v "${WP_VOL}:${DOCROOT}" \
			--cap-drop ALL \
			--cap-add CHOWN --cap-add SETUID --cap-add SETGID --cap-add DAC_OVERRIDE --cap-add FOWNER \
			--cap-add NET_BIND_SERVICE --cap-add KILL \
			--security-opt no-new-privileges \
			--pids-limit 512 \
			--memory 1g \
			"${env[@]}" \
			-e WORDPRESS_DEBUG=1 \
			-e WORDPRESS_CONFIG_EXTRA="define( 'WP_DEBUG_LOG', true ); define( 'WP_DEBUG_DISPLAY', false ); define( 'WP_ENVIRONMENT_TYPE', 'local' );" \
			--entrypoint bash \
			"${WP_IMAGE}" -c "echo 'Listen ${PORT}' >> /etc/apache2/ports.conf && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:*>/' /etc/apache2/sites-enabled/000-default.conf && exec docker-entrypoint.sh apache2-foreground" >/dev/null
	fi

	local i
	for i in $(seq 1 60); do
		in_wp test -f "${DOCROOT}/wp-config.php" 2>/dev/null && break
		sleep 1
	done

	if ! wp_cli core is-installed >/dev/null 2>&1; then
		log "Installing WordPress"
		wp_cli core install \
			--url="${URL}" \
			--title="Advisor dev" \
			--admin_user=admin \
			--admin_password="$(secret admin-password)" \
			--admin_email=admin@example.com \
			--skip-email >/dev/null
		wp_cli rewrite structure '/%postname%/' >/dev/null
		wp_cli plugin delete akismet hello >/dev/null 2>&1 || true
	fi

	deploy
	wp_cli plugin activate "${SLUG}" >/dev/null
	log "Ready: ${URL}/wp-admin/  (user: admin, password in ${STATE}/admin-password)"
}

# --- tests -------------------------------------------------------------------

PASS=0
FAIL=0
ok()  { PASS=$((PASS + 1)); printf '  ok    %s\n' "$*"; }
ng()  { FAIL=$((FAIL + 1)); printf '  FAIL  %s\n' "$*"; }
expect() { # description, actual, wanted
	if [[ "$2" == "$3" ]]; then ok "$1"; else ng "$1 (got '$2', wanted '$3')"; fi
}
expect_has() { # description, haystack, needle
	if [[ "$2" == *"$3"* ]]; then ok "$1"; else ng "$1 (no '$3' in '${2:0:300}')"; fi
}
expect_lacks() { # description, haystack, needle
	if [[ "$2" != *"$3"* ]]; then ok "$1"; else ng "$1 (found '$3')"; fi
}

ev() { wp_cli eval "$1" --user=admin; }

# WP-CLI does not count as the dashboard, so the plugin's classes are there
# but its hooks are not. That is all the checks need.
state_of() { ev '$p = in_array( "'"$1"'", TKAdvisor_Checks::PAGE_CHECKS, true ) ? TKAdvisor_Page::read() : null; '"${2:-}"' echo TKAdvisor_Checks::run( "'"$1"'", $p )["state"];'; }

JAR=""
login() { # user, password
	JAR="${STATE}/cookies-$1"
	rm -f "${JAR}"
	curl -s -o /dev/null -c "${JAR}" -b 'wordpress_test_cookie=WP%20Cookie%20check' \
		--data-urlencode "log=$1" --data-urlencode "pwd=$2" "${URL}/wp-login.php"
}
screen() { curl -s -b "${JAR}" "${URL}/wp-admin/admin.php?page=${SLUG}"; }

# The nonce in the form for an action, and an id if there is one.
nonce_in() { # action, id; the page on stdin
	python3 -I -c '
import re, sys
action, item = sys.argv[1], sys.argv[2]
for form in re.findall(r"<form.*?</form>", sys.stdin.read(), re.S):
    if "value=\"tkadvisor_%s\"" % action in form and (not item or "name=\"id\" value=\"%s\"" % item in form):
        print(re.search(r"name=\"_wpnonce\" value=\"([0-9a-f]+)\"", form).group(1))
        break
' "$1" "$2"
}
press() { # action, id -> where the browser is sent
	local nonce
	nonce="$(screen | nonce_in "$1" "${2:-}")"
	curl -s -o /dev/null -w '%{redirect_url}' -b "${JAR}" --data "action=tkadvisor_$1&id=${2:-}&_wpnonce=${nonce}" "${URL}/wp-admin/admin-post.php"
}

test_new() {
	echo "What a brand new site is told"
	local all id slug
	all="$(ev '$p = TKAdvisor_Page::read(); foreach ( TKAdvisor_Checks::ids() as $id ) { echo $id, "=", TKAdvisor_Checks::run( $id, $p )["state"], "\n"; }')"
	for id in sample_content site_icon privacy_page backup two_factor search_text search_console contact timezone tagline auto_updates; do
		expect "${id}: something to do" "$(grep "^${id}=" <<<"${all}")" "${id}=advice"
	done
	for id in search_visible permalinks slow admins stale registration debug_public php spam; do
		expect "${id}: fine" "$(grep "^${id}=" <<<"${all}")" "${id}=ok"
	done
	for id in image_text heavy_images https; do
		expect "${id}: does not apply" "$(grep "^${id}=" <<<"${all}")" "${id}=skip"
	done
	expect "https: judged by the address of the site" "$(ev '
		foreach ( array( "http://bakery.local/", "http://192.168.1.5/", "http://www.takumi.ca/", "https://www.takumi.ca/" ) as $url ) {
			$f = function () use ( $url ) { return $url; };
			add_filter( "home_url", $f );
			echo TKAdvisor_Checks::run( "https" )["state"], " ";
			remove_filter( "home_url", $f );
		}')" "skip skip advice ok "

	echo "Advice"
	expect "every check has facts and complete texts, whatever it found" "$(ev '
		$bad = array_merge( array_diff( TKAdvisor_Checks::ids(), array_keys( TKAdvisor_Advice::FACTS ) ), array_diff( array_keys( TKAdvisor_Advice::FACTS ), TKAdvisor_Checks::ids() ) );
		foreach ( TKAdvisor_Checks::ids() as $id ) {
			foreach ( array( TKAdvisor_Checks::run( $id ), array( "state" => "ok" ) ) as $r ) {
				$t = TKAdvisor_Advice::text( $id, $r );
				if ( ! $t["title"] || ! $t["gain"] || ! $t["fine"] ) { $bad[] = $id; }
			}
			$t = TKAdvisor_Advice::text( $id, array( "state" => "advice" ) );
			if ( ! $t["button"] && ! $t["link"] && ! TKAdvisor_Options::get( TKAdvisor_Advice::FACTS[ $id ][3] ) && ! $t["steps"] ) { $bad[] = "$id: no way to act"; }
			if ( (bool) $t["button"] !== in_array( $id, TKAdvisor_Fixes::IDS, true ) || (bool) $t["button"] !== ( "click" === TKAdvisor_Advice::FACTS[ $id ][2] ) ) { $bad[] = "$id: button"; }
		}
		echo implode( ",", $bad );')" ""
	expect "PHP end dates have not all passed" "$(ev 'echo gmdate( "Y-m-d" ) <= max( TKAdvisor_Checks::PHP_END ) ? "ok" : "old";')" ok

	echo "Free plugins that are suggested"
	local list
	list="$(ev 'foreach ( TKAdvisor_Options::all() as $list ) { foreach ( $list as $o ) { echo $o["slug"], "\n"; } }')"
	while read -r slug id; do
		expect "${slug} can be installed from WordPress.org" "${id}" "${slug}"
	done < <(xargs -P 6 -I{} sh -c 'printf "%s %s\n" "{}" "$(curl -s "https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request%5Bslug%5D={}" | python3 -I -c "import json,sys; print(json.load(sys.stdin).get(\"slug\"))")"' <<<"${list}")
}

test_judge() {
	echo "Judging the other way"
	wp_cli option update blog_public 0 >/dev/null
	expect "a hidden site is noticed" "$(state_of search_visible)" advice
	wp_cli option update blogdescription "Fresh bread" >/dev/null
	expect "a tagline is enough" "$(state_of tagline)" ok
	wp_cli option update timezone_string America/Toronto >/dev/null
	expect "a time zone is enough" "$(state_of timezone)" ok
	wp_cli option update users_can_register 1 >/dev/null
	expect "open registration as subscriber is fine" "$(state_of registration)" ok
	wp_cli option update default_role author >/dev/null
	expect "open registration as author is not" "$(state_of registration)" advice
	in_wp sh -c "echo error > ${DOCROOT}/wp-content/debug.log"
	expect "a public error log is noticed" "$(state_of debug_public)" advice
	in_wp rm "${DOCROOT}/wp-content/debug.log"
	wp_cli user create a2 a2@example.com --role=administrator >/dev/null
	wp_cli user create a3 a3@example.com --role=administrator >/dev/null
	expect "three administrators are fine" "$(state_of admins)" ok
	wp_cli user create a4 a4@example.com --role=administrator >/dev/null
	expect "four are many" "$(state_of admins)" advice
	wp_cli comment generate --count=25 --post_id=1 >/dev/null
	expect "ordinary comments are no spam" "$(state_of spam)" ok
	ev 'foreach ( get_comments( array( "fields" => "ids", "number" => 22 ) ) as $c ) { wp_spam_comment( $c ); }' >/dev/null
	expect "22 spam comments are" "$(state_of spam)" advice
	ev 'set_site_transient( "update_plugins", (object) array( "last_checked" => time(), "response" => array( "x/x.php" => (object) array(), "y/y.php" => (object) array() ) ) );'
	expect "waiting updates are noticed" "$(ev 'echo TKAdvisor_Checks::run( "updates" )["n"];')" 2
	ev 'global $wpdb; $wpdb->query( "UPDATE {$wpdb->posts} SET post_modified_gmt = \"2025-01-01 00:00:00\", post_modified = \"2025-01-01 00:00:00\"" );'
	expect "a site nobody touches is noticed" "$(state_of stale)" advice
	expect "an edited sample page is somebody's page" "$(state_of sample_content)" ok

	echo "The icon"
	in_wp sh -c ": > ${DOCROOT}/favicon.ico"
	expect "an empty favicon.ico is no icon" "$(state_of site_icon)" advice
	in_wp cp "${DOCROOT}/wp-admin/images/w-logo-blue.png" "${DOCROOT}/favicon.ico"
	expect "  a real one is" "$(state_of site_icon)" ok
	in_wp rm "${DOCROOT}/favicon.ico"
	local link
	for link in 'shortcut icon|/i.png|ok' 'icon|data:,|advice' 'apple-touch-icon|/i.png|advice'; do
		expect "  link ${link}" "$(ev '$p = new TKAdvisor_Page(); $p->html = "<link rel=\"'"$(cut -d'|' -f1 <<<"${link}")"'\" href=\"'"$(cut -d'|' -f2 <<<"${link}")"'\">"; echo TKAdvisor_Checks::run( "site_icon", $p )["state"];')" "${link##*|}"
	done

	echo "Unused, but which one"
	in_wp sh -c "cd ${DOCROOT}/wp-content/themes && for t in bakery old-bakery; do mkdir \$t && printf '/*\nTheme Name: Bakery\n*/' > \$t/style.css && echo '<?php' > \$t/index.php; done"
	wp_cli theme activate bakery >/dev/null
	expect_has "a copy with the name of the theme in use is told apart" "$(ev 'echo implode( ",", TKAdvisor_Checks::run( "unused" )["themes"] );')" "Bakery (old-bakery)"
	expect "  and other names stay as they are" "$(ev 'echo substr_count( implode( ",", TKAdvisor_Checks::run( "unused" )["themes"] ), "(" );')" 1
}

test_look() {
	echo "Pictures"
	ev 'for ( $i = 0; $i < 4; $i++ ) { $id = wp_insert_attachment( array( "post_title" => "pic$i", "post_mime_type" => "image/jpeg" ), "pic$i.jpg" ); wp_update_attachment_metadata( $id, array( "width" => 10, "height" => 10, "file" => "pic$i.jpg", "filesize" => $i ? 2000000 * $i : 5000 ) ); if ( ! $i ) { update_post_meta( $id, "_wp_attachment_image_alt", "Bread" ); } }'
	expect "pictures without a description are counted" "$(ev '$r = TKAdvisor_Checks::run( "image_text" ); echo $r["state"], $r["n"], "/", $r["total"];')" "advice3/4"
	expect "heavy pictures are counted, largest first" "$(ev '$r = TKAdvisor_Checks::run( "heavy_images" ); echo $r["state"], $r["n"], " ", $r["largest"], " ", get_the_title( $r["ids"][0] );')" "advice3 6000000 pic3"

	echo "The home page as visitors see it"
	expect "description and picture are found" "$(ev '$p = new TKAdvisor_Page(); $p->ok = true; $p->html = "<html><head><META content=\"Bread\" name=\"Description\"><meta property=\"og:image\" content=\"x.jpg\"></head>"; echo TKAdvisor_Checks::run( "search_text", $p )["state"];')" ok
	expect "  an empty description does not count" "$(ev '$p = new TKAdvisor_Page(); $p->ok = true; $p->html = "<meta name=\"description\" content=\" \"><meta property=\"og:image\" content=\"x.jpg\">"; echo TKAdvisor_Checks::run( "search_text", $p )["state"];')" advice
	local c
	for c in '<a href=\"mailto:a@b.c\">x</a>' '<a href=\"/contact/\">x</a>' '<a href=\"/x/\">お問い合わせ</a>' '<p>Kontakt</p>'; do
		expect "contact is found: ${c//\\/}" "$(ev '$p = new TKAdvisor_Page(); $p->ok = true; $p->html = "<html>'"${c}"'"; echo TKAdvisor_Checks::run( "contact", $p )["state"];')" ok
	done
	expect "a slow page is noticed" "$(ev '$p = new TKAdvisor_Page(); $p->ok = true; $p->ms = 900; echo TKAdvisor_Checks::run( "slow", $p )["state"];')" advice
	expect "  unless there is a cache already" "$(ev '$p = new TKAdvisor_Page(); $p->ok = true; $p->ms = 900; $p->cached = true; echo TKAdvisor_Checks::run( "slow", $p )["state"];')" ok

	wp_cli plugin install wp-super-cache --activate >/dev/null 2>&1
	expect "a cache plugin that is still switched off is no cache" "$(ev 'echo (int) TKAdvisor_Page::read()->cached;')" 0
	wp_cli plugin deactivate wp-super-cache >/dev/null 2>&1
	wp_cli plugin install cache-enabler --activate >/dev/null 2>&1
	expect "  one that works is" "$(ev 'echo (int) TKAdvisor_Page::read()->cached;')" 1
	wp_cli plugin deactivate cache-enabler >/dev/null 2>&1

	in_wp sh -c "mkdir -p ${DOCROOT}/wp-content/mu-plugins && echo '<?php add_action( \"template_redirect\", \"auth_redirect\" );' > ${DOCROOT}/wp-content/mu-plugins/closed.php"
	expect "a site closed to visitors is not judged by its login form" "$(state_of contact)$(state_of search_text)$(state_of slow)" skipskipskip
	in_wp rm "${DOCROOT}/wp-content/mu-plugins/closed.php"

}

test_screen() {
	echo "The screen"
	login admin "$(secret admin-password)"
	local out
	out="$(screen)"
	expect_has "starts with an invitation" "${out}" "Look at my site"
	expect_lacks "  and no advice yet" "${out}" "Worth doing next"
	expect "  opening it stores nothing" "$(ev 'echo var_export( get_option( "tkadvisor_report" ), true );')" false

	expect_has "looking at the site" "$(press check)" "notice=checked"
	out="$(screen)"
	expect_has "  shows what is worth doing" "${out}" "Worth doing next"
	expect "  three things are open, the rest is folded" "$(grep -o 'tkadvisor-advice" id="[a-z_-]*" open' <<<"${out}" | wc -l)" 3
	expect_has "  most important first" "$(grep -o 'tkadvisor-advice" id="[a-z_-]*" open' <<<"${out}" | head -1)" "backup"
	expect_has "  says which plugin is ours" "${out}" "Made by the author of Takumi Advisor."
	expect_has "  names the things that are fine" "${out}" "Search engines are allowed in"
	expect_lacks "  no then-and-now after one look" "${out}" "Then and now"
	expect "  the page has no doubled ids" "$(python3 -I -c 'import re,sys,collections; ids=re.findall(r"\sid=\"(tkadvisor[^\"]*)\"", sys.stdin.read()); print([i for i,n in collections.Counter(ids).items() if n>1])' <<<"${out}")" "[]"
	expect_has "  feedback links" "${out}" "takumi-advisor/issues/new?labels=enhancement"
	expect_lacks "  that do not give the site away" "$(grep -o 'issues/new[^\"]*' <<<"${out}")" "127.0.0.1"
	expect "  is not loaded on ordinary page views" "$(wp_cli option list --search='tkadvisor_*' --autoload=on --format=count)" 0
	out="$(curl -s -b "${JAR}" "${URL}/wp-admin/index.php")"
	expect_lacks "  nothing on other screens" "$(sed 's/<li[^>]*toplevel_page_takumi-advisor.*//' <<<"${out}")" "tkadvisor"


	echo "Done by hand, set aside"
	wp_cli option update blogdescription "Fresh bread" >/dev/null
	press check >/dev/null
	out="$(screen)"
	expect_has "what was done by hand counts as done" "${out}" "Your site has a tagline"
	expect_has "then and now appears" "${out}" "Then and now"
	wp_cli option update blogdescription "" >/dev/null
	press check >/dev/null
	expect "  and comes off when it needs doing again" "$(ev 'echo (int) isset( TKAdvisor_Report::state()["done"]["tagline"] );')" 0
	expect_has "set aside" "$(press aside backup)" "notice=aside"
	expect_lacks "  gone from the list" "$(screen)" 'id="tkadvisor-backup"'
	press check >/dev/null
	expect_lacks "  also after the next look" "$(screen)" 'id="tkadvisor-backup"'
	press back backup >/dev/null
	expect_has "  brought back" "$(screen)" 'id="tkadvisor-backup"'

	echo "Suggested, and here already"
	wp_cli plugin install two-factor >/dev/null 2>&1
	press check >/dev/null
	out="$(screen)"
	expect "a plugin that is switched off is not to be installed again" "$(grep -o 'Already on your site, but switched off' <<<"${out}" | wc -l)" 1
	expect_has "  nor deleted" "${out}" "can use it: Two Factor."
	press aside two_factor >/dev/null
	expect_lacks "  unless that suggestion is set aside" "$(screen)" "can use it:"
	wp_cli plugin activate two-factor >/dev/null
	press check >/dev/null
	expect_lacks "  switched on, it is not mentioned" "$(screen)" "Already on your site"

}

test_rights() {
	login admin "$(secret admin-password)"
	press check >/dev/null

	echo "Who may do what"
	expect "a wrong nonce is refused" "$(curl -s -o /dev/null -w '%{http_code}' -b "${JAR}" --data 'action=tkadvisor_fix&id=search_visible&_wpnonce=0123456789' "${URL}/wp-admin/admin-post.php")" 403
	local nonce
	nonce="$(screen | nonce_in aside backup)"
	expect "a nonce is good for one button only" "$(curl -s -o /dev/null -w '%{http_code}' -b "${JAR}" --data "action=tkadvisor_aside&id=site_icon&_wpnonce=${nonce}" "${URL}/wp-admin/admin-post.php")" 403
	wp_cli user create ed ed@example.com --role=editor --user_pass=editor-pw >/dev/null
	login ed editor-pw
	expect "an editor cannot open the screen" "$(curl -s -o /dev/null -w '%{http_code}' -b "${JAR}" "${URL}/wp-admin/admin.php?page=${SLUG}")" 403
	expect "  nor press its buttons" "$(curl -s -o /dev/null -w '%{http_code}' -b "${JAR}" --data 'action=tkadvisor_check' "${URL}/wp-admin/admin-post.php")" 403
	expect "  nor can a stranger" "$(curl -s -o /dev/null -w '%{http_code}' --data 'action=tkadvisor_check' "${URL}/wp-admin/admin-post.php")" 400

	echo "Leaving"
	wp_cli plugin deactivate "${SLUG}" >/dev/null
	wp_cli eval 'define( "WP_UNINSTALL_PLUGIN", "'"${SLUG}/${SLUG}.php"'" ); require WP_PLUGIN_DIR . "/'"${SLUG}"'/uninstall.php";'
	expect "nothing is left behind" "$(ev 'global $wpdb; echo $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE \"tkadvisor%\"" );')" 0
	wp_cli plugin activate "${SLUG}" >/dev/null
}

test_buttons() {
	login admin "$(secret admin-password)"
	press check >/dev/null

	echo "One click, and back"
	expect_has "sample pages go to the trash" "$(press fix sample_content)" "notice=fix"
	expect "  both of them" "$(wp_cli post list --post_type=post,page --post_status=trash --format=count)" 2
	expect_has "  and appear as done" "$(screen)" "No sample pages are left"
	expect_has "  undo" "$(press undo sample_content)" "notice=undo"
	expect "  they are public again, at the old address" "$(ev 'echo get_post_status( 1 ), get_post( 1 )->post_name, get_post_status( 2 ), get_post( 2 )->post_name;')" "publishhello-worldpublishsample-page"

	wp_cli option update blog_public 0 >/dev/null
	wp_cli option update users_can_register 1 >/dev/null
	wp_cli option update default_role editor >/dev/null
	press check >/dev/null
	expect_has "the hidden site comes first now" "$(screen | grep -o 'tkadvisor-advice" id="[a-z_-]*" open' | head -1)" "search_visible"
	press fix search_visible >/dev/null
	expect "search engines are let in" "$(wp_cli option get blog_public)" 1
	press undo search_visible >/dev/null
	expect "  undo" "$(wp_cli option get blog_public)" 0
	press fix registration >/dev/null
	expect "new accounts become subscribers" "$(wp_cli option get default_role)" subscriber
	wp_cli option update default_role contributor >/dev/null
	expect_has "  undo refuses when somebody changed it since" "$(press undo registration)" "notice=failed"
	expect "    and leaves their choice" "$(wp_cli option get default_role)" contributor

	wp_cli option update auto_update_plugins '["by-hand/by-hand.php"]' --format=json >/dev/null
	press check >/dev/null
	press fix auto_updates >/dev/null
	expect_has "plugins update themselves" "$(wp_cli option get auto_update_plugins --format=json)" "takumi-advisor.php"
	expect_has "  before and after are shown" "$(screen)" "Now: 0 plugins updated by hand."
	press undo auto_updates >/dev/null
	expect "  undo keeps what was switched on by hand" "$(wp_cli option get auto_update_plugins --format=json)" '["by-hand\/by-hand.php"]'

}

test_addresses() {
	login admin "$(secret admin-password)"

	echo "Readable addresses"
	wp_cli option update permalink_structure '' >/dev/null
	press check >/dev/null
	expect_has "switched on" "$(press fix permalinks)" "notice=fix"
	expect "  a page opens at its new address" "$(curl -s -o /dev/null -w '%{http_code}' "${URL}/sample-page/")" 200
	expect "  the old address leads there" "$(curl -s -o /dev/null -w '%{redirect_url}' "${URL}/?page_id=2")" "${URL}/sample-page/"
	press undo permalinks >/dev/null
	expect "  undo" "$(wp_cli option get permalink_structure)$(curl -s -o /dev/null -w '%{http_code}' "${URL}/?page_id=2")" 200
	press check >/dev/null
	in_wp sh -c "rm -f ${DOCROOT}/.htaccess && a2dismod -q -f rewrite && apache2ctl -k graceful" >/dev/null 2>&1 || true
	sleep 2
	expect_has "a server that does not support them" "$(press fix permalinks)" "notice=failed"
	expect_has "  is explained" "$(screen_notice)" "the old ones were put back"
	expect "  and nothing is broken" "$(wp_cli option get permalink_structure)$(curl -s -o /dev/null -w '%{http_code}' "${URL}/?page_id=2")" 200
	in_wp sh -c "a2enmod -q rewrite && apache2ctl -k graceful" >/dev/null 2>&1 || true
	sleep 2

}

screen_notice() { curl -s -b "${JAR}" "${URL}/wp-admin/admin.php?page=${SLUG}&notice=failed"; }

TEST_GROUPS=(new judge look screen rights buttons addresses)

cmd_test_here() { # group; on the site that is running
	require_site
	"test_$1"
	cmd_debuglog
	echo
	echo "passed ${PASS}, failed ${FAIL}"
	[[ "${FAIL}" == 0 ]]
}

cmd_test() { # group...
	local self="${BASH_SOURCE[0]}" logs group n=0 failed=0 pid
	local -a pids=()
	for group in "$@"; do
		[[ " ${TEST_GROUPS[*]} " == *" ${group} "* ]] || die "no such test group: ${group} (there are: ${TEST_GROUPS[*]})"
	done
	(( $# )) || set -- "${TEST_GROUPS[@]}"
	logs="$(mktemp -d)"
	for group in "$@"; do
		n=$((n + 1))
		(
			export TKADVISOR_DEV_INSTANCE="${group}" TKADVISOR_DEV_PORT=$((PORT + n))
			trap '"${self}" clean >/dev/null 2>&1' EXIT
			"${self}" up && "${self}" test-here "${group}"
		) > "${logs}/${group}" 2>&1 &
		pids+=("$!")
	done
	for pid in "${pids[@]}"; do
		wait "${pid}" || failed=1
	done
	for group in "$@"; do
		grep -v '^==>' "${logs}/${group}" || true
	done
	awk '/^passed [0-9]+, failed [0-9]+$/ { p += $2; f += $4; n++ } END { printf "\nall groups (%d finished): passed %d, failed %d\n", n, p, f }' "${logs}"/*
	rm -r "${logs}"
	return "${failed}"
}

cmd_debuglog() {
	echo "PHP notices"
	local body
	body="$(in_wp cat "${DOCROOT}/wp-content/debug.log" 2>/dev/null || true)"
	if grep -i "${SLUG}\|tkadvisor" <<<"${body}" >/dev/null; then
		ng "debug.log mentions the plugin:"
		grep -i "${SLUG}\|tkadvisor" <<<"${body}" | head -20
	else
		ok "no notice or warning from the plugin in debug.log"
	fi
}

cmd_check() {
	require_site
	deploy
	local body
	echo "Plugin Check"
	if ! wp_cli plugin is-installed plugin-check; then
		wp_cli plugin install plugin-check >/dev/null
	fi
	wp_cli plugin activate plugin-check >/dev/null 2>&1 || true
	if body="$(wp_cli plugin check "${SLUG}" --format=table 2>&1)"; then
		if grep -qP '\tERROR\t' <<<"${body}"; then
			ng "Plugin Check reported errors:"
		else
			ok "Plugin Check found no errors"
		fi
		printf '%s\n' "${body}"
	else
		ng "Plugin Check failed to run:"
		printf '%s\n' "${body}"
	fi
	wp_cli plugin deactivate plugin-check >/dev/null 2>&1 || true
	cmd_debuglog
	echo
	echo "passed ${PASS}, failed ${FAIL}"
	[[ "${FAIL}" == 0 ]]
}

# WP-CLI's container has no writable folder of its own that outlives it, so
# the file is written inside wp-content and copied out.
cmd_pot() {
	require_site
	deploy
	wp_cli i18n make-pot "${DOCROOT}/wp-content/plugins/${SLUG}" "${DOCROOT}/wp-content/${SLUG}.pot" --slug="${SLUG}" --domain="${SLUG}" >/dev/null
	mkdir -p "${ROOT}/languages"
	docker cp -q "${WP}:${DOCROOT}/wp-content/${SLUG}.pot" "${ROOT}/languages/${SLUG}.pot"
	in_wp rm -f "${DOCROOT}/wp-content/${SLUG}.pot"
	log "Wrote languages/${SLUG}.pot ($(grep -c '^msgid ' "${ROOT}/languages/${SLUG}.pot") entries)"
}

cmd_status() {
	docker ps -a --filter "label=${LABEL}" --format 'table {{.Names}}\t{{.Image}}\t{{.Status}}\t{{.Ports}}'
	docker volume ls --filter "label=${LABEL}" --format '{{.Name}}'
	docker network ls --filter "label=${LABEL}" --format '{{.Name}}'
}

cmd_down() {
	local ids
	ids="$(docker ps -aq --filter "label=${LABEL}")"
	[[ -n "${ids}" ]] && docker rm -f ${ids} >/dev/null
	ids="$(docker volume ls -q --filter "label=${LABEL}")"
	[[ -n "${ids}" ]] && docker volume rm ${ids} >/dev/null
	ids="$(docker network ls -q --filter "label=${LABEL}")"
	[[ -n "${ids}" ]] && docker network rm ${ids} >/dev/null
	log "Removed the dev site (images are kept)"
}

case "${1:-}" in
	up) cmd_up ;;
	deploy) deploy ;;
	test) shift; cmd_test "$@" ;;
	test-here) cmd_test_here "$2" ;;
	check) cmd_check ;;
	pot) cmd_pot ;;
	wp) shift; wp_cli "$@" ;;
	status) cmd_status ;;
	down) cmd_down ;;
	clean) cmd_down; rm -rf "${STATE}"; log "Removed ${STATE}" ;;
	*) sed -n '3,16p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'; exit 2 ;;
esac
