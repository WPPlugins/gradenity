<?php
/**
 * Handles plugin activation and versioned database schema installation.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradenity_Activator
 *
 * Creates and upgrades the custom Gradenity database tables using dbDelta().
 */
class Gradenity_Activator {

	/**
	 * Executes activation tasks cleanly with zero unexpected output.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_tables();

		if ( false === get_option( 'gradenity_installed_at', false ) ) {
			add_option( 'gradenity_installed_at', current_datetime()->format( 'Y-m-d H:i:s' ), '', false );
		}
	}

	/**
	 * Creates or updates all custom tables using WordPress dbDelta().
	 *
	 * @return void
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$prefix          = $wpdb->prefix;

		$worksheet_columns = array(
			'id bigint(20) unsigned NOT NULL AUTO_INCREMENT',
			'teacher_id bigint(20) unsigned NOT NULL DEFAULT 0',
			"title varchar(255) NOT NULL DEFAULT ''",
			'description text NULL',
			"subject varchar(100) NOT NULL DEFAULT ''",
			"grade_level varchar(50) NOT NULL DEFAULT ''",
			"mode varchar(20) NOT NULL DEFAULT 'practice'",
			"access_pin varchar(12) NOT NULL DEFAULT ''",
			'time_limit_minutes smallint(5) unsigned NOT NULL DEFAULT 0',
			'max_score decimal(6,2) NOT NULL DEFAULT 0.00',
			'grading_scale_json longtext NOT NULL',
			'settings_json longtext NOT NULL',
			"status varchar(20) NOT NULL DEFAULT 'draft'",
			'created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
			'updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
		);

		$worksheet_keys = array(
			'PRIMARY KEY  (id)',
			'UNIQUE KEY access_pin (access_pin)',
			'KEY teacher_status (teacher_id, status)',
		);

		$worksheets_body = implode( ",\n\t\t\t", array_merge( $worksheet_columns, $worksheet_keys ) );
		$sql_worksheets  = "CREATE TABLE {$prefix}gradenity_worksheets (\n\t\t\t{$worksheets_body}\n\t\t) {$charset_collate};";

		$sql_questions = "CREATE TABLE {$prefix}gradenity_questions (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			worksheet_id bigint(20) unsigned NOT NULL DEFAULT 0,
			order_num smallint(5) unsigned NOT NULL DEFAULT 1,
			question_type varchar(30) NOT NULL DEFAULT 'single_choice',
			points decimal(5,2) NOT NULL DEFAULT 1.00,
			question_data_json longtext NOT NULL,
			answer_key_json longtext NOT NULL,
			explanation text NULL,
			PRIMARY KEY  (id),
			KEY worksheet_order (worksheet_id, order_num)
		) {$charset_collate};";

		$submission_columns = array(
			'id bigint(20) unsigned NOT NULL AUTO_INCREMENT',
			'worksheet_id bigint(20) unsigned NOT NULL DEFAULT 0',
			'student_user_id bigint(20) unsigned NOT NULL DEFAULT 0',
			"student_name varchar(150) NOT NULL DEFAULT ''",
			"student_class varchar(50) NOT NULL DEFAULT ''",
			"review_token varchar(64) NOT NULL DEFAULT ''",
			'total_score decimal(6,2) NOT NULL DEFAULT 0.00',
			'max_score decimal(6,2) NOT NULL DEFAULT 0.00',
			'percentage decimal(5,2) NOT NULL DEFAULT 0.00',
			"final_grade varchar(20) NOT NULL DEFAULT ''",
			"grade_label varchar(50) NOT NULL DEFAULT ''",
			'tab_switches smallint(5) unsigned NOT NULL DEFAULT 0',
			'away_seconds smallint(5) unsigned NOT NULL DEFAULT 0',
			'duration_seconds int(10) unsigned NOT NULL DEFAULT 0',
			"grading_status varchar(20) NOT NULL DEFAULT 'auto_graded'",
			'teacher_comment text NULL',
			'started_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
			'submitted_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP',
		);

		$submission_keys = array(
			'PRIMARY KEY  (id)',
			'UNIQUE KEY review_token (review_token)',
			'KEY worksheet_class_name (worksheet_id, student_class, student_name)',
			'KEY student_user (student_user_id)',
		);

		$submissions_body = implode( ",\n\t\t\t", array_merge( $submission_columns, $submission_keys ) );
		$sql_submissions  = "CREATE TABLE {$prefix}gradenity_submissions (\n\t\t\t{$submissions_body}\n\t\t) {$charset_collate};";

		$answer_columns = array(
			'id bigint(20) unsigned NOT NULL AUTO_INCREMENT',
			'submission_id bigint(20) unsigned NOT NULL DEFAULT 0',
			'question_id bigint(20) unsigned NOT NULL DEFAULT 0',
			'student_answer_json longtext NOT NULL',
			'is_correct tinyint(1) unsigned NOT NULL DEFAULT 0',
			'points_awarded decimal(5,2) NOT NULL DEFAULT 0.00',
			'is_teacher_overridden tinyint(1) unsigned NOT NULL DEFAULT 0',
		);

		$answer_keys = array(
			'PRIMARY KEY  (id)',
			'KEY submission_question (submission_id, question_id)',
			'KEY question_correctness (question_id, is_correct)',
		);

		$answers_body = implode( ",\n\t\t\t", array_merge( $answer_columns, $answer_keys ) );
		$sql_answers  = "CREATE TABLE {$prefix}gradenity_answers (\n\t\t\t{$answers_body}\n\t\t) {$charset_collate};";

		dbDelta( $sql_worksheets );
		dbDelta( $sql_questions );
		dbDelta( $sql_submissions );
		dbDelta( $sql_answers );

		update_option( 'gradenity_db_version', GRADENITY_DB_SCHEMA );
	}
}
