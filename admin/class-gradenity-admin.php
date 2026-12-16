<?php
/**
 * Admin controller: menu registration, scoped assets, POST handlers, and App Shell routing.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradenity_Admin
 *
 * Manages the Gradenity Teacher Workspace inside wp-admin.
 */
class Gradenity_Admin {

	/**
	 * Admin page hook suffix returned by add_menu_page().
	 *
	 * @var string
	 */
	private static $page_hook = '';

	/**
	 * Registers admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_gradenity_save_worksheet', array( __CLASS__, 'handle_save_worksheet' ) );
		add_action( 'admin_post_gradenity_delete_worksheet', array( __CLASS__, 'handle_delete_worksheet' ) );
		add_action( 'admin_post_gradenity_override_submission', array( __CLASS__, 'handle_override_submission' ) );
	}

	/**
	 * Registers the top-level Gradenity menu item in WordPress admin.
	 *
	 * @return void
	 */
	public static function register_menu() {
		self::$page_hook = add_menu_page(
			__( 'Gradenity', 'gradenity' ),
			__( 'Gradenity', 'gradenity' ),
			'edit_posts',
			'gradenity',
			array( __CLASS__, 'render_admin_page' ),
			'dashicons-yes-alt',
			26
		);
	}

	/**
	 * Enqueues admin styles and builder scripts strictly on the Gradenity admin screen.
	 *
	 * @param string $hook_suffix Current WordPress admin screen hook suffix.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( '' === self::$page_hook || $hook_suffix !== self::$page_hook ) {
			return;
		}

		self::enqueue_workspace_assets();
	}

	/**
	 * Enqueues all Gradenity Teacher Workspace stylesheets and scripts (admin or frontend portal).
	 *
	 * @return void
	 */
	public static function enqueue_workspace_assets() {
		wp_enqueue_style( 'dashicons' );

		wp_enqueue_style(
			'gradenity-design-system',
			GRADENITY_PLUGIN_URL . 'assets/css/gradenity-design-system.css',
			array(),
			GRADENITY_VERSION
		);

		wp_enqueue_style(
			'gradenity-admin',
			GRADENITY_PLUGIN_URL . 'assets/css/gradenity-admin.css',
			array( 'gradenity-design-system' ),
			GRADENITY_VERSION
		);

		wp_enqueue_script(
			'gradenity-builder',
			GRADENITY_PLUGIN_URL . 'assets/js/gradenity-builder.js',
			array(),
			GRADENITY_VERSION,
			true
		);

		wp_localize_script(
			'gradenity-builder',
			'gradenityBuilderConfig',
			array(
				'i18n'           => array(
					'question'       => __( 'Question', 'gradenity' ),
					'points'         => __( 'Points', 'gradenity' ),
					'promptLabel'    => __( 'Question prompt', 'gradenity' ),
					'addOption'      => __( 'Add option', 'gradenity' ),
					'remove'         => __( 'Remove', 'gradenity' ),
					'correctAnswer'  => __( 'Correct', 'gradenity' ),
					'trueLabel'      => __( 'True', 'gradenity' ),
					'falseLabel'     => __( 'False', 'gradenity' ),
					'acceptedHint'   => __( 'Accepted answers (one per line)', 'gradenity' ),
					'caseSensitive'  => __( 'Case-sensitive matching', 'gradenity' ),
					'pairLeft'       => __( 'Left item', 'gradenity' ),
					'pairRight'      => __( 'Matching right item', 'gradenity' ),
					'addPair'        => __( 'Add pair', 'gradenity' ),
					'blankLabel'     => __( 'Text with blanks', 'gradenity' ),
					'blankHint'      => __( 'Use [[answer]] to mark blanks. Example: The capital of Hungary is [[Budapest]].', 'gradenity' ),
					'detectedBlanks' => __( 'Detected blanks:', 'gradenity' ),
					'noBlanksYet'    => __( 'No [[blanks]] marked yet.', 'gradenity' ),
					'explanation'    => __( 'Explanation shown during student review (optional)', 'gradenity' ),
					'moveUp'         => __( 'Move up', 'gradenity' ),
					'moveDown'       => __( 'Move down', 'gradenity' ),
					'confirmRemove'  => __( 'Remove this question?', 'gradenity' ),
					'emptyQuestions' => __( 'Add your first question using the question type buttons below.', 'gradenity' ),
					'copied'         => __( 'Copied!', 'gradenity' ),
					'typeLabels'     => array(
						'single_choice'   => __( 'Single Choice', 'gradenity' ),
						'multiple_choice' => __( 'Multiple Choice', 'gradenity' ),
						'true_false'      => __( 'True / False', 'gradenity' ),
						'short_text'      => __( 'Short Answer', 'gradenity' ),
						'pairing'         => __( 'Matching Pairs', 'gradenity' ),
						'fill_blank'      => __( 'Fill in the Blanks', 'gradenity' ),
					),
				),
				'gradingPresets' => self::get_grading_presets(),
			)
		);

		wp_enqueue_style(
			'gradenity-gradebook',
			GRADENITY_PLUGIN_URL . 'assets/css/gradenity-gradebook.css',
			array( 'gradenity-admin' ),
			GRADENITY_VERSION
		);

		wp_enqueue_script(
			'gradenity-gradebook',
			GRADENITY_PLUGIN_URL . 'assets/js/gradenity-gradebook.js',
			array(),
			GRADENITY_VERSION,
			true
		);

		$gradebook_i18n = array(
			'statusApproved'      => __( 'Approved', 'gradenity' ),
			'statusNeedsReview'   => __( 'Needs Review', 'gradenity' ),
			'statusAutoGraded'    => __( 'Auto-Graded', 'gradenity' ),
			'statusCorrect'       => __( 'Correct', 'gradenity' ),
			'statusPartial'       => __( 'Partial credit', 'gradenity' ),
			'statusIncorrect'     => __( 'Incorrect', 'gradenity' ),
			'noMatchingRows'      => __( 'No submissions match this filter.', 'gradenity' ),
			'tabSwitches'         => __( 'tab', 'gradenity' ),
			'inspectOverride'     => __( 'Inspect / Override', 'gradenity' ),
			'reviewBtn'           => __( 'Review', 'gradenity' ),
			'enteredWord'         => __( 'entered', 'gradenity' ),
			'studentAnswerLabel'  => __( 'Student answer:', 'gradenity' ),
			'expectedAnswerLabel' => __( 'Expected answer:', 'gradenity' ),
		);

		wp_localize_script(
			'gradenity-gradebook',
			'gradenityGradebookConfig',
			array(
				'i18n' => $gradebook_i18n,
			)
		);
	}

