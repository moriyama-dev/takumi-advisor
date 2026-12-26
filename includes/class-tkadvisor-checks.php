<?php
/**
 * What the plugin looks at.
 *
 * A check only collects facts. It returns array( 'state' => ..., ... ):
 *   ok      nothing to suggest;
 *   advice  there is something worth doing;
 *   skip    does not apply here, or could not be judged.
 * Anything else in the array is a number or a list that the advice text
 * uses. No sentences are stored, so the advice appears in the language of
 * whoever is reading it.
 *
 * Checks read; they never change anything and never contact another server.
 *
 * @package TakumiAdvisor
 */

defined( 'ABSPATH' ) || exit;

class TKAdvisor_Checks {

	/** Response time from which a page feels slow; WordPress's own Site Health uses the same limit. */
	const SLOW_MS = 600;

	const HEAVY_IMAGE  = 1000000;
	const IMAGE_SAMPLE = 500;
	const STALE_DAYS   = 180;
	const MANY_ADMINS  = 3;
	const SPAM_BURDEN  = 20;

	/** Last day of security fixes per PHP branch, oldest first (php.net/supported-versions). */
	const PHP_END = array(
		'8.2' => '2026-12-31',
		'8.3' => '2027-12-31',
		'8.4' => '2028-12-31',
		'8.5' => '2029-12-31',
	);

	const BACKUP_PLUGINS = array( 'updraftplus', 'takumi-vault', 'backwpup', 'duplicator', 'duplicator-pro', 'jetpack-backup', 'blogvault-real-time-backup', 'backup-backup', 'wpvivid-backuprestore', 'solid-backups', 'backupbuddy', 'all-in-one-wp-migration', 'wp-staging', 'wp-staging-pro', 'backup', 'xcloner-backup-and-restore', 'backuply', 'wp-time-capsule', 'vaultpress' );
	const LOGIN_PLUGINS  = array( 'two-factor', 'wp-2fa', 'wp-2fa-premium', 'wordfence', 'wordfence-login-security', 'better-wp-security', 'ithemes-security-pro', 'really-simple-ssl', 'really-simple-ssl-pro', 'miniorange-2-factor-authentication', 'google-authenticator', 'two-factor-authentication', 'all-in-one-wp-security-and-firewall', 'sg-security', 'secupress', 'secure-passkeys', 'shield-security', 'wp-simple-firewall', 'defender-security' );
	const SPAM_PLUGINS   = array( 'antispam-bee', 'akismet', 'simple-cloudflare-turnstile', 'cleantalk-spam-protect', 'wp-armour-honeypot-anti-spam', 'honeypot', 'anti-spam', 'zero-spam', 'hcaptcha-for-forms-and-more', 'disable-comments' );
	const FORM_PLUGINS   = array( 'contact-form-7', 'wpforms-lite', 'wpforms', 'ninja-forms', 'formidable', 'forminator', 'fluentform', 'gravityforms', 'mw-wp-form', 'snow-monkey-forms', 'everest-forms', 'happyforms', 'sureforms' );

	/**
	 * Every check, in the order used between equally important advice.
	 *
	 * @return string[] Method names.
	 */
	public static function ids() {
		return array(
			'search_visible',
			'backup',
			'updates',
			'debug_public',
			'registration',
			'https',
			'permalinks',
			'auto_updates',
			'contact',
			'slow',
			'two_factor',
			'search_text',
			'image_text',
			'heavy_images',
			'php',
			'unused',
			'spam',
			'search_console',
			'sample_content',
			'privacy_page',
			'admins',
			'site_icon',
			'tagline',
			'timezone',
			'stale',
		);
	}

	/** Checks that need the public home page. */
	const PAGE_CHECKS = array( 'slow', 'search_text', 'search_console', 'contact' );

	/**
	 * @param string              $id   Check.
	 * @param TKAdvisor_Page|null $page Home page, if it has been read.
	 * @return array
	 */
	public static function run( $id, $page = null ) {
		if ( ! in_array( $id, self::ids(), true ) ) {
			return self::skip();
		}
		if ( in_array( $id, self::PAGE_CHECKS, true ) ) {
			if ( ! $page instanceof TKAdvisor_Page || ! $page->ok ) {
				return self::skip( array( 'why' => 'page' ) );
			}
			return self::$id( $page );
		}
		// The rest can do without the page; site_icon uses it when it is there.
		return self::$id( $page );
	}

