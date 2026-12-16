<?php
/**
 * Public frontend controller: [gradenity_runner] shortcode, query vars, and review view.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradenity_Public
 *
 * Renders the frictionless student worksheet runner and encrypted review-token page.
 */
class Gradenity_Public {

	/**
	 * Registers frontend shortcode, query vars, and asset registration hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'query_vars', array( __CLASS__, 'register_query_vars' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 10 );
		add_action( 'save_post', array( __CLASS__, 'maybe_detect_runner_page_on_save' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_redirect_pin_or_review' ) );
		add_shortcode( 'gradenity_runner', array( __CLASS__, 'render_shortcode' ) );
	}

	/**
	 * Saves the runner page ID whenever a published page or post containing [gradenity_runner] is saved.
	 *
	 * @param int     $post_id Saved post ID.
	 * @param WP_Post $post    Saved post object.
	 * @return void
	 */
	public static function maybe_detect_runner_page_on_save( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}

		if ( ! is_object( $post ) || 'publish' !== $post->post_status ) {
			return;
		}

		if ( has_shortcode( (string) $post->post_content, 'gradenity_runner' ) ) {
			update_option( 'gradenity_runner_page_id', absint( $post_id ), false );
			wp_cache_delete( 'runner_page_id', Gradenity_DB::CACHE_GROUP );
		}
	}

	/**
	 * Resolves the published page or post ID containing the [gradenity_runner] shortcode.
	 *
	 * @return int Page/post ID or 0 if not found.
	 */
	public static function get_runner_page_id() {
		$saved_id = absint( get_option( 'gradenity_runner_page_id', 0 ) );

		if ( $saved_id > 0 && 'publish' === get_post_status( $saved_id ) ) {
			$saved_content = (string) get_post_field( 'post_content', $saved_id );
			if ( has_shortcode( $saved_content, 'gradenity_runner' ) ) {
				return $saved_id;
			}
		}

		$cached_id = wp_cache_get( 'runner_page_id', Gradenity_DB::CACHE_GROUP );

		if ( false !== $cached_id ) {
			return absint( $cached_id );
		}

		$query = new WP_Query(
			array(
				'post_type'              => array( 'page', 'post' ),
				'post_status'            => 'publish',
				's'                      => 'gradenity_runner',
				'posts_per_page'         => 10,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);

		$found_id = 0;

		if ( ! empty( $query->posts ) ) {
			foreach ( $query->posts as $candidate ) {
				if ( is_object( $candidate ) && has_shortcode( (string) $candidate->post_content, 'gradenity_runner' ) ) {
					$found_id = absint( $candidate->ID );
					break;
				}
			}
		}

		wp_cache_set( 'runner_page_id', $found_id, Gradenity_DB::CACHE_GROUP, $found_id > 0 ? 600 : 120 );

		return $found_id;
	}

	/**
	 * Returns the base URL of the page hosting the [gradenity_runner] shortcode.
	 *
	 * @return string Runner page permalink or site home URL fallback.
	 */
	public static function get_runner_base_url() {
		$page_id     = self::get_runner_page_id();
		$default_url = $page_id > 0 ? get_permalink( $page_id ) : home_url( '/' );

		if ( ! is_string( $default_url ) || '' === $default_url ) {
			$default_url = home_url( '/' );
		}

		return apply_filters( 'gradenity_student_runner_base_url', $default_url );
	}

	/**
	 * Redirects homepage or non-runner ?gd_pin= / ?gd_review= links to the actual runner page.
	 *
	 * @return void
	 */
	public static function maybe_redirect_pin_or_review() {
		$pin    = sanitize_text_field( (string) get_query_var( 'gd_pin', '' ) );
		$review = sanitize_text_field( (string) get_query_var( 'gd_review', '' ) );

		if ( '' === $pin && '' === $review ) {
			return;
		}

		$runner_page_id = self::get_runner_page_id();

		if ( 0 === $runner_page_id ) {
			return;
		}

		if ( is_singular() ) {
			$current_id = absint( get_queried_object_id() );

			if ( $current_id === $runner_page_id ) {
				return;
			}

			if ( $current_id > 0 && has_shortcode( (string) get_post_field( 'post_content', $current_id ), 'gradenity_runner' ) ) {
				return;
			}
		}

		$target_url = get_permalink( $runner_page_id );

		if ( ! is_string( $target_url ) || '' === $target_url ) {
			return;
		}

		$args = array();

		if ( '' !== $pin ) {
			$args['gd_pin'] = rawurlencode( $pin );
		}

		if ( '' !== $review ) {
			$args['gd_review'] = rawurlencode( $review );
		}

		wp_safe_redirect( add_query_arg( $args, $target_url ) );
		exit;
	}

	/**
	 * Registers public read-only query variables for PIN entry and review links.
	 *
	 * @param array $vars Existing WordPress public query variables.
	 * @return array Updated query variables list.
	 */
	public static function register_query_vars( $vars ) {
		$vars[] = 'gd_pin';
		$vars[] = 'gd_review';
		return $vars;
	}

	/**
	 * Registers runner stylesheet and script (enqueued only when shortcode renders).
	 *
	 * @return void
	 */
	public static function register_assets() {
		wp_register_style(
			'gradenity-runner',
			GRADENITY_PLUGIN_URL . 'assets/css/gradenity-runner.css',
			array( 'gradenity-design-system' ),
			GRADENITY_VERSION
		);

		wp_register_script(
			'gradenity-runner',
			GRADENITY_PLUGIN_URL . 'assets/js/gradenity-runner.js',
			array(),
			GRADENITY_VERSION,
			true
		);
	}

	/**
	 * Renders either the student review page (?gd_review=...) or the interactive runner.
	 *
	 * @param array $atts Shortcode attributes (optional 'pin').
	 * @return string Rendered HTML output.
	 */
	public static function render_shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'pin' => '',
			),
			$atts,
			'gradenity_runner'
		);

		wp_enqueue_style(
			'gradenity-design-system',
			GRADENITY_PLUGIN_URL . 'assets/css/gradenity-design-system.css',
			array(),
			GRADENITY_VERSION
		);

		wp_enqueue_style(
			'gradenity-runner',
			GRADENITY_PLUGIN_URL . 'assets/css/gradenity-runner.css',
			array( 'gradenity-design-system' ),
			GRADENITY_VERSION
		);

		$gradenity_review_token = sanitize_text_field( (string) get_query_var( 'gd_review', '' ) );

		if ( '' !== $gradenity_review_token ) {
			return self::render_review_view( $gradenity_review_token );
		}

		$gradenity_url_pin = sanitize_text_field( (string) get_query_var( 'gd_pin', '' ) );
		$gradenity_pin     = '' !== $gradenity_url_pin ? strtoupper( $gradenity_url_pin ) : strtoupper( sanitize_text_field( (string) $atts['pin'] ) );

		wp_enqueue_script(
			'gradenity-runner',
			GRADENITY_PLUGIN_URL . 'assets/js/gradenity-runner.js',
			array(),
			GRADENITY_VERSION,
			true
		);
		wp_localize_script(
			'gradenity-runner',
			'gradenityRunnerConfig',
			array(
				'restBase'   => esc_url_raw( rest_url( 'gradenity/v1' ) ),
				'initialPin' => $gradenity_pin,
				'i18n'       => array(
					'loading'            => __( 'Loading worksheet...', 'gradenity' ),
					'enterPinError'      => __( 'Please enter the worksheet PIN code.', 'gradenity' ),
					'enterNameError'     => __( 'Please enter your full name to begin.', 'gradenity' ),
					'networkError'       => __( 'Could not reach the server. Your answers are safely saved in this browser — please try again.', 'gradenity' ),
					'question'           => __( 'Question', 'gradenity' ),
					'points'             => __( 'pts', 'gradenity' ),
					'trueLabel'          => __( 'True', 'gradenity' ),
					'falseLabel'         => __( 'False', 'gradenity' ),
					'shortPlaceholder'   => __( 'Type your answer here...', 'gradenity' ),
					'blankPlaceholder'   => __( 'Fill in...', 'gradenity' ),
					'chooseMatch'        => __( '— Select match —', 'gradenity' ),
					'submitLabel'        => __( 'Submit Worksheet', 'gradenity' ),
					'submitting'         => __( 'Submitting...', 'gradenity' ),
					'confirmSubmit'      => __( 'Are you ready to submit your answers?', 'gradenity' ),
					'timeRemaining'      => __( 'Time left:', 'gradenity' ),
					'timeUpSubmitting'   => __( 'Time is up. Submitting your saved answers automatically...', 'gradenity' ),
					'antiCheatNotice'    => __( 'Exam mode active: switching tabs or leaving this window is recorded for your teacher.', 'gradenity' ),
					'tabSwitchRecorded'  => __( 'Window focus change noted. Please stay on this worksheet until you finish.', 'gradenity' ),
					'savedLocally'       => __( 'Progress saved automatically in this browser.', 'gradenity' ),
					'restoredLocally'    => __( 'Previous in-progress answers were restored.', 'gradenity' ),
					'submittedHeading'   => __( 'Worksheet submitted calmly.', 'gradenity' ),
					'examPendingNote'    => __( 'Your answers have been safely recorded. Save your personal review link below to check your graded worksheet later.', 'gradenity' ),
					'practiceScoreLabel' => __( 'Your Score', 'gradenity' ),
					'gradeLabel'         => __( 'Grade', 'gradenity' ),
					'reviewLinkLabel'    => __( 'Your Personal Review Link', 'gradenity' ),
					'reviewCodeLabel'    => __( 'Review Token', 'gradenity' ),
					'openReviewBtn'      => __( 'Open Graded Review', 'gradenity' ),
					'copyBtn'            => __( 'Copy Link', 'gradenity' ),
					'copiedBtn'          => __( 'Copied!', 'gradenity' ),
					'answeredProgress'   => __( 'Answered:', 'gradenity' ),
					'practiceModeBadge'  => __( 'Practice Mode', 'gradenity' ),
					'examModeBadge'      => __( 'Exam Mode', 'gradenity' ),
					'unlimitedTime'      => __( 'No time limit', 'gradenity' ),
					'minutesShort'       => __( 'min', 'gradenity' ),
					'questionsWord'      => __( 'questions', 'gradenity' ),
				),
			)
		);

		ob_start();
		require GRADENITY_PLUGIN_DIR . 'public/views/student-runner.php';
		return (string) ob_get_clean();
	}

	/**
	 * Loads submission data by review token and renders the student review view.
	 *
	 * @param string $review_token 64-char hexadecimal review token.
	 * @return string Rendered HTML output.
	 */
	private static function render_review_view( $review_token ) {
		$gradenity_submission   = null;
		$gradenity_worksheet    = null;
		$gradenity_questions    = array();
		$gradenity_answers_map  = array();
		$gradenity_show_answers = false;

		if ( 1 === preg_match( '/^[a-f0-9]{64}$/i', $review_token ) ) {
			$gradenity_submission = Gradenity_DB::get_submission_by_review_token( strtolower( $review_token ) );
		}

		if ( is_array( $gradenity_submission ) ) {
			$ws_id               = absint( $gradenity_submission['worksheet_id'] );
			$gradenity_worksheet = Gradenity_DB::get_worksheet( $ws_id );

			if ( is_array( $gradenity_worksheet ) ) {
				$gradenity_questions = Gradenity_DB::get_worksheet_questions( $ws_id );
				$raw_answers         = Gradenity_DB::get_submission_answers( absint( $gradenity_submission['id'] ) );

				foreach ( $raw_answers as $ans_row ) {
					$gradenity_answers_map[ absint( $ans_row['question_id'] ) ] = $ans_row;
				}

				$settings_raw           = json_decode( (string) $gradenity_worksheet['settings_json'], true );
				$settings               = is_array( $settings_raw ) ? $settings_raw : array();
				$gradenity_show_answers = ( 'practice' === $gradenity_worksheet['mode'] )
					|| ! empty( $settings['show_review_answers'] )
					|| ( 'approved' === $gradenity_submission['grading_status'] );
			}
		}

		ob_start();
		require GRADENITY_PLUGIN_DIR . 'public/views/student-review.php';
		return (string) ob_get_clean();
	}

	/**
	 * Formats a student's or answer key's JSON answer into readable plain text for review.
	 *
	 * @param string $q_type Question type.
	 * @param array  $q_data Decoded question data.
	 * @param mixed  $value  Decoded student answer or answer key array.
	 * @param bool   $is_key Whether formatting an answer key (true) or student answer (false).
	 * @return string Human-readable formatted answer.
	 */
	public static function format_answer_for_review( $q_type, $q_data, $value, $is_key = false ) {
		if ( null === $value || '' === $value ) {
			return __( 'No answer provided', 'gradenity' );
		}

		$options = isset( $q_data['options'] ) && is_array( $q_data['options'] ) ? $q_data['options'] : array();

		if ( 'single_choice' === $q_type ) {
			$idx = $is_key && is_array( $value ) && isset( $value['correct_index'] )
				? absint( $value['correct_index'] )
				: ( is_numeric( $value ) ? absint( $value ) : -1 );

			return isset( $options[ $idx ] ) ? (string) $options[ $idx ] : __( 'No answer provided', 'gradenity' );
		}

		if ( 'multiple_choice' === $q_type ) {
			$indices = $is_key && is_array( $value ) && isset( $value['correct_indices'] )
				? $value['correct_indices']
				: ( is_array( $value ) ? $value : array() );

			$labels = array();
			foreach ( $indices as $idx ) {
				$i = absint( $idx );
				if ( isset( $options[ $i ] ) ) {
					$labels[] = (string) $options[ $i ];
				}
			}

			return ! empty( $labels ) ? implode( ', ', $labels ) : __( 'No answer provided', 'gradenity' );
		}

		if ( 'true_false' === $q_type ) {
			$flag = $is_key && is_array( $value ) ? ! empty( $value['correct_bool'] ) : (bool) $value;
			return $flag ? __( 'True', 'gradenity' ) : __( 'False', 'gradenity' );
		}

		if ( 'short_text' === $q_type ) {
			if ( $is_key && is_array( $value ) && isset( $value['accepted'] ) && is_array( $value['accepted'] ) ) {
				return implode( ' / ', array_map( 'strval', $value['accepted'] ) );
			}
			return is_scalar( $value ) ? (string) $value : __( 'No answer provided', 'gradenity' );
		}

		if ( 'pairing' === $q_type ) {
			$pairs = isset( $q_data['pairs'] ) && is_array( $q_data['pairs'] ) ? $q_data['pairs'] : array();
			$lines = array();

			if ( $is_key ) {
				foreach ( $pairs as $pair ) {
					if ( is_array( $pair ) ) {
						$left    = isset( $pair['left'] ) ? (string) $pair['left'] : '';
						$right   = isset( $pair['right'] ) ? (string) $pair['right'] : '';
						$lines[] = $left . ' → ' . $right;
					}
				}
			} elseif ( is_array( $value ) ) {
				$pairs_count = count( $pairs );
				for ( $i = 0; $i < $pairs_count; $i++ ) {
					$left    = isset( $pairs[ $i ]['left'] ) ? (string) $pairs[ $i ]['left'] : '';
					$chosen  = isset( $value[ $i ] ) && is_scalar( $value[ $i ] ) && '' !== (string) $value[ $i ]
						? (string) $value[ $i ]
						: '—';
					$lines[] = $left . ' → ' . $chosen;
				}
			}

			return ! empty( $lines ) ? implode( ' | ', $lines ) : __( 'No answer provided', 'gradenity' );
		}

		if ( 'fill_blank' === $q_type ) {
			$items = $is_key && is_array( $value ) && isset( $value['blanks'] ) && is_array( $value['blanks'] )
				? $value['blanks']
				: ( is_array( $value ) ? $value : array() );

			$formatted = array();
			foreach ( $items as $slot ) {
				$formatted[] = '' !== (string) $slot ? (string) $slot : '—';
			}

			return ! empty( $formatted ) ? implode( ', ', $formatted ) : __( 'No answer provided', 'gradenity' );
		}

		$fallback = is_scalar( $value ) ? (string) $value : '';

		return apply_filters( 'gradenity_format_review_answer', $fallback, $q_type, $q_data, $value, $is_key );
	}
}
