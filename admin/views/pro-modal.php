<?php
/**
 * Discover Gradenity Pro Modal Popup.
 *
 * Displays an overview of the standalone Gradenity Pro edition.
 * Links to gradenity.hu when WordPress locale is Hungarian, otherwise gradenity.com.
 *
 * @package Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gradenity_pro_site = Gradenity_Admin::get_pro_site_info();
?>
<div id="gd-pro-modal" class="gd-modal-backdrop gd-pro-modal-backdrop" hidden="hidden" role="dialog" aria-modal="true" aria-labelledby="gd-pro-modal-title">
	<div class="gd-modal-panel gd-pro-modal-panel gd-card">
		<div class="gd-pro-modal-head">
			<div class="gd-pro-modal-title-wrap">
				<span class="gd-pro-pill-badge"><?php esc_html_e( 'PRO', 'gradenity' ); ?></span>
				<h2 id="gd-pro-modal-title"><?php esc_html_e( 'Discover Gradenity Pro', 'gradenity' ); ?></h2>
			</div>
			<button type="button" class="gd-pro-modal-close" data-close-pro-modal="1" aria-label="<?php esc_attr_e( 'Close', 'gradenity' ); ?>">
				&times;
			</button>
		</div>

		<p class="gd-pro-modal-intro gd-text-muted">
			<?php esc_html_e( 'Upgrade your teaching and grading workflow with the standalone Gradenity Pro edition:', 'gradenity' ); ?>
		</p>

		<div class="gd-pro-features-grid">
			<div class="gd-pro-feature-card">
				<h3>
					<span class="dashicons dashicons-superhero-alt" aria-hidden="true"></span>
					<?php esc_html_e( 'Gradenity AI & Smart Import', 'gradenity' ); ?>
				</h3>
				<p>
					<?php esc_html_e( 'Generate complete worksheets from any topic or textbook photo, or convert raw Word and ChatGPT text into interactive assessments in seconds.', 'gradenity' ); ?>
				</p>
			</div>

			<div class="gd-pro-feature-card">
				<h3>
					<span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span>
					<?php esc_html_e( 'NAT / Curriculum Standards Engine', 'gradenity' ); ?>
				</h3>
				<p>
					<?php esc_html_e( 'Align generated worksheets to official curriculum standards with age-appropriate key concepts, learning outcomes, and alignment badges.', 'gradenity' ); ?>
				</p>
			</div>

			<div class="gd-pro-feature-card">
				<h3>
					<span class="dashicons dashicons-screenoptions" aria-hidden="true"></span>
					<?php esc_html_e( '5 Interactive Pro Question Types', 'gradenity' ); ?>
				</h3>
				<p>
					<?php esc_html_e( 'Go beyond basics with Drag & Drop Grouping, Image Hotspot / Blind Maps, Audio & Video Media Prompts, and Math / Formula questions.', 'gradenity' ); ?>
				</p>
			</div>

			<div class="gd-pro-feature-card">
				<h3>
					<span class="dashicons dashicons-edit-large" aria-hidden="true"></span>
					<?php esc_html_e( 'AI Essay Pre-Grading & SNI Differentiation', 'gradenity' ); ?>
				</h3>
				<p>
					<?php esc_html_e( 'Let AI pre-score open-ended essays against your rubric with constructive feedback, and clone worksheets into simplified or advanced editions in 1 click.', 'gradenity' ); ?>
				</p>
			</div>

			<div class="gd-pro-feature-card">
				<h3>
					<span class="dashicons dashicons-printer" aria-hidden="true"></span>
					<?php esc_html_e( '1-Click Printable A4 PDF & School Logo', 'gradenity' ); ?>
				</h3>
				<p>
					<?php esc_html_e( 'Generate clean, print-ready A4 student worksheets and teacher answer keys featuring your school logo, header, and local QR code.', 'gradenity' ); ?>
				</p>
			</div>

			<div class="gd-pro-feature-card">
				<h3>
					<span class="dashicons dashicons-media-spreadsheet" aria-hidden="true"></span>
					<?php esc_html_e( 'Excel CSV Export & Own AI API Keys', 'gradenity' ); ?>
				</h3>
				<p>
					<?php esc_html_e( 'Export Hungarian ABC-sorted class results to Excel-compatible CSV files and connect your own encrypted OpenAI, Gemini, or Claude API key.', 'gradenity' ); ?>
				</p>
			</div>
		</div>

		<div class="gd-pro-modal-note">
			<strong><?php esc_html_e( 'Seamless upgrade:', 'gradenity' ); ?></strong>
			<?php esc_html_e( 'Gradenity Pro uses the exact same database tables, so all your existing worksheets, questions, and student submissions remain completely intact.', 'gradenity' ); ?>
		</div>

		<div class="gd-pro-modal-foot">
			<a class="gd-btn gd-btn--primary" href="<?php echo esc_url( $gradenity_pro_site['url'] ); ?>" target="_blank" rel="noopener noreferrer">
				<?php echo esc_html( $gradenity_pro_site['cta'] ); ?>
			</a>
			<button type="button" class="gd-btn gd-btn--secondary" data-close-pro-modal="1">
				<?php esc_html_e( 'Close', 'gradenity' ); ?>
			</button>
		</div>
	</div>
</div>
