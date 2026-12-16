<?php
/**
 * Automatic grading engine and percentage-to-grade calculator for core question types.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Gradenity_Grader
 *
 * Evaluates student answers against worksheet answer keys and computes final grades.
 */
class Gradenity_Grader {

	/**
	 * Grades all submitted answers for a worksheet and calculates totals and final grade.
	 *
	 * @param array $worksheet       Worksheet row from Gradenity_DB.
	 * @param array $questions       Ordered question rows from Gradenity_DB.
	 * @param array $student_answers Map of question_id => submitted answer payload.
	 * @return array Grading summary including per-question results.
	 */
	public static function grade_submission( $worksheet, $questions, $student_answers ) {
		if ( ! is_array( $student_answers ) ) {
			$student_answers = array();
		}

		$total_score    = 0.00;
		$max_score      = 0.00;
		$graded_answers = array();
		$needs_review   = false;

		foreach ( $questions as $question ) {
			$q_id       = absint( $question['id'] );
			$q_type     = isset( $question['question_type'] ) ? sanitize_key( $question['question_type'] ) : 'single_choice';
			$points     = isset( $question['points'] ) ? max( 0.00, floatval( $question['points'] ) ) : 0.00;
			$q_data_raw = isset( $question['question_data_json'] ) ? json_decode( (string) $question['question_data_json'], true ) : array();
			$a_key_raw  = isset( $question['answer_key_json'] ) ? json_decode( (string) $question['answer_key_json'], true ) : array();

			$q_data = is_array( $q_data_raw ) ? $q_data_raw : array();
			$a_key  = is_array( $a_key_raw ) ? $a_key_raw : array();

			$raw_answer = null;

			if ( array_key_exists( $q_id, $student_answers ) ) {
				$raw_answer = $student_answers[ $q_id ];
			} elseif ( array_key_exists( (string) $q_id, $student_answers ) ) {
				$raw_answer = $student_answers[ (string) $q_id ];
			}

			$result = self::grade_single_question( $q_type, $points, $q_data, $a_key, $raw_answer );

			if ( ! empty( $result['needs_review'] ) ) {
				$needs_review = true;
			}

			$max_score   += $points;
			$total_score += $result['points_awarded'];

			$graded_answer = array(
				'question_id'    => $q_id,
				'student_answer' => $result['normalized_answer'],
				'is_correct'     => $result['is_correct'],
				'points_awarded' => $result['points_awarded'],
				'max_points'     => round( $points, 2 ),
			);

			$graded_answers[] = $graded_answer;
		}

		$total_score = round( $total_score, 2 );
		$max_score   = round( $max_score, 2 );
		$percentage  = $max_score > 0 ? round( ( $total_score / $max_score ) * 100, 2 ) : 0.00;

		$scale_raw = isset( $worksheet['grading_scale_json'] ) ? json_decode( (string) $worksheet['grading_scale_json'], true ) : array();
		$grade     = self::calculate_grade( $percentage, is_array( $scale_raw ) ? $scale_raw : array() );

		return array(
			'total_score'    => $total_score,
			'max_score'      => $max_score,
			'percentage'     => $percentage,
			'final_grade'    => $grade['grade'],
			'grade_label'    => $grade['label'],
			'grading_status' => $needs_review ? 'needs_review' : 'auto_graded',
			'answers'        => $graded_answers,
		);
	}

	/**
	 * Grades a single question according to its type.
	 *
	 * @param string $q_type     Question type identifier.
	 * @param float  $points     Maximum points for this question.
	 * @param array  $q_data     Decoded question_data_json.
	 * @param array  $a_key      Decoded answer_key_json.
	 * @param mixed  $raw_answer Student answer payload.
	 * @return array Result with 'is_correct' (0|1|2), 'points_awarded', 'normalized_answer', 'needs_review'.
	 */
	public static function grade_single_question( $q_type, $points, $q_data, $a_key, $raw_answer ) {
		switch ( $q_type ) {
			case 'single_choice':
				return self::grade_single_choice( $points, $a_key, $raw_answer );

			case 'multiple_choice':
				return self::grade_multiple_choice( $points, $a_key, $raw_answer );

			case 'true_false':
				return self::grade_true_false( $points, $a_key, $raw_answer );

			case 'short_text':
				return self::grade_short_text( $points, $a_key, $raw_answer );

			case 'pairing':
				return self::grade_pairing( $points, $a_key, $raw_answer );

			case 'fill_blank':
				return self::grade_fill_blank( $points, $a_key, $raw_answer );

			default:
				$default_result = array(
					'is_correct'        => 0,
					'points_awarded'    => 0.00,
					'normalized_answer' => is_scalar( $raw_answer ) ? sanitize_textarea_field( (string) $raw_answer ) : '',
					'needs_review'      => true,
				);

				return apply_filters( 'gradenity_grade_custom_question', $default_result, $q_type, $points, $q_data, $a_key, $raw_answer );
		}
	}

