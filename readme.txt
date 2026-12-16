=== Gradenity ===
Contributors: jupe51
Tags: quiz, worksheet, assessment, grading, education
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Smart Quiz & Assessment Builder for WordPress. Create quizzes, worksheets and exams. Grade automatically. Teach calmly.

== Description ==

**Gradenity — Grading, made calm.**

Gradenity is a calm, classroom-ready assessment and worksheet builder for WordPress. Built for teachers, tutors, and schools, it unites worksheet creation, frictionless student delivery, automatic grading, and class-level gradebook analysis in one distraction-free workflow.

= Key Features =

* **6 Auto-Graded Core Question Types:** Single Choice, Multiple Choice (with proportional partial credit), True / False, Short Answer (multiple accepted answers, optional case sensitivity), Matching Pairs, and Fill in the Blanks (`[[answer]]` syntax with alternative answers).
* **Practice & Exam Modes:** Run Practice worksheets with instant student feedback or timed Exam assessments with automatic submission, question shuffling, and tab-switch / focus-change tracking.
* **Frictionless Student Entry (No Account Required):** Embed `[gradenity_runner]` on any page. Students join using a unique PIN code or scannable local SVG QR code by entering their name and class.
* **Zero-Lag Client-Side Runner:** Student progress is automatically saved in browser `localStorage` so intermittent classroom Wi-Fi never loses a student's work and server load stays minimal.
* **Encrypted Student Review Links:** Every submission receives a cryptographically secure 64-character review token so students can inspect their graded worksheet and teacher feedback without creating an account.
* **Automatic Percentage & Grade Calculation:** Built-in Hungarian 1–5 and International A–F grading scale presets, fully customizable per worksheet.
* **Gradenity Gradebook & Kréta ABC Dictation:** Filter results by class tabs, sort students in Hungarian ABC order with keyboard-driven dictation navigation, inspect question-level accuracy heatmaps (Gradenity Insights), and manually override points or add teacher comments.
* **100% Local Assets & Fast Custom Tables:** Uses 4 indexed custom database tables instead of slow post meta, clean native system typography (zero webfont downloads), and a built-in local SVG QR generator with zero external CDN dependencies.

== External services ==

This plugin does not connect to any external third-party services or CDNs. All typography, styles, scripts, and SVG QR codes are served locally from your WordPress installation.

== Separate Pro Version (Available Externally) ==

An optional standalone commercial Pro edition is available separately at [gradenity.com](https://gradenity.com). It extends Gradenity with AI worksheet generation and Smart Import, Own AI API Keys (Bring Your Own Key) provider support, NAT / Curriculum Standards alignment, 5 additional question types (Drag & Drop Grouping, Image Hotspot / Blind Map, Audio/Video Media Prompts, AI Pre-Graded Essays, and Math Formulas), 1-click printable A4 PDF worksheets with school branding, and Excel-ready CSV gradebook export.

== Installation ==

1. Upload the `gradenity` folder to `/wp-content/plugins/` or install it directly through the WordPress Plugins screen.
2. Activate the plugin through the **Plugins** screen in WordPress.
3. Open **Gradenity** in the WordPress admin menu to create your first worksheet and publish it.
4. Create a public page and add the `[gradenity_runner]` shortcode so students can enter their worksheet PIN or scan the QR code.

== Frequently Asked Questions ==

= Do students need a WordPress account to complete a worksheet? =

No. Students simply open the page containing `[gradenity_runner]`, enter the worksheet PIN (or scan the QR code), type their name and class, and begin immediately.

= How can students review their graded answers later? =

Upon submission, Gradenity generates a unique 64-character review token link. Students can bookmark the link or reopen it from their browser's recent reviews list on the runner page.

= Does Gradenity load fonts or QR codes from external servers? =

No. Gradenity uses native system typography and serves all scripts, stylesheets, and ISO/IEC 18004 SVG QR codes 100% locally with zero external requests.

= What happens to my worksheets if I uninstall the plugin? =

By default, uninstalling Gradenity preserves your custom database tables to protect against accidental data loss. Tables are only dropped if you explicitly enable the `gradenity_delete_data_on_uninstall` option.

== Screenshots ==

1. Calm Teacher Workspace showing published worksheets, submission counters, PIN codes, and local SVG QR codes.
2. Interactive Worksheet Builder with 6 core question types and customizable grading scale thresholds.
3. Frictionless Student Runner with live progress, countdown timer, and local autosave.
4. Gradenity Gradebook with class tabs, Kréta ABC dictation mode, and question-level accuracy heatmap.

== Changelog ==

= 1.0.0 =
* Initial release of Gradenity Core.
* 4 indexed custom database tables created cleanly via `dbDelta()`.
* Teacher Workspace and Worksheet Builder supporting 6 core question types.
* Local ISO/IEC 18004 SVG QR code generator and unique PIN codes.
* Client-side `[gradenity_runner]` shortcode with `localStorage` autosave, countdown timer, exam focus monitoring, and encrypted review-token pages.
* Gradenity Gradebook with class tabs, ABC dictation view, question-level heatmap, and manual score override.

== Upgrade Notice ==

= 1.0.0 =
Initial public release of Gradenity.
