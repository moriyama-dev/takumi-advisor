<?php
/**
 * What the plugin says.
 *
 * Written for somebody who owns a website and does not work with computers.
 * Every piece of advice has the same parts:
 *   title    what to do;
 *   seen     what was found on this site;
 *   gain     what gets better;
 *   steps    how, one action per line;
 *   fine     how to name it once there is nothing to do;
 *   measure  the finding in a few words, for "before" and "after".
 *
 * @package TakumiAdvisor
 */

defined( 'ABSPATH' ) || exit;

class TKAdvisor_Advice {

	/**
	 * Fixed facts: area, impact (3 high to 1 low), effort (click, minutes or
	 * host), and which free plugins can help.
	 */
	const FACTS = array(
		'search_visible' => array( 'found', 3, 'click', '' ),
		'permalinks'     => array( 'found', 2, 'click', '' ),
		'search_text'    => array( 'found', 2, 'minutes', 'seo' ),
		'search_console' => array( 'found', 2, 'minutes', 'google' ),
		'tagline'        => array( 'found', 1, 'minutes', '' ),
		'https'          => array( 'trust', 3, 'host', '' ),
		'contact'        => array( 'trust', 2, 'minutes', 'contact' ),
		'image_text'     => array( 'trust', 2, 'minutes', '' ),
		'sample_content' => array( 'trust', 2, 'click', '' ),
		'privacy_page'   => array( 'trust', 1, 'minutes', '' ),
		'site_icon'      => array( 'trust', 1, 'minutes', '' ),
		'stale'          => array( 'trust', 1, 'minutes', '' ),
		'slow'           => array( 'speed', 2, 'minutes', 'cache' ),
		'heavy_images'   => array( 'speed', 2, 'minutes', 'images' ),
		'php'            => array( 'speed', 2, 'host', '' ),
		'backup'         => array( 'safe', 3, 'minutes', 'backup' ),
		'updates'        => array( 'safe', 3, 'minutes', '' ),
		'debug_public'   => array( 'safe', 3, 'host', '' ),
		'registration'   => array( 'safe', 3, 'click', '' ),
		'auto_updates'   => array( 'safe', 2, 'click', '' ),
		'two_factor'     => array( 'safe', 2, 'minutes', 'login' ),
		'unused'         => array( 'safe', 2, 'minutes', '' ),
		'admins'         => array( 'safe', 1, 'minutes', '' ),
		'spam'           => array( 'work', 2, 'click', 'spam' ),
		'timezone'       => array( 'work', 1, 'minutes', '' ),
	);

	/**
	 * @return array<string,string>
	 */
	public static function areas() {
		return array(
			'safe'  => __( 'Keep your site safe', 'takumi-advisor' ),
			'found' => __( 'Get found', 'takumi-advisor' ),
			'speed' => __( 'Be faster', 'takumi-advisor' ),
			'trust' => __( 'Make a good impression', 'takumi-advisor' ),
			'work'  => __( 'Save yourself work', 'takumi-advisor' ),
		);
	}

	/**
	 * @param string $id Check.
	 * @return string
	 */
	public static function effort( $id ) {
		$labels = array(
			'click'   => __( 'One click', 'takumi-advisor' ),
			'minutes' => __( 'A few minutes', 'takumi-advisor' ),
			'host'    => __( 'Ask your web host', 'takumi-advisor' ),
		);
		return $labels[ self::FACTS[ $id ][2] ];
	}

	/**
	 * Most useful first; among equals, the least work first.
	 *
	 * @param string[] $ids Checks.
	 * @return string[]
	 */
	public static function sort( array $ids ) {
		$effort = array(
			'click'   => 0,
			'minutes' => 1,
			'host'    => 2,
		);
		$order  = array_flip( TKAdvisor_Checks::ids() );
		usort(
			$ids,
			function ( $a, $b ) use ( $effort, $order ) {
				$x = self::FACTS[ $a ];
				$y = self::FACTS[ $b ];
				return array( -$x[1], $effort[ $x[2] ], $order[ $a ] ) <=> array( -$y[1], $effort[ $y[2] ], $order[ $b ] );
			}
		);
		return $ids;
	}

