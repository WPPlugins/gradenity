<?php
/**
 * Plugin Name:       Gradenity
 * Plugin URI:        https://gradenity.com
 * Description:       Calm, automated worksheets, quizzes, and grading for teachers and schools.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            jupe51
 * Author URI:        https://profiles.wordpress.org/jupe51/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gradenity
 * Domain Path:       /languages
 *
 * @package           Gradenity
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'GRADENITY_VERSION' ) ) {
	define( 'GRADENITY_VERSION', '1.0.0' );
}

if ( ! defined( 'GRADENITY_DB_SCHEMA' ) ) {
	define( 'GRADENITY_DB_SCHEMA', '1.0.0' );
}

if ( ! defined( 'GRADENITY_PLUGIN_FILE' ) ) {
	define( 'GRADENITY_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'GRADENITY_PLUGIN_DIR' ) ) {
	define( 'GRADENITY_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'GRADENITY_PLUGIN_URL' ) ) {
	define( 'GRADENITY_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

/**
 * Loads core plugin files without leaking global helper variables.
 *
 * @return void
 */
function gradenity_bootstrap_files() {
	require_once GRADENITY_PLUGIN_DIR . 'includes/class-gradenity-activator.php';
	require_once GRADENITY_PLUGIN_DIR . 'includes/class-gradenity-db.php';
	require_once GRADENITY_PLUGIN_DIR . 'includes/class-gradenity-qr.php';
	require_once GRADENITY_PLUGIN_DIR . 'includes/class-gradenity-grader.php';
	require_once GRADENITY_PLUGIN_DIR . 'includes/class-gradenity-rest-api.php';
	require_once GRADENITY_PLUGIN_DIR . 'public/class-gradenity-public.php';

	Gradenity_REST_API::init();
	Gradenity_Public::init();

	if ( is_admin() ) {
		require_once GRADENITY_PLUGIN_DIR . 'admin/class-gradenity-admin.php';
		Gradenity_Admin::init();
	}
}

gradenity_bootstrap_files();

/**
 * Runs plugin activation routine (database table creation).
 *
 * @return void
 */
function gradenity_activate_plugin() {
	Gradenity_Activator::activate();
}
register_activation_hook( __FILE__, 'gradenity_activate_plugin' );

/**
 * Checks database schema version on admin_init and upgrades only when changed.
 *
 * @return void
 */
function gradenity_maybe_upgrade_database() {
	if ( get_option( 'gradenity_db_version', '' ) !== GRADENITY_DB_SCHEMA ) {
		Gradenity_Activator::create_tables();
	}
}
add_action( 'admin_init', 'gradenity_maybe_upgrade_database' );

/**
 * Registers shared Gradenity Design System stylesheet for scoped enqueueing.
 *
 * @return void
 */
function gradenity_register_shared_assets() {
	wp_register_style(
		'gradenity-design-system',
		GRADENITY_PLUGIN_URL . 'assets/css/gradenity-design-system.css',
		array(),
		GRADENITY_VERSION
	);
}
add_action( 'admin_enqueue_scripts', 'gradenity_register_shared_assets', 5 );
add_action( 'wp_enqueue_scripts', 'gradenity_register_shared_assets', 5 );
