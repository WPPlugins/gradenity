<?php
/**
 * Teacher Workspace Dashboard (App Shell).
 *
 * Rendered by Gradenity_Admin::render_admin_page().
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gradenity_dashboard_url = Gradenity_Admin::get_nav_url(
	array(
		'view' => 'dashboard',
	)
);
$gradenity_help_url      = Gradenity_Admin::get_nav_url(
	array(
		'view' => 'help',
	)
);
$gradenity_new_url       = Gradenity_Admin::get_nav_url(
	array(
		'view' => 'builder',
	)
);
?>
<div class="wrap gradenity-app gradenity-admin-shell">
	<header class="gd-topbar">
		<div class="gd-brand">
			<span class="gd-brand-seal" aria-hidden="true">G</span>
			<div>
				<h1 class="gd-brand-title"><?php esc_html_e( 'Gradenity', 'gradenity' ); ?></h1>
				<p class="gd-brand-tagline gd-text-muted"><?php esc_html_e( 'Grading, made calm.', 'gradenity' ); ?></p>
			</div>

			<nav class="gd-shell-nav" aria-label="<?php esc_attr_e( 'Gradenity sections', 'gradenity' ); ?>">
				<a class="gd-nav-tab gd-nav-tab--active" href="<?php echo esc_url( $gradenity_dashboard_url ); ?>" aria-current="page">
					<?php esc_html_e( 'Worksheets', 'gradenity' ); ?>
				</a>
				<a class="gd-nav-tab" href="<?php echo esc_url( $gradenity_help_url ); ?>">
					<?php esc_html_e( 'Help & FAQ', 'gradenity' ); ?>
				</a>
			</nav>
		</div>

		<div class="gd-topbar-actions">

			<button type="button" class="gd-btn gd-btn--gold" data-open-pro-modal="1">
				<span class="dashicons dashicons-star-filled" aria-hidden="true"></span>
				<?php esc_html_e( 'Discover Gradenity Pro', 'gradenity' ); ?>
			</button>

			<a class="gd-btn gd-btn--primary" href="<?php echo esc_url( $gradenity_new_url ); ?>">
				<?php esc_html_e( '+ New Worksheet', 'gradenity' ); ?>
			</a>
		</div>
	</header>

	<?php if ( 'deleted' === $gradenity_msg ) : ?>
		<div class="gd-notice gd-badge--correct gd-flash" role="status">
			<?php esc_html_e( 'Worksheet deleted cleanly.', 'gradenity' ); ?>
		</div>
	<?php elseif ( 'save_error' === $gradenity_msg || 'delete_error' === $gradenity_msg ) : ?>
		<div class="gd-notice gd-notice--calm-alert gd-flash" role="alert">
			<?php esc_html_e( 'The requested action could not be completed. Please try again.', 'gradenity' ); ?>
		</div>
	<?php endif; ?>

	<main class="gd-dashboard-main">
		<?php if ( empty( $gradenity_worksheets ) ) : ?>
			<section class="gd-shell-panel gd-empty-state">
				<h2><?php esc_html_e( 'Create your first calm worksheet', 'gradenity' ); ?></h2>
				<p class="gd-text-muted">
					<?php esc_html_e( 'Build quizzes, practice sheets, and timed exams with automatic grading and instant student PIN/QR access.', 'gradenity' ); ?>
				</p>
				<a class="gd-btn gd-btn--primary" href="<?php echo esc_url( $gradenity_new_url ); ?>">
					<?php esc_html_e( 'Create First Worksheet', 'gradenity' ); ?>
				</a>
			</section>
		<?php else : ?>
			<section class="gd-worksheet-grid">
				<?php foreach ( $gradenity_worksheets as $gradenity_ws ) : ?>
					<?php
					$gradenity_ws_id         = absint( $gradenity_ws['id'] );
					$gradenity_sub_count     = Gradenity_DB::count_worksheet_submissions( $gradenity_ws_id );
					$gradenity_edit_url      = Gradenity_Admin::get_nav_url(
						array(
							'view'         => 'builder',
							'worksheet_id' => $gradenity_ws_id,
						)
					);
					$gradenity_gradebook_url = Gradenity_Admin::get_nav_url(
						array(
							'view'         => 'gradebook',
							'worksheet_id' => $gradenity_ws_id,
						)
					);
					$gradenity_student_url   = Gradenity_Admin::get_student_pin_url( $gradenity_ws['access_pin'] );
					$gradenity_qr_svg        = Gradenity_QR::generate_svg( $gradenity_student_url, 112 );

					$gradenity_status_labels = array(
						'draft'     => __( 'Draft', 'gradenity' ),
						'published' => __( 'Published', 'gradenity' ),
						'closed'    => __( 'Closed', 'gradenity' ),
					);
					$gradenity_status_key    = isset( $gradenity_status_labels[ $gradenity_ws['status'] ] ) ? $gradenity_ws['status'] : 'draft';
					$gradenity_status_class  = 'published' === $gradenity_status_key ? 'gd-badge--correct' : ( 'closed' === $gradenity_status_key ? 'gd-badge--alert' : 'gd-badge--partial' );

					/* translators: %d: number of student submissions for this worksheet. */
					$gradenity_sub_text = sprintf( _n( '%d submission', '%d submissions', $gradenity_sub_count, 'gradenity' ), $gradenity_sub_count );
					?>
					<article class="gd-card gd-ws-card">
						<div class="gd-ws-card-head">
							<span class="gd-badge <?php echo esc_attr( $gradenity_status_class ); ?>">
								<?php echo esc_html( $gradenity_status_labels[ $gradenity_status_key ] ); ?>
							</span>
							<span class="gd-pin-pill" title="<?php esc_attr_e( 'Student access PIN', 'gradenity' ); ?>">
								<?php echo esc_html( $gradenity_ws['access_pin'] ); ?>
							</span>
						</div>

						<h2 class="gd-ws-title">
							<a href="<?php echo esc_url( $gradenity_edit_url ); ?>">
								<?php echo esc_html( $gradenity_ws['title'] ); ?>
							</a>
						</h2>

						<p class="gd-ws-meta gd-text-muted">
							<?php
							$gradenity_meta_parts = array_filter(
								array(
									$gradenity_ws['subject'],
									$gradenity_ws['grade_level'],
									'exam' === $gradenity_ws['mode'] ? __( 'Exam mode', 'gradenity' ) : __( 'Practice mode', 'gradenity' ),
								)
							);
							echo esc_html( implode( ' · ', $gradenity_meta_parts ) );
							?>
						</p>

						<div class="gd-ws-share-row">
							<div class="gd-ws-stats">
								<strong><?php echo esc_html( $gradenity_sub_text ); ?></strong>
								<span class="gd-text-muted">
									<?php
									/* translators: %s: maximum possible score for this worksheet. */
									$gradenity_max_text = sprintf( __( 'Max score: %s pts', 'gradenity' ), number_format_i18n( floatval( $gradenity_ws['max_score'] ), 1 ) );
									echo esc_html( $gradenity_max_text );
									?>
								</span>
							</div>

							<?php if ( '' !== $gradenity_qr_svg ) : ?>
								<div class="gd-ws-qr-thumb" title="<?php echo esc_attr( $gradenity_student_url ); ?>">
									<?php echo wp_kses( $gradenity_qr_svg, $gradenity_svg_allowed ); ?>
								</div>
							<?php endif; ?>
						</div>

						<div class="gd-ws-actions">
							<a class="gd-btn gd-btn--primary" href="<?php echo esc_url( $gradenity_edit_url ); ?>">
								<?php esc_html_e( 'Edit Worksheet', 'gradenity' ); ?>
							</a>

							<a class="gd-btn gd-btn--secondary" href="<?php echo esc_url( $gradenity_gradebook_url ); ?>">
								<?php esc_html_e( 'Gradebook', 'gradenity' ); ?>
							</a>

							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="gd-inline-form">
								<input type="hidden" name="action" value="gradenity_delete_worksheet" />
								<input type="hidden" name="worksheet_id" value="<?php echo esc_attr( $gradenity_ws_id ); ?>" />
								<?php wp_nonce_field( 'gradenity_delete_worksheet_action', 'gradenity_delete_nonce' ); ?>
								<button type="submit" class="gd-btn gd-btn--secondary gd-btn-delete-ws" data-confirm="<?php esc_attr_e( 'Delete this worksheet and all its submissions permanently?', 'gradenity' ); ?>">
									<?php esc_html_e( 'Delete', 'gradenity' ); ?>
								</button>
							</form>
						</div>
					</article>
				<?php endforeach; ?>
			</section>
		<?php endif; ?>
	</main>

	<?php
	require GRADENITY_PLUGIN_DIR . 'admin/views/pro-modal.php';
	?>
</div>