	/**
	 * @param string $id Check.
	 * @param array  $r  Its result.
	 * @return array title, seen, gain, steps (string[]), link (array{0:string,1:string}|null), button, fine, measure.
	 */
	public static function text( $id, array $r ) {
		return array_merge(
			array(
				'steps'   => array(),
				'link'    => null,
				'button'  => '',
				'measure' => '',
			),
			self::$id( $r )
		);
	}

	/**
	 * A number from a result. Results of an older version may lack it.
	 */
	private static function n( array $r, $key = 'n' ) {
		return isset( $r[ $key ] ) ? (int) $r[ $key ] : 0;
	}

	private static function yes( array $r, $key ) {
		return ! empty( $r[ $key ] );
	}

	// ------------------------------------------------------------------
	// Get found.
	// ------------------------------------------------------------------

	private static function search_visible( array $r ) {
		return array(
			'title'  => __( 'Let Google show your site', 'takumi-advisor' ),
			'seen'   => __( 'Your site is asking search engines to stay away. This setting is meant for sites that are still being built, and it is easily forgotten.', 'takumi-advisor' ),
			'gain'   => __( 'Your site can appear in search results. It usually takes a few days to a few weeks.', 'takumi-advisor' ),
			'button' => __( 'Let search engines in', 'takumi-advisor' ),
			'steps'  => array( __( 'If your site is not ready for visitors yet, leave this as it is and choose "Set aside".', 'takumi-advisor' ) ),
			'link'   => array( admin_url( 'options-reading.php' ), __( 'Open the reading settings', 'takumi-advisor' ) ),
			'fine'   => __( 'Search engines are allowed in', 'takumi-advisor' ),
		);
	}

	private static function permalinks( array $r ) {
		return array(
			'title'  => __( 'Give your pages readable addresses', 'takumi-advisor' ),
			'seen'   => __( 'Your pages have addresses like ?p=123.', 'takumi-advisor' ),
			'gain'   => __( 'Addresses like /our-services/ tell people and search engines what a page is about before they open it. Old links keep working.', 'takumi-advisor' ),
			'button' => __( 'Use readable addresses', 'takumi-advisor' ),
			'steps'  => array( __( 'The button tests the new addresses first. If your server does not support them, everything is put back.', 'takumi-advisor' ) ),
			'link'   => array( admin_url( 'options-permalink.php' ), __( 'Open the permalink settings', 'takumi-advisor' ) ),
			'fine'   => __( 'Page addresses are readable', 'takumi-advisor' ),
		);
	}

	private static function search_text( array $r ) {
		if ( ! self::yes( $r, 'description' ) && ! self::yes( $r, 'picture' ) ) {
			$seen = __( 'Your home page has no description for search results and no picture for social media.', 'takumi-advisor' );
		} elseif ( ! self::yes( $r, 'description' ) ) {
			$seen = __( 'Your home page has no description for search results.', 'takumi-advisor' );
		} else {
			$seen = __( 'Your home page has no picture for social media.', 'takumi-advisor' );
		}
		return array(
			'title' => __( 'Choose what people see when your site is shared', 'takumi-advisor' ),
			'seen'  => $seen,
			'gain'  => __( 'Google often shows your own words under the link instead of a random piece of the page, and a link shared on Facebook or LINE comes with a picture. Both get more clicks.', 'takumi-advisor' ),
			'steps' => array(
				__( 'Install one of the free plugins below. One is enough: two of them get in each other\'s way.', 'takumi-advisor' ),
				__( 'In its settings, write one or two sentences that describe your site, and choose a picture for sharing.', 'takumi-advisor' ),
			),
			'fine'  => __( 'Your home page has a description and a picture for sharing', 'takumi-advisor' ),
		);
	}

