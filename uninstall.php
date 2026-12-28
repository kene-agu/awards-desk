<?php
/** Runs only when the plugin is DELETED, not when it is switched off. */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}awards_desk_scores" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}awards_desk_nominations" );
delete_option( 'awards_desk_demo' );
remove_role( 'awards_judge' );
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'judge_awards' );
}
