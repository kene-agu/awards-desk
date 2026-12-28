<?php
/** Award categories are a custom post type, so staff edit them like normal posts. */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'awards_desk_register_categories' );
function awards_desk_register_categories() {
	register_post_type( 'award_category', array(
		'labels'       => array(
			'name'          => 'Award categories',
			'singular_name' => 'Award category',
			'add_new_item'  => 'Add award category',
			'edit_item'     => 'Edit award category',
			'menu_name'     => 'Awards',
			'all_items'     => 'Categories',
		),
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-awards',
		'supports'     => array( 'title', 'editor', 'excerpt' ),
		'rewrite'      => array( 'slug' => 'award' ),
	) );
}

add_action( 'add_meta_boxes_award_category', function () {
	add_meta_box( 'awards_desk_closes', 'Nominations close', 'awards_desk_closes_box', null, 'side' );
} );
function awards_desk_closes_box( $post ) {
	wp_nonce_field( 'awards_desk_closes', 'awards_desk_closes_nonce' );
	printf(
		'<label for="awards_desk_closes_on">Last day to nominate</label><br><input type="date" id="awards_desk_closes_on" name="awards_desk_closes_on" value="%s"><p class="description">Leave empty to keep it open.</p>',
		esc_attr( get_post_meta( $post->ID, '_awards_desk_closes', true ) )
	);
}

add_action( 'save_post_award_category', function ( $post_id ) {
	$nonce = isset( $_POST['awards_desk_closes_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['awards_desk_closes_nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'awards_desk_closes' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$date = isset( $_POST['awards_desk_closes_on'] ) ? sanitize_text_field( wp_unslash( $_POST['awards_desk_closes_on'] ) ) : '';
	if ( '' === $date || preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		update_post_meta( $post_id, '_awards_desk_closes', $date );
	}
} );

function awards_desk_is_open( $category_id ) {
	if ( 'award_category' !== get_post_type( $category_id ) || 'publish' !== get_post_status( $category_id ) ) {
		return false;
	}
	$closes = get_post_meta( $category_id, '_awards_desk_closes', true );
	return ! $closes || $closes >= current_time( 'Y-m-d' );
}

function awards_desk_categories() {
	return get_posts( array(
		'post_type'   => 'award_category',
		'numberposts' => -1,
		'orderby'     => 'title',
		'order'       => 'ASC',
	) );
}

/** [awards_categories] lists every category with its closing date. */
add_shortcode( 'awards_categories', function () {
	wp_enqueue_style( 'awards-desk' );
	$html = '';
	foreach ( awards_desk_categories() as $category ) {
		$closes = get_post_meta( $category->ID, '_awards_desk_closes', true );
		if ( ! awards_desk_is_open( $category->ID ) ) {
			$when = 'Nominations closed';
		} else {
			$when = $closes ? 'Open until ' . wp_date( 'j F Y', strtotime( $closes . ' 12:00' ) ) : 'Open now';
		}
		$html .= sprintf(
			'<li><h3>%s</h3><p>%s</p><p class="ad-when">%s</p></li>',
			esc_html( get_the_title( $category ) ),
			esc_html( get_the_excerpt( $category ) ),
			esc_html( $when )
		);
	}
	return $html ? '<ul class="ad-categories">' . $html . '</ul>' : '<p>No award categories yet.</p>';
} );
