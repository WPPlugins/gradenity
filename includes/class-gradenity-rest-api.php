<?php
/**
 * REST API endpoints for frictionless student worksheet loading and atomic submission grading.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradenity_REST_API
 *
 * Exposes public student endpoints under the gradenity/v1 namespace without leaking answer keys.
 */
class Gradenity_REST_API {

	/**
	 * REST API namespace.
	 *
	 * @var string
	 */
	const REST_NAMESPACE = 'gradenity/v1';

	/**
	 * Hooks REST route registration into WordPress.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	/**
	 * Registers public student runner REST routes.
	 *
	 * @return void
	 */
	public static function register_routes() {
		register_rest_route(
			self::REST_NAMESPACE,
			'/worksheet/(?P<pin>[A-Za-z0-9\-]{4,16})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'handle_get_worksheet' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'pin' => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/submit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'handle_submit_worksheet' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Returns a published worksheet and student-safe questions (zero answer keys leaked).
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error Student-safe worksheet payload or error.
	 */
	public static function handle_get_worksheet( WP_REST_Request $request ) {
		$pin = strtoupper( sanitize_text_field( (string) $request->get_param( 'pin' ) ) );

		if ( '' === $pin ) {
			return new WP_Error(
				'gradenity_missing_pin',
				__( 'Please enter a valid worksheet PIN code.', 'gradenity' ),
				array( 'status' => 400 )
			);
		}

		$worksheet = Gradenity_DB::get_worksheet_by_pin( $pin );

		if ( null === $worksheet ) {
			return new WP_Error(
				'gradenity_pin_not_found',
				__( 'No worksheet was found with this PIN code. Please check the code and try again.', 'gradenity' ),
				array( 'status' => 404 )
			);
		}

		if ( 'published' !== $worksheet['status'] ) {
			return new WP_Error(
				'gradenity_worksheet_unavailable',
				__( 'This worksheet is not currently open for student submissions.', 'gradenity' ),
				array( 'status' => 403 )
			);
		}

		$settings_raw = json_decode( (string) $worksheet['settings_json'], true );
		$settings     = is_array( $settings_raw ) ? $settings_raw : array();
		$raw_rows     = Gradenity_DB::get_worksheet_questions( absint( $worksheet['id'] ) );
		$questions    = array();

		foreach ( $raw_rows as $row ) {
			$questions[] = self::prepare_student_question( $row );
		}

		if ( ! empty( $settings['shuffle_questions'] ) && count( $questions ) > 1 ) {
			shuffle( $questions );
		}

		return rest_ensure_response(
			array(
				'worksheet' => array(
					'id'                 => absint( $worksheet['id'] ),
					'title'              => (string) $worksheet['title'],
					'description'        => (string) $worksheet['description'],
					'subject'            => (string) $worksheet['subject'],
					'grade_level'        => (string) $worksheet['grade_level'],
					'mode'               => (string) $worksheet['mode'],
					'access_pin'         => (string) $worksheet['access_pin'],
					'time_limit_minutes' => absint( $worksheet['time_limit_minutes'] ),
					'max_score'          => floatval( $worksheet['max_score'] ),
					'question_count'     => count( $questions ),
					'anti_cheat_enabled' => ( 'exam' === $worksheet['mode'] ),
				),
				'questions' => $questions,
			)
		);
	}

	/**
	 * Grades and atomically persists a student worksheet submission.
	 *
	 * @param WP_REST_Request $request REST request object.
	 * @return WP_REST_Response|WP_Error Submission summary and review token, or error.
	 */
	public static function handle_submit_worksheet( WP_REST_Request $request ) {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_body_params();
		}

		if ( ! is_array( $params ) ) {
			return new WP_Error(
				'gradenity_invalid_payload',
				__( 'Invalid submission payload.', 'gradenity' ),
				array( 'status' => 400 )
			);
		}

		$pin           = isset( $params['access_pin'] ) ? strtoupper( sanitize_text_field( (string) $params['access_pin'] ) ) : '';
		$student_name  = isset( $params['student_name'] ) ? sanitize_text_field( (string) $params['student_name'] ) : '';
		$student_class = isset( $params['student_class'] ) ? sanitize_text_field( (string) $params['student_class'] ) : '';
		$answers_raw   = isset( $params['answers'] ) && is_array( $params['answers'] ) ? $params['answers'] : array();
		$tab_switches  = isset( $params['tab_switches'] ) ? min( 9999, absint( $params['tab_switches'] ) ) : 0;
		$away_seconds  = isset( $params['away_seconds'] ) ? min( 65535, absint( $params['away_seconds'] ) ) : 0;
		$duration_sec  = isset( $params['duration_seconds'] ) ? min( 86400, absint( $params['duration_seconds'] ) ) : 0;
		$return_base   = isset( $params['return_url'] ) ? esc_url_raw( (string) $params['return_url'] ) : '';

		if ( '' === $pin || '' === $student_name ) {
			return new WP_Error(
				'gradenity_missing_fields',
				__( 'Please provide both the worksheet PIN and your name before submitting.', 'gradenity' ),
				array( 'status' => 400 )
			);
		}

		$worksheet = Gradenity_DB::get_worksheet_by_pin( $pin );

		if ( null === $worksheet || 'published' !== $worksheet['status'] ) {
			return new WP_Error(
				'gradenity_worksheet_unavailable',
				__( 'This worksheet is not accepting submissions right now.', 'gradenity' ),
				array( 'status' => 403 )
			);
		}

		$worksheet_id = absint( $worksheet['id'] );

		if ( self::is_rate_limited( $worksheet_id ) ) {
			return new WP_Error(
				'gradenity_rate_limited',
				__( 'Too many submissions from this connection in a short time. Please wait a moment and try again.', 'gradenity' ),
				array( 'status' => 429 )
			);
		}

		$questions = Gradenity_DB::get_worksheet_questions( $worksheet_id );
		$graded    = Gradenity_Grader::grade_submission( $worksheet, $questions, $answers_raw );

		$now_dt     = current_datetime();
		$started_dt = $duration_sec > 0 ? $now_dt->modify( '-' . $duration_sec . ' seconds' ) : $now_dt;

		$submission_payload = array(
			'student_user_id'  => get_current_user_id(),
			'student_name'     => $student_name,
			'student_class'    => $student_class,
			'total_score'      => $graded['total_score'],
			'max_score'        => $graded['max_score'],
			'percentage'       => $graded['percentage'],
			'final_grade'      => $graded['final_grade'],
			'grade_label'      => $graded['grade_label'],
			'tab_switches'     => $tab_switches,
			'away_seconds'     => $away_seconds,
			'duration_seconds' => $duration_sec,
			'grading_status'   => $graded['grading_status'],
			'started_at'       => $started_dt->format( 'Y-m-d H:i:s' ),
		);

		$saved = Gradenity_DB::save_submission_atomic( $worksheet_id, $submission_payload );

		if ( is_wp_error( $saved ) ) {
			return new WP_Error(
				$saved->get_error_code(),
				$saved->get_error_message(),
				array( 'status' => 400 )
			);
		}

		$submission_id = absint( $saved['submission_id'] );
		$review_token  = (string) $saved['review_token'];

		Gradenity_DB::save_submission_answers( $submission_id, $graded['answers'] );

		$review_base = self::resolve_safe_return_url( $return_base );
		$review_url  = add_query_arg(
			array(
				'gd_review' => rawurlencode( $review_token ),
			),
			remove_query_arg( array( 'gd_pin', 'gd_review' ), $review_base )
		);

		$settings_raw   = json_decode( (string) $worksheet['settings_json'], true );
		$settings       = is_array( $settings_raw ) ? $settings_raw : array();
		$show_immediate = ( 'practice' === $worksheet['mode'] ) || ! empty( $settings['show_review_answers'] );

		$response_data = array(
			'success'         => true,
			'mode'            => (string) $worksheet['mode'],
			'student_name'    => $student_name,
			'student_class'   => $student_class,
			'review_token'    => $review_token,
			'review_url'      => $review_url,
			'show_immediate'  => $show_immediate,
			'total_score'     => $graded['total_score'],
			'max_score'       => $graded['max_score'],
			'percentage'      => $graded['percentage'],
			'final_grade'     => $graded['final_grade'],
			'grade_label'     => $graded['grade_label'],
			'grading_status'  => $graded['grading_status'],
			'worksheet_title' => (string) $worksheet['title'],
		);

		return rest_ensure_response( $response_data );
	}

	/**
	 * Transforms a database question row into a student-safe payload with zero answer key exposure.
	 *
	 * @param array $row Question row from wp_gradenity_questions.
	 * @return array Student-safe question structure.
	 */
	private static function prepare_student_question( $row ) {
		$q_type     = isset( $row['question_type'] ) ? sanitize_key( $row['question_type'] ) : 'single_choice';
		$q_data_raw = isset( $row['question_data_json'] ) ? json_decode( (string) $row['question_data_json'], true ) : array();
		$q_data     = is_array( $q_data_raw ) ? $q_data_raw : array();

		$safe_data = array(
			'prompt' => isset( $q_data['prompt'] ) ? (string) $q_data['prompt'] : '',
		);

		if ( 'single_choice' === $q_type || 'multiple_choice' === $q_type ) {
			$options              = isset( $q_data['options'] ) && is_array( $q_data['options'] ) ? $q_data['options'] : array();
			$safe_data['options'] = array_values( array_map( 'strval', $options ) );
		} elseif ( 'pairing' === $q_type ) {
			$pairs       = isset( $q_data['pairs'] ) && is_array( $q_data['pairs'] ) ? $q_data['pairs'] : array();
			$left_items  = array();
			$right_items = array();

			foreach ( $pairs as $pair ) {
				if ( ! is_array( $pair ) ) {
					continue;
				}
				$left_items[]  = isset( $pair['left'] ) ? (string) $pair['left'] : '';
				$right_items[] = isset( $pair['right'] ) ? (string) $pair['right'] : '';
			}

			if ( count( $right_items ) > 1 ) {
				shuffle( $right_items );
			}

			$safe_data['left_items']    = $left_items;
			$safe_data['right_options'] = $right_items;
		} elseif ( 'fill_blank' === $q_type ) {
			$template              = isset( $q_data['template'] ) ? (string) $q_data['template'] : '';
			$segments              = preg_split( '/\[\[.*?\]\]/', $template );
			$safe_data['segments'] = is_array( $segments ) ? array_values( $segments ) : array( $template );
			$safe_data['blanks']   = max( 0, count( $safe_data['segments'] ) - 1 );
		}

		$safe_data = apply_filters( 'gradenity_prepare_student_question_data', $safe_data, $q_type, $q_data, $row );

		return array(
			'id'            => absint( $row['id'] ),
			'order_num'     => absint( $row['order_num'] ),
			'question_type' => $q_type,
			'points'        => floatval( $row['points'] ),
			'question_data' => $safe_data,
		);
	}

	/**
	 * Applies lightweight transient-based rate limiting to prevent submission flooding.
	 *
	 * @param int $worksheet_id Worksheet ID.
	 * @return bool True if client exceeded allowed submission rate.
	 */
	private static function is_rate_limited( $worksheet_id ) {
		$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key       = 'gradenity_rl_' . md5( $remote_ip . '|' . absint( $worksheet_id ) );
		$hits      = absint( get_transient( $key ) );

		// Allow up to 45 submissions per 5 minutes from a shared school NAT IP.
		if ( $hits >= 45 ) {
			return true;
		}

		set_transient( $key, $hits + 1, 5 * MINUTE_IN_SECONDS );

		return false;
	}

	/**
	 * Validates that a client-supplied return URL belongs to the current WordPress site.
	 *
	 * @param string $candidate Candidate URL from request body.
	 * @return string Safe local URL.
	 */
	private static function resolve_safe_return_url( $candidate ) {
		$fallback = Gradenity_Public::get_runner_base_url();

		if ( '' === $candidate ) {
			return $fallback;
		}

		$site_host      = wp_parse_url( $fallback, PHP_URL_HOST );
		$candidate_host = wp_parse_url( $candidate, PHP_URL_HOST );

		if ( ! empty( $site_host ) && ! empty( $candidate_host ) && strtolower( $site_host ) === strtolower( $candidate_host ) ) {
			return $candidate;
		}

		return $fallback;
	}
}