	private static function search_console( array $r ) {
		return array(
			'title' => __( 'Find out what people search for before they reach you', 'takumi-advisor' ),
			'seen'  => __( 'I could not see a connection to Google Search Console. Some ways of connecting cannot be seen from here, so if you already use it, choose "Set aside".', 'takumi-advisor' ),
			'gain'  => __( 'You see the exact words people typed into Google, how often your site was shown, and which pages Google cannot open.', 'takumi-advisor' ),
			'steps' => array(
				__( 'Google Search Console is free. You need a Google account.', 'takumi-advisor' ),
				__( 'The plugin below connects your site for you, or you can add your site at search.google.com/search-console.', 'takumi-advisor' ),
				__( 'The first numbers appear after a few days.', 'takumi-advisor' ),
			),
			'fine'  => __( 'Your site is connected to Google Search Console', 'takumi-advisor' ),
		);
	}

	private static function tagline( array $r ) {
		return array(
			'title' => __( 'Say in one line what your site is about', 'takumi-advisor' ),
			'seen'  => self::yes( $r, 'empty' ) ? __( 'Your site has no tagline.', 'takumi-advisor' ) : __( 'Your tagline is still "Just another WordPress site".', 'takumi-advisor' ),
			'gain'  => __( 'Many themes show the tagline next to your site\'s name, and browsers and search engines show it in the title of your home page.', 'takumi-advisor' ),
			'steps' => array( __( 'Write what you offer and for whom, for example "Handmade bread in Kingston since 1998".', 'takumi-advisor' ) ),
			'link'  => array( admin_url( 'options-general.php' ), __( 'Write a tagline', 'takumi-advisor' ) ),
			'fine'  => __( 'Your site has a tagline', 'takumi-advisor' ),
		);
	}

	// ------------------------------------------------------------------
	// Make a good impression.
	// ------------------------------------------------------------------

	private static function https( array $r ) {
		return array(
			'title' => __( 'Get the padlock: move your site to https', 'takumi-advisor' ),
			'seen'  => __( 'Your site\'s address starts with http://, so browsers mark it as "Not secure".', 'takumi-advisor' ),
			'gain'  => __( 'The warning goes away, and passwords and messages sent through your site can no longer be read on the way.', 'takumi-advisor' ),
			'steps' => array(
				__( 'Ask your web host: "Please switch on a free SSL certificate for my site." Most hosts include one at no cost.', 'takumi-advisor' ),
				__( 'When it is ready, open Tools > Site Health. WordPress shows a button that moves your site to https.', 'takumi-advisor' ),
			),
			'link'  => array( admin_url( 'site-health.php' ), __( 'Open Site Health', 'takumi-advisor' ) ),
			'fine'  => __( 'Your site uses https', 'takumi-advisor' ),
		);
	}

	private static function contact( array $r ) {
		return array(
			'title' => __( 'Make it easy to contact you', 'takumi-advisor' ),
			'seen'  => __( 'I found no contact link, e-mail address or phone number on your home page.', 'takumi-advisor' ),
			'gain'  => __( 'Visitors who are ready to ask or buy do not have to search for a way to reach you.', 'takumi-advisor' ),
			'steps' => array(
				__( 'Create a page called "Contact". An e-mail address or phone number is enough; a form is optional.', 'takumi-advisor' ),
				__( 'Add the page to your menu so that it can be reached from everywhere.', 'takumi-advisor' ),
			),
			'link'  => array( admin_url( 'post-new.php?post_type=page' ), __( 'Create a page', 'takumi-advisor' ) ),
			'fine'  => __( 'Visitors can find out how to contact you', 'takumi-advisor' ),
		);
	}

