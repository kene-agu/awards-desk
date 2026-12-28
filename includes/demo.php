<?php
/** "Load demo content": makes pages, categories and invented nominations. */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_post_awards_desk_demo', function () {
	check_admin_referer( 'awards_desk_demo' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	if ( ! get_option( 'awards_desk_demo' ) ) {
		update_option( 'awards_desk_demo', 1, false );
		awards_desk_load_demo();
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=award_category&page=awards-desk' ) );
	exit;
} );

function awards_desk_load_demo() {
	$closes = wp_date( 'Y-m-d', time() + 60 * DAY_IN_SECONDS );
	$people = array(
		'Best Refurbishment'  => array(
			'For a tired building brought back into good use.',
			array( 'Tamsin Okafor', 'Okafor Homes (sample)', 'Turned a derelict bakery into six warm, low-energy flats and kept the original shopfront.' ),
			array( 'Rhys Pemberton', 'Slate & Lime (sample)', 'Restored a terrace of four empty houses using local trades and reclaimed materials.' ),
		),
		'Newcomer of the Year' => array(
			'For someone in their first two years of property investing.',
			array( 'Adaeze Whitlock', 'Whitlock Lets (sample)', 'Bought and let a first home, then ran free evening sessions to help other beginners.' ),
		),
		'Tenant Champion'      => array(
			'For landlords who make renting better.',
			array( 'Marcus Ilesanmi', 'Harbour Row (sample)', 'Answers every repair request within a day and publishes the results for tenants.' ),
		),
	);
	foreach ( $people as $title => $entries ) {
		$category = wp_insert_post( array(
			'post_type'    => 'award_category',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_excerpt' => array_shift( $entries ),
			'meta_input'   => array( '_awards_desk_closes' => $closes ),
		) );
		foreach ( $entries as $entry ) {
			awards_desk_add_nomination( array(
				'category_id'     => $category,
				'nominee'         => $entry[0],
				'company'         => $entry[1],
				'statement'       => $entry[2],
				'nominator_name'  => 'Sample Nominator',
				'nominator_email' => 'sample@example.com',
				'status'          => 'approved',
			) );
		}
	}

	$note  = '<!-- wp:paragraph --><p><em>This is a demo site. The awards and people are invented.</em></p><!-- /wp:paragraph -->';
	$pages = array(
		'Award categories' => '[awards_categories]',
		'Nominate'         => '[awards_nominate]',
		'Judging'          => '[awards_judging]',
	);
	foreach ( $pages as $title => $shortcode ) {
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => $note . "\n<!-- wp:shortcode -->$shortcode<!-- /wp:shortcode -->",
		) );
	}
}
