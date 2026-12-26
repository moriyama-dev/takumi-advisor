<?php
/**
 * The last check, what the owner set aside, and what has been done.
 *
 * Two options, neither loaded on ordinary page views:
 *   tkadvisor_report  time, results, ms (response time of the home page or
 *                     0), page (whether the home page could be read)
 *   tkadvisor_state   aside (check ids), done (id => how, time, before,
 *                     after, undo), first (the numbers of the first check)
 *
 * @package TakumiAdvisor
 */

defined( 'ABSPATH' ) || exit;

class TKAdvisor_Report {

	const REPORT = 'tkadvisor_report';
	const STATE  = 'tkadvisor_state';

	/**
	 * @return array|null Null before the first check.
	 */
	public static function get() {
		$report = get_option( self::REPORT );
		if ( ! is_array( $report ) || empty( $report['results'] ) ) {
			return null;
		}
		// Leave out checks that a later version no longer has.
		$report['results'] = array_intersect_key( $report['results'], array_flip( TKAdvisor_Checks::ids() ) );
		return $report;
	}

	/**
	 * @return array
	 */
	public static function state() {
		$state = get_option( self::STATE );
		$state = array_merge(
			array(
				'aside' => array(),
				'done'  => array(),
				'first' => array(),
			),
			is_array( $state ) ? $state : array()
		);

		$known          = TKAdvisor_Checks::ids();
		$state['aside'] = array_values( array_intersect( $state['aside'], $known ) );
		$state['done']  = array_intersect_key( $state['done'], array_flip( $known ) );
		return $state;
	}

	private static function save_state( array $state ) {
		update_option( self::STATE, $state, false );
	}

	/**
	 * Look at the whole site and compare with the last time.
	 *
	 * Something that was advice and is fine now goes on the list of things
	 * done, even when it was done by hand. Something on that list that needs
	 * doing again comes off it.
	 */
	public static function check() {
		$old     = self::get();
		$state   = self::state();
		$page    = TKAdvisor_Page::read();
		$results = array();

		foreach ( TKAdvisor_Checks::ids() as $id ) {
			$results[ $id ] = TKAdvisor_Checks::run( $id, $page );
			$now            = $results[ $id ]['state'];

			if ( 'advice' === $now ) {
				unset( $state['done'][ $id ] );
			} elseif ( 'ok' === $now && ! isset( $state['done'][ $id ] ) && isset( $old['results'][ $id ] ) && 'advice' === $old['results'][ $id ]['state'] ) {
				$state['done'][ $id ] = array(
					'how'    => 'hand',
					'time'   => time(),
					'before' => $old['results'][ $id ],
					'after'  => $results[ $id ],
				);
			}
		}

		$report = array(
			'time'    => time(),
			'page'    => $page->ok,
			'ms'      => $page->ms,
			'results' => $results,
		);
		if ( ! $state['first'] ) {
			$state['first'] = self::numbers( $report );
		}

		update_option( self::REPORT, $report, false );
		self::save_state( $state );
	}

	/**
	 * Plugins that open advice points to and that are here, switched off. The
	 * advice to delete unused plugins must not contradict that advice.
	 *
	 * @return string[] Names.
	 */
	public static function wanted_but_off() {
		$report = self::get();
		$names  = array();
		foreach ( $report ? array_keys( wp_list_filter( $report['results'], array( 'state' => 'advice' ) ) ) : array() as $id ) {
			if ( in_array( $id, self::state()['aside'], true ) ) {
				continue;
			}
			foreach ( TKAdvisor_Options::get( TKAdvisor_Advice::FACTS[ $id ][3] ) as $option ) {
				if ( TKAdvisor_Options::switched_off( $option['slug'] ) ) {
					$names[] = $option['name'];
				}
			}
		}
		return $names;
	}

	/**
	 * The few numbers worth following over time.
	 *
	 * @param array $report Report.
	 * @return array
	 */
	public static function numbers( array $report ) {
		$results = $report['results'];
		return array(
			'time'    => $report['time'],
			'advice'  => count( wp_list_filter( $results, array( 'state' => 'advice' ) ) ),
			'ms'      => $report['page'] ? $report['ms'] : null,
			'updates' => isset( $results['updates']['n'] ) ? $results['updates']['n'] : null,
			'images'  => isset( $results['image_text']['n'] ) ? $results['image_text']['n'] : null,
			'heavy'   => isset( $results['heavy_images']['n'] ) ? $results['heavy_images']['n'] : null,
		);
	}

	/**
	 * Press the button of one piece of advice, then look again.
	 *
	 * @param string $id Check.
	 * @return true|WP_Error
	 */
	public static function fix( $id ) {
		// The report may be old. Only change what still needs changing.
		$before = TKAdvisor_Checks::run( $id );
		if ( 'advice' !== $before['state'] ) {
			self::store_result( $id, $before );
			return true;
		}

		$undo = TKAdvisor_Fixes::apply( $id );
		if ( is_wp_error( $undo ) ) {
			return $undo;
		}

		$after = TKAdvisor_Checks::run( $id );
		self::store_result( $id, $after );

		$state                = self::state();
		$state['done'][ $id ] = array(
			'how'    => 'button',
			'time'   => time(),
			'before' => $before,
			'after'  => $after,
			'undo'   => $undo,
		);
		self::save_state( $state );
		return true;
	}

	/**
	 * @param string $id Check.
	 * @return true|WP_Error
	 */
	public static function undo( $id ) {
		$state = self::state();
		if ( ! isset( $state['done'][ $id ]['undo'] ) ) {
			return new WP_Error( 'nothing', __( 'There is nothing to undo.', 'takumi-advisor' ) );
		}

		$result = TKAdvisor_Fixes::undo( $id, $state['done'][ $id ]['undo'] );
		// Either way the button has done all it can.
		unset( $state['done'][ $id ] );
		self::save_state( $state );
		self::store_result( $id, TKAdvisor_Checks::run( $id ) );
		return $result;
	}

	private static function store_result( $id, array $result ) {
		$report = self::get();
		if ( $report ) {
			$report['results'][ $id ] = $result;
			update_option( self::REPORT, $report, false );
		}
	}

	/**
	 * @param string $id    Check.
	 * @param bool   $aside Set aside, or bring back.
	 */
	public static function set_aside( $id, $aside ) {
		$state          = self::state();
		$state['aside'] = array_diff( $state['aside'], array( $id ) );
		if ( $aside && in_array( $id, TKAdvisor_Checks::ids(), true ) ) {
			$state['aside'][] = $id;
		}
		$state['aside'] = array_values( $state['aside'] );
		self::save_state( $state );
	}
}