	private static function image_text( array $r ) {
		$n     = self::n( $r );
		$total = self::n( $r, 'total' );
		return array(
			'title'   => __( 'Describe your pictures in words', 'takumi-advisor' ),
			/* translators: 1: pictures without a description, 2: all pictures */
			'seen'    => sprintf( _n( '%1$s of your %2$s pictures has no description.', '%1$s of your %2$s pictures have no description.', $n, 'takumi-advisor' ), number_format_i18n( $n ), number_format_i18n( $total ) ),
			'gain'    => __( 'People who cannot see the pictures hear the description instead, and Google Images can show your pictures to people searching for them.', 'takumi-advisor' ),
			'steps'   => array(
				__( 'Open a picture and fill in "Alternative Text" with what it shows, for example "Fresh loaves on a wooden table".', 'takumi-advisor' ),
				__( 'Pictures that are already in a page keep their old text: add it there too, in the block\'s settings.', 'takumi-advisor' ),
				__( 'Pictures that are only decoration can stay without one.', 'takumi-advisor' ),
			),
			'link'    => array( admin_url( 'upload.php?mode=list' ), __( 'Open the media library', 'takumi-advisor' ) ),
			'fine'    => __( 'Your pictures have descriptions', 'takumi-advisor' ),
			/* translators: %s: number of pictures */
			'measure' => sprintf( _n( '%s picture without a description', '%s pictures without a description', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
		);
	}

	private static function sample_content( array $r ) {
		return array(
			'title'  => __( 'Remove the sample pages', 'takumi-advisor' ),
			'seen'   => __( 'The "Hello world!" post or the "Sample Page" that comes with every new WordPress site is still public.', 'takumi-advisor' ),
			'gain'   => __( 'Visitors no longer come across pages that make the site look unfinished.', 'takumi-advisor' ),
			'button' => __( 'Move them to the trash', 'takumi-advisor' ),
			'fine'   => __( 'No sample pages are left', 'takumi-advisor' ),
		);
	}

	private static function privacy_page( array $r ) {
		$draft = self::n( $r, 'draft' );
		return array(
			'title' => __( 'Publish a privacy policy', 'takumi-advisor' ),
			'seen'  => $draft ? __( 'WordPress has prepared a privacy policy page for you, but it has not been published.', 'takumi-advisor' ) : __( 'Your site has no privacy policy page.', 'takumi-advisor' ),
			'gain'  => __( 'Visitors see what happens to their data. Many countries require such a page as soon as you use a contact form, comments or visitor statistics.', 'takumi-advisor' ),
			'steps' => array( __( 'WordPress has a template with questions to answer. Adapt it to what your site really does.', 'takumi-advisor' ) ),
			'link'  => $draft
				? array( admin_url( 'post.php?action=edit&post=' . $draft ), __( 'Open the draft', 'takumi-advisor' ) )
				: array( admin_url( 'options-privacy.php' ), __( 'Create the page', 'takumi-advisor' ) ),
			'fine'  => __( 'Your site has a privacy policy', 'takumi-advisor' ),
		);
	}

	private static function site_icon( array $r ) {
		return array(
			'title' => __( 'Add your logo to the browser tab', 'takumi-advisor' ),
			'seen'  => __( 'Your site has no icon of its own.', 'takumi-advisor' ),
			'gain'  => __( 'People find your site again among many open tabs, bookmarks and search results.', 'takumi-advisor' ),
			'steps' => array( __( 'Under "Site Icon", choose a square picture of at least 512 by 512 pixels.', 'takumi-advisor' ) ),
			'link'  => array( admin_url( 'options-general.php' ), __( 'Choose an icon', 'takumi-advisor' ) ),
			'fine'  => __( 'Your site has its own icon', 'takumi-advisor' ),
		);
	}

	private static function stale( array $r ) {
		$months = max( 1, (int) floor( self::n( $r, 'days' ) / 30 ) );
		return array(
			'title'   => __( 'Show that somebody is home', 'takumi-advisor' ),
			/* translators: %s: number of months */
			'seen'    => sprintf( _n( 'Nothing on your site has changed for %s month.', 'Nothing on your site has changed for %s months.', $months, 'takumi-advisor' ), number_format_i18n( $months ) ),
			'gain'    => __( 'Visitors can tell that you are still in business.', 'takumi-advisor' ),
			'steps'   => array( __( 'It does not have to be a new article. Check your opening hours, prices and contact details, or add a recent photo.', 'takumi-advisor' ) ),
			'link'    => array( admin_url( 'edit.php?post_type=page' ), __( 'Look through your pages', 'takumi-advisor' ) ),
			'fine'    => __( 'Your site has been updated recently', 'takumi-advisor' ),
		);
	}

	// ------------------------------------------------------------------
	// Be faster.
	// ------------------------------------------------------------------

	private static function slow( array $r ) {
		$seconds = number_format_i18n( self::n( $r, 'ms' ) / 1000, 2 );
		return array(
			'title'   => __( 'Stop building every page from scratch', 'takumi-advisor' ),
			/* translators: %s: number of seconds, such as 1.25 */
			'seen'    => sprintf( __( 'Your server needed %s seconds to answer with your home page. It builds the page anew for every visitor.', 'takumi-advisor' ), $seconds ),
			'gain'    => __( 'A cache keeps a finished copy of each page and hands it out at once. Pages appear sooner, and many visitors at the same time are no problem.', 'takumi-advisor' ),
			'steps'   => array(
				__( 'Ask your web host whether it already offers caching for WordPress. If it does, switch that on instead.', 'takumi-advisor' ),
				__( 'Otherwise install one of the free plugins below. Only one: two caches get in each other\'s way.', 'takumi-advisor' ),
				__( 'Come back and press "Check again" to see the difference.', 'takumi-advisor' ),
			),
			'fine'    => __( 'Your home page answers quickly', 'takumi-advisor' ),
			/* translators: %s: number of seconds, such as 1.25 */
			'measure' => sprintf( __( '%s seconds until the home page answers', 'takumi-advisor' ), $seconds ),
		);
	}

	private static function heavy_images( array $r ) {
		$n = self::n( $r );
		return array(
			'title'   => __( 'Make heavy pictures lighter', 'takumi-advisor' ),
			/* translators: 1: number of pictures, 2: file size such as 4 MB */
			'seen'    => sprintf( _n( '%1$s picture is larger than 1 MB. The largest is %2$s.', '%1$s pictures are larger than 1 MB. The largest is %2$s.', $n, 'takumi-advisor' ), number_format_i18n( $n ), size_format( self::n( $r, 'largest' ), 1 ) ),
			'gain'    => __( 'Pages with these pictures open faster, above all on phones, and use less of your visitors\' data.', 'takumi-advisor' ),
			'steps'   => array( __( 'Make a backup first, because the picture files are replaced. Then install one of the free plugins below.', 'takumi-advisor' ) ),
			'fine'    => __( 'Your pictures are not too heavy', 'takumi-advisor' ),
			/* translators: %s: number of pictures */
			'measure' => sprintf( _n( '%s heavy picture', '%s heavy pictures', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
		);
	}

	private static function php( array $r ) {
		$version = isset( $r['version'] ) ? (string) $r['version'] : '';
		return array(
			'title'   => __( 'Ask your host for a newer PHP', 'takumi-advisor' ),
			/* translators: %s: version number such as 7.4 */
			'seen'    => sprintf( __( 'WordPress runs on PHP, and your server uses version %s, which no longer gets security fixes.', 'takumi-advisor' ), $version ),
			'gain'    => __( 'Known security holes are closed, and newer versions usually run WordPress faster. Hosts usually change the version at no cost.', 'takumi-advisor' ),
			'steps'   => array(
				__( 'Update WordPress, your plugins and your theme first, and make a backup.', 'takumi-advisor' ),
				/* translators: %s: version number such as 8.2 */
				sprintf( __( 'Many hosts have a "PHP version" setting in their control panel. Choose %s or newer, or ask the host to do it.', 'takumi-advisor' ), TKAdvisor_Checks::php_wanted() ),
				__( 'Open your site and click through a few pages. If something is broken, go back to the old version and ask the maker of the plugin or theme.', 'takumi-advisor' ),
			),
			'fine'    => __( 'Your server uses a supported PHP version', 'takumi-advisor' ),
			/* translators: %s: version number such as 7.4 */
			'measure' => sprintf( __( 'PHP %s', 'takumi-advisor' ), $version ),
		);
	}

	// ------------------------------------------------------------------
	// Keep your site safe.
	// ------------------------------------------------------------------

	private static function backup( array $r ) {
		return array(
			'title' => __( 'Make sure you can get your site back', 'takumi-advisor' ),
			'seen'  => __( 'I found no backup plugin on your site.', 'takumi-advisor' ),
			'gain'  => __( 'If an update breaks something, a page is deleted by mistake or the site is hacked, you can go back to how it was yesterday.', 'takumi-advisor' ),
			'steps' => array(
				__( 'Your web host may already make backups. Ask how often, how long they are kept, and whether you can restore one yourself. If you are happy with the answer, choose "Set aside".', 'takumi-advisor' ),
				__( 'Otherwise install one of the free plugins below and make a first backup today.', 'takumi-advisor' ),
				__( 'Keep a copy somewhere other than your web server, for example on your computer.', 'takumi-advisor' ),
			),
			'fine'  => __( 'A backup plugin is active', 'takumi-advisor' ),
		);
	}

	private static function updates( array $r ) {
		$n = self::n( $r );
		return array(
			'title'   => __( 'Install the updates that are waiting', 'takumi-advisor' ),
			/* translators: %s: number of updates */
			'seen'    => sprintf( _n( '%s update is waiting.', '%s updates are waiting.', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
			'gain'    => __( 'Updates close security holes, and once an update is out, attackers know about the hole too.', 'takumi-advisor' ),
			'steps'   => array( __( 'Make a backup, then install the updates and look at your site.', 'takumi-advisor' ) ),
			'link'    => array( admin_url( 'update-core.php' ), __( 'Open the updates', 'takumi-advisor' ) ),
			'fine'    => __( 'Everything is up to date', 'takumi-advisor' ),
			/* translators: %s: number of updates */
			'measure' => sprintf( _n( '%s update waiting', '%s updates waiting', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
		);
	}

	private static function debug_public( array $r ) {
		return array(
			'title' => __( 'Hide your site\'s error messages from strangers', 'takumi-advisor' ),
			'seen'  => self::yes( $r, 'log' )
				? __( 'Anyone can open the file in which WordPress writes down errors.', 'takumi-advisor' )
				: __( 'WordPress is set to print error messages on your public pages.', 'takumi-advisor' ),
			'gain'  => __( 'Error messages can tell an attacker which plugins you use and where files are on the server. Visitors should not see them either.', 'takumi-advisor' ),
			'steps' => array(
				__( 'Somebody switched this on to look for a problem. Ask whoever built your site whether it is still needed.', 'takumi-advisor' ),
				__( 'If not, ask them or your web host: "Please set WP_DEBUG to false in wp-config.php and delete wp-content/debug.log."', 'takumi-advisor' ),
			),
			'fine'  => __( 'Error messages are not public', 'takumi-advisor' ),
		);
	}

	private static function registration( array $r ) {
		$names = wp_roles()->get_names();
		$role  = isset( $r['role'], $names[ $r['role'] ] ) ? translate_user_role( $names[ $r['role'] ] ) : '';
		return array(
			'title'  => __( 'Give new accounts fewer rights', 'takumi-advisor' ),
			/* translators: %s: name of a user role, such as Author */
			'seen'   => sprintf( __( 'Anyone can create an account on your site, and new accounts get the role "%s", which can write on your site.', 'takumi-advisor' ), $role ),
			'gain'   => __( 'Strangers who sign up can read and comment, but cannot write posts or change anything. Existing accounts stay as they are.', 'takumi-advisor' ),
			'button' => __( 'Make new accounts subscribers', 'takumi-advisor' ),
			'link'   => array( admin_url( 'options-general.php' ), __( 'Open the general settings', 'takumi-advisor' ) ),
			'fine'   => __( 'Strangers cannot sign up as writers', 'takumi-advisor' ),
		);
	}

	private static function auto_updates( array $r ) {
		$n = self::n( $r );
		return array(
			'title'   => __( 'Let your plugins update themselves', 'takumi-advisor' ),
			/* translators: 1: plugins that do not update themselves, 2: all plugins */
			'seen'    => sprintf( _n( '%1$s of your %2$s plugins waits for you to update it by hand.', '%1$s of your %2$s plugins wait for you to update them by hand.', $n, 'takumi-advisor' ), number_format_i18n( $n ), number_format_i18n( self::n( $r, 'total' ) ) ),
			'gain'    => __( 'Security holes are usually closed within a day, even when you are busy or on holiday. WordPress sends you an e-mail about what it updated.', 'takumi-advisor' ),
			'button'  => __( 'Switch on automatic updates', 'takumi-advisor' ),
			'steps'   => array( __( 'Set up backups first, in case an update does not get along with your site.', 'takumi-advisor' ) ),
			'link'    => array( admin_url( 'plugins.php' ), __( 'Choose plugin by plugin', 'takumi-advisor' ) ),
			'fine'    => __( 'Your plugins update themselves', 'takumi-advisor' ),
			/* translators: %s: number of plugins */
			'measure' => sprintf( _n( '%s plugin updated by hand', '%s plugins updated by hand', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
		);
	}

	private static function two_factor( array $r ) {
		return array(
			'title' => __( 'Protect your login with your phone', 'takumi-advisor' ),
			'seen'  => __( 'Whoever knows or guesses your password can log in. I found no plugin that asks for a second proof.', 'takumi-advisor' ),
			'gain'  => __( 'A stolen password alone is no longer enough to take over your site.', 'takumi-advisor' ),
			'steps' => array(
				__( 'Install one of the free plugins below and connect a free authenticator app on your phone.', 'takumi-advisor' ),
				__( 'Save the backup codes it gives you. You need them if you lose your phone.', 'takumi-advisor' ),
			),
			'fine'  => __( 'A plugin that can protect your login is active', 'takumi-advisor' ),
		);
	}

	private static function unused( array $r ) {
		$plugins = isset( $r['plugins'] ) ? (array) $r['plugins'] : array();
		$themes  = isset( $r['themes'] ) ? (array) $r['themes'] : array();
		$n       = self::n( $r );
		$seen    = array();
		if ( $plugins ) {
			/* translators: %s: list of plugin names */
			$seen[] = sprintf( __( 'Plugins that are switched off: %s.', 'takumi-advisor' ), implode( ', ', $plugins ) );
		}
		if ( $themes ) {
			/* translators: %s: list of theme names */
			$seen[] = sprintf( __( 'Themes you do not use: %s.', 'takumi-advisor' ), implode( ', ', $themes ) );
		}
		$steps  = array();
		$wanted = TKAdvisor_Report::wanted_but_off();
		if ( $wanted ) {
			/* translators: %s: list of plugin names */
			$steps[] = sprintf( __( 'Keep this for now, because another suggestion on this page can use it: %s.', 'takumi-advisor' ), implode( ', ', $wanted ) );
		}
		$steps[] = __( 'Delete only what you are sure you do not need: a deleted plugin can take its settings with it.', 'takumi-advisor' );
		$steps[] = __( 'To delete a theme, open Appearance > Themes, click the theme and choose "Delete" at the bottom right.', 'takumi-advisor' );
		return array(
			'title'   => __( 'Delete what you do not use', 'takumi-advisor' ),
			'seen'    => implode( ' ', $seen ),
			'gain'    => __( 'Plugins and themes can be attacked even while they are switched off. Without them there is less to update and less to worry about.', 'takumi-advisor' ),
			'steps'   => $steps,
			'link'    => $plugins
				? array( admin_url( 'plugins.php?plugin_status=inactive' ), __( 'Show the unused plugins', 'takumi-advisor' ) )
				: array( admin_url( 'themes.php' ), __( 'Show the themes', 'takumi-advisor' ) ),
			'fine'    => __( 'No unused plugins or themes', 'takumi-advisor' ),
			/* translators: %s: number of plugins and themes */
			'measure' => sprintf( _n( '%s unused plugin or theme', '%s unused plugins and themes', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
		);
	}

	private static function admins( array $r ) {
		$n = self::n( $r );
		return array(
			'title'   => __( 'Hand out fewer master keys', 'takumi-advisor' ),
			/* translators: %s: number of people */
			'seen'    => sprintf( _n( '%s account is an administrator.', '%s accounts are administrators.', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
			'gain'    => __( 'An administrator can delete the whole site. The fewer there are, the fewer passwords can be stolen.', 'takumi-advisor' ),
			'steps'   => array( __( 'For people who only write, the role "Editor" is enough. Remove accounts nobody uses, and let WordPress hand their posts to somebody else.', 'takumi-advisor' ) ),
			'link'    => array( admin_url( 'users.php?role=administrator' ), __( 'Show the administrators', 'takumi-advisor' ) ),
			'fine'    => __( 'Only a few people are administrators', 'takumi-advisor' ),
			/* translators: %s: number of administrators */
			'measure' => sprintf( _n( '%s administrator', '%s administrators', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
		);
	}

	// ------------------------------------------------------------------
	// Save yourself work.
	// ------------------------------------------------------------------

	private static function spam( array $r ) {
		$n    = self::n( $r );
		$days = (int) get_option( 'close_comments_days_old' );
		return array(
			'title'   => __( 'Get rid of spam comments', 'takumi-advisor' ),
			/* translators: %s: number of comments */
			'seen'    => sprintf( _n( '%s comment is spam or waiting for you to look at it.', '%s comments are spam or waiting for you to look at them.', $n, 'takumi-advisor' ), number_format_i18n( $n ) ),
			/* translators: %s: number of days */
			'gain'    => sprintf( _n( 'A lot of spam goes to old posts. If comments close by themselves after %s day, it has nowhere to go.', 'A lot of spam goes to old posts. If comments close by themselves after %s days, it has nowhere to go.', $days, 'takumi-advisor' ), number_format_i18n( $days ) ),
			'button'  => __( 'Close comments on old posts', 'takumi-advisor' ),
			'steps'   => array( __( 'If people still talk under your older posts, use one of the free plugins below instead.', 'takumi-advisor' ) ),
			'link'    => array( admin_url( 'edit-comments.php' ), __( 'Look at the comments', 'takumi-advisor' ) ),
			'fine'    => __( 'Spam comments are under control', 'takumi-advisor' ),
		);
	}

	private static function timezone( array $r ) {
		return array(
			'title' => __( 'Set your site\'s clock', 'takumi-advisor' ),
			'seen'  => __( 'Your site uses world time (UTC), not the time where you are.', 'takumi-advisor' ),
			'gain'  => __( 'Posts you schedule for 9 o\'clock appear at 9 o\'clock, and dates on your site are right.', 'takumi-advisor' ),
			'steps' => array( __( 'Under "Timezone", choose the city closest to you.', 'takumi-advisor' ) ),
			'link'  => array( admin_url( 'options-general.php' ), __( 'Open the general settings', 'takumi-advisor' ) ),
			'fine'  => __( 'Your site knows your time zone', 'takumi-advisor' ),
		);
	}
}