	/**
	 * Returns default Hungarian and international percentage grading scale presets.
	 *
	 * @return array Preset grading scales.
	 */
	public static function get_grading_presets() {
		return array(
			'hu_5' => array(
				'label' => __( 'Hungarian 1-5 Scale (85/70/55/40%)', 'gradenity' ),
				'bands' => array(
					array(
						'min'   => 85,
						'grade' => '5',
						'label' => __( 'Excellent (5)', 'gradenity' ),
					),
					array(
						'min'   => 70,
						'grade' => '4',
						'label' => __( 'Good (4)', 'gradenity' ),
					),
					array(
						'min'   => 55,
						'grade' => '3',
						'label' => __( 'Satisfactory (3)', 'gradenity' ),
					),
					array(
						'min'   => 40,
						'grade' => '2',
						'label' => __( 'Pass (2)', 'gradenity' ),
					),
					array(
						'min'   => 0,
						'grade' => '1',
						'label' => __( 'Fail (1)', 'gradenity' ),
					),
				),
			),
			'intl' => array(
				'label' => __( 'International A-F Scale (90/80/70/60%)', 'gradenity' ),
				'bands' => array(
					array(
						'min'   => 90,
						'grade' => 'A',
						'label' => __( 'Grade A', 'gradenity' ),
					),
					array(
						'min'   => 80,
						'grade' => 'B',
						'label' => __( 'Grade B', 'gradenity' ),
					),
					array(
						'min'   => 70,
						'grade' => 'C',
						'label' => __( 'Grade C', 'gradenity' ),
					),
					array(
						'min'   => 60,
						'grade' => 'D',
						'label' => __( 'Grade D', 'gradenity' ),
					),
					array(
						'min'   => 0,
						'grade' => 'F',
						'label' => __( 'Grade F', 'gradenity' ),
					),
				),
			),
		);
	}

