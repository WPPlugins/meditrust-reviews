<?php
/**
 * Remove Meditrust options when the plugin is deleted.
 *
 * @package Meditrust
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'meditrust_private_key', 'meditrust_user_id', 'meditrust_order_status', 'meditrust_last_check' ) as $meditrust_option ) {
	delete_option( $meditrust_option );
}
