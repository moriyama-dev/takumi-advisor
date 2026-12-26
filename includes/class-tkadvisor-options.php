<?php
/**
 * Free plugins the advice can point to.
 *
 * Rules for this list:
 * - on WordPress.org, so it can be installed from the dashboard;
 * - what the advice needs works in the free version;
 * - never just one name where there is a choice;
 * - a plugin by the author of this one says so on the screen.
 *
 * bin/dev-site.sh test checks that every entry is still available.
 *
 * @package TakumiAdvisor
 */

defined( 'ABSPATH' ) || exit;

class TKAdvisor_Options {

	/**
	 * @param string $need What the plugin is for.
	 * @return array[] Each: slug, name, note, own (bool), account (bool).
	 */
	public static function get( $need ) {
		$all = self::all();
		return isset( $all[ $need ] ) ? $all[ $need ] : array();
	}

	/**
	 * @return array<string,array[]>
	 */
	public static function all() {
		return array(
			'backup'  => array(
				self::option( 'updraftplus', 'UpdraftPlus', __( 'The most widely used one. Can copy backups to your own Google Drive or Dropbox.', 'takumi-advisor' ) ),
				self::option( 'backwpup', 'BackWPup', __( 'Backs up on a schedule.', 'takumi-advisor' ) ),
				self::option( 'takumi-vault', 'Takumi Vault', __( 'Backs up and restores from one screen.', 'takumi-advisor' ), true ),
			),
			'login'   => array(
				self::option( 'two-factor', 'Two Factor', __( 'Small and simple. Each person switches it on in their own profile.', 'takumi-advisor' ) ),
				self::option( 'wp-2fa', 'WP 2FA', __( 'Guides you through the setup step by step.', 'takumi-advisor' ) ),
			),
			'seo'     => array(
				self::option( 'autodescription', 'The SEO Framework', __( 'Light, with few settings. Write the description of your home page yourself.', 'takumi-advisor' ) ),
				self::option( 'slim-seo', 'Slim SEO', __( 'Works without setup: it uses your tagline as the description until you write one.', 'takumi-advisor' ) ),
				self::option( 'wordpress-seo', 'Yoast SEO', __( 'The most widely used one. More settings and more guidance while you write.', 'takumi-advisor' ) ),
			),
			'cache'   => array(
				self::option( 'wp-super-cache', 'WP Super Cache', __( 'From the company behind WordPress.com. Switch caching on in its settings after installing.', 'takumi-advisor' ) ),
				self::option( 'cache-enabler', 'Cache Enabler', __( 'Works as soon as it is activated.', 'takumi-advisor' ) ),
			),
			'images'  => array(
				self::option( 'imsanity', 'Imsanity', __( 'Makes oversized pictures smaller, including the ones you already uploaded.', 'takumi-advisor' ) ),
				self::option( 'ewww-image-optimizer', 'EWWW Image Optimizer', __( 'Compresses new and existing pictures on your own server.', 'takumi-advisor' ) ),
				self::option( 'webp-uploads', 'Modern Image Formats', __( 'From the WordPress performance team. Only affects pictures you upload from now on.', 'takumi-advisor' ) ),
			),
			'contact' => array(
				self::option( 'contact-form-7', 'Contact Form 7', __( 'The most widely used free form plugin.', 'takumi-advisor' ) ),
				self::option( 'wpforms-lite', 'WPForms Lite', __( 'Build the form by dragging fields into place.', 'takumi-advisor' ) ),
			),
			'spam'    => array(
				self::option( 'antispam-bee', 'Antispam Bee', __( 'No account needed, and comments are not sent to another company unless you allow it.', 'takumi-advisor' ) ),
				self::option( 'simple-cloudflare-turnstile', 'Simple CAPTCHA with Cloudflare Turnstile', __( 'Also protects the login and contact forms.', 'takumi-advisor' ), false, true ),
			),
			'google'  => array(
				self::option( 'google-site-kit', 'Site Kit by Google', __( 'Connects your site to Search Console and shows the numbers in your dashboard.', 'takumi-advisor' ), false, true ),
			),
		);
	}

	private static function option( $slug, $name, $note, $own = false, $account = false ) {
		return compact( 'slug', 'name', 'note', 'own', 'account' );
	}

	/**
	 * Whether a plugin is on the site but not active.
	 *
	 * @param string $slug Plugin folder name.
	 * @return bool
	 */
	public static function switched_off( $slug ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		return ! self::any_active( array( $slug ) ) && (bool) get_plugins( '/' . $slug );
	}

	/**
	 * Whether any of these plugins is active.
	 *
	 * @param string[] $slugs Plugin folder names.
	 * @return bool
	 */
	public static function any_active( array $slugs ) {
		foreach ( (array) get_option( 'active_plugins', array() ) as $file ) {
			if ( in_array( strtok( (string) $file, '/' ), $slugs, true ) ) {
				return true;
			}
		}
		return false;
	}
}
