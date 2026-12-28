<?php
/** The Awards > Nominations screen in wp-admin. */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=award_category', 'Nominations', 'Nominations', 'manage_options', 'awards-desk', 'awards_desk_screen' );
} );

function awards_desk_screen() {
	$category = absint( $_GET['category'] ?? 0 );
	$rows     = awards_desk_ranked( $category );
	$base     = admin_url( 'admin-post.php' );
	?>
	<div class="wrap">
		<h1 class="wp-heading-inline">Nominations</h1>
		<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'action' => 'awards_desk_csv', 'category' => $category ), $base ), 'awards_desk_csv' ) ); ?>">Export CSV</a>
		<?php if ( ! get_option( 'awards_desk_demo' ) ) : ?>
			<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'action', 'awards_desk_demo', $base ), 'awards_desk_demo' ) ); ?>">Load demo content</a>
		<?php endif; ?>
		<hr class="wp-header-end">

		<form method="get" style="margin:12px 0">
			<input type="hidden" name="post_type" value="award_category">
			<input type="hidden" name="page" value="awards-desk">
			<label class="screen-reader-text" for="category">Category</label>
			<select id="category" name="category">
				<option value="0">All categories</option>
				<?php foreach ( awards_desk_categories() as $item ) : ?>
					<option value="<?php echo (int) $item->ID; ?>" <?php selected( $category, $item->ID ); ?>><?php echo esc_html( get_the_title( $item ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( 'Filter', 'secondary', '', false ); ?>
		</form>

		<table class="widefat striped">
			<thead><tr><th>Nominee</th><th>Category</th><th>Average</th><th>Scores</th><th>Status</th><th>Nominated by</th><th>Action</th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="7">No nominations yet.</td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td>
						<strong><?php echo esc_html( $row->nominee ); ?></strong><br><?php echo esc_html( $row->company ); ?>
						<details><summary>Read statement</summary><?php echo wpautop( esc_html( $row->statement ) ); ?></details>
					</td>
					<td><?php echo esc_html( get_the_title( $row->category_id ) ); ?></td>
					<td><?php echo null === $row->average ? '&ndash;' : esc_html( number_format_i18n( $row->average, 1 ) ); ?></td>
					<td><?php echo (int) $row->votes; ?></td>
					<td><?php echo esc_html( ucfirst( $row->status ) ); ?></td>
					<td><?php echo esc_html( $row->nominator_name ); ?><br><?php echo esc_html( $row->nominator_email ); ?></td>
					<td>
						<form method="post" action="<?php echo esc_url( $base ); ?>">
							<input type="hidden" name="action" value="awards_desk_status">
							<input type="hidden" name="id" value="<?php echo (int) $row->id; ?>">
							<?php wp_nonce_field( 'awards_desk_status_' . $row->id ); ?>
							<?php if ( 'approved' !== $row->status ) : ?><button class="button button-primary" name="status" value="approved">Approve</button><?php endif; ?>
							<?php if ( 'rejected' !== $row->status ) : ?><button class="button" name="status" value="rejected">Reject</button><?php endif; ?>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

add_action( 'admin_post_awards_desk_status', function () {
	$id = absint( $_POST['id'] ?? 0 );
	check_admin_referer( 'awards_desk_status_' . $id );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	$status = sanitize_key( $_POST['status'] ?? '' );
	if ( in_array( $status, array( 'approved', 'rejected' ), true ) ) {
		awards_desk_set_status( $id, $status );
	}
	wp_safe_redirect( wp_get_referer() ?: admin_url( 'edit.php?post_type=award_category&page=awards-desk' ) );
	exit;
} );

add_action( 'admin_post_awards_desk_csv', function () {
	check_admin_referer( 'awards_desk_csv' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed.', 403 );
	}
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="nominations.csv"' );

	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'Nominee', 'Company', 'Category', 'Average', 'Scores', 'Status', 'Nominated by', 'Email', 'Statement' ), ',', '"', '\\' );
	foreach ( awards_desk_ranked( absint( $_GET['category'] ?? 0 ) ) as $row ) {
		$line = array(
			$row->nominee, $row->company,
			html_entity_decode( get_the_title( $row->category_id ), ENT_QUOTES, 'UTF-8' ),
			null === $row->average ? '' : round( $row->average, 2 ),
			$row->votes, $row->status, $row->nominator_name, $row->nominator_email, $row->statement,
		);
		fputcsv( $out, array_map( 'awards_desk_csv_safe', $line ), ',', '"', '\\' );
	}
	exit;
} );

/** Excel runs cells that start with = + - or @ as formulas. A leading quote stops that. */
function awards_desk_csv_safe( $value ) {
	$value = (string) $value;
	return preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
}
