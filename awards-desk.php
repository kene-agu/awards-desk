<?php
/**
 * Plugin Name:       Awards Desk
 * Description:       Run an awards programme: public nominations, private judging and a ranked results table.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Kenechukwu Agu
 * License:           GPL-2.0-or-later
 * Text Domain:       awards-desk
 */

defined( 'ABSPATH' ) || exit; // Stop anyone opening this file directly in a browser.

define( 'AWARDS_DESK_VERSION', '1.0.0' );
define( 'AWARDS_DESK_FILE', __FILE__ );
define( 'AWARDS_DESK_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/install.php';    // Tables and the Judge role.
require_once __DIR__ . '/includes/database.php';   // Every SQL query lives here.
require_once __DIR__ . '/includes/categories.php'; // The "Award category" post type.
require_once __DIR__ . '/includes/nominate.php';   // Public nomination form.
require_once __DIR__ . '/includes/judging.php';    // Judges' scoring page.
require_once __DIR__ . '/includes/admin.php';      // wp-admin screen and CSV export.
require_once __DIR__ . '/includes/demo.php';       // One-click demo content.

register_activation_hook( __FILE__, 'awards_desk_install' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'wp_enqueue_scripts', function () {
	// Only registered here. Each shortcode loads it when it is actually used.
	wp_register_style( 'awards-desk', AWARDS_DESK_URL . 'assets/awards-desk.css', array(), AWARDS_DESK_VERSION );
} );
