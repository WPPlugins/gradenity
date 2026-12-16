<?php
/**
 * Database CRUD layer, caching, and atomic submission handling.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradenity_DB
 *
 * Provides prepared, cached, multi-tenant database operations for Gradenity tables.
 */
class Gradenity_DB {

	/**
	 * WordPress object cache group name.
	 *
	 * @var string
	 */
	const CACHE_GROUP = 'gradenity_db';

	/**
	 * Default object cache TTL in seconds.
	 *
	 * @var int
	 */
	const CACHE_TTL = 300;

	/**
	 * Returns a whitelisted full table name with the current WordPress prefix.
	 *
	 * @param string $table_key Short table identifier.
	 * @return string Full table name or empty string if invalid.
	 */
	public static function get_table_name( $table_key ) {
		global $wpdb;

		$allowed = array(
			'worksheets'  => 'gradenity_worksheets',
			'questions'   => 'gradenity_questions',
			'submissions' => 'gradenity_submissions',
			'answers'     => 'gradenity_answers',
		);

		if ( ! isset( $allowed[ $table_key ] ) ) {
			return '';
		}

		return $wpdb->prefix . $allowed[ $table_key ];
	}

	/**
	 * Encodes arrays or objects to safe JSON using WordPress hex escaping flags.
	 *
	 * @param mixed $data Data to encode.
	 * @return string Safe JSON string.
	 */
	public static function encode_json( $data ) {
		$encoded = wp_json_encode(
			$data,
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		);

		return is_string( $encoded ) ? $encoded : '{}';
	}

	/**
	 * Generates a cryptographically secure 64-character hex token for student reviews.
	 *
	 * @return string 64-character lowercase hexadecimal token.
	 */
	public static function generate_secure_token() {
		return bin2hex( random_bytes( 32 ) );
	}

	/**
	 * Generates a unique, human-friendly worksheet access PIN (e.g. GD-4829A).
	 *
	 * Uses cryptographically secure random_bytes() for PIN generation.
	 *
	 * @return string Unique access PIN.
	 */
	public static function generate_unique_pin() {
		global $wpdb;

		$table    = self::get_table_name( 'worksheets' );
		$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
		$max_idx  = strlen( $alphabet ) - 1;

		for ( $attempt = 0; $attempt < 15; $attempt++ ) {
			$bytes = random_bytes( 5 );
			$code  = '';

			for ( $i = 0; $i < 5; $i++ ) {
				$code .= $alphabet[ ord( $bytes[ $i ] ) % ( $max_idx + 1 ) ];
			}

			$pin = 'GD-' . $code;

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$existing_id = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT id FROM %i WHERE access_pin = %s LIMIT 1',
					$table,
					$pin
				)
			);

