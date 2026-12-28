<?php
/**
 * All SQL is kept in this one file.
 * Values from users always go through $wpdb->prepare() or $wpdb->insert(),
 * which is what stops SQL injection.
 */

defined( 'ABSPATH' ) || exit;

function awards_desk_table( $name ) {
	global $wpdb;
	return $wpdb->prefix . 'awards_desk_' . $name;
}

function awards_desk_add_nomination( array $data ) {
	global $wpdb;
	$data['created_at'] = current_time( 'mysql' );
	return (bool) $wpdb->insert( awards_desk_table( 'nominations' ), $data );
}

function awards_desk_get_nomination( $id ) {
	global $wpdb;
	$table = awards_desk_table( 'nominations' );
	return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
}

function awards_desk_set_status( $id, $status ) {
	global $wpdb;
	return false !== $wpdb->update(
		awards_desk_table( 'nominations' ),
		array( 'status' => $status ),
		array( 'id' => $id ),
		array( '%s' ),
		array( '%d' )
	);
}

/**
 * Nominations with their average score, best first.
 * LEFT JOIN keeps nominations that nobody has scored yet.
 */
function awards_desk_ranked( $category_id = 0, $status = '' ) {
	global $wpdb;
	$n = awards_desk_table( 'nominations' );
	$s = awards_desk_table( 'scores' );

	$where = 'WHERE 1=1';
	$args  = array();
	if ( $category_id ) {
		$where .= ' AND n.category_id = %d';
		$args[] = $category_id;
	}
	if ( $status ) {
		$where .= ' AND n.status = %s';
		$args[] = $status;
	}

	$sql = "SELECT n.*, AVG(s.score) AS average, COUNT(s.id) AS votes
		FROM $n n
		LEFT JOIN $s s ON s.nomination_id = n.id
		$where
		GROUP BY n.id
		ORDER BY n.category_id, average DESC, n.created_at";

	return $wpdb->get_results( $args ? $wpdb->prepare( $sql, $args ) : $sql );
}

/** Approved nominations plus this judge's own score, if there is one. */
function awards_desk_for_judge( $judge_id ) {
	global $wpdb;
	$n = awards_desk_table( 'nominations' );
	$s = awards_desk_table( 'scores' );
	return $wpdb->get_results( $wpdb->prepare(
		"SELECT n.id, n.category_id, n.nominee, n.company, n.statement, s.score, s.comment
		FROM $n n
		LEFT JOIN $s s ON s.nomination_id = n.id AND s.judge_id = %d
		WHERE n.status = 'approved'
		ORDER BY n.category_id, n.nominee",
		$judge_id
	) );
}

/** Adds a score, or updates the one this judge already gave. */
function awards_desk_save_score( $nomination_id, $judge_id, $score, $comment ) {
	global $wpdb;
	$s = awards_desk_table( 'scores' );
	return false !== $wpdb->query( $wpdb->prepare(
		"INSERT INTO $s (nomination_id, judge_id, score, comment, updated_at)
		VALUES (%d, %d, %d, %s, %s)
		ON DUPLICATE KEY UPDATE score = VALUES(score), comment = VALUES(comment), updated_at = VALUES(updated_at)",
		$nomination_id, $judge_id, $score, $comment, current_time( 'mysql' )
	) );
}
