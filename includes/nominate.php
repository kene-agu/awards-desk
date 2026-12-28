<?php
/** [awards_nominate]: the public form, and the code that receives it. */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'awards_nominate', function () {
	wp_enqueue_style( 'awards-desk' );

	$open = array_filter( awards_desk_categories(), function ( $category ) {
		return awards_desk_is_open( $category->ID );
	} );
	if ( ! $open ) {
		return '<p class="ad-notice">Nominations are closed.</p>';
	}

	$messages = array(
		'sent'    => 'Thank you. Your nomination has been received.',
		'missing' => 'Please fill in every required field with a valid email address.',
		'closed'  => 'Sorry, that category is closed.',
		'slow'    => 'You have sent several nominations. Please try again in an hour.',
		'error'   => 'Something went wrong. Please try again.',
	);
	$key = isset( $_GET['nomination'] ) ? sanitize_key( $_GET['nomination'] ) : '';

	ob_start(); // Collect the HTML below so the shortcode can return it.
	if ( isset( $messages[ $key ] ) ) {
		printf( '<p class="ad-notice %s" role="status">%s</p>', 'sent' === $key ? 'is-good' : 'is-bad', esc_html( $messages[ $key ] ) );
	}
	?>
	<form class="ad-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="awards_desk_nominate">
		<?php wp_nonce_field( 'awards_desk_nominate' ); ?>

		<label for="ad-category">Category</label>
		<select id="ad-category" name="category_id" required>
			<option value="">Choose a category</option>
			<?php foreach ( $open as $category ) : ?>
				<option value="<?php echo (int) $category->ID; ?>"><?php echo esc_html( get_the_title( $category ) ); ?></option>
			<?php endforeach; ?>
		</select>

		<div class="ad-pair">
			<div><label for="ad-nominee">Who are you nominating?</label><input id="ad-nominee" name="nominee" maxlength="150" required></div>
			<div><label for="ad-company">Their company (optional)</label><input id="ad-company" name="company" maxlength="150"></div>
		</div>

		<label for="ad-statement">Why should they win?</label>
		<textarea id="ad-statement" name="statement" rows="6" maxlength="3000" required></textarea>

		<div class="ad-pair">
			<div><label for="ad-name">Your name</label><input id="ad-name" name="nominator_name" maxlength="150" autocomplete="name" required></div>
			<div><label for="ad-email">Your email</label><input id="ad-email" type="email" name="nominator_email" maxlength="190" autocomplete="email" required></div>
		</div>

		<?php // Honeypot: people never see this box, but spam bots fill it in. ?>
		<p class="ad-trap" aria-hidden="true"><label>Leave this empty <input name="website" tabindex="-1" autocomplete="off"></label></p>

		<button type="submit">Send nomination</button>
	</form>
	<?php
	return ob_get_clean();
} );

// "nopriv" is for visitors who are not logged in. The other is for users who are.
add_action( 'admin_post_nopriv_awards_desk_nominate', 'awards_desk_receive_nomination' );
add_action( 'admin_post_awards_desk_nominate', 'awards_desk_receive_nomination' );

function awards_desk_receive_nomination() {
	check_admin_referer( 'awards_desk_nominate' ); // Blocks forged requests from other sites.

	if ( ! empty( $_POST['website'] ) ) {
		awards_desk_back( 'sent' ); // A bot. Pretend it worked and save nothing.
	}

	$post = wp_unslash( $_POST );
	$data = array(
		'category_id'     => absint( $post['category_id'] ?? 0 ),
		'nominee'         => mb_substr( sanitize_text_field( $post['nominee'] ?? '' ), 0, 150 ),
		'company'         => mb_substr( sanitize_text_field( $post['company'] ?? '' ), 0, 150 ),
		'nominator_name'  => mb_substr( sanitize_text_field( $post['nominator_name'] ?? '' ), 0, 150 ),
		'nominator_email' => sanitize_email( $post['nominator_email'] ?? '' ),
		'statement'       => mb_substr( sanitize_textarea_field( $post['statement'] ?? '' ), 0, 3000 ),
	);

	if ( ! $data['nominee'] || ! $data['nominator_name'] || ! $data['statement'] || ! is_email( $data['nominator_email'] ) || strlen( $data['nominator_email'] ) > 190 ) {
		awards_desk_back( 'missing' );
	}
	if ( ! awards_desk_is_open( $data['category_id'] ) ) {
		awards_desk_back( 'closed' );
	}

	// Allow five nominations an hour from one address. The IP is hashed, not stored.
	$limit_key = 'awards_desk_' . md5( wp_salt() . ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$count     = (int) get_transient( $limit_key );
	if ( $count >= 5 ) {
		awards_desk_back( 'slow' );
	}
	set_transient( $limit_key, $count + 1, HOUR_IN_SECONDS );

	if ( ! awards_desk_add_nomination( $data ) ) {
		awards_desk_back( 'error' );
	}
	wp_mail(
		get_option( 'admin_email' ),
		'New award nomination: ' . $data['nominee'],
		"Category: " . get_the_title( $data['category_id'] ) . "\nReview it: " . admin_url( 'edit.php?post_type=award_category&page=awards-desk' )
	);
	awards_desk_back( 'sent' );
}

/** Redirecting after a form is sent means a page refresh cannot send it twice. */
function awards_desk_back( $result, $arg = 'nomination' ) {
	$url = remove_query_arg( array( 'nomination', 'judging' ), wp_get_referer() ?: home_url( '/' ) );
	wp_safe_redirect( add_query_arg( $arg, $result, $url ) );
	exit;
}
