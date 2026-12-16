<?php
/**
 * Gradenity Gradebook View: Class Tabs, Hungarian ABC Kréta Dictation Mode,
 * Question-Level Insights Heatmap, and Manual Score Override.
 *
 * Rendered by Gradenity_Admin::render_admin_page() when view=gradebook.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gradenity_back_url = Gradenity_Admin::get_nav_url(
	array(
		'view' => 'dashboard',
	)
);

?>
<div class="wrap gradenity-app gradenity-admin-shell gd-gradebook">
	<?php if ( ! is_array( $gradenity_worksheet ) ) : ?>
		<header class="gd-topbar">
			<div class="gd-brand">
				<a class="gd-btn gd-btn--secondary" href="<?php echo esc_url( $gradenity_back_url ); ?>">
					<?php esc_html_e( '← Back', 'gradenity' ); ?>
				</a>
				<div>
					<h1 class="gd-brand-title"><?php esc_html_e( 'Gradebook', 'gradenity' ); ?></h1>
				</div>
			</div>
		</header>
		<section class="gd-card">
			<p class="gd-text-muted">
				<?php esc_html_e( 'The requested worksheet could not be found.', 'gradenity' ); ?>
			</p>
		</section>
	<?php else : ?>
		<?php
		$gradenity_ws_id       = absint( $gradenity_worksheet['id'] );
		$gradenity_edit_url    = Gradenity_Admin::get_nav_url(
			array(
				'view'         => 'builder',
				'worksheet_id' => $gradenity_ws_id,
			)
		);
		$gradenity_review_base = Gradenity_Public::get_runner_base_url();

		$gradenity_class_counts  = array();
		$gradenity_total_visible = 0;
		$gradenity_sum_pct       = 0.0;
		$gradenity_sum_score     = 0.0;
		$gradenity_flags_cnt     = 0;
		$gradenity_js_rows       = array();

		foreach ( $gradenity_submissions as $gradenity_sub ) {
			$gradenity_sub_id  = absint( $gradenity_sub['id'] );
			$gradenity_cls_raw = trim( (string) $gradenity_sub['student_class'] );
			$gradenity_cls_key = '' !== $gradenity_cls_raw ? $gradenity_cls_raw : __( 'Unassigned', 'gradenity' );

			if ( ! isset( $gradenity_class_counts[ $gradenity_cls_key ] ) ) {
				$gradenity_class_counts[ $gradenity_cls_key ] = 0;
			}
			++$gradenity_class_counts[ $gradenity_cls_key ];

			++$gradenity_total_visible;
			$gradenity_sum_pct   += floatval( $gradenity_sub['percentage'] );
			$gradenity_sum_score += floatval( $gradenity_sub['total_score'] );

			if ( absint( $gradenity_sub['tab_switches'] ) > 0 || 'needs_review' === (string) $gradenity_sub['grading_status'] ) {
				++$gradenity_flags_cnt;
			}

			$gradenity_review_url = add_query_arg(
				array(
					'gd_review' => rawurlencode( (string) $gradenity_sub['review_token'] ),
				),
				$gradenity_review_base
			);

			$gradenity_js_rows[] = array(
				'id'               => $gradenity_sub_id,
				'student_name'     => (string) $gradenity_sub['student_name'],
				'student_class'    => $gradenity_cls_key,
				'total_score'      => floatval( $gradenity_sub['total_score'] ),
				'max_score'        => floatval( $gradenity_sub['max_score'] ),
				'percentage'       => floatval( $gradenity_sub['percentage'] ),
				'final_grade'      => (string) $gradenity_sub['final_grade'],
				'grade_label'      => (string) $gradenity_sub['grade_label'],
				'duration_seconds' => absint( $gradenity_sub['duration_seconds'] ),
				'tab_switches'     => absint( $gradenity_sub['tab_switches'] ),
				'away_seconds'     => absint( $gradenity_sub['away_seconds'] ),
				'grading_status'   => (string) $gradenity_sub['grading_status'],
				'teacher_comment'  => (string) $gradenity_sub['teacher_comment'],
				'submitted_at'     => (string) $gradenity_sub['submitted_at'],
				'review_url'       => $gradenity_review_url,
				'answers'          => isset( $gradenity_submission_answers[ $gradenity_sub_id ] )
					? $gradenity_submission_answers[ $gradenity_sub_id ]
					: array(),
			);
		}

		ksort( $gradenity_class_counts );

		$gradenity_avg_pct    = $gradenity_total_visible > 0 ? round( $gradenity_sum_pct / $gradenity_total_visible, 1 ) : 0.0;
		$gradenity_avg_score  = $gradenity_total_visible > 0 ? round( $gradenity_sum_score / $gradenity_total_visible, 1 ) : 0.0;
		$gradenity_total_subs = count( $gradenity_submissions );
		$gradenity_rows_json  = Gradenity_DB::encode_json( $gradenity_js_rows );
		?>
		<header class="gd-topbar">
			<div class="gd-brand">
				<a class="gd-btn gd-btn--secondary" href="<?php echo esc_url( $gradenity_back_url ); ?>">
					<?php esc_html_e( '← Back', 'gradenity' ); ?>
				</a>
				<div>
					<h1 class="gd-brand-title"><?php echo esc_html( $gradenity_worksheet['title'] ); ?></h1>
					<p class="gd-brand-tagline gd-text-muted">
						<?php esc_html_e( 'Gradenity Gradebook — Class Overview, Kréta Dictation & Question Insights', 'gradenity' ); ?>
					</p>
				</div>
			</div>

			<div class="gd-topbar-actions">
				<span class="gd-pin-pill"><?php echo esc_html( $gradenity_worksheet['access_pin'] ); ?></span>
				<a class="gd-btn gd-btn--secondary" href="<?php echo esc_url( $gradenity_edit_url ); ?>">
					<?php esc_html_e( 'Edit Worksheet', 'gradenity' ); ?>
				</a>

			</div>
		</header>

		<?php if ( 'override_saved' === $gradenity_msg ) : ?>
			<div class="gd-notice gd-badge--correct gd-flash" role="status">
				<?php esc_html_e( 'Student score and grade updated calmly.', 'gradenity' ); ?>
			</div>
		<?php elseif ( 'override_error' === $gradenity_msg ) : ?>
			<div class="gd-notice gd-notice--calm-alert gd-flash" role="alert">
				<?php esc_html_e( 'The requested gradebook action could not be completed.', 'gradenity' ); ?>
			</div>
		<?php endif; ?>

		<div
			id="gradenity-gradebook-app"
			data-worksheet-id="<?php echo esc_attr( $gradenity_ws_id ); ?>"
			data-max-score="<?php echo esc_attr( floatval( $gradenity_worksheet['max_score'] ) ); ?>"
			data-submissions="<?php echo esc_attr( $gradenity_rows_json ); ?>"
		>
			<!-- KPI Summary Strip -->
			<section class="gd-gb-kpis">
				<div class="gd-card gd-gb-kpi">
					<span class="gd-text-muted"><?php esc_html_e( 'Submissions', 'gradenity' ); ?></span>
					<strong id="gd-gb-kpi-count"><?php echo esc_html( (string) $gradenity_total_subs ); ?></strong>
				</div>
				<div class="gd-card gd-gb-kpi">
					<span class="gd-text-muted"><?php esc_html_e( 'Class Average (%)', 'gradenity' ); ?></span>
					<strong id="gd-gb-kpi-pct"><?php echo esc_html( number_format_i18n( $gradenity_avg_pct, 1 ) . '%' ); ?></strong>
				</div>
				<div class="gd-card gd-gb-kpi">
					<span class="gd-text-muted"><?php esc_html_e( 'Average Score', 'gradenity' ); ?></span>
					<strong id="gd-gb-kpi-score">
						<?php
						echo esc_html(
							number_format_i18n( $gradenity_avg_score, 1 ) . ' / ' . number_format_i18n( floatval( $gradenity_worksheet['max_score'] ), 1 )
						);
						?>
					</strong>
				</div>
				<div class="gd-card gd-gb-kpi">
					<span class="gd-text-muted"><?php esc_html_e( 'Review / Focus Alerts', 'gradenity' ); ?></span>
					<strong id="gd-gb-kpi-flags"><?php echo esc_html( (string) $gradenity_flags_cnt ); ?></strong>
				</div>
			</section>

			<?php if ( 0 === $gradenity_total_subs ) : ?>
				<section class="gd-shell-panel gd-empty-state">
					<h2><?php esc_html_e( 'No student submissions yet', 'gradenity' ); ?></h2>
					<p class="gd-text-muted">
						<?php esc_html_e( 'Share the worksheet PIN or QR code with your class. Results and automatic grades will appear here instantly.', 'gradenity' ); ?>
					</p>
					<a class="gd-btn gd-btn--primary" href="<?php echo esc_url( $gradenity_edit_url ); ?>">
						<?php esc_html_e( 'View PIN & QR Code', 'gradenity' ); ?>
					</a>
				</section>
			<?php else : ?>
				<!-- Class Tabs & View Mode Controls -->
				<section class="gd-card gd-gb-controls-card">
					<div class="gd-gb-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Filter by class', 'gradenity' ); ?>">
						<button type="button" class="gd-gb-tab gd-gb-tab--active" data-class="all" role="tab" aria-selected="true">
							<?php
							/* translators: %d: total number of submissions across all classes. */
							$gradenity_all_label = sprintf( __( 'All Classes (%d)', 'gradenity' ), $gradenity_total_subs );
							echo esc_html( $gradenity_all_label );
							?>
						</button>
						<?php foreach ( $gradenity_class_counts as $gradenity_cls_name => $gradenity_cls_cnt ) : ?>
							<button type="button" class="gd-gb-tab" data-class="<?php echo esc_attr( $gradenity_cls_name ); ?>" role="tab" aria-selected="false">
								<?php
								/* translators: 1: class name, 2: submission count in class. */
								$gradenity_cls_label = sprintf( __( '%1$s (%2$d)', 'gradenity' ), $gradenity_cls_name, $gradenity_cls_cnt );
								echo esc_html( $gradenity_cls_label );
								?>
							</button>
						<?php endforeach; ?>
					</div>

					<div class="gd-gb-toolbar">
						<div class="gd-gb-mode-switch">
							<button type="button" id="gd-gb-btn-table" class="gd-btn gd-btn--primary gd-btn-sm">
								<?php esc_html_e( 'Gradebook Table', 'gradenity' ); ?>
							</button>
							<button type="button" id="gd-gb-btn-kreta" class="gd-btn gd-btn--secondary gd-btn-sm">
								<?php esc_html_e( 'Kréta ABC Dictation', 'gradenity' ); ?>
							</button>
						</div>

						<div class="gd-gb-search-wrap">
							<input
								type="search"
								id="gd-gb-search"
								class="gd-input"
								placeholder="<?php esc_attr_e( 'Search student name...', 'gradenity' ); ?>"
								aria-label="<?php esc_attr_e( 'Search student name', 'gradenity' ); ?>"
							/>
						</div>
					</div>
				</section>

				<!-- View 1: Standard Gradebook Table -->
				<section id="gd-gb-table-view" class="gd-card gd-gb-panel">
					<div class="gd-gb-table-wrap">
						<table class="gd-gb-table">
							<thead>
								<tr>
									<th>#</th>
									<th><?php esc_html_e( 'Student (ABC)', 'gradenity' ); ?></th>
									<th><?php esc_html_e( 'Class', 'gradenity' ); ?></th>
									<th><?php esc_html_e( 'Score', 'gradenity' ); ?></th>
									<th><?php esc_html_e( '%', 'gradenity' ); ?></th>
									<th><?php esc_html_e( 'Grade', 'gradenity' ); ?></th>
									<th><?php esc_html_e( 'Focus / Time', 'gradenity' ); ?></th>
									<th><?php esc_html_e( 'Status', 'gradenity' ); ?></th>
									<th><?php esc_html_e( 'Actions', 'gradenity' ); ?></th>
								</tr>
							</thead>
							<tbody id="gd-gb-table-body"></tbody>
						</table>
					</div>
				</section>

				<!-- View 2: Kréta Hungarian ABC Dictation View -->
				<section id="gd-gb-kreta-view" class="gd-gb-kreta-layout" hidden="hidden">
					<aside class="gd-card gd-kreta-roster">
						<div class="gd-kreta-roster-head">
							<h2><?php esc_html_e( 'ABC Roster', 'gradenity' ); ?></h2>
							<span id="gd-kreta-progress" class="gd-badge gd-badge--correct">0 / 0</span>
						</div>
						<ul id="gd-kreta-list" class="gd-kreta-list"></ul>
					</aside>

					<div class="gd-card gd-kreta-stage">
						<div id="gd-kreta-active-card" class="gd-kreta-active-card"></div>
						<div class="gd-kreta-nav-bar">
							<button type="button" id="gd-kreta-prev" class="gd-btn gd-btn--secondary">
								<?php esc_html_e( '↑ Previous', 'gradenity' ); ?>
							</button>
							<button type="button" id="gd-kreta-mark-next" class="gd-btn gd-btn--primary">
								<?php esc_html_e( '✓ Mark Entered & Next (Space)', 'gradenity' ); ?>
							</button>
							<button type="button" id="gd-kreta-next" class="gd-btn gd-btn--secondary">
								<?php esc_html_e( '↓ Next', 'gradenity' ); ?>
							</button>
						</div>
						<p class="gd-text-muted gd-kreta-shortcuts">
							<?php esc_html_e( 'Keyboard shortcuts: Up / Down arrows to move between students, Space or Enter to mark recorded in Kréta and advance.', 'gradenity' ); ?>
						</p>
					</div>
				</section>

				<!-- Gradenity Insights: Question-Level Class Heatmap -->
				<?php if ( ! empty( $gradenity_question_stats ) ) : ?>
					<section class="gd-card gd-gb-panel gd-gb-insights">
						<div class="gd-section-header">
							<div>
								<h2><?php esc_html_e( 'Gradenity Insights — Question Heatmap', 'gradenity' ); ?></h2>
								<p class="gd-text-muted gd-section-sub">
									<?php esc_html_e( 'See at a glance which questions the class mastered and which topics need a 5-minute recap.', 'gradenity' ); ?>
								</p>
							</div>
						</div>

						<div class="gd-heatmap-list">
							<?php
							$gradenity_hm_num = 1;
							foreach ( $gradenity_question_stats as $gradenity_stat ) :
								$gradenity_attempts = absint( $gradenity_stat['total_attempts'] );
								$gradenity_c_cnt    = absint( $gradenity_stat['correct_count'] );
								$gradenity_p_cnt    = absint( $gradenity_stat['partial_count'] );
								$gradenity_w_cnt    = absint( $gradenity_stat['incorrect_count'] );

								$gradenity_c_pct = $gradenity_attempts > 0 ? round( ( $gradenity_c_cnt / $gradenity_attempts ) * 100, 1 ) : 0.0;
								$gradenity_p_pct = $gradenity_attempts > 0 ? round( ( $gradenity_p_cnt / $gradenity_attempts ) * 100, 1 ) : 0.0;
								$gradenity_w_pct = max( 0.0, round( 100.0 - $gradenity_c_pct - $gradenity_p_pct, 1 ) );

								$gradenity_hm_badge = $gradenity_c_pct >= 70 ? 'gd-badge--correct' : ( $gradenity_c_pct >= 45 ? 'gd-badge--partial' : 'gd-badge--alert' );

								/* translators: %d: question index number in heatmap. */
								$gradenity_hm_q_label = sprintf( __( 'Q#%d', 'gradenity' ), $gradenity_hm_num );
								/* translators: %s: percentage of students who answered this question fully correctly. */
								$gradenity_hm_rate = sprintf( __( '%s%% correct', 'gradenity' ), number_format_i18n( $gradenity_c_pct, 0 ) );
								/* translators: 1: correct count, 2: partial count, 3: incorrect count. */
								$gradenity_hm_breakdown = sprintf( __( '%1$d correct · %2$d partial · %3$d incorrect', 'gradenity' ), $gradenity_c_cnt, $gradenity_p_cnt, $gradenity_w_cnt );
								?>
								<div class="gd-heatmap-row">
									<div class="gd-heatmap-meta">
										<div>
											<strong class="gd-heatmap-qnum"><?php echo esc_html( $gradenity_hm_q_label ); ?></strong>
											<span class="gd-heatmap-prompt"><?php echo esc_html( wp_trim_words( (string) $gradenity_stat['prompt'], 16 ) ); ?></span>
										</div>
										<span class="gd-badge <?php echo esc_attr( $gradenity_hm_badge ); ?>">
											<?php echo esc_html( $gradenity_hm_rate ); ?>
										</span>
									</div>

									<div class="gd-heatmap-bar" role="img" aria-label="<?php echo esc_attr( $gradenity_hm_breakdown ); ?>">
										<?php if ( $gradenity_c_pct > 0 ) : ?>
											<span class="gd-hm-seg gd-hm-seg--correct" style="width: <?php echo esc_attr( $gradenity_c_pct ); ?>%;"></span>
										<?php endif; ?>
										<?php if ( $gradenity_p_pct > 0 ) : ?>
											<span class="gd-hm-seg gd-hm-seg--partial" style="width: <?php echo esc_attr( $gradenity_p_pct ); ?>%;"></span>
										<?php endif; ?>
										<?php if ( $gradenity_w_pct > 0 ) : ?>
											<span class="gd-hm-seg gd-hm-seg--alert" style="width: <?php echo esc_attr( $gradenity_w_pct ); ?>%;"></span>
										<?php endif; ?>
									</div>

									<div class="gd-heatmap-counts gd-text-muted">
										<?php echo esc_html( $gradenity_hm_breakdown ); ?>
									</div>
								</div>
								<?php
								++$gradenity_hm_num;
							endforeach;
							?>
						</div>
					</section>
				<?php endif; ?>
			<?php endif; ?>

			<!-- Manual Score Override Modal -->
			<div id="gd-override-modal" class="gd-modal-backdrop" hidden="hidden" role="dialog" aria-modal="true" aria-labelledby="gd-override-title">
				<div class="gd-modal-panel gd-card">
					<div class="gd-modal-head">
						<div>
							<h2 id="gd-override-title"><?php esc_html_e( 'Inspect & Override Score', 'gradenity' ); ?></h2>
							<p id="gd-override-subtitle" class="gd-text-muted gd-section-sub"></p>
						</div>
						<button type="button" id="gd-override-close" class="gd-btn gd-btn--secondary gd-btn-sm">
							<?php esc_html_e( 'Close', 'gradenity' ); ?>
						</button>
					</div>

					<form id="gd-override-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="gradenity_override_submission" />
						<input type="hidden" name="worksheet_id" value="<?php echo esc_attr( $gradenity_ws_id ); ?>" />
						<input type="hidden" id="gd-override-submission-id" name="submission_id" value="0" />
						<input type="hidden" id="gd-override-points-json" name="override_points_json" value="{}" />
						<?php wp_nonce_field( 'gradenity_override_submission_action', 'gradenity_override_nonce' ); ?>

						<div id="gd-override-answers-list" class="gd-override-answers-list"></div>

						<div class="gd-field gd-override-comment-field">
							<label class="gd-label" for="gd-override-comment">
								<?php esc_html_e( 'Teacher Comment (visible on student review page)', 'gradenity' ); ?>
							</label>
							<textarea id="gd-override-comment" name="teacher_comment" class="gd-textarea" rows="3"></textarea>
						</div>

						<div class="gd-modal-foot">
							<div class="gd-score-pill">
								<span><?php esc_html_e( 'Updated Total:', 'gradenity' ); ?></span>
								<strong id="gd-override-live-total">0.0</strong>
								<span id="gd-override-live-max"></span>
							</div>
							<button type="submit" class="gd-btn gd-btn--primary">
								<?php esc_html_e( 'Save Override & Approve', 'gradenity' ); ?>
							</button>
						</div>
					</form>

				</div>
			</div>
		</div>
	<?php endif; ?>
</div>
