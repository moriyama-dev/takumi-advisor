<?php
/**
 * The one screen of the plugin.
 *
 * It starts with the three things most worth doing. Everything else is
 * there, but folded away, so that the list never looks like a school report.
 * The plugin shows nothing on any other screen.
 *
 * @package TakumiAdvisor
 */

defined( 'ABSPATH' ) || exit;

class TKAdvisor_Admin {

	const PAGE       = 'takumi-advisor';
	const CAPABILITY = 'manage_options';
	const REPO       = 'https://github.com/moriyama-dev/takumi-advisor';
	const ERROR      = 'tkadvisor_error_';
	const TOP        = 3;

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_tkadvisor_check', array( __CLASS__, 'handle_check' ) );
		foreach ( array( 'fix', 'undo', 'aside', 'back' ) as $action ) {
			add_action( 'admin_post_tkadvisor_' . $action, array( __CLASS__, 'handle_item' ) );
		}
		add_filter( 'plugin_action_links_' . TKADVISOR_BASENAME, array( __CLASS__, 'action_links' ) );
	}

	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	public static function menu() {
		add_menu_page(
			__( 'Takumi Advisor', 'takumi-advisor' ),
			__( 'Takumi Advisor', 'takumi-advisor' ),
			self::CAPABILITY,
			self::PAGE,
			array( __CLASS__, 'render' ),
			'dashicons-lightbulb'
		);
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'See the advice', 'takumi-advisor' ) . '</a>' );
		return $links;
	}

	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'tkadvisor-admin', TKADVISOR_PLUGIN_URL . 'admin/css/admin.css', array(), TKADVISOR_VERSION );
		wp_enqueue_script( 'tkadvisor-admin', TKADVISOR_PLUGIN_URL . 'admin/js/admin.js', array(), TKADVISOR_VERSION, true );
		if ( current_user_can( 'install_plugins' ) ) {
			// WordPress's own plugin details window, with its install button.
			add_thickbox();
			wp_enqueue_script( 'plugin-install' );
			wp_enqueue_script( 'updates' );
		}
	}

	// ------------------------------------------------------------------
	// Buttons.
	// ------------------------------------------------------------------

	private static function require_admin() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'takumi-advisor' ), '', array( 'response' => 403 ) );
		}
	}

	private static function leave( $notice ) {
		wp_safe_redirect( self::url( array( 'notice' => $notice ) ) );
		exit;
	}

	public static function handle_check() {
		self::require_admin();
		check_admin_referer( 'tkadvisor_check' );
		TKAdvisor_Report::check();
		self::leave( 'checked' );
	}

	/**
	 * Fix, undo, set aside or bring back one piece of advice.
	 */
	public static function handle_item() {
		self::require_admin();
		$action = substr( (string) current_action(), strlen( 'admin_post_tkadvisor_' ) );
		$id     = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Part of the nonce action checked on the next line.
		check_admin_referer( 'tkadvisor_' . $action . '_' . $id );

		if ( ! in_array( $id, TKAdvisor_Checks::ids(), true ) ) {
			self::leave( 'failed' );
		}

		if ( 'aside' === $action || 'back' === $action ) {
			TKAdvisor_Report::set_aside( $id, 'aside' === $action );
			self::leave( $action );
		}

		$result = 'fix' === $action ? TKAdvisor_Report::fix( $id ) : TKAdvisor_Report::undo( $id );
		if ( is_wp_error( $result ) ) {
			set_transient( self::ERROR . get_current_user_id(), $result->get_error_message(), MINUTE_IN_SECONDS );
			self::leave( 'failed' );
		}
		self::leave( $action );
	}

	// ------------------------------------------------------------------
	// Screen.
	// ------------------------------------------------------------------

	public static function render() {
		self::require_admin();
		$report = TKAdvisor_Report::get();

		echo '<div class="wrap tkadvisor">';
		echo '<h1>' . esc_html__( 'Takumi Advisor', 'takumi-advisor' ) . '</h1>';
		echo '<hr class="wp-header-end">';
		self::render_notice();

		if ( $report ) {
			self::render_report( $report );
		} else {
			self::render_welcome();
		}

		self::render_feedback();
		echo '</div>';
	}

	private static function render_welcome() {
		echo '<div class="tkadvisor-card tkadvisor-welcome">';
		echo '<h2>' . esc_html__( 'What would make your site better?', 'takumi-advisor' ) . '</h2>';
		echo '<p>' . esc_html__( 'I look at your site and tell you what is worth doing, how to do it, and what you gain. Everything I suggest can be done without paying.', 'takumi-advisor' ) . '</p>';
		echo '<ul class="tkadvisor-list">';
		echo '<li>' . esc_html__( 'Looking changes nothing on your site.', 'takumi-advisor' ) . '</li>';
		echo '<li>' . esc_html__( 'Nothing about your site is sent to anyone.', 'takumi-advisor' ) . '</li>';
		echo '<li>' . esc_html__( 'Whatever a button here changes, you can undo.', 'takumi-advisor' ) . '</li>';
		echo '</ul>';
		self::check_form( __( 'Look at my site', 'takumi-advisor' ), 'primary hero' );
		echo '</div>';
	}

	private static function render_report( array $report ) {
		$state  = TKAdvisor_Report::state();
		$advice = array_keys( wp_list_filter( $report['results'], array( 'state' => 'advice' ) ) );
		$aside  = array_values( array_intersect( $advice, $state['aside'] ) );
		$open   = TKAdvisor_Advice::sort( array_values( array_diff( $advice, $aside ) ) );
		$top    = array_slice( $open, 0, self::TOP );
		$rest   = array_slice( $open, self::TOP );

		echo '<div class="tkadvisor-bar">';
		echo '<p>' . esc_html(
			sprintf(
				/* translators: %s: date and time */
				__( 'Last look: %s', 'takumi-advisor' ),
				wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $report['time'] )
			)
		) . '</p>';
		self::check_form( __( 'Check again', 'takumi-advisor' ), 'secondary' );
		echo '</div>';

		if ( empty( $report['page'] ) ) {
			echo '<div class="notice notice-info inline"><p>' . esc_html__( 'I could not open your home page the way a visitor does. The site may be closed to visitors, or the server may not be able to reach itself. Advice about speed, search results and contact details is left out.', 'takumi-advisor' ) . '</p></div>';
		}

		if ( $top ) {
			echo '<h2>' . esc_html( _n( 'Worth doing next', 'Worth doing next, in this order', count( $top ), 'takumi-advisor' ) ) . '</h2>';
			foreach ( $top as $id ) {
				self::render_advice( $id, $report['results'][ $id ], true );
			}
		} else {
			echo '<div class="tkadvisor-card"><h2>' . esc_html__( 'Nothing to do right now', 'takumi-advisor' ) . '</h2>';
			echo '<p>' . esc_html__( 'I have no further suggestions. Come back in a month or two, or after you change something bigger.', 'takumi-advisor' ) . '</p></div>';
		}

		if ( $rest ) {
			echo '<h2>' . esc_html__( 'When you have more time', 'takumi-advisor' ) . '</h2>';
			foreach ( TKAdvisor_Advice::areas() as $area => $label ) {
				$here = array_filter(
					$rest,
					function ( $id ) use ( $area ) {
						return TKAdvisor_Advice::FACTS[ $id ][0] === $area;
					}
				);
				if ( ! $here ) {
					continue;
				}
				echo '<h3>' . esc_html( $label ) . '</h3>';
				foreach ( $here as $id ) {
					self::render_advice( $id, $report['results'][ $id ], false );
				}
			}
		}

		self::render_done( $state['done'] );
		self::render_numbers( $state['first'], TKAdvisor_Report::numbers( $report ) );
		self::render_aside( $aside, $report['results'] );
		self::render_fine( $report['results'] );
	}

	/**
	 * @param string $id     Check.
	 * @param array  $result Its result.
	 * @param bool   $open   Show everything, or only the title until clicked.
	 */
	private static function render_advice( $id, array $result, $open ) {
		$text    = TKAdvisor_Advice::text( $id, $result );
		$options = TKAdvisor_Options::get( TKAdvisor_Advice::FACTS[ $id ][3] );
		$account = $options && ! wp_list_filter( $options, array( 'account' => false ) );

		echo '<details class="tkadvisor-card tkadvisor-advice" id="tkadvisor-' . esc_attr( $id ) . '"' . ( $open ? ' open' : '' ) . '>';
		echo '<summary><span class="tkadvisor-title">' . esc_html( $text['title'] ) . '</span>';
		echo '<span class="tkadvisor-tags"><span class="tkadvisor-tag">' . esc_html( TKAdvisor_Advice::effort( $id ) ) . '</span>';
		echo '<span class="tkadvisor-tag tkadvisor-free">' . esc_html( $account ? __( 'Free, needs an account', 'takumi-advisor' ) : __( 'Free', 'takumi-advisor' ) ) . '</span></span></summary>';

		echo '<dl>';
		echo '<dt>' . esc_html__( 'On your site', 'takumi-advisor' ) . '</dt><dd>' . esc_html( $text['seen'] ) . '</dd>';
		echo '<dt>' . esc_html__( 'What you gain', 'takumi-advisor' ) . '</dt><dd>' . esc_html( $text['gain'] ) . '</dd>';
		if ( $text['steps'] ) {
			echo '<dt>' . esc_html( $text['button'] ? __( 'Good to know', 'takumi-advisor' ) : __( 'How', 'takumi-advisor' ) ) . '</dt><dd>';
			if ( 1 === count( $text['steps'] ) ) {
				echo esc_html( $text['steps'][0] );
			} else {
				echo '<ol>';
				foreach ( $text['steps'] as $step ) {
					echo '<li>' . esc_html( $step ) . '</li>';
				}
				echo '</ol>';
			}
			echo '</dd>';
		}
		self::render_posts( $id, $result );
		self::render_options( $options );
		echo '</dl>';

		echo '<div class="tkadvisor-actions">';
		if ( $text['button'] ) {
			self::item_form( 'fix', $id, $text['button'], 'primary' );
		}
		if ( $text['link'] ) {
			echo '<a class="button' . ( $text['button'] ? '' : ' button-primary' ) . '" href="' . esc_url( $text['link'][0] ) . '">' . esc_html( $text['link'][1] ) . '</a>';
		}
		self::item_form( 'aside', $id, __( 'Set aside', 'takumi-advisor' ), 'link' );
		echo '</div></details>';
	}

	/**
	 * Links to the pictures or posts an advice is about.
	 */
	private static function render_posts( $id, array $result ) {
		if ( empty( $result['ids'] ) || ! in_array( $id, array( 'image_text', 'heavy_images', 'sample_content' ), true ) ) {
			return;
		}
		$links = array();
		foreach ( $result['ids'] as $post_id ) {
			$link = get_edit_post_link( $post_id );
			if ( $link ) {
				$title   = get_the_title( $post_id );
				$links[] = '<a href="' . esc_url( $link ) . '">' . esc_html( '' !== $title ? $title : '#' . $post_id ) . '</a>';
			}
		}
		if ( $links ) {
			$label = 'heavy_images' === $id ? __( 'The heaviest ones', 'takumi-advisor' ) : ( 'image_text' === $id ? __( 'The newest ones', 'takumi-advisor' ) : __( 'Look at them', 'takumi-advisor' ) );
			echo '<dt>' . esc_html( $label ) . '</dt><dd>' . wp_kses_post( implode( ' &middot; ', $links ) ) . '</dd>';
		}
	}

	private static function render_options( array $options ) {
		if ( ! $options ) {
			return;
		}
		$can_install = current_user_can( 'install_plugins' );

		echo '<dt>' . esc_html( _n( 'Free plugin', 'Free plugins to choose from', count( $options ), 'takumi-advisor' ) ) . '</dt><dd><ul class="tkadvisor-options">';
		foreach ( $options as $option ) {
			echo '<li>';
			if ( $can_install ) {
				$url = self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . $option['slug'] . '&TB_iframe=true&width=600&height=550' );
				echo '<a class="thickbox open-plugin-details-modal" href="' . esc_url( $url ) . '">' . esc_html( $option['name'] ) . '</a>';
			} else {
				echo '<strong>' . esc_html( $option['name'] ) . '</strong>';
			}
			echo ' &ndash; ' . esc_html( $option['note'] );
			if ( TKAdvisor_Options::switched_off( $option['slug'] ) ) {
				echo ' <strong>' . esc_html__( 'Already on your site, but switched off: activate it under Plugins.', 'takumi-advisor' ) . '</strong>';
			}
			if ( $option['account'] ) {
				echo ' ' . esc_html__( 'Needs a free account.', 'takumi-advisor' );
			}
			if ( $option['own'] ) {
				echo ' <em>' . esc_html__( 'Made by the author of Takumi Advisor.', 'takumi-advisor' ) . '</em>';
			}
			echo '</li>';
		}
		echo '</ul><p class="description">' . esc_html__( 'Some of these also sell a paid version. You do not need it for this.', 'takumi-advisor' ) . '</p></dd>';
	}

	private static function render_done( array $done ) {
		if ( ! $done ) {
			return;
		}
		uasort(
			$done,
			function ( $a, $b ) {
				return $b['time'] <=> $a['time'];
			}
		);

		echo '<h2>' . esc_html__( 'What you have achieved', 'takumi-advisor' ) . '</h2>';
		echo '<div class="tkadvisor-card"><ul class="tkadvisor-done">';
		foreach ( $done as $id => $entry ) {
			$before = TKAdvisor_Advice::text( $id, $entry['before'] );
			$after  = TKAdvisor_Advice::text( $id, $entry['after'] );
			echo '<li><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><div>';
			echo '<strong>' . esc_html( $after['fine'] ) . '</strong> ';
			echo '<span class="description">' . esc_html( wp_date( get_option( 'date_format' ), $entry['time'] ) ) . '</span>';
			if ( $before['measure'] ) {
				echo '<br>' . esc_html(
					sprintf(
						/* translators: 1: finding before, 2: finding now. Example: "Before: 12 heavy pictures. Now: 0 heavy pictures." */
						__( 'Before: %1$s. Now: %2$s.', 'takumi-advisor' ),
						$before['measure'],
						$after['measure']
					)
				);
			}
			if ( isset( $entry['undo'] ) ) {
				echo ' ';
				self::item_form( 'undo', $id, __( 'Undo', 'takumi-advisor' ), 'link' );
			}
			echo '</div></li>';
		}
		echo '</ul></div>';
	}

	/**
	 * First check against the last one. Pointless until there are two.
	 */
	private static function render_numbers( array $first, array $now ) {
		if ( ! $first || $first['time'] === $now['time'] ) {
			return;
		}
		$rows = array(
			'advice'  => __( 'Things worth doing', 'takumi-advisor' ),
			'ms'      => __( 'Seconds until your home page answers', 'takumi-advisor' ),
			'updates' => __( 'Updates waiting', 'takumi-advisor' ),
			'images'  => __( 'Pictures without a description', 'takumi-advisor' ),
			'heavy'   => __( 'Pictures larger than 1 MB', 'takumi-advisor' ),
		);

		echo '<h2>' . esc_html__( 'Then and now', 'takumi-advisor' ) . '</h2>';
		echo '<table class="widefat striped tkadvisor-numbers"><thead><tr><td></td>';
		echo '<th scope="col">' . esc_html__( 'First look', 'takumi-advisor' ) . '<br><small>' . esc_html( wp_date( get_option( 'date_format' ), $first['time'] ) ) . '</small></th>';
		echo '<th scope="col">' . esc_html__( 'Last look', 'takumi-advisor' ) . '<br><small>' . esc_html( wp_date( get_option( 'date_format' ), $now['time'] ) ) . '</small></th>';
		echo '</tr></thead><tbody>';
		foreach ( $rows as $key => $label ) {
			if ( ! isset( $first[ $key ], $now[ $key ] ) ) {
				continue;
			}
			echo '<tr><th scope="row">' . esc_html( $label ) . '</th>';
			foreach ( array( $first[ $key ], $now[ $key ] ) as $value ) {
				echo '<td>' . esc_html( 'ms' === $key ? number_format_i18n( $value / 1000, 2 ) : number_format_i18n( $value ) ) . '</td>';
			}
			echo '</tr>';
		}
		echo '</tbody></table>';
	}

	private static function render_aside( array $aside, array $results ) {
		if ( ! $aside ) {
			return;
		}
		echo '<details class="tkadvisor-card"><summary><span class="tkadvisor-title">' . esc_html(
			/* translators: %s: number of suggestions */
			sprintf( _n( '%s suggestion set aside', '%s suggestions set aside', count( $aside ), 'takumi-advisor' ), number_format_i18n( count( $aside ) ) )
		) . '</span></summary><ul class="tkadvisor-list">';
		foreach ( $aside as $id ) {
			$text = TKAdvisor_Advice::text( $id, $results[ $id ] );
			echo '<li>' . esc_html( $text['title'] ) . ' ';
			self::item_form( 'back', $id, __( 'Bring back', 'takumi-advisor' ), 'link' );
			echo '</li>';
		}
		echo '</ul></details>';
	}

	private static function render_fine( array $results ) {
		$fine = wp_list_filter( $results, array( 'state' => 'ok' ) );
		if ( ! $fine ) {
			return;
		}
		echo '<details class="tkadvisor-card"><summary><span class="tkadvisor-title">' . esc_html(
			/* translators: %s: number of things */
			sprintf( _n( '%s thing is already fine', '%s things are already fine', count( $fine ), 'takumi-advisor' ), number_format_i18n( count( $fine ) ) )
		) . '</span></summary><ul class="tkadvisor-list">';
		foreach ( $fine as $id => $result ) {
			$text = TKAdvisor_Advice::text( $id, $result );
			echo '<li>' . esc_html( $text['fine'] ) . '</li>';
		}
		echo '</ul></details>';
	}

	private static function render_notice() {
		$notices = array(
			'checked' => array( 'success', __( 'I have looked at your site.', 'takumi-advisor' ) ),
			'fix'     => array( 'success', __( 'Done. You can undo it under "What you have achieved".', 'takumi-advisor' ) ),
			'undo'    => array( 'success', __( 'Undone. Everything is as it was before.', 'takumi-advisor' ) ),
			'aside'   => array( 'success', __( 'Set aside. You find it further down if you change your mind.', 'takumi-advisor' ) ),
			'back'    => array( 'success', __( 'The suggestion is back on the list.', 'takumi-advisor' ) ),
			'failed'  => array( 'error', __( 'That did not work.', 'takumi-advisor' ) ),
		);

		$key = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		if ( ! isset( $notices[ $key ] ) ) {
			return;
		}

		list( $kind, $text ) = $notices[ $key ];
		echo '<div class="notice notice-' . esc_attr( $kind ) . ' is-dismissible"><p>' . esc_html( $text );
		if ( 'error' === $kind ) {
			$error = get_transient( self::ERROR . get_current_user_id() );
			if ( is_string( $error ) && '' !== $error ) {
				delete_transient( self::ERROR . get_current_user_id() );
				echo ' ' . esc_html( $error );
			}
			echo ' <a href="' . esc_url( self::issue_url( 'bug' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Report a problem', 'takumi-advisor' ) . '</a>';
		}
		echo '</p></div>';
	}

	private static function check_form( $label, $type ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tkadvisor-check" data-busy="' . esc_attr__( 'Looking at your site…', 'takumi-advisor' ) . '">';
		wp_nonce_field( 'tkadvisor_check' );
		echo '<input type="hidden" name="action" value="tkadvisor_check">';
		submit_button( $label, $type, 'submit', false, array( 'id' => 'tkadvisor-check' ) );
		echo '</form>';
	}

	private static function item_form( $action, $id, $label, $type ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tkadvisor-inline">';
		// No id attribute: the same field appears once per button.
		echo '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( 'tkadvisor_' . $action . '_' . $id ) ) . '">';
		echo '<input type="hidden" name="action" value="tkadvisor_' . esc_attr( $action ) . '">';
		echo '<input type="hidden" name="id" value="' . esc_attr( $id ) . '">';
		echo '<button type="submit" class="' . esc_attr( 'link' === $type ? 'button-link' : 'button button-' . $type ) . '">' . esc_html( $label ) . '</button>';
		echo '</form>';
	}

	// ------------------------------------------------------------------
	// Feedback.
	// ------------------------------------------------------------------

	/**
	 * A new GitHub issue with what is needed to reproduce a problem filled
	 * in. Nothing that identifies the site is included, and neither is
	 * anything found on it.
	 *
	 * @param string $kind bug or enhancement.
	 * @return string
	 */
	private static function issue_url( $kind ) {
		$questions = 'bug' === $kind
			? array( __( 'What happened?', 'takumi-advisor' ), __( 'What did you expect?', 'takumi-advisor' ) )
			: array( __( 'What would you like Takumi Advisor to do?', 'takumi-advisor' ), __( 'Why would it help?', 'takumi-advisor' ) );
		$toronto   = new DateTimeImmutable( 'now', new DateTimeZone( 'America/Toronto' ) );

		$body = implode(
			"\n",
			array(
				'## ' . $questions[0],
				'',
				'',
				'## ' . $questions[1],
				'',
				'',
				'## ' . __( 'Environment', 'takumi-advisor' ),
				'- Takumi Advisor: ' . TKADVISOR_VERSION,
				'- WordPress: ' . wp_get_wp_version(),
				'- PHP: ' . PHP_VERSION,
				'- ' . __( 'Language', 'takumi-advisor' ) . ': ' . get_user_locale(),
				'- ' . __( 'Time', 'takumi-advisor' ) . ': ' . $toronto->format( 'Y-m-d H:i T' ) . ' (America/Toronto)',
			)
		);
		return self::REPO . '/issues/new?labels=' . $kind . '&body=' . rawurlencode( $body );
	}

	private static function render_feedback() {
		$links = array(
			array( self::issue_url( 'bug' ), 'warning', __( 'Report a problem', 'takumi-advisor' ) ),
			array( self::issue_url( 'enhancement' ), 'lightbulb', __( 'Send a request', 'takumi-advisor' ) ),
			array( self::REPO, 'editor-code', 'GitHub' ),
		);
		echo '<p class="tkadvisor-feedback">';
		foreach ( $links as $link ) {
			echo '<a href="' . esc_url( $link[0] ) . '" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-' . esc_attr( $link[1] ) . '" aria-hidden="true"></span> ' . esc_html( $link[2] ) . '</a>';
		}
		echo '</p>';
	}
}
