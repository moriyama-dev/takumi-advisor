<?php
/**
 * The one-click changes, and how each is taken back.
 *
 * Only changes that can be undone completely are offered as a button. Every
 * apply_*() returns what is needed to undo it, or a WP_Error when nothing
 * was changed. Every undo_*() first makes sure the setting is still what the
 * button made it: if somebody changed it since, their choice wins.
 *
 * @package TakumiAdvisor
 */

defined( 'ABSPATH' ) || exit;

class TKAdvisor_Fixes {

	const IDS = array( 'search_visible', 'permalinks', 'sample_content', 'auto_updates', 'registration', 'spam' );

	/**
	 * @param string $id Check.
	 * @return array|WP_Error What undo() needs.
	 */
	public static function apply( $id ) {
		$method = 'apply_' . $id;
		return in_array( $id, self::IDS, true ) ? self::$method() : new WP_Error( 'unknown', __( 'There is no button for this.', 'takumi-advisor' ) );
	}

	/**
	 * @param string $id     Check.
	 * @param array  $before What apply() returned.
	 * @return true|WP_Error
	 */
	public static function undo( $id, array $before ) {
		$method = 'undo_' . $id;
		return in_array( $id, self::IDS, true ) ? self::$method( $before ) : new WP_Error( 'unknown', __( 'There is no button for this.', 'takumi-advisor' ) );
	}

	private static function changed_since() {
		return new WP_Error( 'changed', __( 'This was changed again after you pressed the button, so it was left as it is now.', 'takumi-advisor' ) );
	}

	/**
	 * Set options and remember their old values.
	 *
	 * @param array<string,mixed> $values Option => new value.
	 * @return array
	 */
	private static function set_options( array $values ) {
		$old = array();
		foreach ( $values as $name => $value ) {
			$old[ $name ] = get_option( $name );
			update_option( $name, $value );
		}
		return array(
			'old' => $old,
			'new' => $values,
		);
	}

	private static function restore_options( array $before ) {
		foreach ( $before['new'] as $name => $value ) {
			if ( (string) get_option( $name ) !== (string) $value ) {
				return self::changed_since();
			}
		}
		foreach ( $before['old'] as $name => $value ) {
			update_option( $name, $value );
		}
		return true;
	}

	private static function apply_search_visible() {
		return self::set_options( array( 'blog_public' => '1' ) );
	}

	private static function undo_search_visible( array $before ) {
		return self::restore_options( $before );
	}

	private static function apply_registration() {
		return self::set_options( array( 'default_role' => 'subscriber' ) );
	}

	private static function undo_registration( array $before ) {
		return self::restore_options( $before );
	}

	private static function apply_spam() {
		return self::set_options( array( 'close_comments_for_old_posts' => '1' ) );
	}

	private static function undo_spam( array $before ) {
		return self::restore_options( $before );
	}

	/**
	 * Readable addresses need the web server's cooperation. The only way to
	 * know is to try: switch them on, open a page at its new address, and
	 * switch back at once if that does not work.
	 */
	private static function apply_permalinks() {
		$posts = get_posts(
			array(
				'post_type'      => array( 'post', 'page' ),
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => 1,
				'exclude'        => array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ) ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- Two ids at most.
			)
		);
		if ( ! $posts ) {
			return new WP_Error( 'no_post', __( 'There is no published post or page to test the new addresses with. Nothing was changed.', 'takumi-advisor' ) );
		}
		if ( ! self::opens( get_permalink( $posts[0] ) ) ) {
			return new WP_Error( 'no_loopback', __( 'Your site could not open its own pages, so the new addresses could not be tested. Nothing was changed.', 'takumi-advisor' ) );
		}

		self::set_permalinks( '/%postname%/' );
		if ( ! self::opens( get_permalink( $posts[0] ) ) ) {
			self::set_permalinks( '' );
			return new WP_Error( 'not_supported', __( 'Pages did not open at their new addresses, so the old ones were put back. Your host can tell you how to switch on "pretty permalinks" for WordPress.', 'takumi-advisor' ) );
		}
		return array( 'new' => '/%postname%/' );
	}

	private static function undo_permalinks( array $before ) {
		if ( get_option( 'permalink_structure' ) !== $before['new'] ) {
			return self::changed_since();
		}
		self::set_permalinks( '' );
		return true;
	}

	private static function set_permalinks( $structure ) {
		global $wp_rewrite;
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		$wp_rewrite->set_permalink_structure( $structure );
		flush_rewrite_rules( true );
	}

	private static function opens( $url ) {
		$response = TKAdvisor_Page::get( $url, array( 'redirection' => 0 ) );
		return 200 === (int) wp_remote_retrieve_response_code( $response );
	}

	/**
	 * Moved to the trash, not deleted.
	 */
	private static function apply_sample_content() {
		$found = TKAdvisor_Checks::run( 'sample_content' );
		$moved = array();
		foreach ( $found['ids'] as $id ) {
			if ( wp_trash_post( $id ) ) {
				$moved[] = $id;
			}
		}
		return $moved ? array( 'ids' => $moved ) : new WP_Error( 'failed', __( 'The sample content could not be moved to the trash.', 'takumi-advisor' ) );
	}

	private static function undo_sample_content( array $before ) {
		$missing = false;
		foreach ( $before['ids'] as $id ) {
			if ( 'trash' !== get_post_status( $id ) || ! wp_untrash_post( $id ) ) {
				$missing = true;
				continue;
			}
			// WordPress brings posts back as drafts; these were public.
			wp_publish_post( $id );
		}
		return $missing ? self::changed_since() : true;
	}

	private static function apply_auto_updates() {
		$old = array_values( (array) get_site_option( 'auto_update_plugins', array() ) );
		$add = array_values( array_diff( array_keys( get_plugins() ), $old ) );
		update_site_option( 'auto_update_plugins', array_merge( $old, $add ) );
		return array( 'added' => $add );
	}

	/**
	 * Takes back only what the button added; plugins switched on by hand
	 * before or since stay on.
	 */
	private static function undo_auto_updates( array $before ) {
		$now = (array) get_site_option( 'auto_update_plugins', array() );
		update_site_option( 'auto_update_plugins', array_values( array_diff( $now, $before['added'] ) ) );
		return true;
	}
}