	private static function result( $fine, array $data = array() ) {
		return array_merge( array( 'state' => $fine ? 'ok' : 'advice' ), $data );
	}

	private static function skip( array $data = array() ) {
		return array_merge( array( 'state' => 'skip' ), $data );
	}

	// ------------------------------------------------------------------
	// Being found.
	// ------------------------------------------------------------------

	private static function search_visible() {
		return self::result( '0' !== (string) get_option( 'blog_public' ) );
	}

	private static function permalinks() {
		return self::result( '' !== (string) get_option( 'permalink_structure' ) );
	}

	private static function tagline() {
		$tagline = trim( (string) get_option( 'blogdescription' ) );
		return self::result(
			'' !== $tagline && 'Just another WordPress site' !== $tagline,
			array( 'empty' => '' === $tagline )
		);
	}

	private static function search_text( TKAdvisor_Page $page ) {
		$metas       = $page->metas();
		$description = isset( $metas['description'] );
		$picture     = isset( $metas['og:image'] );
		return self::result( $description && $picture, compact( 'description', 'picture' ) );
	}

	private static function search_console( TKAdvisor_Page $page ) {
		$metas = $page->metas();
		return self::result(
			isset( $metas['google-site-verification'] ) || TKAdvisor_Options::any_active( array( 'google-site-kit' ) )
		);
	}

	// ------------------------------------------------------------------
	// Making a good impression.
	// ------------------------------------------------------------------

	private static function https() {
		$home = wp_parse_url( home_url( '/' ) );
		$host = isset( $home['host'] ) ? strtolower( $home['host'] ) : '';
		if ( 'https' !== ( isset( $home['scheme'] ) ? $home['scheme'] : '' )
			&& ( filter_var( $host, FILTER_VALIDATE_IP ) || preg_match( '~(^|\.)(localhost|local|test|invalid|example)$~', $host ) ) ) {
			return self::skip();
		}
		return self::result( 'https' === $home['scheme'] );
	}

	/**
	 * @param TKAdvisor_Page|null $page Home page, if it has been read.
	 */
	private static function site_icon( $page = null ) {
		$page = $page instanceof TKAdvisor_Page ? $page : new TKAdvisor_Page();
		return self::result( has_site_icon() || $page->has_icon() );
	}

	/**
	 * The post and page every new WordPress site starts with, if they are
	 * still public and nobody has ever edited them.
	 */
	private static function sample_content() {
		$ids = array();
		foreach ( array(
			1 => array( 'post', 'hello-world' ),
			2 => array( 'page', 'sample-page' ),
		) as $id => $known ) {
			$post = get_post( $id );
			if ( $post
				&& $known[0] === $post->post_type
				&& $known[1] === $post->post_name
				&& 'publish' === $post->post_status
				&& $post->post_date_gmt === $post->post_modified_gmt
				&& (int) get_option( 'page_on_front' ) !== $id
				&& (int) get_option( 'page_for_posts' ) !== $id ) {
				$ids[] = $id;
			}
		}
		return self::result( ! $ids, array( 'ids' => $ids ) );
	}

	private static function privacy_page() {
		$id = (int) get_option( 'wp_page_for_privacy_policy' );
		return self::result(
			$id && 'publish' === get_post_status( $id ),
			array( 'draft' => $id && 'draft' === get_post_status( $id ) ? $id : 0 )
		);
	}

	private static function contact( TKAdvisor_Page $page ) {
		return self::result( $page->has_contact() || TKAdvisor_Options::any_active( self::FORM_PLUGINS ) );
	}

