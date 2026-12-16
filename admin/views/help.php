<?php
/**
 * Teacher Guide, Shortcode Reference & Frequently Asked Questions (Help & FAQ).
 *
 * Documents strictly the features included in Gradenity Core (Free),
 * with a calm Pro edition highlight banner at the bottom for Free users.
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
$gradenity_pro_site      = Gradenity_Admin::get_pro_site_info();
$gradenity_show_wp_setup = true;
$gradenity_help_subtitle = __( 'Setup guide, shortcode reference, and frequently asked questions for creating worksheets, running assessments, and grading calmly.', 'gradenity' );

?>
<div class="wrap gradenity-app gradenity-admin-shell gd-help-page">
	<header class="gd-topbar">
		<div class="gd-brand">
			<span class="gd-brand-seal" aria-hidden="true">G</span>
			<div>
				<h1 class="gd-brand-title"><?php esc_html_e( 'Gradenity', 'gradenity' ); ?></h1>
				<p class="gd-brand-tagline gd-text-muted"><?php esc_html_e( 'Grading, made calm.', 'gradenity' ); ?></p>
			</div>

			<nav class="gd-shell-nav" aria-label="<?php esc_attr_e( 'Gradenity sections', 'gradenity' ); ?>">
				<a class="gd-nav-tab" href="<?php echo esc_url( $gradenity_dashboard_url ); ?>">
					<?php esc_html_e( 'Worksheets', 'gradenity' ); ?>
				</a>
				<a class="gd-nav-tab gd-nav-tab--active" href="<?php echo esc_url( $gradenity_help_url ); ?>" aria-current="page">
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

	<div class="gd-help-intro">
		<h2><?php esc_html_e( 'Gradenity — Teacher Guide & Documentation', 'gradenity' ); ?></h2>
		<p class="gd-text-muted">
			<?php echo esc_html( $gradenity_help_subtitle ); ?>
		</p>
	</div>

	<!-- 4-Step Quick Start Grid -->
	<section class="gd-help-steps-grid" aria-label="<?php esc_attr_e( 'Quick start steps', 'gradenity' ); ?>">
		<article class="gd-card gd-help-step-card gd-help-step-card--1">
			<h3><?php esc_html_e( '1. Create & Configure Worksheets', 'gradenity' ); ?></h3>
			<p class="gd-text-muted">
				<?php esc_html_e( 'Set a title, subject, grade level, optional time limit, and choose Practice Mode (instant feedback) or Exam Mode (delayed answers and focus monitoring), plus Hungarian 1–5 or International A–F grading presets.', 'gradenity' ); ?>
			</p>
		</article>

		<article class="gd-card gd-help-step-card gd-help-step-card--2">
			<h3><?php esc_html_e( '2. Add 6 Auto-Graded Question Types', 'gradenity' ); ?></h3>
			<p class="gd-text-muted">
				<?php esc_html_e( 'Build assessments with Single Choice, Multiple Choice (with proportional partial credit), True / False, Short Answer (multiple accepted answers), Matching Pairs, and Fill in the Blanks ([[answer]] syntax).', 'gradenity' ); ?>
			</p>
		</article>

		<article class="gd-card gd-help-step-card gd-help-step-card--3">
			<h3><?php esc_html_e( '3. Share via PIN or Local QR Code', 'gradenity' ); ?></h3>
			<p class="gd-text-muted">
				<?php esc_html_e( 'Publish your worksheet and share its unique PIN code or locally generated SVG QR code. Students join on any phone, tablet, or computer without creating a WordPress account.', 'gradenity' ); ?>
			</p>
		</article>

		<article class="gd-card gd-help-step-card gd-help-step-card--4">
			<h3><?php esc_html_e( '4. Gradebook & Kréta ABC Dictation', 'gradenity' ); ?></h3>
			<p class="gd-text-muted">
				<?php esc_html_e( 'Filter results by class tabs, step through students in Hungarian ABC order with keyboard shortcuts, inspect the question-level accuracy heatmap, and manually adjust scores or add feedback.', 'gradenity' ); ?>
			</p>
		</article>
	</section>

	<?php if ( $gradenity_show_wp_setup ) : ?>
	<!-- Shortcode Reference -->
	<section class="gd-card gd-help-section">
		<h2><?php esc_html_e( 'Shortcode Reference', 'gradenity' ); ?></h2>
		<p class="gd-text-muted">
			<?php esc_html_e( 'Insert the following shortcode into any published WordPress page or post where students should open and complete worksheets:', 'gradenity' ); ?>
		</p>

		<div class="gd-gb-table-wrap">
			<table class="gd-help-ref-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Shortcode', 'gradenity' ); ?></th>
						<th><?php esc_html_e( 'Purpose & Behavior', 'gradenity' ); ?></th>
						<th><?php esc_html_e( 'Suggested Page Slug', 'gradenity' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<tr>
						<td>
							<div class="gd-copy-row">
								<code class="gd-code-pill">[gradenity_runner]</code>
								<button type="button" class="gd-btn gd-btn--secondary gd-btn-sm gd-copy-btn" data-copy-text="[gradenity_runner]">
									<?php esc_html_e( 'Copy', 'gradenity' ); ?>
								</button>
							</div>
						</td>
						<td>
							<strong><?php esc_html_e( 'Student Worksheet Runner & Review View:', 'gradenity' ); ?></strong>
							<?php esc_html_e( 'Displays the PIN entry form (or auto-loads the worksheet from a QR link), runs the assessment locally in the browser with autosave and timer, and renders encrypted student review pages (?gd_review=...). You can also pre-fill a specific worksheet using [gradenity_runner pin="GD-XXXXX"].', 'gradenity' ); ?>
						</td>
						<td><code class="gd-code-pill">/worksheet/</code></td>
					</tr>
				</tbody>
			</table>
		</div>
	</section>
	<?php endif; ?>

	<!-- Frequently Asked Questions (Strictly Free Features) -->
	<section class="gd-card gd-help-section">
		<h2><?php esc_html_e( 'Frequently Asked Questions (FAQ)', 'gradenity' ); ?></h2>

		<div class="gd-faq-list">
			<?php if ( $gradenity_show_wp_setup ) : ?>
			<article class="gd-faq-item">
				<h3><?php esc_html_e( 'How do I set up the student worksheet page?', 'gradenity' ); ?></h3>
				<p class="gd-text-muted">
					<?php esc_html_e( 'Create a new WordPress page (for example, "Worksheet" or "Feladatlap"), paste the [gradenity_runner] shortcode into the content, and publish it. Gradenity automatically detects this page and points all generated QR codes and student links directly to it.', 'gradenity' ); ?>
				</p>
			</article>
			<?php endif; ?>

			<article class="gd-faq-item">
				<h3><?php esc_html_e( 'Do students need to register or log in to complete a worksheet?', 'gradenity' ); ?></h3>
				<p class="gd-text-muted">
					<?php esc_html_e( 'No. Students simply enter the worksheet PIN (or scan the QR code), type their full name and class (e.g. 8.A), and start immediately. Progress is saved automatically in their browser while they work.', 'gradenity' ); ?>
				</p>
			</article>

			<article class="gd-faq-item">
				<h3><?php esc_html_e( 'How can students check their graded answers later without an account?', 'gradenity' ); ?></h3>
				<p class="gd-text-muted">
					<?php esc_html_e( 'Every submission generates a unique, cryptographically secure 64-character review link. Students can copy or bookmark this link (and reopen it from the recent links list on the runner page) to view their score, grade, and explanations.', 'gradenity' ); ?>
				</p>
			</article>

			<article class="gd-faq-item">
				<h3><?php esc_html_e( 'What is the difference between Practice Mode and Exam Mode?', 'gradenity' ); ?></h3>
				<p class="gd-text-muted">
					<?php esc_html_e( 'Practice Mode shows the student their score, percentage, and grade right after submission. Exam Mode supports countdown timers with automatic submission, question shuffling, copy protection, and records tab switches or window focus changes for the teacher in the Gradebook.', 'gradenity' ); ?>
				</p>
			</article>

			<article class="gd-faq-item">
				<h3><?php esc_html_e( 'How do I create Fill in the Blanks questions?', 'gradenity' ); ?></h3>
				<p class="gd-text-muted">
					<?php esc_html_e( 'Wrap each missing word inside double square brackets, for example: The capital of Hungary is [[Budapest]]. You can also allow multiple accepted answers inside one blank separated by a vertical bar: [[Budapest|Pest]].', 'gradenity' ); ?>
				</p>
			</article>

			<article class="gd-faq-item">
				<h3><?php esc_html_e( 'Does Gradenity load external fonts, scripts, or QR code APIs?', 'gradenity' ); ?></h3>
				<p class="gd-text-muted">
					<?php esc_html_e( 'No. Gradenity Core uses native system typography and generates all styles, scripts, and ISO/IEC 18004 SVG QR codes 100% locally on your own WordPress installation with zero external requests.', 'gradenity' ); ?>
				</p>
			</article>
		</div>
	</section>

	<!-- Technical Support & Feedback Strip -->
	<section class="gd-support-bar">
		<div>
			<strong><?php esc_html_e( 'Technical Support & Feedback', 'gradenity' ); ?></strong>
			<p class="gd-text-muted">
				<?php esc_html_e( 'For technical questions, bug reports, or feature requests, please contact our support team:', 'gradenity' ); ?>
			</p>
		</div>
		<a class="gd-btn gd-btn--primary" href="<?php echo esc_url( 'mailto:support@gradenity.com' ); ?>">
			<span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
			<?php echo esc_html( 'support@gradenity.com' ); ?>
		</a>
	</section>

	<!-- Pro Edition Highlight Banner (Free version only) -->
	<section class="gd-pro-banner" aria-labelledby="gd-pro-banner-heading">
		<div class="gd-pro-banner-main">
			<span class="gd-pro-banner-eyebrow"><?php esc_html_e( 'PRO EDITION', 'gradenity' ); ?></span>
			<h2 id="gd-pro-banner-heading">
				<?php esc_html_e( 'Save even more evening hours with Gradenity Pro', 'gradenity' ); ?>
			</h2>
			<p>
				<?php esc_html_e( 'Unlock AI worksheet generation and Smart Import, NAT / Curriculum Standards alignment, 5 interactive question types (Drag & Drop Grouping, Image Hotspot / Blind Map, Audio & Video Media, AI Pre-Graded Essays, Math Formulas), 1-click printable A4 PDFs with school branding, and Excel CSV export.', 'gradenity' ); ?>
			</p>

			<div class="gd-pro-banner-actions">
				<button type="button" class="gd-btn gd-btn--secondary" data-open-pro-modal="1">
					<?php esc_html_e( 'Explore Pro Modules', 'gradenity' ); ?>
				</button>
				<a class="gd-btn gd-btn--gold" href="<?php echo esc_url( $gradenity_pro_site['url'] ); ?>" target="_blank" rel="noopener noreferrer">
					<?php echo esc_html( $gradenity_pro_site['cta'] ); ?>
				</a>
			</div>
		</div>

		<div class="gd-pro-banner-grid">
			<div class="gd-pro-mini-tile">
				<span class="dashicons dashicons-superhero-alt" aria-hidden="true"></span>
				<span><?php esc_html_e( 'AI & Smart Import', 'gradenity' ); ?></span>
			</div>
			<div class="gd-pro-mini-tile">
				<span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span>
				<span><?php esc_html_e( 'NAT / Curriculum Engine', 'gradenity' ); ?></span>
			</div>
			<div class="gd-pro-mini-tile">
				<span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Drag & Drop + Blind Map', 'gradenity' ); ?></span>
			</div>
			<div class="gd-pro-mini-tile">
				<span class="dashicons dashicons-edit-large" aria-hidden="true"></span>
				<span><?php esc_html_e( 'AI Essay Pre-Grading', 'gradenity' ); ?></span>
			</div>
			<div class="gd-pro-mini-tile">
				<span class="dashicons dashicons-printer" aria-hidden="true"></span>
				<span><?php esc_html_e( 'A4 PDF & School Logo', 'gradenity' ); ?></span>
			</div>
			<div class="gd-pro-mini-tile">
				<span class="dashicons dashicons-media-spreadsheet" aria-hidden="true"></span>
				<span><?php esc_html_e( 'Excel CSV & Own AI API Keys', 'gradenity' ); ?></span>
			</div>
		</div>
	</section>
	<?php
	require GRADENITY_PLUGIN_DIR . 'admin/views/pro-modal.php';
	?>
</div>
