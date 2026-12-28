<?php
/** Runs once, when the plugin is activated. */

defined( 'ABSPATH' ) || exit;

function awards_desk_install() {
	global $wpdb;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	$charset     = $wpdb->get_charset_collate();
	$nominations = awards_desk_table( 'nominations' );
	$scores      = awards_desk_table( 'scores' );

	// dbDelta() creates a table, or updates it if the columns have changed.
	// It is fussy: one column per line, and two spaces after PRIMARY KEY.
	dbDelta( "CREATE TABLE $nominations (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		category_id bigint(20) unsigned NOT NULL,
		nominee varchar(150) NOT NULL,
		company varchar(150) NOT NULL DEFAULT '',
		nominator_name varchar(150) NOT NULL,
		nominator_email varchar(190) NOT NULL,
		statement text NOT NULL,
		status varchar(20) NOT NULL DEFAULT 'pending',
		created_at datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY category_status (category_id, status)
	) $charset;" );

	// The UNIQUE key means one judge can hold only one score per nomination.
	dbDelta( "CREATE TABLE $scores (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		nomination_id bigint(20) unsigned NOT NULL,
		judge_id bigint(20) unsigned NOT NULL,
		score tinyint(3) unsigned NOT NULL,
		comment text NOT NULL,
		updated_at datetime NOT NULL,
		PRIMARY KEY  (id),
		UNIQUE KEY one_score_per_judge (nomination_id, judge_id)
	) $charset;" );

	// Judges can log in and score. They get no other admin powers.
	add_role( 'awards_judge', 'Awards Judge', array( 'read' => true, 'judge_awards' => true ) );
	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->add_cap( 'judge_awards' );
	}

	awards_desk_register_categories();
	flush_rewrite_rules();
}