	private static function stale() {
		$latest = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'publish',
				'orderby'        => 'modified',
				'order'          => 'DESC',
				'posts_per_page' => 1,
				'no_found_rows'  => true,
			)
		);
		if ( ! $latest ) {
			return self::skip();
		}
		$days = (int) floor( ( time() - (int) get_post_modified_time( 'U', true, $latest[0] ) ) / DAY_IN_SECONDS );
		return self::result( $days < self::STALE_DAYS, array( 'days' => $days ) );
	}

	/**
	 * Pictures without a description. A few are normal: decoration should
	 * not have one.
	 */
	private static function image_text() {
		$base    = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		);
		$total   = ( new WP_Query( $base ) )->found_posts;
		$missing = new WP_Query(
			array_merge(
				$base,
				array(
					'posts_per_page' => 8,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Runs only when an administrator asks for a check.
						'relation' => 'OR',
						array(
							'key'     => '_wp_attachment_image_alt',
							'compare' => 'NOT EXISTS',
						),
						array(
							'key'   => '_wp_attachment_image_alt',
							'value' => '',
						),
					),
				)
			)
		);
		if ( ! $total ) {
			return self::skip();
		}
		$n = (int) $missing->found_posts;
		return self::result(
			$n < 3 || $n / $total < 0.1,
			array(
				'n'     => $n,
				'total' => (int) $total,
				'ids'   => array_map( 'intval', $missing->posts ),
			)
		);
	}

	// ------------------------------------------------------------------
	// Speed.
	// ------------------------------------------------------------------

	private static function slow( TKAdvisor_Page $page ) {
		return self::result(
			$page->ms < self::SLOW_MS || $page->cached,
			array(
				'ms'     => $page->ms,
				'cached' => $page->cached,
			)
		);
	}

	private static function heavy_images() {
		$ids   = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'post_mime_type' => 'image',
				'posts_per_page' => self::IMAGE_SAMPLE,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$heavy = array();
		if ( ! $ids ) {
			return self::skip();
		}
		update_meta_cache( 'post', $ids );
		foreach ( $ids as $id ) {
			$meta = wp_get_attachment_metadata( $id, true );
			$size = is_array( $meta ) && isset( $meta['filesize'] ) ? (int) $meta['filesize'] : 0;
			if ( ! $size ) {
				// Pictures from before WordPress 6.0 have no size on record.
				$file = get_attached_file( $id );
				$size = $file && file_exists( $file ) ? (int) filesize( $file ) : 0;
			}
			if ( $size > self::HEAVY_IMAGE ) {
				$heavy[ $id ] = $size;
			}
		}
		arsort( $heavy );
		return self::result(
			! $heavy,
			array(
				'n'       => count( $heavy ),
				'largest' => $heavy ? max( $heavy ) : 0,
				'ids'     => array_slice( array_keys( $heavy ), 0, 8 ),
			)
		);
	}

	/**
	 * Oldest PHP branch that still gets security fixes today.
	 *
	 * @return string
	 */
	public static function php_wanted() {
		$wanted = '';
		foreach ( self::PHP_END as $wanted => $last_day ) {
			if ( gmdate( 'Y-m-d' ) <= $last_day ) {
				break;
			}
		}
		return (string) $wanted;
	}

	private static function php() {
		return self::result(
			version_compare( PHP_VERSION, self::php_wanted(), '>=' ),
			array( 'version' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION )
		);
	}

	// ------------------------------------------------------------------
	// Safety.
	// ------------------------------------------------------------------

	private static function backup() {
		return self::result( TKAdvisor_Options::any_active( self::BACKUP_PLUGINS ) );
	}

	/**
	 * Updates WordPress already knows about. The plugin does not go looking
	 * for new ones.
	 */
	private static function updates() {
		$plugins = get_site_transient( 'update_plugins' );
		$themes  = get_site_transient( 'update_themes' );
		$core    = get_site_transient( 'update_core' );
		$n       = isset( $plugins->response ) ? count( (array) $plugins->response ) : 0;
		$n      += isset( $themes->response ) ? count( (array) $themes->response ) : 0;
		if ( isset( $core->updates[0]->response ) && 'upgrade' === $core->updates[0]->response ) {
			++$n;
		}
		return self::result( 0 === $n, array( 'n' => $n ) );
	}

	private static function auto_updates() {
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/update.php';
		if ( TKAdvisor_Options::any_active( array( 'takumi-autopilot', 'stops-core-theme-and-plugin-updates' ) ) ) {
			return self::skip();
		}
		if ( ! wp_is_auto_update_enabled_for_type( 'plugin' ) || ( new WP_Automatic_Updater() )->is_disabled() ) {
			return self::skip();
		}
		$files   = array_keys( get_plugins() );
		$missing = array_diff( $files, (array) get_site_option( 'auto_update_plugins', array() ) );
		return self::result(
			! $missing,
			array(
				'n'     => count( $missing ),
				'total' => count( $files ),
			)
		);
	}

	private static function two_factor() {
		return self::result( TKAdvisor_Options::any_active( self::LOGIN_PLUGINS ) );
	}

	private static function admins() {
		$n = count(
			get_users(
				array(
					'role'   => 'administrator',
					'fields' => 'ID',
				)
			)
		);
		return self::result( $n <= self::MANY_ADMINS, array( 'n' => $n ) );
	}

	/**
	 * Inactive plugins and spare themes. One WordPress default theme is worth
	 * keeping: WordPress falls back to it when the active theme breaks.
	 */
	private static function unused() {
		$names   = wp_list_pluck( get_plugins(), 'Name' );
		$plugins = array();
		foreach ( $names as $file => $name ) {
			if ( ! is_plugin_active( $file ) ) {
				$plugins[] = self::tell_apart( $name, dirname( $file ), $names );
			}
		}

		$keep     = array( get_stylesheet(), get_template() );
		$fallback = WP_Theme::get_core_default_theme();
		if ( $fallback ) {
			$keep[] = $fallback->get_stylesheet();
		}
		$names  = array();
		$themes = array();
		foreach ( wp_get_themes() as $slug => $theme ) {
			$names[ $slug ] = $theme->get( 'Name' );
		}
		foreach ( $names as $slug => $name ) {
			if ( ! in_array( (string) $slug, $keep, true ) ) {
				$themes[] = self::tell_apart( $name, (string) $slug, $names );
			}
		}
		return self::result(
			! $plugins && ! $themes,
			array(
				'n'       => count( $plugins ) + count( $themes ),
				'plugins' => $plugins,
				'themes'  => $themes,
			)
		);
	}

	/**
	 * Add the folder to a name that is there twice. Without it, the advice to
	 * delete an old copy would seem to be about the one in use.
	 *
	 * @param string   $name   Name.
	 * @param string   $folder Its folder.
	 * @param string[] $names  All names, including those in use.
	 * @return string
	 */
	private static function tell_apart( $name, $folder, array $names ) {
		return count( array_keys( $names, $name, true ) ) > 1 ? $name . ' (' . $folder . ')' : $name;
	}

	/**
	 * Error messages that strangers can read: printed on pages, or in a log
	 * file the web server hands out.
	 */
	private static function debug_public() {
		$shown = defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY;
		$log   = false;
		if ( file_exists( WP_CONTENT_DIR . '/debug.log' ) ) {
			$response = TKAdvisor_Page::get(
				content_url( 'debug.log' ),
				array(
					'method'      => 'HEAD',
					'redirection' => 0,
				)
			);
			$log      = 200 === (int) wp_remote_retrieve_response_code( $response );
		}
		return self::result( ! $shown && ! $log, compact( 'shown', 'log' ) );
	}

	/**
	 * Anyone may register, and gets more than a reader's rights.
	 */
	private static function registration() {
		$role = get_role( (string) get_option( 'default_role' ) );
		return self::result(
			! get_option( 'users_can_register' ) || ! $role || ! $role->has_cap( 'edit_posts' ),
			array( 'role' => $role ? $role->name : '' )
		);
	}

	// ------------------------------------------------------------------
	// Less work.
	// ------------------------------------------------------------------

	private static function spam() {
		$counts = wp_count_comments();
		$n      = (int) $counts->spam + (int) $counts->moderated;
		return self::result(
			$n < self::SPAM_BURDEN || get_option( 'close_comments_for_old_posts' ) || TKAdvisor_Options::any_active( self::SPAM_PLUGINS ),
			array( 'n' => $n )
		);
	}

	private static function timezone() {
		return self::result( '' !== (string) get_option( 'timezone_string' ) || 0.0 !== (float) get_option( 'gmt_offset' ) );
	}
}