	/**
	 * Returns the strict wp_kses() whitelist for inline SVG QR codes.
	 *
	 * @return array Allowed SVG elements and attributes.
	 */
	public static function get_allowed_svg_tags() {
		return array(
			'svg'  => array(
				'xmlns'      => true,
				'viewbox'    => true,
				'width'      => true,
				'height'     => true,
				'role'       => true,
				'aria-label' => true,
				'class'      => true,
			),
			'rect' => array(
				'width'  => true,
				'height' => true,
				'x'      => true,
				'y'      => true,
				'fill'   => true,
			),
			'path' => array(
				'd'    => true,
				'fill' => true,
			),
		);
	}

	/**
	 * Builds a nonce-signed internal navigation URL for the Gradenity admin screen.
	 *
	 * @param array $args Whitelisted query arguments ('view', 'worksheet_id', 'gd_msg').
	 * @return string Signed admin URL.
	 */
	public static function get_nav_url( $args = array() ) {
		$base_url      = apply_filters( 'gradenity_workspace_base_url', admin_url( 'admin.php' ) );
		$is_admin_base = ( false !== strpos( (string) $base_url, 'admin.php' ) );
		$query         = $is_admin_base ? array( 'page' => 'gradenity' ) : array();

		$allowed_keys = array( 'view', 'worksheet_id', 'gd_msg' );

		foreach ( $allowed_keys as $key ) {
			if ( isset( $args[ $key ] ) && '' !== $args[ $key ] ) {
				$query[ $key ] = $args[ $key ];
			}
		}

		$query['_gd_nav'] = wp_create_nonce( 'gradenity_admin_nav' );

		return add_query_arg( $query, $base_url );
	}

	/**
	 * Returns the localized Pro landing page URL and CTA label (gradenity.hu for Hungarian, gradenity.com otherwise).
	 *
	 * @return array Associative array with 'url' and 'cta'.
	 */
	public static function get_pro_site_info() {
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		$is_hu  = ( 0 === strpos( strtolower( (string) $locale ), 'hu' ) );

		if ( $is_hu ) {
			return array(
				'url' => 'https://gradenity.hu',
				'cta' => __( 'Learn more on Gradenity.hu →', 'gradenity' ),
			);
		}

		return array(
			'url' => 'https://gradenity.com',
			'cta' => __( 'Learn more on Gradenity.com →', 'gradenity' ),
		);
	}

	/**
	 * Builds the student entry URL for a worksheet's access PIN.
	 *
	 * @param string $access_pin Worksheet access PIN.
	 * @return string Student runner URL with PIN parameter.
	 */
	public static function get_student_pin_url( $access_pin ) {
		$base_url = Gradenity_Public::get_runner_base_url();

		return add_query_arg(
			array(
				'gd_pin' => rawurlencode( sanitize_text_field( $access_pin ) ),
			),
			$base_url
		);
	}

