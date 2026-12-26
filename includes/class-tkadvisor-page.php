<?php
/**
 * The home page as a visitor gets it.
 *
 * The site asks itself for its own home page, without cookies. No other
 * server is contacted.
 *
 * @package TakumiAdvisor
 */

defined( 'ABSPATH' ) || exit;

class TKAdvisor_Page {

	const TIMEOUT = 10;

	/** @var bool Whether the public home page could be read. */
	public $ok = false;

	/** @var int Middle one of three response times, in milliseconds. */
	public $ms = 0;

	/** @var bool Whether something answered from a page cache. */
	public $cached = false;

	/** @var string */
	public $html = '';

	/**
	 * Read the home page three times and keep the middle time, so that one
	 * slow moment does not decide the result. The first visit may also be
	 * the one that fills a page cache.
	 *
	 * @return TKAdvisor_Page
	 */
	public static function read() {
		$page  = new self();
		$times = array();

		for ( $i = 0; $i < 3; $i++ ) {
			$start    = microtime( true );
			$response = self::get( home_url( '/' ) );
			$times[]  = (int) round( ( microtime( true ) - $start ) * 1000 );

			if ( ! self::is_public_page( $response ) ) {
				return $page;
			}
		}

		sort( $times );
		$page->ok     = true;
		$page->ms     = $times[1];
		$page->html   = wp_remote_retrieve_body( $response );
		$page->cached = self::looks_cached( $response );
		return $page;
	}

	/**
	 * @param string $url  Address on this site.
	 * @param array  $args Extra request arguments.
	 * @return array|WP_Error
	 */
	public static function get( $url, array $args = array() ) {
		return wp_remote_get(
			$url,
			array_merge(
				array(
					'timeout'     => self::TIMEOUT,
					'redirection' => 3,
					/** This filter is documented in wp-includes/class-wp-http-streams.php */
					'sslverify'   => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
				),
				$args
			)
		);
	}

	/**
	 * A site that is closed to visitors answers with an error or sends them
	 * to the login form. Judging that page as the home page would be wrong.
	 *
	 * @param array|WP_Error $response Response.
	 * @return bool
	 */
	private static function is_public_page( $response ) {
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}
		if ( isset( $response['http_response'] ) && $response['http_response'] instanceof WP_HTTP_Requests_Response ) {
			$final = (string) $response['http_response']->get_response_object()->url;
			if ( false !== strpos( $final, 'wp-login.php' ) ) {
				return false;
			}
		}
		return false !== stripos( wp_remote_retrieve_body( $response ), '<html' );
	}

	/**
	 * @param array $response Response.
	 * @return bool
	 */
	private static function looks_cached( $response ) {
		foreach ( array( 'x-cache', 'x-cache-status', 'cf-cache-status', 'x-litespeed-cache', 'x-proxy-cache', 'x-wp-super-cache', 'x-cache-handler' ) as $name ) {
			$value = wp_remote_retrieve_header( $response, $name );
			$value = strtolower( is_array( $value ) ? implode( ' ', $value ) : (string) $value );
			if ( false !== strpos( $value, 'hit' ) || false !== strpos( $value, 'cache-enabler' ) || false !== strpos( $value, 'served' ) ) {
				return true;
			}
		}
		if ( (int) wp_remote_retrieve_header( $response, 'age' ) > 0 ) {
			return true;
		}
		if ( defined( 'WPCACHEHOME' ) && empty( $GLOBALS['cache_enabled'] ) ) {
			// WP Super Cache is installed, but its caching is still switched off.
			return false;
		}
		return defined( 'WP_CACHE' ) && WP_CACHE && file_exists( WP_CONTENT_DIR . '/advanced-cache.php' );
	}

	/**
	 * Contents of the page's meta tags, by lower-case name or property.
	 *
	 * @return array<string,string>
	 */
	public function metas() {
		$metas = array();
		$tags  = new WP_HTML_Tag_Processor( $this->html );
		while ( $tags->next_tag( 'meta' ) ) {
			$name = $tags->get_attribute( 'name' );
			if ( ! is_string( $name ) ) {
				$name = $tags->get_attribute( 'property' );
			}
			$content = $tags->get_attribute( 'content' );
			if ( is_string( $name ) && is_string( $content ) && '' !== trim( $content ) ) {
				$metas[ strtolower( $name ) ] = trim( $content );
			}
		}
		return $metas;
	}

	/**
	 * Whether browsers get an icon that was not set in WordPress: named by the
	 * theme or a plugin, or lying in the site's top folder. An empty file, or
	 * the WordPress logo WordPress redirects to, does not count.
	 *
	 * @return bool
	 */
	public function has_icon() {
		$tags = new WP_HTML_Tag_Processor( $this->html );
		while ( $tags->next_tag( 'link' ) ) {
			$rel  = $tags->get_attribute( 'rel' );
			$href = $tags->get_attribute( 'href' );
			if ( is_string( $rel ) && is_string( $href )
				&& in_array( 'icon', preg_split( '~\s+~', strtolower( $rel ) ), true )
				&& ! in_array( trim( $href ), array( '', '#', 'data:', 'data:,' ), true ) ) {
				return true;
			}
		}

		$response = self::get( WP_Http::make_absolute_url( '/favicon.ico', home_url( '/' ) ), array( 'redirection' => 0 ) );
		return 200 === (int) wp_remote_retrieve_response_code( $response )
			&& 0 === strpos( (string) wp_remote_retrieve_header( $response, 'content-type' ), 'image/' )
			&& '' !== wp_remote_retrieve_body( $response );
	}

	/**
	 * Whether the home page offers any way to get in touch: a mail or phone
	 * link, or a link that says "contact" in its address or anywhere near it.
	 *
	 * @return bool
	 */
	public function has_contact() {
		$tags = new WP_HTML_Tag_Processor( $this->html );
		while ( $tags->next_tag( 'a' ) ) {
			$href = $tags->get_attribute( 'href' );
			if ( is_string( $href ) && preg_match( '~^(mailto|tel):|contact|kontakt|inquir|enquir|toiawase~i', $href ) ) {
				return true;
			}
		}
		$text = wp_strip_all_tags( $this->html );
		return (bool) preg_match( '~\b(contact|kontakt|contacto|contato|contatti)\b|問い?合わ?せ~iu', $text );
	}
}