	/**
	 * Grades a single_choice question.
	 *
	 * @param float $points     Max points.
	 * @param array $a_key      Answer key containing 'correct_index'.
	 * @param mixed $raw_answer Selected option index or null.
	 * @return array Grading outcome.
	 */
	private static function grade_single_choice( $points, $a_key, $raw_answer ) {
		$correct_index = isset( $a_key['correct_index'] ) ? absint( $a_key['correct_index'] ) : 0;

		if ( null === $raw_answer || '' === $raw_answer || ! is_numeric( $raw_answer ) ) {
			return array(
				'is_correct'        => 0,
				'points_awarded'    => 0.00,
				'normalized_answer' => null,
				'needs_review'      => false,
			);
		}

		$selected   = absint( $raw_answer );
		$is_correct = ( $selected === $correct_index ) ? 1 : 0;

		return array(
			'is_correct'        => $is_correct,
			'points_awarded'    => 1 === $is_correct ? round( $points, 2 ) : 0.00,
			'normalized_answer' => $selected,
			'needs_review'      => false,
		);
	}

	/**
	 * Grades a multiple_choice question with proportional partial credit support.
	 *
	 * @param float $points     Max points.
	 * @param array $a_key      Answer key containing 'correct_indices'.
	 * @param mixed $raw_answer Array of selected option indices.
	 * @return array Grading outcome.
	 */
	private static function grade_multiple_choice( $points, $a_key, $raw_answer ) {
		$expected = isset( $a_key['correct_indices'] ) && is_array( $a_key['correct_indices'] )
			? array_values( array_unique( array_map( 'absint', $a_key['correct_indices'] ) ) )
			: array();

		$selected = is_array( $raw_answer )
			? array_values( array_unique( array_map( 'absint', $raw_answer ) ) )
			: array();

		sort( $expected );
		sort( $selected );

		$expected_count = count( $expected );

		if ( 0 === $expected_count || empty( $selected ) ) {
			return array(
				'is_correct'        => 0,
				'points_awarded'    => 0.00,
				'normalized_answer' => $selected,
				'needs_review'      => false,
			);
		}

		if ( $expected === $selected ) {
			return array(
				'is_correct'        => 1,
				'points_awarded'    => round( $points, 2 ),
				'normalized_answer' => $selected,
				'needs_review'      => false,
			);
		}

		$hits       = count( array_intersect( $selected, $expected ) );
		$wrong      = count( array_diff( $selected, $expected ) );
		$net_hits   = max( 0, $hits - $wrong );
		$ratio      = $net_hits / $expected_count;
		$awarded    = round( $points * $ratio, 2 );
		$is_correct = $awarded > 0 ? 2 : 0;

		return array(
			'is_correct'        => $is_correct,
			'points_awarded'    => $awarded,
			'normalized_answer' => $selected,
			'needs_review'      => false,
		);
	}

	/**
	 * Grades a true_false question.
	 *
	 * @param float $points     Max points.
	 * @param array $a_key      Answer key containing 'correct_bool'.
	 * @param mixed $raw_answer Submitted boolean or 'true'/'false'.
	 * @return array Grading outcome.
	 */
	private static function grade_true_false( $points, $a_key, $raw_answer ) {
		$expected = ! empty( $a_key['correct_bool'] );

		if ( null === $raw_answer || '' === $raw_answer ) {
			return array(
				'is_correct'        => 0,
				'points_awarded'    => 0.00,
				'normalized_answer' => null,
				'needs_review'      => false,
			);
		}

		if ( is_bool( $raw_answer ) ) {
			$selected = $raw_answer;
		} elseif ( is_string( $raw_answer ) ) {
			$lower = strtolower( trim( $raw_answer ) );
			if ( 'true' === $lower || '1' === $lower ) {
				$selected = true;
			} elseif ( 'false' === $lower || '0' === $lower ) {
				$selected = false;
			} else {
				return array(
					'is_correct'        => 0,
					'points_awarded'    => 0.00,
					'normalized_answer' => null,
					'needs_review'      => false,
				);
			}
		} else {
			$selected = (bool) $raw_answer;
		}

		$is_correct = ( $selected === $expected ) ? 1 : 0;

		return array(
			'is_correct'        => $is_correct,
			'points_awarded'    => 1 === $is_correct ? round( $points, 2 ) : 0.00,
			'normalized_answer' => $selected,
			'needs_review'      => false,
		);
	}