			if ( null === $existing_id ) {
				return $pin;
			}
		}

		return 'GD-' . strtoupper( substr( bin2hex( random_bytes( 4 ) ), 0, 6 ) );
	}

	/**
	 * Creates a new worksheet owned by the specified teacher.
	 *
	 * @param int   $teacher_id WordPress user ID of the teacher.
	 * @param array $data       Sanitized worksheet field values.
	 * @return int|WP_Error Inserted worksheet ID or WP_Error on failure.
	 */
	public static function create_worksheet( $teacher_id, $data ) {
		global $wpdb;

		$teacher_id = absint( $teacher_id );

		if ( 0 === $teacher_id ) {
			return new WP_Error(
				'gradenity_invalid_teacher',
				__( 'A valid teacher account is required to create a worksheet.', 'gradenity' )
			);
		}

		$table = self::get_table_name( 'worksheets' );
		$now   = current_datetime()->format( 'Y-m-d H:i:s' );

		$allowed_modes  = array( 'practice', 'exam' );
		$allowed_status = array( 'draft', 'published', 'closed' );

		$mode   = isset( $data['mode'] ) && in_array( $data['mode'], $allowed_modes, true ) ? $data['mode'] : 'practice';
		$status = isset( $data['status'] ) && in_array( $data['status'], $allowed_status, true ) ? $data['status'] : 'draft';

		$grading_scale = isset( $data['grading_scale'] ) ? $data['grading_scale'] : array();
		$settings      = isset( $data['settings'] ) ? $data['settings'] : array();

		$insert_data = array(
			'teacher_id'         => $teacher_id,
			'title'              => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '',
			'description'        => isset( $data['description'] ) ? sanitize_textarea_field( $data['description'] ) : '',
			'subject'            => isset( $data['subject'] ) ? sanitize_text_field( $data['subject'] ) : '',
			'grade_level'        => isset( $data['grade_level'] ) ? sanitize_text_field( $data['grade_level'] ) : '',
			'mode'               => $mode,
			'access_pin'         => self::generate_unique_pin(),
			'time_limit_minutes' => isset( $data['time_limit_minutes'] ) ? absint( $data['time_limit_minutes'] ) : 0,
			'max_score'          => isset( $data['max_score'] ) ? floatval( $data['max_score'] ) : 0.00,
			'grading_scale_json' => is_string( $grading_scale ) ? $grading_scale : self::encode_json( $grading_scale ),
			'settings_json'      => is_string( $settings ) ? $settings : self::encode_json( $settings ),
			'status'             => $status,
			'created_at'         => $now,
			'updated_at'         => $now,
		);

		$formats = array(
			'%d',
			'%s',
			'%s',
			'%s',
			'%s',
			'%s',
			'%s',
			'%d',
			'%f',
			'%s',
			'%s',
			'%s',
			'%s',
			'%s',
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert( $table, $insert_data, $formats );

		if ( false === $inserted ) {
			return new WP_Error(
				'gradenity_db_insert_failed',
				__( 'Could not save the worksheet. Please try again.', 'gradenity' )
			);
		}

		$worksheet_id = absint( $wpdb->insert_id );
		self::flush_teacher_worksheet_caches( $teacher_id, $worksheet_id, $insert_data['access_pin'] );

		return $worksheet_id;
	}

	/**
	 * Fetches a single worksheet by ID, optionally enforcing teacher ownership.
	 *
	 * @param int $worksheet_id Worksheet ID.
	 * @param int $teacher_id   Optional teacher ID for strict multi-tenant isolation.
	 * @return array|null Worksheet associative array or null if not found.
	 */
	public static function get_worksheet( $worksheet_id, $teacher_id = 0 ) {
		global $wpdb;

		$worksheet_id = absint( $worksheet_id );
		$teacher_id   = absint( $teacher_id );

		if ( 0 === $worksheet_id ) {
			return null;
		}

		$cache_key = 'worksheet_' . $worksheet_id;
		$row       = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false === $row ) {
			$table = self::get_table_name( 'worksheets' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$row = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE id = %d LIMIT 1',
					$table,
					$worksheet_id
				),
				ARRAY_A
			);

			wp_cache_set( $cache_key, is_array( $row ) ? $row : null, self::CACHE_GROUP, self::CACHE_TTL );
		}

		if ( ! is_array( $row ) ) {
			return null;
		}

		if ( $teacher_id > 0 && absint( $row['teacher_id'] ) !== $teacher_id ) {
			return null;
		}

		return $row;
	}

	/**
	 * Fetches a published worksheet by its access PIN for student entry.
	 *
	 * @param string $access_pin Worksheet access PIN.
	 * @return array|null Worksheet associative array or null if not found.
	 */
	public static function get_worksheet_by_pin( $access_pin ) {
		global $wpdb;

		$pin = strtoupper( sanitize_text_field( $access_pin ) );

		if ( '' === $pin ) {
			return null;
		}

		$cache_key = 'worksheet_pin_' . md5( $pin );
		$row       = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false === $row ) {
			$table = self::get_table_name( 'worksheets' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$row = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE access_pin = %s LIMIT 1',
					$table,
					$pin
				),
				ARRAY_A
			);

			wp_cache_set( $cache_key, is_array( $row ) ? $row : null, self::CACHE_GROUP, self::CACHE_TTL );
		}

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Lists worksheets belonging strictly to the given teacher.
	 *
	 * @param int    $teacher_id Teacher user ID.
	 * @param string $status     Optional status filter ('draft', 'published', 'closed').
	 * @param int    $limit      Maximum rows to return.
	 * @param int    $offset     Row offset for pagination.
	 * @return array List of worksheet rows.
	 */
	public static function get_teacher_worksheets( $teacher_id, $status = '', $limit = 50, $offset = 0 ) {
		global $wpdb;

		$teacher_id = absint( $teacher_id );
		$limit      = max( 1, min( 200, absint( $limit ) ) );
		$offset     = absint( $offset );

		if ( 0 === $teacher_id ) {
			return array();
		}

		$allowed_status = array( 'draft', 'published', 'closed' );
		$status         = in_array( $status, $allowed_status, true ) ? $status : '';
		$list_version   = self::get_teacher_cache_version( $teacher_id );
		$cache_key      = 'teacher_ws_' . $teacher_id . '_' . $list_version . '_' . $status . '_' . $limit . '_' . $offset;
		$rows           = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $rows ) {
			return is_array( $rows ) ? $rows : array();
		}

		$table = self::get_table_name( 'worksheets' );

		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE teacher_id = %d AND status = %s ORDER BY updated_at DESC LIMIT %d OFFSET %d',
					$table,
					$teacher_id,
					$status,
					$limit,
					$offset
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE teacher_id = %d ORDER BY updated_at DESC LIMIT %d OFFSET %d',
					$table,
					$teacher_id,
					$limit,
					$offset
				),
				ARRAY_A
			);
		}

		$rows = is_array( $rows ) ? $rows : array();
		wp_cache_set( $cache_key, $rows, self::CACHE_GROUP, self::CACHE_TTL );

		return $rows;
	}

	/**
	 * Updates a worksheet strictly owned by the given teacher.
	 *
	 * @param int   $worksheet_id Worksheet ID.
	 * @param int   $teacher_id   Owner teacher ID.
	 * @param array $data         Fields to update.
	 * @return bool|WP_Error True on success, false or WP_Error on failure.
	 */
	public static function update_worksheet( $worksheet_id, $teacher_id, $data ) {
		global $wpdb;

		$worksheet_id = absint( $worksheet_id );
		$teacher_id   = absint( $teacher_id );
		$existing     = self::get_worksheet( $worksheet_id, $teacher_id );

		if ( null === $existing ) {
			return false;
		}

		$update_fields = array();
		$formats       = array();

		$text_fields = array( 'title', 'subject', 'grade_level' );
		foreach ( $text_fields as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$update_fields[ $field ] = sanitize_text_field( $data[ $field ] );
				$formats[]               = '%s';
			}
		}

		if ( array_key_exists( 'description', $data ) ) {
			$update_fields['description'] = sanitize_textarea_field( $data['description'] );
			$formats[]                    = '%s';
		}

		if ( array_key_exists( 'time_limit_minutes', $data ) ) {
			$update_fields['time_limit_minutes'] = absint( $data['time_limit_minutes'] );
			$formats[]                           = '%d';
		}

		if ( array_key_exists( 'max_score', $data ) ) {
			$update_fields['max_score'] = floatval( $data['max_score'] );
			$formats[]                  = '%f';
		}

		if ( isset( $data['mode'] ) && in_array( $data['mode'], array( 'practice', 'exam' ), true ) ) {
			$update_fields['mode'] = $data['mode'];
			$formats[]             = '%s';
		}

		if ( isset( $data['status'] ) && in_array( $data['status'], array( 'draft', 'published', 'closed' ), true ) ) {

			$update_fields['status'] = $data['status'];
			$formats[]               = '%s';
		}

		if ( array_key_exists( 'grading_scale', $data ) ) {
			$update_fields['grading_scale_json'] = is_string( $data['grading_scale'] )
				? $data['grading_scale']
				: self::encode_json( $data['grading_scale'] );
			$formats[]                           = '%s';
		}

		if ( array_key_exists( 'settings', $data ) ) {
			$update_fields['settings_json'] = is_string( $data['settings'] )
				? $data['settings']
				: self::encode_json( $data['settings'] );
			$formats[]                      = '%s';
		}

		if ( empty( $update_fields ) ) {
			return true;
		}

		$update_fields['updated_at'] = current_datetime()->format( 'Y-m-d H:i:s' );
		$formats[]                   = '%s';

		$table = self::get_table_name( 'worksheets' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$updated = $wpdb->update(
			$table,
			$update_fields,
			array(
				'id'         => $worksheet_id,
				'teacher_id' => $teacher_id,
			),
			$formats,
			array( '%d', '%d' )
		);

		if ( false === $updated ) {
			return false;
		}

		wp_cache_delete( 'worksheet_' . $worksheet_id, self::CACHE_GROUP );
		self::flush_teacher_worksheet_caches( $teacher_id, $worksheet_id, $existing['access_pin'] );

		return true;
	}

	/**
	 * Atomically deletes a worksheet and its dependent questions, submissions, and answers.
	 *
	 * @param int $worksheet_id Worksheet ID.
	 * @param int $teacher_id   Owner teacher ID.
	 * @return bool True on success, false on failure.
	 */
	public static function delete_worksheet( $worksheet_id, $teacher_id ) {
		global $wpdb;

		$worksheet_id = absint( $worksheet_id );
		$teacher_id   = absint( $teacher_id );
		$existing     = self::get_worksheet( $worksheet_id, $teacher_id );

		if ( null === $existing ) {
			return false;
		}

		$t_worksheets  = self::get_table_name( 'worksheets' );
		$t_questions   = self::get_table_name( 'questions' );
		$t_submissions = self::get_table_name( 'submissions' );
		$t_answers     = self::get_table_name( 'answers' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'START TRANSACTION' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted_answers = $wpdb->query(
			$wpdb->prepare(
				'DELETE a FROM %i AS a INNER JOIN %i AS s ON a.submission_id = s.id WHERE s.worksheet_id = %d',
				$t_answers,
				$t_submissions,
				$worksheet_id
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$deleted_submissions = $wpdb->delete( $t_submissions, array( 'worksheet_id' => $worksheet_id ), array( '%d' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$deleted_questions = $wpdb->delete( $t_questions, array( 'worksheet_id' => $worksheet_id ), array( '%d' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$deleted_worksheet = $wpdb->delete(
			$t_worksheets,
			array(
				'id'         => $worksheet_id,
				'teacher_id' => $teacher_id,
			),
			array( '%d', '%d' )
		);

		if (
			false === $deleted_answers ||
			false === $deleted_submissions ||
			false === $deleted_questions ||
			false === $deleted_worksheet
		) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'COMMIT' );

		self::flush_teacher_worksheet_caches( $teacher_id, $worksheet_id, $existing['access_pin'] );
		wp_cache_delete( 'ws_sub_count_' . $worksheet_id, self::CACHE_GROUP );

		return true;
	}

	/**
	 * Counts total submissions for a worksheet with object caching.
	 *
	 * @param int $worksheet_id Worksheet ID.
	 * @return int Total submissions count.
	 */
	public static function count_worksheet_submissions( $worksheet_id ) {
		global $wpdb;

		$worksheet_id = absint( $worksheet_id );

		if ( 0 === $worksheet_id ) {
			return 0;
		}

		$cache_key = 'ws_sub_count_' . $worksheet_id;
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return absint( $cached );
		}

		$table = self::get_table_name( 'submissions' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$count = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(id) FROM %i WHERE worksheet_id = %d',
				$table,
				$worksheet_id
			)
		);

		$count = absint( $count );
		wp_cache_set( $cache_key, $count, self::CACHE_GROUP, self::CACHE_TTL );

		return $count;
	}

	/**
	 * Atomically inserts a student submission using a transaction and row lock.
	 *
	 * @param int   $worksheet_id    Worksheet ID.
	 * @param array $submission_data Sanitized submission fields.
	 * @return array|WP_Error Array with 'submission_id' and 'review_token', or WP_Error.
	 */
	public static function save_submission_atomic( $worksheet_id, $submission_data ) {
		global $wpdb;

		$worksheet_id = absint( $worksheet_id );
		$worksheet    = self::get_worksheet( $worksheet_id );

		if ( null === $worksheet ) {
			return new WP_Error(
				'gradenity_worksheet_not_found',
				__( 'The requested worksheet could not be found.', 'gradenity' )
			);
		}

		$t_worksheets  = self::get_table_name( 'worksheets' );
		$t_submissions = self::get_table_name( 'submissions' );
		$now           = current_datetime()->format( 'Y-m-d H:i:s' );
		$review_token  = self::generate_secure_token();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'START TRANSACTION' );

		// Lock the parent worksheet row to prevent race conditions during simultaneous classroom submissions.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$locked_teacher_id = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT teacher_id FROM %i WHERE id = %d FOR UPDATE',
				$t_worksheets,
				$worksheet_id
			)
		);

		if ( null === $locked_teacher_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error(
				'gradenity_worksheet_not_found',
				__( 'The requested worksheet could not be found.', 'gradenity' )
			);
		}

		$allowed_grading_statuses = array( 'auto_graded', 'needs_review', 'approved' );
		$grading_status           = isset( $submission_data['grading_status'] ) && in_array( $submission_data['grading_status'], $allowed_grading_statuses, true )
			? $submission_data['grading_status']
			: 'auto_graded';

		$insert_data = array(
			'worksheet_id'     => $worksheet_id,
			'student_user_id'  => isset( $submission_data['student_user_id'] ) ? absint( $submission_data['student_user_id'] ) : 0,
			'student_name'     => isset( $submission_data['student_name'] ) ? sanitize_text_field( $submission_data['student_name'] ) : '',
			'student_class'    => isset( $submission_data['student_class'] ) ? sanitize_text_field( $submission_data['student_class'] ) : '',
			'review_token'     => $review_token,
			'total_score'      => isset( $submission_data['total_score'] ) ? floatval( $submission_data['total_score'] ) : 0.00,
			'max_score'        => isset( $submission_data['max_score'] ) ? floatval( $submission_data['max_score'] ) : 0.00,
			'percentage'       => isset( $submission_data['percentage'] ) ? floatval( $submission_data['percentage'] ) : 0.00,
			'final_grade'      => isset( $submission_data['final_grade'] ) ? sanitize_text_field( $submission_data['final_grade'] ) : '',
			'grade_label'      => isset( $submission_data['grade_label'] ) ? sanitize_text_field( $submission_data['grade_label'] ) : '',
			'tab_switches'     => isset( $submission_data['tab_switches'] ) ? absint( $submission_data['tab_switches'] ) : 0,
			'away_seconds'     => isset( $submission_data['away_seconds'] ) ? absint( $submission_data['away_seconds'] ) : 0,
			'duration_seconds' => isset( $submission_data['duration_seconds'] ) ? absint( $submission_data['duration_seconds'] ) : 0,
			'grading_status'   => $grading_status,
			'teacher_comment'  => isset( $submission_data['teacher_comment'] ) ? sanitize_textarea_field( $submission_data['teacher_comment'] ) : '',
			'started_at'       => isset( $submission_data['started_at'] ) ? sanitize_text_field( $submission_data['started_at'] ) : $now,
			'submitted_at'     => $now,
		);

		$formats = array(
			'%d',
			'%d',
			'%s',
			'%s',
			'%s',
			'%f',
			'%f',
			'%f',
			'%s',
			'%s',
			'%d',
			'%d',
			'%d',
			'%s',
			'%s',
			'%s',
			'%s',
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert( $t_submissions, $insert_data, $formats );

		if ( false === $inserted ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( 'ROLLBACK' );
			return new WP_Error(
				'gradenity_submission_save_failed',
				__( 'Your answers could not be saved. Please try submitting again.', 'gradenity' )
			);
		}

		$submission_id = absint( $wpdb->insert_id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'COMMIT' );

		wp_cache_delete( 'ws_sub_count_' . $worksheet_id, self::CACHE_GROUP );
		self::flush_worksheet_submission_caches( $worksheet_id );

		$result = array(
			'submission_id' => $submission_id,
			'review_token'  => $review_token,
		);

		return $result;
	}

	/**
	 * Persists per-question graded student answers for a submission.
	 *
	 * @param int   $submission_id  Submission ID.
	 * @param array $graded_answers Graded answer items from Gradenity_Grader.
	 * @return bool True if all answer rows were inserted, false otherwise.
	 */
	public static function save_submission_answers( $submission_id, $graded_answers ) {
		global $wpdb;

		$submission_id = absint( $submission_id );

		if ( 0 === $submission_id || ! is_array( $graded_answers ) ) {
			return false;
		}

		$table  = self::get_table_name( 'answers' );
		$all_ok = true;

		foreach ( $graded_answers as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$question_id = isset( $item['question_id'] ) ? absint( $item['question_id'] ) : 0;

			if ( 0 === $question_id ) {
				continue;
			}

			$student_answer = array_key_exists( 'student_answer', $item ) ? $item['student_answer'] : null;
			$is_correct     = isset( $item['is_correct'] ) ? min( 2, absint( $item['is_correct'] ) ) : 0;
			$points_awarded = isset( $item['points_awarded'] ) ? max( 0.00, round( floatval( $item['points_awarded'] ), 2 ) ) : 0.00;

			$answer_data = array(
				'submission_id'         => $submission_id,
				'question_id'           => $question_id,
				'student_answer_json'   => self::encode_json( $student_answer ),
				'is_correct'            => $is_correct,
				'points_awarded'        => $points_awarded,
				'is_teacher_overridden' => 0,
			);

			$answer_formats = array( '%d', '%d', '%s', '%d', '%f', '%d' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert( $table, $answer_data, $answer_formats );

			if ( false === $inserted ) {
				$all_ok = false;
			}
		}

		wp_cache_delete( 'sub_answers_' . $submission_id, self::CACHE_GROUP );

		return $all_ok;
	}

	/**
	 * Fetches a single submission by its encrypted 64-character review token.
	 *
	 * @param string $review_token 64-character lowercase hexadecimal review token.
	 * @return array|null Submission row or null if not found.
	 */
	public static function get_submission_by_review_token( $review_token ) {
		global $wpdb;

		$token = strtolower( sanitize_text_field( (string) $review_token ) );

		if ( '' === $token ) {
			return null;
		}

		$cache_key = 'sub_token_' . md5( $token );
		$row       = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false === $row ) {
			$table = self::get_table_name( 'submissions' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$row = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE review_token = %s LIMIT 1',
					$table,
					$token
				),
				ARRAY_A
			);

			wp_cache_set( $cache_key, is_array( $row ) ? $row : null, self::CACHE_GROUP, self::CACHE_TTL );
		}

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Fetches all per-question answers belonging to a submission with object caching.
	 *
	 * @param int $submission_id Submission ID.
	 * @return array List of answer rows.
	 */
	public static function get_submission_answers( $submission_id ) {
		global $wpdb;

		$submission_id = absint( $submission_id );

		if ( 0 === $submission_id ) {
			return array();
		}

		$cache_key = 'sub_answers_' . $submission_id;
		$rows      = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $rows ) {
			return is_array( $rows ) ? $rows : array();
		}

		$table = self::get_table_name( 'answers' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE submission_id = %d ORDER BY id ASC',
				$table,
				$submission_id
			),
			ARRAY_A
		);

		$rows = is_array( $rows ) ? $rows : array();
		wp_cache_set( $cache_key, $rows, self::CACHE_GROUP, self::CACHE_TTL );

		return $rows;
	}

	/**
	 * Fetches a single submission row by its primary ID with object caching.
	 *
	 * @param int $submission_id Submission ID.
	 * @return array|null Submission row or null if not found.
	 */
	public static function get_submission( $submission_id ) {
		global $wpdb;

		$submission_id = absint( $submission_id );

		if ( 0 === $submission_id ) {
			return null;
		}

		$cache_key = 'sub_id_' . $submission_id;
		$row       = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false === $row ) {
			$table = self::get_table_name( 'submissions' );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$row = $wpdb->get_row(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE id = %d LIMIT 1',
					$table,
					$submission_id
				),
				ARRAY_A
			);

			wp_cache_set( $cache_key, is_array( $row ) ? $row : null, self::CACHE_GROUP, self::CACHE_TTL );
		}

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Lists all submissions for a worksheet, optionally filtered by student class.
	 *
	 * @param int    $worksheet_id  Worksheet ID.
	 * @param string $student_class Optional exact student_class filter.
	 * @return array List of submission rows.
	 */
	public static function get_worksheet_submissions( $worksheet_id, $student_class = '' ) {
		global $wpdb;

		$worksheet_id  = absint( $worksheet_id );
		$student_class = sanitize_text_field( (string) $student_class );

		if ( 0 === $worksheet_id ) {
			return array();
		}

		$sub_ver   = self::get_worksheet_sub_cache_version( $worksheet_id );
		$cache_key = 'ws_subs_' . $worksheet_id . '_' . $sub_ver . '_' . md5( $student_class );
		$rows      = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $rows ) {
			return is_array( $rows ) ? $rows : array();
		}

		$table = self::get_table_name( 'submissions' );

		if ( '' !== $student_class ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE worksheet_id = %d AND student_class = %s ORDER BY student_name ASC, id ASC',
					$table,
					$worksheet_id,
					$student_class
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT * FROM %i WHERE worksheet_id = %d ORDER BY student_class ASC, student_name ASC, id ASC',
					$table,
					$worksheet_id
				),
				ARRAY_A
			);
		}

		$rows = is_array( $rows ) ? $rows : array();
		wp_cache_set( $cache_key, $rows, self::CACHE_GROUP, self::CACHE_TTL );

		return $rows;
	}

	/**
	 * Aggregates question-level class accuracy statistics for the Gradenity Insights heatmap.
	 *
	 * Uses the indexed question_correctness key on wp_gradenity_answers.
	 *
	 * @param int $worksheet_id Worksheet ID.
	 * @return array Per-question accuracy breakdown ordered by order_num.
	 */
	public static function get_worksheet_question_stats( $worksheet_id ) {
		global $wpdb;

		$worksheet_id = absint( $worksheet_id );

		if ( 0 === $worksheet_id ) {
			return array();
		}

		$sub_ver   = self::get_worksheet_sub_cache_version( $worksheet_id );
		$cache_key = 'ws_qstats_' . $worksheet_id . '_' . $sub_ver;
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return is_array( $cached ) ? $cached : array();
		}

		$t_questions = self::get_table_name( 'questions' );
		$t_answers   = self::get_table_name( 'answers' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT q.id AS question_id, q.order_num, q.question_type, q.points, q.question_data_json, COUNT(a.id) AS total_attempts, SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) AS correct_count, SUM(CASE WHEN a.is_correct = 2 THEN 1 ELSE 0 END) AS partial_count, SUM(CASE WHEN a.id IS NOT NULL AND a.is_correct = 0 THEN 1 ELSE 0 END) AS incorrect_count FROM %i AS q LEFT JOIN %i AS a ON q.id = a.question_id WHERE q.worksheet_id = %d GROUP BY q.id, q.order_num, q.question_type, q.points, q.question_data_json ORDER BY q.order_num ASC, q.id ASC',
				$t_questions,
				$t_answers,
				$worksheet_id
			),
			ARRAY_A
		);

		$stats = array();

		if ( is_array( $rows ) ) {
			foreach ( $rows as $row ) {
				$q_data = json_decode( (string) $row['question_data_json'], true );
				$prompt = is_array( $q_data ) && isset( $q_data['prompt'] ) ? (string) $q_data['prompt'] : '';

				$stats[] = array(
					'question_id'     => absint( $row['question_id'] ),
					'order_num'       => absint( $row['order_num'] ),
					'question_type'   => (string) $row['question_type'],
					'points'          => floatval( $row['points'] ),
					'prompt'          => $prompt,
					'total_attempts'  => absint( $row['total_attempts'] ),
					'correct_count'   => absint( $row['correct_count'] ),
					'partial_count'   => absint( $row['partial_count'] ),
					'incorrect_count' => absint( $row['incorrect_count'] ),
				);
			}
		}

		wp_cache_set( $cache_key, $stats, self::CACHE_GROUP, self::CACHE_TTL );

		return $stats;
	}

	/**
	 * Atomically overrides individual answer points and teacher comment for a teacher-owned submission.
	 *
	 * Recalculates total_score, percentage, final_grade, and sets grading_status to 'approved'.
	 *
	 * @param int    $submission_id   Submission ID.
	 * @param int    $teacher_id      Owner teacher user ID.
	 * @param array  $answer_points   Map of answer_id => new float points_awarded.
	 * @param string $teacher_comment Optional teacher feedback comment.
	 * @return bool True on success, false on failure.
	 */
	public static function override_submission_scores( $submission_id, $teacher_id, $answer_points, $teacher_comment ) {
		global $wpdb;

		$submission_id = absint( $submission_id );
		$teacher_id    = absint( $teacher_id );
		$submission    = self::get_submission( $submission_id );

		if ( null === $submission ) {
			return false;
		}

		$worksheet_id = absint( $submission['worksheet_id'] );
		$worksheet    = self::get_worksheet( $worksheet_id, $teacher_id );

		if ( null === $worksheet ) {
			return false;
		}

		$questions    = self::get_worksheet_questions( $worksheet_id );
		$question_max = array();
		$computed_max = 0.00;

		foreach ( $questions as $q ) {
			$pts                                = max( 0.00, floatval( $q['points'] ) );
			$question_max[ absint( $q['id'] ) ] = $pts;
			$computed_max                      += $pts;
		}

		$answers       = self::get_submission_answers( $submission_id );
		$t_answers     = self::get_table_name( 'answers' );
		$t_submissions = self::get_table_name( 'submissions' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'START TRANSACTION' );

		$new_total = 0.00;

		foreach ( $answers as $ans ) {
			$ans_id   = absint( $ans['id'] );
			$q_id     = absint( $ans['question_id'] );
			$q_max    = isset( $question_max[ $q_id ] ) ? $question_max[ $q_id ] : 0.00;
			$old_pts  = round( floatval( $ans['points_awarded'] ), 2 );
			$new_pts  = $old_pts;
			$was_over = absint( $ans['is_teacher_overridden'] );

			if ( is_array( $answer_points ) && array_key_exists( $ans_id, $answer_points ) ) {
				$candidate = round( max( 0.00, floatval( $answer_points[ $ans_id ] ) ), 2 );
				$new_pts   = $q_max > 0 ? min( $q_max, $candidate ) : $candidate;

				if ( abs( $new_pts - $old_pts ) > 0.001 ) {
					$was_over = 1;
				}
			} elseif ( is_array( $answer_points ) && array_key_exists( (string) $ans_id, $answer_points ) ) {
				$candidate = round( max( 0.00, floatval( $answer_points[ (string) $ans_id ] ) ), 2 );
				$new_pts   = $q_max > 0 ? min( $q_max, $candidate ) : $candidate;

				if ( abs( $new_pts - $old_pts ) > 0.001 ) {
					$was_over = 1;
				}
			}

			if ( $q_max > 0 && $new_pts >= $q_max ) {
				$new_correct = 1;
			} elseif ( $new_pts > 0 ) {
				$new_correct = 2;
			} else {
				$new_correct = 0;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$ok_ans = $wpdb->update(
				$t_answers,
				array(
					'points_awarded'        => $new_pts,
					'is_correct'            => $new_correct,
					'is_teacher_overridden' => $was_over,
				),
				array(
					'id'            => $ans_id,
					'submission_id' => $submission_id,
				),
				array( '%f', '%d', '%d' ),
				array( '%d', '%d' )
			);

			if ( false === $ok_ans ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( 'ROLLBACK' );
				return false;
			}

			$new_total += $new_pts;
		}

		$max_score  = $computed_max > 0 ? round( $computed_max, 2 ) : round( floatval( $submission['max_score'] ), 2 );
		$new_total  = round( $new_total, 2 );
		$percentage = $max_score > 0 ? round( ( $new_total / $max_score ) * 100, 2 ) : 0.00;
		$scale_raw  = json_decode( (string) $worksheet['grading_scale_json'], true );
		$grade      = Gradenity_Grader::calculate_grade( $percentage, is_array( $scale_raw ) ? $scale_raw : array() );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$ok_sub = $wpdb->update(
			$t_submissions,
			array(
				'total_score'     => $new_total,
				'max_score'       => $max_score,
				'percentage'      => $percentage,
				'final_grade'     => $grade['grade'],
				'grade_label'     => $grade['label'],
				'grading_status'  => 'approved',
				'teacher_comment' => sanitize_textarea_field( (string) $teacher_comment ),
			),
			array(
				'id'           => $submission_id,
				'worksheet_id' => $worksheet_id,
			),
			array( '%f', '%f', '%f', '%s', '%s', '%s', '%s' ),
			array( '%d', '%d' )
		);

		if ( false === $ok_sub ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'COMMIT' );

		wp_cache_delete( 'sub_id_' . $submission_id, self::CACHE_GROUP );
		wp_cache_delete( 'sub_answers_' . $submission_id, self::CACHE_GROUP );
		wp_cache_delete( 'sub_token_' . md5( strtolower( (string) $submission['review_token'] ) ), self::CACHE_GROUP );
		self::flush_worksheet_submission_caches( $worksheet_id );

		return true;
	}

	/**
	 * Invalidates cached submission lists and question heatmaps for a worksheet.
	 *
	 * @param int $worksheet_id Worksheet ID.
	 * @return void
	 */
	public static function flush_worksheet_submission_caches( $worksheet_id ) {
		$ver_key = 'ws_sub_ver_' . absint( $worksheet_id );
		$version = absint( wp_cache_get( $ver_key, self::CACHE_GROUP ) ) + 1;
		wp_cache_set( $ver_key, $version, self::CACHE_GROUP, DAY_IN_SECONDS );
	}

	/**
	 * Returns a monotonic cache-busting version for a worksheet's submission queries.
	 *
	 * @param int $worksheet_id Worksheet ID.
	 * @return int Cache version number.
	 */
	private static function get_worksheet_sub_cache_version( $worksheet_id ) {
		$ver_key = 'ws_sub_ver_' . absint( $worksheet_id );
		$version = wp_cache_get( $ver_key, self::CACHE_GROUP );

		if ( false === $version ) {
			$version = 1;
			wp_cache_set( $ver_key, $version, self::CACHE_GROUP, DAY_IN_SECONDS );
		}

		return absint( $version );
	}

	/**
	 * Fetches all ordered questions belonging to a worksheet with object caching.
	 *
	 * @param int $worksheet_id Worksheet ID.
	 * @return array List of question rows ordered by order_num.
	 */
	public static function get_worksheet_questions( $worksheet_id ) {
		global $wpdb;

		$worksheet_id = absint( $worksheet_id );

		if ( 0 === $worksheet_id ) {
			return array();
		}

		$cache_key = 'ws_questions_' . $worksheet_id;
		$rows      = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $rows ) {
			return is_array( $rows ) ? $rows : array();
		}

		$table = self::get_table_name( 'questions' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM %i WHERE worksheet_id = %d ORDER BY order_num ASC, id ASC',
				$table,
				$worksheet_id
			),
			ARRAY_A
		);

		$rows = is_array( $rows ) ? $rows : array();
		wp_cache_set( $cache_key, $rows, self::CACHE_GROUP, self::CACHE_TTL );

		return $rows;
	}

	/**
	 * Atomically replaces all questions of a teacher-owned worksheet and recalculates max_score.
	 *
	 * @param int   $worksheet_id Worksheet ID.
	 * @param int   $teacher_id   Owner teacher ID.
	 * @param array $questions    Sanitized list of question payloads.
	 * @return bool True on success, false on failure.
	 */
	public static function replace_worksheet_questions( $worksheet_id, $teacher_id, $questions ) {
		global $wpdb;

		$worksheet_id = absint( $worksheet_id );
		$teacher_id   = absint( $teacher_id );
		$existing     = self::get_worksheet( $worksheet_id, $teacher_id );

		if ( null === $existing || ! is_array( $questions ) ) {
			return false;
		}

		$allowed_types = array(
			'single_choice',
			'multiple_choice',
			'true_false',
			'short_text',
			'pairing',
			'fill_blank',
		);

		$t_questions  = self::get_table_name( 'questions' );
		$t_worksheets = self::get_table_name( 'worksheets' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'START TRANSACTION' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$deleted = $wpdb->delete( $t_questions, array( 'worksheet_id' => $worksheet_id ), array( '%d' ) );

		if ( false === $deleted ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		$order_num = 1;
		$max_score = 0.00;

		foreach ( $questions as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$q_type = isset( $item['question_type'] ) ? sanitize_key( $item['question_type'] ) : 'single_choice';

			if ( ! in_array( $q_type, $allowed_types, true ) ) {
				$q_type = 'single_choice';
			}

			$points = isset( $item['points'] ) ? max( 0.00, round( floatval( $item['points'] ), 2 ) ) : 1.00;
			$q_data = isset( $item['question_data'] ) ? $item['question_data'] : array();
			$a_key  = isset( $item['answer_key'] ) ? $item['answer_key'] : array();
			$expl   = isset( $item['explanation'] ) ? sanitize_textarea_field( $item['explanation'] ) : '';

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$inserted = $wpdb->insert(
				$t_questions,
				array(
					'worksheet_id'       => $worksheet_id,
					'order_num'          => $order_num,
					'question_type'      => $q_type,
					'points'             => $points,
					'question_data_json' => is_string( $q_data ) ? $q_data : self::encode_json( $q_data ),
					'answer_key_json'    => is_string( $a_key ) ? $a_key : self::encode_json( $a_key ),
					'explanation'        => $expl,
				),
				array( '%d', '%d', '%s', '%f', '%s', '%s', '%s' )
			);

			if ( false === $inserted ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query( 'ROLLBACK' );
				return false;
			}

			$max_score += $points;
			++$order_num;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$updated_ws = $wpdb->update(
			$t_worksheets,
			array(
				'max_score'  => round( $max_score, 2 ),
				'updated_at' => current_datetime()->format( 'Y-m-d H:i:s' ),
			),
			array(
				'id'         => $worksheet_id,
				'teacher_id' => $teacher_id,
			),
			array( '%f', '%s' ),
			array( '%d', '%d' )
		);

		if ( false === $updated_ws ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query( 'ROLLBACK' );
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( 'COMMIT' );

		wp_cache_delete( 'ws_questions_' . $worksheet_id, self::CACHE_GROUP );
		wp_cache_delete( 'worksheet_' . $worksheet_id, self::CACHE_GROUP );
		self::flush_teacher_worksheet_caches( $teacher_id, $worksheet_id, $existing['access_pin'] );

		return true;
	}

	/**
	 * Returns a monotonic cache-busting version string for a teacher's worksheet listings.
	 *
	 * @param int $teacher_id Teacher user ID.
	 * @return int Cache version number.
	 */
	private static function get_teacher_cache_version( $teacher_id ) {
		$key     = 'teacher_ws_ver_' . $teacher_id;
		$version = wp_cache_get( $key, self::CACHE_GROUP );

		if ( false === $version ) {
			$version = 1;
			wp_cache_set( $key, $version, self::CACHE_GROUP, DAY_IN_SECONDS );
		}

		return absint( $version );
	}

	/**
	 * Invalidates worksheet and teacher listing caches after write operations.
	 *
	 * @param int    $teacher_id   Teacher user ID.
	 * @param int    $worksheet_id Worksheet ID.
	 * @param string $access_pin   Optional worksheet access PIN.
	 * @return void
	 */
	private static function flush_teacher_worksheet_caches( $teacher_id, $worksheet_id, $access_pin = '' ) {
		wp_cache_delete( 'worksheet_' . absint( $worksheet_id ), self::CACHE_GROUP );

		if ( '' !== $access_pin ) {
			wp_cache_delete( 'worksheet_pin_' . md5( strtoupper( $access_pin ) ), self::CACHE_GROUP );
		}

		$ver_key = 'teacher_ws_ver_' . absint( $teacher_id );
		$version = absint( wp_cache_get( $ver_key, self::CACHE_GROUP ) ) + 1;
		wp_cache_set( $ver_key, $version, self::CACHE_GROUP, DAY_IN_SECONDS );
	}
}
