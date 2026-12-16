<?php
/**
 * Encrypted Review-Token Student Feedback View (?gd_review=<token>).
 *
 * Rendered by Gradenity_Public::render_review_view().
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="gradenity-app gradenity-runner gradenity-review-view">
	<header class="gd-runner-header">
		<div class="gd-runner-brand">
			<span class="gd-runner-seal" aria-hidden="true">G</span>
			<div>
				<strong class="gd-runner-brand-name"><?php esc_html_e( 'Gradenity', 'gradenity' ); ?></strong>
				<span class="gd-text-muted gd-runner-tagline"><?php esc_html_e( 'Student Review', 'gradenity' ); ?></span>
			</div>
		</div>
	</header>

	<?php if ( ! is_array( $gradenity_submission ) || ! is_array( $gradenity_worksheet ) ) : ?>
		<section class="gd-card gd-runner-panel">
			<h2><?php esc_html_e( 'Review Not Found', 'gradenity' ); ?></h2>
			<p class="gd-text-muted">
				<?php esc_html_e( 'This review link is invalid or the worksheet has been removed by the teacher.', 'gradenity' ); ?>
			</p>
		</section>
	<?php else : ?>
		<?php
		$gradenity_score_display = sprintf(
			/* translators: 1: awarded score, 2: maximum possible score. */
			__( '%1$s / %2$s pts', 'gradenity' ),
			number_format_i18n( floatval( $gradenity_submission['total_score'] ), 1 ),
			number_format_i18n( floatval( $gradenity_submission['max_score'] ), 1 )
		);
		$gradenity_pct_display = sprintf(
			/* translators: %s: percentage score. */
			__( '%s%%', 'gradenity' ),
			number_format_i18n( floatval( $gradenity_submission['percentage'] ), 1 )
		);
		?>
		<section class="gd-card gd-runner-panel gd-review-summary">
			<div class="gd-review-head-meta">
				<span class="gd-badge gd-badge--correct">
					<?php echo esc_html( $gradenity_submission['student_name'] ); ?>
					<?php if ( '' !== (string) $gradenity_submission['student_class'] ) : ?>
						<?php echo esc_html( ' · ' . $gradenity_submission['student_class'] ); ?>
					<?php endif; ?>
				</span>
				<span class="gd-text-muted">
					<?php echo esc_html( $gradenity_submission['submitted_at'] ); ?>
				</span>
			</div>

			<h2 class="gd-runner-title"><?php echo esc_html( $gradenity_worksheet['title'] ); ?></h2>

			<div class="gd-review-kpi-grid">
				<div class="gd-review-kpi">
					<span class="gd-text-muted"><?php esc_html_e( 'Score', 'gradenity' ); ?></span>
					<strong><?php echo esc_html( $gradenity_score_display ); ?></strong>
				</div>

				<div class="gd-review-kpi">
					<span class="gd-text-muted"><?php esc_html_e( 'Percentage', 'gradenity' ); ?></span>
					<strong><?php echo esc_html( $gradenity_pct_display ); ?></strong>
				</div>

				<div class="gd-review-kpi gd-review-kpi--grade">
					<span class="gd-text-muted"><?php esc_html_e( 'Grade', 'gradenity' ); ?></span>
					<strong>
						<?php
						$gradenity_grade_out = '' !== (string) $gradenity_submission['grade_label']
							? (string) $gradenity_submission['grade_label']
							: (string) $gradenity_submission['final_grade'];
						echo esc_html( '' !== $gradenity_grade_out ? $gradenity_grade_out : '—' );
						?>
					</strong>
				</div>
			</div>

			<?php if ( '' !== trim( (string) $gradenity_submission['teacher_comment'] ) ) : ?>
				<div class="gd-notice gd-notice--grace gd-teacher-note">
					<strong><?php esc_html_e( 'Teacher Comment:', 'gradenity' ); ?></strong>
					<p><?php echo esc_html( $gradenity_submission['teacher_comment'] ); ?></p>
				</div>
			<?php endif; ?>
		</section>

		<?php if ( ! $gradenity_show_answers ) : ?>
			<section class="gd-card gd-card--sand gd-runner-panel">
				<p class="gd-text-muted">
					<?php esc_html_e( 'Detailed question answers will become visible here once your teacher finishes reviewing the exam.', 'gradenity' ); ?>
				</p>
			</section>
		<?php else : ?>
			<section class="gd-review-questions">
				<?php
				$gradenity_q_index = 1;
				foreach ( $gradenity_questions as $gradenity_q ) :
					$gradenity_q_id    = absint( $gradenity_q['id'] );
					$gradenity_q_type  = (string) $gradenity_q['question_type'];
					$gradenity_q_data  = json_decode( (string) $gradenity_q['question_data_json'], true );
					$gradenity_a_key   = json_decode( (string) $gradenity_q['answer_key_json'], true );
					$gradenity_q_data  = is_array( $gradenity_q_data ) ? $gradenity_q_data : array();
					$gradenity_a_key   = is_array( $gradenity_a_key ) ? $gradenity_a_key : array();
					$gradenity_ans_row = isset( $gradenity_answers_map[ $gradenity_q_id ] ) ? $gradenity_answers_map[ $gradenity_q_id ] : null;

					$gradenity_is_correct = is_array( $gradenity_ans_row ) ? absint( $gradenity_ans_row['is_correct'] ) : 0;
					$gradenity_awarded    = is_array( $gradenity_ans_row ) ? floatval( $gradenity_ans_row['points_awarded'] ) : 0.0;
					$gradenity_max_pts    = floatval( $gradenity_q['points'] );
					$gradenity_raw_stu    = is_array( $gradenity_ans_row ) ? json_decode( (string) $gradenity_ans_row['student_answer_json'], true ) : null;

					if ( 1 === $gradenity_is_correct ) {
						$gradenity_badge_class = 'gd-badge--correct';
						$gradenity_badge_label = __( 'Correct', 'gradenity' );
					} elseif ( 2 === $gradenity_is_correct ) {
						$gradenity_badge_class = 'gd-badge--partial';
						$gradenity_badge_label = __( 'Partial credit', 'gradenity' );
					} else {
						$gradenity_badge_class = 'gd-badge--alert';
						$gradenity_badge_label = __( 'Incorrect', 'gradenity' );
					}

					$gradenity_pts_label = sprintf(
						/* translators: 1: awarded points, 2: max points for this question. */
						__( '%1$s / %2$s pts', 'gradenity' ),
						number_format_i18n( $gradenity_awarded, 1 ),
						number_format_i18n( $gradenity_max_pts, 1 )
					);
					$gradenity_q_heading = sprintf(
						/* translators: %d: question number. */
						__( 'Question #%d', 'gradenity' ),
						$gradenity_q_index
					);

					$gradenity_student_formatted = Gradenity_Public::format_answer_for_review( $gradenity_q_type, $gradenity_q_data, $gradenity_raw_stu, false );
					$gradenity_correct_formatted = Gradenity_Public::format_answer_for_review( $gradenity_q_type, $gradenity_q_data, $gradenity_a_key, true );
					?>
					<article class="gd-card gd-review-q-card">
						<div class="gd-review-q-head">
							<strong><?php echo esc_html( $gradenity_q_heading ); ?></strong>
							<div class="gd-review-q-badges">
								<span class="gd-badge <?php echo esc_attr( $gradenity_badge_class ); ?>">
									<?php echo esc_html( $gradenity_badge_label ); ?>
								</span>
								<span class="gd-text-muted"><?php echo esc_html( $gradenity_pts_label ); ?></span>
							</div>
						</div>

						<p class="gd-review-q-prompt">
							<?php echo esc_html( isset( $gradenity_q_data['prompt'] ) ? (string) $gradenity_q_data['prompt'] : '' ); ?>
						</p>

						<div class="gd-review-answer-box">
							<div>
								<span class="gd-label"><?php esc_html_e( 'Your Answer', 'gradenity' ); ?></span>
								<p class="gd-review-answer-val"><?php echo esc_html( $gradenity_student_formatted ); ?></p>
							</div>

							<?php if ( 1 !== $gradenity_is_correct ) : ?>
								<div>
									<span class="gd-label"><?php esc_html_e( 'Expected Answer', 'gradenity' ); ?></span>
									<p class="gd-review-answer-val gd-review-expected"><?php echo esc_html( $gradenity_correct_formatted ); ?></p>
								</div>
							<?php endif; ?>
						</div>

						<?php if ( '' !== trim( (string) $gradenity_q['explanation'] ) ) : ?>
							<div class="gd-review-explanation">
								<strong><?php esc_html_e( 'Explanation:', 'gradenity' ); ?></strong>
								<span><?php echo esc_html( $gradenity_q['explanation'] ); ?></span>
							</div>
						<?php endif; ?>

					</article>
					<?php
					++$gradenity_q_index;
				endforeach;
				?>
			</section>
		<?php endif; ?>
	<?php endif; ?>
</div>
