<?php
/** [awards_judging]: only people with the "judge_awards" permission can see it. */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'awards_judging', function () {
	wp_enqueue_style( 'awards-desk' );

	if ( ! is_user_logged_in() ) {
		return '<p class="ad-notice">Judges, please <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">log in</a>.</p>';
	}
	if ( ! current_user_can( 'judge_awards' ) ) {
		return '<p class="ad-notice is-bad">This page is for judges only.</p>';
	}

	$entries = awards_desk_for_judge( get_current_user_id() );
	if ( ! $entries ) {
		return '<p class="ad-notice">There are no approved nominations to score yet.</p>';
	}

	$done = count( array_filter( $entries, function ( $entry ) {
		return null !== $entry->score;
	} ) );
	$key = isset( $_GET['judging'] ) ? sanitize_key( $_GET['judging'] ) : '';

	ob_start();
	if ( 'saved' === $key ) {
		echo '<p class="ad-notice is-good" role="status">Score saved.</p>';
	} elseif ( 'invalid' === $key ) {
		echo '<p class="ad-notice is-bad" role="status">Please choose a score from 1 to 10.</p>';
	}
	printf( '<p class="ad-progress">You have scored <strong>%d of %d</strong> nominations.</p>', (int) $done, count( $entries ) );

	$category = 0;
	foreach ( $entries as $entry ) :
		$id = (int) $entry->id;
		if ( $category !== (int) $entry->category_id ) {
			$category = (int) $entry->category_id;
			echo '<h2>' . esc_html( get_the_title( $category ) ) . '</h2>';
		}
		?>
		<article class="ad-entry" id="entry-<?php echo $id; ?>">
			<h3><?php echo esc_html( $entry->nominee ); ?></h3>
			<?php if ( $entry->company ) : ?><p class="ad-when"><?php echo esc_html( $entry->company ); ?></p><?php endif; ?>
			<div><?php echo wpautop( esc_html( $entry->statement ) ); ?></div>
			<form class="ad-score" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="awards_desk_score">
				<input type="hidden" name="nomination_id" value="<?php echo $id; ?>">
				<?php wp_nonce_field( 'awards_desk_score_' . $id, '_wpnonce', true ); ?>
				<div>
					<label for="score-<?php echo $id; ?>">Score</label>
					<select id="score-<?php echo $id; ?>" name="score" required>
						<option value="">1 to 10</option>
						<?php for ( $i = 1; $i <= 10; $i++ ) : ?>
							<option value="<?php echo $i; ?>" <?php selected( $entry->score, $i ); ?>><?php echo $i; ?></option>
						<?php endfor; ?>
					</select>
				</div>
				<div class="ad-grow">
					<label for="comment-<?php echo $id; ?>">Private note (optional)</label>
					<input id="comment-<?php echo $id; ?>" name="comment" maxlength="500" value="<?php echo esc_attr( $entry->comment ); ?>">
				</div>
				<button type="submit"><?php echo null === $entry->score ? 'Save score' : 'Update score'; ?></button>
			</form>
		</article>
		<?php
	endforeach;
	return ob_get_clean();
} );

add_action( 'admin_post_awards_desk_score', function () {
	$id = absint( $_POST['nomination_id'] ?? 0 );
	check_admin_referer( 'awards_desk_score_' . $id );
	if ( ! current_user_can( 'judge_awards' ) ) {
		wp_die( 'You are not a judge.', 403 );
	}

	$score      = absint( $_POST['score'] ?? 0 );
	$comment    = mb_substr( sanitize_text_field( wp_unslash( $_POST['comment'] ?? '' ) ), 0, 500 );
	$nomination = awards_desk_get_nomination( $id );

	if ( $score < 1 || $score > 10 || ! $nomination || 'approved' !== $nomination->status ) {
		awards_desk_back( 'invalid', 'judging' );
	}
	$saved = awards_desk_save_score( $id, get_current_user_id(), $score, $comment );
	awards_desk_back( $saved ? 'saved' : 'invalid', 'judging' );
} );
