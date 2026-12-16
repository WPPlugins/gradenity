<?php
/**
 * Worksheet Builder View (Core 6 Question Types + Grading Scale + Local QR Share).
 *
 * Rendered by Gradenity_Admin::render_admin_page() when view=builder.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gradenity_is_editing = is_array( $gradenity_worksheet );
$gradenity_ws_id      = $gradenity_is_editing ? absint( $gradenity_worksheet['id'] ) : 0;
$gradenity_ws_title   = $gradenity_is_editing ? (string) $gradenity_worksheet['title'] : '';
$gradenity_ws_desc    = $gradenity_is_editing ? (string) $gradenity_worksheet['description'] : '';
$gradenity_ws_subject = $gradenity_is_editing ? (string) $gradenity_worksheet['subject'] : '';
$gradenity_ws_grade   = $gradenity_is_editing ? (string) $gradenity_worksheet['grade_level'] : '';
$gradenity_ws_mode    = $gradenity_is_editing ? (string) $gradenity_worksheet['mode'] : 'practice';
$gradenity_ws_status  = $gradenity_is_editing ? (string) $gradenity_worksheet['status'] : 'draft';
$gradenity_ws_time    = $gradenity_is_editing ? absint( $gradenity_worksheet['time_limit_minutes'] ) : 0;
$gradenity_ws_pin     = $gradenity_is_editing ? (string) $gradenity_worksheet['access_pin'] : '';
$gradenity_ws_max     = $gradenity_is_editing ? floatval( $gradenity_worksheet['max_score'] ) : 0.0;
$gradenity_back_url   = Gradenity_Admin::get_nav_url( array( 'view' => 'dashboard' ) );

$gradenity_settings_raw = $gradenity_is_editing ? json_decode( (string) $gradenity_worksheet['settings_json'], true ) : array();
$gradenity_settings     = is_array( $gradenity_settings_raw ) ? $gradenity_settings_raw : array();
$gradenity_shuffle      = ! empty( $gradenity_settings['shuffle_questions'] );
$gradenity_show_review  = array_key_exists( 'show_review_answers', $gradenity_settings ) ? ! empty( $gradenity_settings['show_review_answers'] ) : true;

$gradenity_scale_raw = $gradenity_is_editing ? json_decode( (string) $gradenity_worksheet['grading_scale_json'], true ) : array();
$gradenity_scale     = ( is_array( $gradenity_scale_raw ) && ! empty( $gradenity_scale_raw ) )
	? $gradenity_scale_raw
	: $gradenity_presets['hu_5']['bands'];

$gradenity_builder_questions = array();

foreach ( $gradenity_questions as $gradenity_q_row ) {
	$gradenity_qd = json_decode( (string) $gradenity_q_row['question_data_json'], true );
	$gradenity_ak = json_decode( (string) $gradenity_q_row['answer_key_json'], true );

	$gradenity_builder_questions[] = array(
		'question_type' => (string) $gradenity_q_row['question_type'],
		'points'        => floatval( $gradenity_q_row['points'] ),
		'question_data' => is_array( $gradenity_qd ) ? $gradenity_qd : array(),
		'answer_key'    => is_array( $gradenity_ak ) ? $gradenity_ak : array(),
		'explanation'   => (string) $gradenity_q_row['explanation'],
	);
}

$gradenity_questions_json = Gradenity_DB::encode_json( $gradenity_builder_questions );
$gradenity_scale_json     = Gradenity_DB::encode_json( $gradenity_scale );
$gradenity_student_url    = '' !== $gradenity_ws_pin ? Gradenity_Admin::get_student_pin_url( $gradenity_ws_pin ) : '';
$gradenity_qr_svg         = '' !== $gradenity_student_url ? Gradenity_QR::generate_svg( $gradenity_student_url, 180 ) : '';
?>
<div class="wrap gradenity-app gradenity-admin-shell">
	<form id="gradenity-builder-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="gradenity_save_worksheet" />
		<input type="hidden" name="worksheet_id" value="<?php echo esc_attr( $gradenity_ws_id ); ?>" />
		<input type="hidden" id="gradenity-questions-json" name="questions_json" value="<?php echo esc_attr( $gradenity_questions_json ); ?>" />
		<input type="hidden" id="gradenity-grading-scale-json" name="grading_scale_json" value="<?php echo esc_attr( $gradenity_scale_json ); ?>" />
		<?php wp_nonce_field( 'gradenity_save_worksheet_action', 'gradenity_save_nonce' ); ?>

		<header class="gd-topbar">
			<div class="gd-brand">
				<a class="gd-btn gd-btn--secondary" href="<?php echo esc_url( $gradenity_back_url ); ?>">
					<?php esc_html_e( '← Back', 'gradenity' ); ?>
				</a>
				<div>
					<h1 class="gd-brand-title">
						<?php
						if ( $gradenity_is_editing ) {
							esc_html_e( 'Edit Worksheet', 'gradenity' );
						} else {
							esc_html_e( 'New Worksheet', 'gradenity' );
						}
						?>
					</h1>
					<p class="gd-brand-tagline gd-text-muted">
						<?php esc_html_e( 'Create questions calmly. Automatic grading handles the rest.', 'gradenity' ); ?>
					</p>
				</div>
			</div>

			<div class="gd-topbar-actions">
				<?php if ( '' !== $gradenity_ws_pin ) : ?>
					<span class="gd-pin-pill"><?php echo esc_html( $gradenity_ws_pin ); ?></span>
				<?php endif; ?>
				<?php if ( $gradenity_is_editing ) : ?>
					<?php
					$gradenity_builder_gb_url = Gradenity_Admin::get_nav_url(
						array(
							'view'         => 'gradebook',
							'worksheet_id' => $gradenity_ws_id,
						)
					);
					?>
					<a class="gd-btn gd-btn--secondary" href="<?php echo esc_url( $gradenity_builder_gb_url ); ?>">
						<?php esc_html_e( 'Gradebook', 'gradenity' ); ?>
					</a>
				<?php endif; ?>
				<button type="submit" class="gd-btn gd-btn--primary">
					<?php esc_html_e( 'Save Worksheet', 'gradenity' ); ?>
				</button>
			</div>
		</header>

		<?php if ( 'saved' === $gradenity_msg ) : ?>
			<div class="gd-notice gd-badge--correct gd-flash" role="status">
				<?php esc_html_e( 'Worksheet saved cleanly.', 'gradenity' ); ?>
			</div>
		<?php endif; ?>

		<div class="gd-builder-layout">
			<div class="gd-builder-main">
				<section class="gd-card gd-builder-section">
					<h2><?php esc_html_e( 'Worksheet Details', 'gradenity' ); ?></h2>

					<div class="gd-field">
						<label class="gd-label" for="gd-ws-title"><?php esc_html_e( 'Title', 'gradenity' ); ?></label>
						<input
							type="text"
							id="gd-ws-title"
							name="title"
							class="gd-input"
							required="required"
							placeholder="<?php esc_attr_e( 'e.g. 7th Grade Biology — Ecosystems Quiz', 'gradenity' ); ?>"
							value="<?php echo esc_attr( $gradenity_ws_title ); ?>"
						/>
					</div>

					<div class="gd-field-grid">
						<div class="gd-field">
							<label class="gd-label" for="gd-ws-subject"><?php esc_html_e( 'Subject', 'gradenity' ); ?></label>
							<input
								type="text"
								id="gd-ws-subject"
								name="subject"
								class="gd-input"
								placeholder="<?php esc_attr_e( 'e.g. Mathematics, History', 'gradenity' ); ?>"
								value="<?php echo esc_attr( $gradenity_ws_subject ); ?>"
							/>
						</div>

						<div class="gd-field">
							<label class="gd-label" for="gd-ws-grade"><?php esc_html_e( 'Grade Level', 'gradenity' ); ?></label>
							<input
								type="text"
								id="gd-ws-grade"
								name="grade_level"
								class="gd-input"
								placeholder="<?php esc_attr_e( 'e.g. 8th Grade', 'gradenity' ); ?>"
								value="<?php echo esc_attr( $gradenity_ws_grade ); ?>"
							/>
						</div>
					</div>

					<div class="gd-field">
						<label class="gd-label" for="gd-ws-description"><?php esc_html_e( 'Instructions for Students (optional)', 'gradenity' ); ?></label>
						<textarea
							id="gd-ws-description"
							name="description"
							class="gd-textarea"
							rows="3"
							placeholder="<?php esc_attr_e( 'Read every question carefully before submitting.', 'gradenity' ); ?>"
						><?php echo esc_textarea( $gradenity_ws_desc ); ?></textarea>
					</div>
				</section>

				<section class="gd-card gd-builder-section">
					<div class="gd-section-header">
						<div>
							<h2><?php esc_html_e( 'Questions', 'gradenity' ); ?></h2>
							<p class="gd-text-muted gd-section-sub">
								<?php esc_html_e( 'Build your worksheet with the 6 auto-graded core question types.', 'gradenity' ); ?>
							</p>
						</div>
						<div class="gd-score-pill">
							<span><?php esc_html_e( 'Total:', 'gradenity' ); ?></span>
							<strong id="gradenity-live-max-score"><?php echo esc_html( number_format( $gradenity_ws_max, 1 ) ); ?></strong>
							<span><?php esc_html_e( 'pts', 'gradenity' ); ?></span>
						</div>
					</div>

					<div id="gradenity-question-list" class="gd-question-list" aria-live="polite"></div>

					<div class="gd-add-q-panel">
						<p class="gd-label"><?php esc_html_e( 'Add Question', 'gradenity' ); ?></p>
						<div class="gd-add-q-bar">
							<button type="button" class="gd-btn gd-btn--secondary gd-add-q-btn" data-qtype="single_choice">
								<?php esc_html_e( '+ Single Choice', 'gradenity' ); ?>
							</button>
							<button type="button" class="gd-btn gd-btn--secondary gd-add-q-btn" data-qtype="multiple_choice">
								<?php esc_html_e( '+ Multiple Choice', 'gradenity' ); ?>
							</button>
							<button type="button" class="gd-btn gd-btn--secondary gd-add-q-btn" data-qtype="true_false">
								<?php esc_html_e( '+ True / False', 'gradenity' ); ?>
							</button>
							<button type="button" class="gd-btn gd-btn--secondary gd-add-q-btn" data-qtype="short_text">
								<?php esc_html_e( '+ Short Answer', 'gradenity' ); ?>
							</button>
							<button type="button" class="gd-btn gd-btn--secondary gd-add-q-btn" data-qtype="pairing">
								<?php esc_html_e( '+ Matching Pairs', 'gradenity' ); ?>
							</button>
							<button type="button" class="gd-btn gd-btn--secondary gd-add-q-btn" data-qtype="fill_blank">
								<?php esc_html_e( '+ Fill in the Blanks', 'gradenity' ); ?>
							</button>
						</div>
					</div>
				</section>
			</div>

			<aside class="gd-builder-sidebar">
				<section class="gd-card gd-builder-section">
					<h2><?php esc_html_e( 'Delivery Settings', 'gradenity' ); ?></h2>

					<div class="gd-field">
						<label class="gd-label" for="gd-ws-status"><?php esc_html_e( 'Status', 'gradenity' ); ?></label>
						<select id="gd-ws-status" name="status" class="gd-select">
							<option value="draft" <?php selected( $gradenity_ws_status, 'draft' ); ?>>
								<?php esc_html_e( 'Draft (hidden from students)', 'gradenity' ); ?>
							</option>
							<option value="published" <?php selected( $gradenity_ws_status, 'published' ); ?>>
								<?php esc_html_e( 'Published (open via PIN / QR)', 'gradenity' ); ?>
							</option>
							<option value="closed" <?php selected( $gradenity_ws_status, 'closed' ); ?>>
								<?php esc_html_e( 'Closed (no new submissions)', 'gradenity' ); ?>
							</option>
						</select>
					</div>

					<div class="gd-field">
						<label class="gd-label" for="gd-ws-mode"><?php esc_html_e( 'Assessment Mode', 'gradenity' ); ?></label>
						<select id="gd-ws-mode" name="mode" class="gd-select">
							<option value="practice" <?php selected( $gradenity_ws_mode, 'practice' ); ?>>
								<?php esc_html_e( 'Practice Mode (instant feedback)', 'gradenity' ); ?>
							</option>
							<option value="exam" <?php selected( $gradenity_ws_mode, 'exam' ); ?>>
								<?php esc_html_e( 'Exam Mode (timed, delayed answers)', 'gradenity' ); ?>
							</option>
						</select>
					</div>

					<div class="gd-field">
						<label class="gd-label" for="gd-ws-time"><?php esc_html_e( 'Time Limit (minutes, 0 = unlimited)', 'gradenity' ); ?></label>
						<input
							type="number"
							id="gd-ws-time"
							name="time_limit_minutes"
							class="gd-input"
							min="0"
							max="300"
							step="1"
							value="<?php echo esc_attr( $gradenity_ws_time ); ?>"
						/>
					</div>

					<label class="gd-checkbox-row">
						<input type="checkbox" name="shuffle_questions" value="1" <?php checked( $gradenity_shuffle ); ?> />
						<span><?php esc_html_e( 'Shuffle question order per student', 'gradenity' ); ?></span>
					</label>

					<label class="gd-checkbox-row">
						<input type="checkbox" name="show_review_answers" value="1" <?php checked( $gradenity_show_review ); ?> />
						<span><?php esc_html_e( 'Show correct answers on review token page', 'gradenity' ); ?></span>
					</label>
				</section>

				<section class="gd-card gd-builder-section">
					<h2><?php esc_html_e( 'Grading Scale', 'gradenity' ); ?></h2>

					<div class="gd-field">
						<label class="gd-label" for="gd-scale-preset"><?php esc_html_e( 'Load Preset', 'gradenity' ); ?></label>
						<select id="gd-scale-preset" class="gd-select">
							<option value=""><?php esc_html_e( '— Choose a grading preset —', 'gradenity' ); ?></option>
							<?php foreach ( $gradenity_presets as $gradenity_preset_key => $gradenity_preset_info ) : ?>
								<option value="<?php echo esc_attr( $gradenity_preset_key ); ?>">
									<?php echo esc_html( $gradenity_preset_info['label'] ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<table class="gd-scale-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Min %', 'gradenity' ); ?></th>
								<th><?php esc_html_e( 'Grade', 'gradenity' ); ?></th>
								<th><?php esc_html_e( 'Label', 'gradenity' ); ?></th>
							</tr>
						</thead>
						<tbody id="gradenity-scale-tbody"></tbody>
					</table>
				</section>

				<?php if ( $gradenity_is_editing && '' !== $gradenity_ws_pin ) : ?>
					<section class="gd-card gd-card--sand gd-builder-section">
						<h2><?php esc_html_e( 'Student Access (PIN & QR)', 'gradenity' ); ?></h2>

						<div class="gd-field">
							<span class="gd-label"><?php esc_html_e( 'Access PIN', 'gradenity' ); ?></span>
							<div class="gd-copy-row">
								<input type="text" class="gd-input gd-mono" readonly="readonly" value="<?php echo esc_attr( $gradenity_ws_pin ); ?>" />
								<button type="button" class="gd-btn gd-btn--secondary gd-copy-btn" data-copy-text="<?php echo esc_attr( $gradenity_ws_pin ); ?>">
									<?php esc_html_e( 'Copy', 'gradenity' ); ?>
								</button>
							</div>
						</div>

						<div class="gd-field">
							<span class="gd-label"><?php esc_html_e( 'Direct Student Link', 'gradenity' ); ?></span>
							<div class="gd-copy-row">
								<input type="text" class="gd-input" readonly="readonly" value="<?php echo esc_url( $gradenity_student_url ); ?>" />
								<button type="button" class="gd-btn gd-btn--secondary gd-copy-btn" data-copy-text="<?php echo esc_url( $gradenity_student_url ); ?>">
									<?php esc_html_e( 'Copy', 'gradenity' ); ?>
								</button>
							</div>
						</div>

						<?php if ( '' !== $gradenity_qr_svg ) : ?>
							<div class="gd-share-qr-box">
								<?php echo wp_kses( $gradenity_qr_svg, $gradenity_svg_allowed ); ?>
								<p class="gd-text-muted gd-qr-caption">
									<?php esc_html_e( 'Generated locally as SVG — project on screen for instant phone access.', 'gradenity' ); ?>
								</p>
							</div>
						<?php endif; ?>
					</section>
				<?php endif; ?>
			</aside>
		</div>
	</form>

</div>