	/**
	 * Renders the full-screen Gradenity Teacher Workspace (App Shell & Builder routing).
	 *
	 * @return void
	 */
	public static function render_admin_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to access Gradenity.', 'gradenity' ) );
		}

		$gradenity_teacher_id   = get_current_user_id();
		$gradenity_view         = 'dashboard';
		$gradenity_worksheet_id = 0;
		$gradenity_msg          = '';

		$nav_nonce = isset( $_GET['_gd_nav'] ) ? sanitize_text_field( wp_unslash( $_GET['_gd_nav'] ) ) : '';

		if ( '' !== $nav_nonce && wp_verify_nonce( $nav_nonce, 'gradenity_admin_nav' ) ) {
			$requested_view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'dashboard';

			$allowed_views = array( 'dashboard', 'builder', 'gradebook', 'help' );

			if ( in_array( $requested_view, $allowed_views, true ) ) {
				$gradenity_view = $requested_view;
			}

			$gradenity_worksheet_id = isset( $_GET['worksheet_id'] ) ? absint( wp_unslash( $_GET['worksheet_id'] ) ) : 0;
			$gradenity_msg          = isset( $_GET['gd_msg'] ) ? sanitize_key( wp_unslash( $_GET['gd_msg'] ) ) : '';
		}

		$gradenity_svg_allowed = self::get_allowed_svg_tags();

		if ( 'builder' === $gradenity_view ) {
			$gradenity_worksheet = null;
			$gradenity_questions = array();

			if ( $gradenity_worksheet_id > 0 ) {
				$gradenity_worksheet = Gradenity_DB::get_worksheet( $gradenity_worksheet_id, $gradenity_teacher_id );

				if ( null !== $gradenity_worksheet ) {
					$gradenity_questions = Gradenity_DB::get_worksheet_questions( $gradenity_worksheet_id );
				}
			}

			$gradenity_presets = self::get_grading_presets();
			require GRADENITY_PLUGIN_DIR . 'admin/views/builder.php';
			return;
		}

		if ( 'gradebook' === $gradenity_view ) {
			$gradenity_worksheet          = null;
			$gradenity_submissions        = array();
			$gradenity_question_stats     = array();
			$gradenity_submission_answers = array();

			if ( $gradenity_worksheet_id > 0 ) {
				$gradenity_worksheet = Gradenity_DB::get_worksheet( $gradenity_worksheet_id, $gradenity_teacher_id );

				if ( null !== $gradenity_worksheet ) {
					$gradenity_submissions    = self::sort_submissions_abc( Gradenity_DB::get_worksheet_submissions( $gradenity_worksheet_id ) );
					$gradenity_question_stats = Gradenity_DB::get_worksheet_question_stats( $gradenity_worksheet_id );
					$gradenity_ws_questions   = Gradenity_DB::get_worksheet_questions( $gradenity_worksheet_id );
					$gradenity_q_map          = array();

					foreach ( $gradenity_ws_questions as $gradenity_q_item ) {
						$gradenity_q_map[ absint( $gradenity_q_item['id'] ) ] = $gradenity_q_item;
					}

					foreach ( $gradenity_submissions as $gradenity_sub_item ) {
						$gradenity_sid    = absint( $gradenity_sub_item['id'] );
						$gradenity_a_rows = Gradenity_DB::get_submission_answers( $gradenity_sid );
						$gradenity_pack   = array();

						foreach ( $gradenity_a_rows as $gradenity_a_row ) {
							$gradenity_qid = absint( $gradenity_a_row['question_id'] );

							if ( ! isset( $gradenity_q_map[ $gradenity_qid ] ) ) {
								continue;
							}

							$gradenity_q_obj  = $gradenity_q_map[ $gradenity_qid ];
							$gradenity_q_type = (string) $gradenity_q_obj['question_type'];
							$gradenity_qd     = json_decode( (string) $gradenity_q_obj['question_data_json'], true );
							$gradenity_ak     = json_decode( (string) $gradenity_q_obj['answer_key_json'], true );
							$gradenity_stu    = json_decode( (string) $gradenity_a_row['student_answer_json'], true );
							$gradenity_qd     = is_array( $gradenity_qd ) ? $gradenity_qd : array();
							$gradenity_ak     = is_array( $gradenity_ak ) ? $gradenity_ak : array();

							$gradenity_pack_item = array(
								'answer_id'          => absint( $gradenity_a_row['id'] ),
								'question_id'        => $gradenity_qid,
								'question_type'      => $gradenity_q_type,
								'prompt'             => isset( $gradenity_qd['prompt'] ) ? (string) $gradenity_qd['prompt'] : '',
								'is_correct'         => absint( $gradenity_a_row['is_correct'] ),
								'points_awarded'     => floatval( $gradenity_a_row['points_awarded'] ),
								'max_points'         => floatval( $gradenity_q_obj['points'] ),
								'student_formatted'  => Gradenity_Public::format_answer_for_review( $gradenity_q_type, $gradenity_qd, $gradenity_stu, false ),
								'expected_formatted' => Gradenity_Public::format_answer_for_review( $gradenity_q_type, $gradenity_qd, $gradenity_ak, true ),
							);

							$gradenity_pack[] = $gradenity_pack_item;
						}

						$gradenity_submission_answers[ $gradenity_sid ] = $gradenity_pack;
					}
				}
			}

			require GRADENITY_PLUGIN_DIR . 'admin/views/gradebook.php';
			return;
		}

		if ( 'help' === $gradenity_view ) {
			require GRADENITY_PLUGIN_DIR . 'admin/views/help.php';
			return;
		}

		$gradenity_worksheets = Gradenity_DB::get_teacher_worksheets( $gradenity_teacher_id, '', 100, 0 );
		require GRADENITY_PLUGIN_DIR . 'admin/views/app-shell.php';
	}

	/**
	 * Sorts submissions alphabetically by student_name using Hungarian locale collation when available.
	 *
	 * @param array $submissions List of submission rows.
	 * @return array Sorted submission rows.
	 */
	public static function sort_submissions_abc( $submissions ) {
		if ( ! is_array( $submissions ) || count( $submissions ) < 2 ) {
			return is_array( $submissions ) ? $submissions : array();
		}

		$collator = class_exists( 'Collator' ) ? new Collator( 'hu_HU' ) : null;

		usort(
			$submissions,
			function ( $a, $b ) use ( $collator ) {
				$name_a = isset( $a['student_name'] ) ? trim( (string) $a['student_name'] ) : '';
				$name_b = isset( $b['student_name'] ) ? trim( (string) $b['student_name'] ) : '';

				if ( null !== $collator ) {
					$cmp = $collator->compare( $name_a, $name_b );
					if ( false !== $cmp ) {
						return (int) $cmp;
					}
				}

				$map = array(
					'Á' => 'A',
					'á' => 'a',
					'É' => 'E',
					'é' => 'e',
					'Í' => 'I',
					'í' => 'i',
					'Ó' => 'O',
					'ó' => 'o',
					'Ö' => 'O',
					'ö' => 'o',
					'Ő' => 'O',
					'ő' => 'o',
					'Ú' => 'U',
					'ú' => 'u',
					'Ü' => 'U',
					'ü' => 'u',
					'Ű' => 'U',
					'ű' => 'u',
				);

				return strnatcasecmp( strtr( $name_a, $map ), strtr( $name_b, $map ) );
			}
		);

		return $submissions;
	}

	/**
	 * Handles POST manual score override and teacher comment update from the Gradebook modal.
	 *
	 * @return void
	 */
	public static function handle_override_submission() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to override scores.', 'gradenity' ) );
		}

		check_admin_referer( 'gradenity_override_submission_action', 'gradenity_override_nonce' );

		$teacher_id    = get_current_user_id();
		$worksheet_id  = isset( $_POST['worksheet_id'] ) ? absint( wp_unslash( $_POST['worksheet_id'] ) ) : 0;
		$submission_id = isset( $_POST['submission_id'] ) ? absint( wp_unslash( $_POST['submission_id'] ) ) : 0;
		$comment       = isset( $_POST['teacher_comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['teacher_comment'] ) ) : '';
		$raw_points    = isset( $_POST['override_points_json'] ) ? sanitize_text_field( wp_unslash( $_POST['override_points_json'] ) ) : '{}';

		$decoded_points = json_decode( $raw_points, true );
		$clean_points   = array();

		if ( is_array( $decoded_points ) ) {
			foreach ( $decoded_points as $ans_id => $pts ) {
				$aid = absint( $ans_id );
				if ( $aid > 0 ) {
					$clean_points[ $aid ] = max( 0.00, round( floatval( $pts ), 2 ) );
				}
			}
		}

		$saved = false;

		if ( $submission_id > 0 ) {
			$saved = Gradenity_DB::override_submission_scores( $submission_id, $teacher_id, $clean_points, $comment );
		}

		wp_safe_redirect(
			self::get_nav_url(
				array(
					'view'         => 'gradebook',
					'worksheet_id' => $worksheet_id,
					'gd_msg'       => $saved ? 'override_saved' : 'override_error',
				)
			)
		);
		exit;
	}

	/**
	 * Handles POST creation and updating of a worksheet and its questions.
	 *
	 * @return void
	 */
	public static function handle_save_worksheet() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to save worksheets.', 'gradenity' ) );
		}

		check_admin_referer( 'gradenity_save_worksheet_action', 'gradenity_save_nonce' );

		$teacher_id   = get_current_user_id();
		$worksheet_id = isset( $_POST['worksheet_id'] ) ? absint( wp_unslash( $_POST['worksheet_id'] ) ) : 0;
		$title        = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$description  = isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '';
		$subject      = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$grade_level  = isset( $_POST['grade_level'] ) ? sanitize_text_field( wp_unslash( $_POST['grade_level'] ) ) : '';
		$mode         = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'practice';
		$status       = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : 'draft';
		$time_limit   = isset( $_POST['time_limit_minutes'] ) ? absint( wp_unslash( $_POST['time_limit_minutes'] ) ) : 0;
		$shuffle      = isset( $_POST['shuffle_questions'] ) ? 1 : 0;
		$show_answers = isset( $_POST['show_review_answers'] ) ? 1 : 0;

		if ( '' === $title ) {
			$title = __( 'Untitled Worksheet', 'gradenity' );
		}

		$raw_scale     = isset( $_POST['grading_scale_json'] ) ? sanitize_text_field( wp_unslash( $_POST['grading_scale_json'] ) ) : '';
		$grading_scale = self::sanitize_grading_scale_json( $raw_scale );

		$raw_questions = isset( $_POST['questions_json'] ) ? sanitize_textarea_field( wp_unslash( $_POST['questions_json'] ) ) : '[]';
		$questions     = self::sanitize_questions_json( $raw_questions );

		$payload = array(
			'title'              => $title,
			'description'        => $description,
			'subject'            => $subject,
			'grade_level'        => $grade_level,
			'mode'               => $mode,
			'status'             => $status,
			'time_limit_minutes' => $time_limit,
			'grading_scale'      => $grading_scale,
			'settings'           => array(
				'shuffle_questions'   => $shuffle,
				'show_review_answers' => $show_answers,
			),
		);

		if ( $worksheet_id > 0 ) {
			$updated = Gradenity_DB::update_worksheet( $worksheet_id, $teacher_id, $payload );

			if ( is_wp_error( $updated ) || ! $updated ) {
				$err_code = 'save_error';

				wp_safe_redirect(
					self::get_nav_url(
						array(
							'view'   => 'dashboard',
							'gd_msg' => $err_code,
						)
					)
				);
				exit;
			}
		} else {
			$created = Gradenity_DB::create_worksheet( $teacher_id, $payload );

			if ( is_wp_error( $created ) ) {
				$err_code = 'save_error';

				wp_safe_redirect(
					self::get_nav_url(
						array(
							'view'   => 'dashboard',
							'gd_msg' => $err_code,
						)
					)
				);
				exit;
			}

			$worksheet_id = absint( $created );
		}

		Gradenity_DB::replace_worksheet_questions( $worksheet_id, $teacher_id, $questions );

		wp_safe_redirect(
			self::get_nav_url(
				array(
					'view'         => 'builder',
					'worksheet_id' => $worksheet_id,
					'gd_msg'       => 'saved',
				)
			)
		);
		exit;
	}

	/**
	 * Handles POST deletion of a teacher-owned worksheet.
	 *
	 * @return void
	 */
	public static function handle_delete_worksheet() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You do not have permission to delete worksheets.', 'gradenity' ) );
		}

		check_admin_referer( 'gradenity_delete_worksheet_action', 'gradenity_delete_nonce' );

		$teacher_id   = get_current_user_id();
		$worksheet_id = isset( $_POST['worksheet_id'] ) ? absint( wp_unslash( $_POST['worksheet_id'] ) ) : 0;
		$deleted      = false;

		if ( $worksheet_id > 0 ) {
			$deleted = Gradenity_DB::delete_worksheet( $worksheet_id, $teacher_id );
		}

		wp_safe_redirect(
			self::get_nav_url(
				array(
					'view'   => 'dashboard',
					'gd_msg' => $deleted ? 'deleted' : 'delete_error',
				)
			)
		);
		exit;
	}

	/**
	 * Decodes and sanitizes grading scale bands JSON.
	 *
	 * @param string $raw_json JSON string from POST payload.
	 * @return array Sanitized grading bands.
	 */
	private static function sanitize_grading_scale_json( $raw_json ) {
		$decoded = json_decode( $raw_json, true );

		if ( ! is_array( $decoded ) || empty( $decoded ) ) {
			$presets = self::get_grading_presets();
			return $presets['hu_5']['bands'];
		}

		$clean = array();

		foreach ( $decoded as $band ) {
			if ( ! is_array( $band ) ) {
				continue;
			}

			$clean[] = array(
				'min'   => isset( $band['min'] ) ? max( 0, min( 100, floatval( $band['min'] ) ) ) : 0,
				'grade' => isset( $band['grade'] ) ? sanitize_text_field( $band['grade'] ) : '',
				'label' => isset( $band['label'] ) ? sanitize_text_field( $band['label'] ) : '',
			);
		}

		if ( empty( $clean ) ) {
			$presets = self::get_grading_presets();
			return $presets['hu_5']['bands'];
		}

		return $clean;
	}

	/**
	 * Decodes and deeply sanitizes the builder questions JSON payload.
	 *
	 * @param string $raw_json JSON string from POST payload.
	 * @return array Sanitized questions ready for Gradenity_DB::replace_worksheet_questions().
	 */
	private static function sanitize_questions_json( $raw_json ) {
		$decoded = json_decode( $raw_json, true );

		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$clean = array();

		foreach ( $decoded as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$type        = isset( $item['question_type'] ) ? sanitize_key( $item['question_type'] ) : 'single_choice';
			$points      = isset( $item['points'] ) ? max( 0.00, round( floatval( $item['points'] ), 2 ) ) : 1.00;
			$explanation = isset( $item['explanation'] ) ? sanitize_textarea_field( $item['explanation'] ) : '';
			$q_data_raw  = isset( $item['question_data'] ) && is_array( $item['question_data'] ) ? $item['question_data'] : array();
			$a_key_raw   = isset( $item['answer_key'] ) && is_array( $item['answer_key'] ) ? $item['answer_key'] : array();

			$q_data = array(
				'prompt' => isset( $q_data_raw['prompt'] ) ? sanitize_textarea_field( $q_data_raw['prompt'] ) : '',
			);
			$a_key  = array();

			switch ( $type ) {
				case 'single_choice':
				case 'multiple_choice':
					$options           = isset( $q_data_raw['options'] ) && is_array( $q_data_raw['options'] ) ? $q_data_raw['options'] : array();
					$q_data['options'] = array_values( array_map( 'sanitize_text_field', $options ) );

					if ( 'single_choice' === $type ) {
						$a_key['correct_index'] = isset( $a_key_raw['correct_index'] ) ? absint( $a_key_raw['correct_index'] ) : 0;
					} else {
						$indices                  = isset( $a_key_raw['correct_indices'] ) && is_array( $a_key_raw['correct_indices'] ) ? $a_key_raw['correct_indices'] : array();
						$a_key['correct_indices'] = array_values( array_unique( array_map( 'absint', $indices ) ) );
					}
					break;

				case 'true_false':
					$a_key['correct_bool'] = ! empty( $a_key_raw['correct_bool'] );
					break;

				case 'short_text':
					$accepted                = isset( $a_key_raw['accepted'] ) && is_array( $a_key_raw['accepted'] ) ? $a_key_raw['accepted'] : array();
					$a_key['accepted']       = array_values( array_filter( array_map( 'sanitize_text_field', $accepted ), 'strlen' ) );
					$a_key['case_sensitive'] = ! empty( $a_key_raw['case_sensitive'] );
					break;

				case 'pairing':
					$pairs       = isset( $q_data_raw['pairs'] ) && is_array( $q_data_raw['pairs'] ) ? $q_data_raw['pairs'] : array();
					$clean_pairs = array();

					foreach ( $pairs as $pair ) {
						if ( ! is_array( $pair ) ) {
							continue;
						}

						$left  = isset( $pair['left'] ) ? sanitize_text_field( $pair['left'] ) : '';
						$right = isset( $pair['right'] ) ? sanitize_text_field( $pair['right'] ) : '';

						if ( '' !== $left || '' !== $right ) {
							$clean_pairs[] = array(
								'left'  => $left,
								'right' => $right,
							);
						}
					}

					$q_data['pairs'] = $clean_pairs;
					$a_key['pairs']  = $clean_pairs;
					break;

				case 'fill_blank':
					$template           = isset( $q_data_raw['template'] ) ? sanitize_textarea_field( $q_data_raw['template'] ) : '';
					$q_data['template'] = $template;
					$matches            = array();
					preg_match_all( '/\[\[(.*?)\]\]/', $template, $matches );
					$blanks = isset( $matches[1] ) && is_array( $matches[1] ) ? $matches[1] : array();

					$a_key['blanks']         = array_values( array_map( 'sanitize_text_field', $blanks ) );
					$a_key['case_sensitive'] = ! empty( $a_key_raw['case_sensitive'] );
					break;

				default:
					$custom = apply_filters(
						'gradenity_sanitize_custom_question',
						array(
							'question_data' => map_deep( $q_data_raw, 'sanitize_text_field' ),
							'answer_key'    => map_deep( $a_key_raw, 'sanitize_text_field' ),
						),
						$type,
						$q_data_raw,
						$a_key_raw
					);
					$q_data = isset( $custom['question_data'] ) && is_array( $custom['question_data'] ) ? $custom['question_data'] : array();
					$a_key  = isset( $custom['answer_key'] ) && is_array( $custom['answer_key'] ) ? $custom['answer_key'] : array();
					break;
			}

			$clean[] = array(
				'question_type' => $type,
				'points'        => $points,
				'question_data' => $q_data,
				'answer_key'    => $a_key,
				'explanation'   => $explanation,
			);
		}

		return $clean;
	}
}
