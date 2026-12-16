<?php
/**
 * Frontend Student Worksheet Runner View ([gradenity_runner]).
 *
 * Rendered by Gradenity_Public::render_shortcode().
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="gradenity-app gradenity-runner" id="gradenity-runner-app" data-initial-pin="<?php echo esc_attr( $gradenity_pin ); ?>">
	<header class="gd-runner-header">
		<div class="gd-runner-brand">
			<span class="gd-runner-seal" aria-hidden="true">G</span>
			<div>
				<strong class="gd-runner-brand-name"><?php esc_html_e( 'Gradenity', 'gradenity' ); ?></strong>
				<span class="gd-text-muted gd-runner-tagline"><?php esc_html_e( 'Grading, made calm.', 'gradenity' ); ?></span>
			</div>
		</div>

		<div id="gd-runner-status-bar" class="gd-runner-status-bar" hidden="hidden">
			<span id="gd-runner-progress" class="gd-badge gd-badge--partial"></span>
			<span id="gd-runner-timer" class="gd-badge gd-badge--correct" hidden="hidden"></span>
		</div>
	</header>

	<div id="gd-runner-alert" class="gd-notice gd-notice--calm-alert gd-runner-alert" role="alert" hidden="hidden"></div>

	<!-- Step 1: Frictionless Student Entry (PIN + Name + Class) -->
	<section id="gd-runner-entry" class="gd-card gd-runner-panel">
		<h2 class="gd-runner-title"><?php esc_html_e( 'Join a Worksheet', 'gradenity' ); ?></h2>
		<p class="gd-text-muted gd-runner-intro">
			<?php esc_html_e( 'No account required. Enter the worksheet PIN from your teacher along with your name and class.', 'gradenity' ); ?>
		</p>

		<div id="gd-runner-preview-box" class="gd-card gd-card--sand gd-runner-preview" hidden="hidden">
			<div class="gd-runner-preview-badges">
				<span id="gd-preview-mode" class="gd-badge gd-badge--partial"></span>
				<span id="gd-preview-meta" class="gd-text-muted"></span>
			</div>
			<h3 id="gd-preview-title" class="gd-preview-title"></h3>
			<p id="gd-preview-desc" class="gd-text-muted gd-preview-desc"></p>
		</div>

		<form id="gd-runner-entry-form" class="gd-runner-form" novalidate="novalidate">
			<div class="gd-field">
				<label class="gd-label" for="gd-entry-pin"><?php esc_html_e( 'Worksheet PIN', 'gradenity' ); ?></label>
				<div class="gd-pin-input-row">
					<input
						type="text"
						id="gd-entry-pin"
						class="gd-input gd-pin-input"
						required="required"
						autocomplete="off"
						placeholder="<?php esc_attr_e( 'e.g. GD-4829A', 'gradenity' ); ?>"
						value="<?php echo esc_attr( $gradenity_pin ); ?>"
					/>
					<button type="button" id="gd-lookup-pin-btn" class="gd-btn gd-btn--secondary">
						<?php esc_html_e( 'Load', 'gradenity' ); ?>
					</button>
				</div>
			</div>

			<div class="gd-entry-grid">
				<div class="gd-field">
					<label class="gd-label" for="gd-entry-name"><?php esc_html_e( 'Your Full Name', 'gradenity' ); ?></label>
					<input
						type="text"
						id="gd-entry-name"
						class="gd-input"
						required="required"
						maxlength="120"
						placeholder="<?php esc_attr_e( 'e.g. Anna Kovacs', 'gradenity' ); ?>"
					/>
				</div>

				<div class="gd-field">
					<label class="gd-label" for="gd-entry-class"><?php esc_html_e( 'Class / Group', 'gradenity' ); ?></label>
					<input
						type="text"
						id="gd-entry-class"
						class="gd-input"
						maxlength="40"
						placeholder="<?php esc_attr_e( 'e.g. 8.A', 'gradenity' ); ?>"
					/>
				</div>
			</div>

			<div class="gd-runner-entry-actions">
				<button type="submit" id="gd-start-btn" class="gd-btn gd-btn--primary">
					<?php esc_html_e( 'Start Worksheet', 'gradenity' ); ?>
				</button>
			</div>
		</form>

		<div id="gd-recent-reviews-box" class="gd-recent-reviews" hidden="hidden">
			<h3><?php esc_html_e( 'Your Recent Review Links (This Browser)', 'gradenity' ); ?></h3>
			<ul id="gd-recent-reviews-list" class="gd-recent-list"></ul>
		</div>
	</section>

	<!-- Step 2: Active Worksheet Questions -->
	<section id="gd-runner-active" class="gd-runner-active" hidden="hidden">
		<div class="gd-card gd-runner-ws-head">
			<div class="gd-runner-ws-head-top">
				<span id="gd-active-mode-badge" class="gd-badge gd-badge--partial"></span>
				<span id="gd-active-student-meta" class="gd-text-muted"></span>
			</div>
			<h2 id="gd-active-title"></h2>
			<p id="gd-active-desc" class="gd-text-muted"></p>
			<div id="gd-anticheat-banner" class="gd-notice gd-notice--grace gd-anticheat-banner" hidden="hidden"></div>
			<div id="gd-autosave-note" class="gd-autosave-note gd-text-muted"></div>
		</div>

		<form id="gd-runner-questions-form" novalidate="novalidate">
			<div id="gd-runner-questions-list" class="gd-runner-questions-list"></div>

			<div class="gd-card gd-runner-submit-bar">
				<p class="gd-text-muted gd-submit-hint">
					<?php esc_html_e( 'Double-check your answers before submitting. You will receive a personal review link right away.', 'gradenity' ); ?>
				</p>
				<button type="submit" id="gd-submit-btn" class="gd-btn gd-btn--primary">
					<?php esc_html_e( 'Submit Worksheet', 'gradenity' ); ?>
				</button>
			</div>
		</form>
	</section>

	<!-- Step 3: Calm Submission Confirmation & Review Token -->
	<section id="gd-runner-result" class="gd-card gd-runner-panel" hidden="hidden"></section>
</div>