	/**
	 * Grades a short_text question against accepted answers list.
	 *
	 * @param float $points     Max points.
	 * @param array $a_key      Answer key containing 'accepted' and 'case_sensitive'.
	 * @param mixed $raw_answer Student text input.
	 * @return array Grading outcome.
	 */
	private static function grade_short_text( $points, $a_key, $raw_answer ) {
		$accepted       = isset( $a_key['accepted'] ) && is_array( $a_key['accepted'] ) ? $a_key['accepted'] : array();
		$case_sensitive = ! empty( $a_key['case_sensitive'] );
		$student_text   = is_scalar( $raw_answer ) ? sanitize_text_field( (string) $raw_answer ) : '';
		$norm_student   = self::normalize_text( $student_text, $case_sensitive );

		if ( '' === $norm_student || empty( $accepted ) ) {
			return array(
				'is_correct'        => 0,
				'points_awarded'    => 0.00,
				'normalized_answer' => $student_text,
				'needs_review'      => false,
			);
		}

		$matched = false;

		foreach ( $accepted as $expected_item ) {
			$norm_expected = self::normalize_text( (string) $expected_item, $case_sensitive );

			if ( '' !== $norm_expected && $norm_student === $norm_expected ) {
				$matched = true;
				break;
			}
		}

		return array(
			'is_correct'        => $matched ? 1 : 0,
			'points_awarded'    => $matched ? round( $points, 2 ) : 0.00,
			'normalized_answer' => $student_text,
			'needs_review'      => false,
		);
	}

	/**
	 * Grades a pairing (matching pairs) question with per-pair partial credit.
	 *
	 * @param float $points     Max points.
	 * @param array $a_key      Answer key containing ordered 'pairs' (left/right).
	 * @param mixed $raw_answer Array of selected right-side strings indexed by left-side index.
	 * @return array Grading outcome.
	 */
	private static function grade_pairing( $points, $a_key, $raw_answer ) {
		$pairs       = isset( $a_key['pairs'] ) && is_array( $a_key['pairs'] ) ? $a_key['pairs'] : array();
		$pairs_count = count( $pairs );
		$student_map = is_array( $raw_answer ) ? $raw_answer : array();
		$normalized  = array();
		$matched     = 0;

		for ( $i = 0; $i < $pairs_count; $i++ ) {
			$expected_right = isset( $pairs[ $i ]['right'] ) ? (string) $pairs[ $i ]['right'] : '';
			$chosen_right   = '';

			if ( array_key_exists( $i, $student_map ) && is_scalar( $student_map[ $i ] ) ) {
				$chosen_right = sanitize_text_field( (string) $student_map[ $i ] );
			} elseif ( array_key_exists( (string) $i, $student_map ) && is_scalar( $student_map[ (string) $i ] ) ) {
				$chosen_right = sanitize_text_field( (string) $student_map[ (string) $i ] );
			}

			$normalized[] = $chosen_right;

			if ( '' !== $expected_right && self::normalize_text( $chosen_right, false ) === self::normalize_text( $expected_right, false ) ) {
				++$matched;
			}
		}

		if ( 0 === $pairs_count ) {
			return array(
				'is_correct'        => 0,
				'points_awarded'    => 0.00,
				'normalized_answer' => $normalized,
				'needs_review'      => false,
			);
		}

		if ( $matched === $pairs_count ) {
			$is_correct = 1;
			$awarded    = round( $points, 2 );
		} elseif ( $matched > 0 ) {
			$is_correct = 2;
			$awarded    = round( ( $matched / $pairs_count ) * $points, 2 );
		} else {
			$is_correct = 0;
			$awarded    = 0.00;
		}

		return array(
			'is_correct'        => $is_correct,
			'points_awarded'    => $awarded,
			'normalized_answer' => $normalized,
			'needs_review'      => false,
		);
	}

