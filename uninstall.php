<?php
/**
 * Remove everything Takumi Advisor stored.
 *
 * Changes made with its buttons are ordinary WordPress settings and stay as
 * they are: removing the adviser must not change the site.
 *
 * @package TakumiAdvisor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'tkadvisor_report' );
delete_option( 'tkadvisor_state' );