	/**
	 * Grades a fill_blank question with per-blank partial credit.
	 *
	 * @param float $points     Max points.
	 * @param array $a_key      Answer key containing 'blanks' and 'case_sensitive'.
	 * @param mixed $raw_answer Array of student strings matching each blank slot.
	 * @return array Grading outcome.
	 */
	private static function grade_fill_blank( $points, $a_key, $raw_answer ) {
		$blanks         = isset( $a_key['blanks'] ) && is_array( $a_key['blanks'] ) ? $a_key['blanks'] : array();
		$case_sensitive = ! empty( $a_key['case_sensitive'] );
		$blanks_count   = count( $blanks );
		$student_list   = is_array( $raw_answer ) ? $raw_answer : array();
		$normalized     = array();
		$matched        = 0;

		for ( $i = 0; $i < $blanks_count; $i++ ) {
			$expected_val = (string) $blanks[ $i ];
			$student_val  = '';

			if ( array_key_exists( $i, $student_list ) && is_scalar( $student_list[ $i ] ) ) {
				$student_val = sanitize_text_field( (string) $student_list[ $i ] );
			} elseif ( array_key_exists( (string) $i, $student_list ) && is_scalar( $student_list[ (string) $i ] ) ) {
				$student_val = sanitize_text_field( (string) $student_list[ (string) $i ] );
			}

			$normalized[] = $student_val;

			$norm_student = self::normalize_text( $student_val, $case_sensitive );

			// Allow pipe-separated alternative answers inside a single blank, e.g. [[Budapest|Pest]].
			$alternatives = explode( '|', $expected_val );

			foreach ( $alternatives as $alt ) {
				$norm_alt = self::normalize_text( $alt, $case_sensitive );
				if ( '' !== $norm_alt && $norm_student === $norm_alt ) {
					++$matched;
					break;
				}
			}
		}

		if ( 0 === $blanks_count ) {
			return array(
				'is_correct'        => 0,
				'points_awarded'    => 0.00,
				'normalized_answer' => $normalized,
				'needs_review'      => false,
			);
		}

		if ( $matched === $blanks_count ) {
			$is_correct = 1;
			$awarded    = round( $points, 2 );
		} elseif ( $matched > 0 ) {
			$is_correct = 2;
			$awarded    = round( ( $matched / $blanks_count ) * $points, 2 );
		} else {
			$is_correct = 0;
			$awarded    = 0.00;
		}

		return array(
			'is_correct'        => $is_correct,
			'points_awarded'    => $awarded,
			'normalized_answer' => $normalized,
			'needs_review'      => false,
		);
	}

	/**
	 * Maps a percentage score to the matching grade band.
	 *
	 * @param float $percentage    Percentage score (0-100).
	 * @param array $grading_scale Array of bands containing 'min', 'grade', 'label'.
	 * @return array Associative array with 'grade' and 'label'.
	 */
	public static function calculate_grade( $percentage, $grading_scale ) {
		if ( ! is_array( $grading_scale ) || empty( $grading_scale ) ) {
			$grading_scale = array(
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
			);
		}

		usort( $grading_scale, array( __CLASS__, 'compare_grade_bands' ) );

		$percentage = floatval( $percentage );

		foreach ( $grading_scale as $band ) {
			if ( ! is_array( $band ) ) {
				continue;
			}

			$min = isset( $band['min'] ) ? floatval( $band['min'] ) : 0.0;

			if ( $percentage >= $min ) {
				return array(
					'grade' => isset( $band['grade'] ) ? sanitize_text_field( (string) $band['grade'] ) : '',
					'label' => isset( $band['label'] ) ? sanitize_text_field( (string) $band['label'] ) : '',
				);
			}
		}

		$last = end( $grading_scale );

		return array(
			'grade' => is_array( $last ) && isset( $last['grade'] ) ? sanitize_text_field( (string) $last['grade'] ) : '',
			'label' => is_array( $last ) && isset( $last['label'] ) ? sanitize_text_field( (string) $last['label'] ) : '',
		);
	}

	/**
	 * Sorts grading scale bands in descending order by minimum percentage threshold.
	 *
	 * @param array $a First band.
	 * @param array $b Second band.
	 * @return int Comparison result.
	 */
	public static function compare_grade_bands( $a, $b ) {
		$min_a = isset( $a['min'] ) ? floatval( $a['min'] ) : 0.0;
		$min_b = isset( $b['min'] ) ? floatval( $b['min'] ) : 0.0;

		if ( $min_a === $min_b ) {
			return 0;
		}

		return ( $min_a < $min_b ) ? 1 : -1;
	}

	/**
	 * Normalizes text answers by collapsing whitespace and optionally lowercasing.
	 *
	 * @param string $text           Input text.
	 * @param bool   $case_sensitive Whether comparison is case-sensitive.
	 * @return string Normalized string.
	 */
	private static function normalize_text( $text, $case_sensitive = false ) {
		$collapsed = preg_replace( '/\s+/u', ' ', trim( $text ) );

		if ( ! is_string( $collapsed ) ) {
			$collapsed = trim( $text );
		}

		if ( $case_sensitive ) {
			return $collapsed;
		}

		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $collapsed, 'UTF-8' );
		}

		return strtolower( $collapsed );
	}
}
