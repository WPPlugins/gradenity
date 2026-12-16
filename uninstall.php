<?php
/**
 * Handles clean plugin uninstallation.
 *
 * Removes plugin options and optionally drops custom database tables only when
 * the site administrator has explicitly enabled full data removal.
 *
 * @package Gradenity
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Executes Gradenity uninstall cleanup without leaking global variables.
 *
 * @return void
 */
function gradenity_run_uninstall() {
	global $wpdb;

	$delete_all_data = (bool) get_option( 'gradenity_delete_data_on_uninstall', false );

	delete_option( 'gradenity_db_version' );
	delete_option( 'gradenity_installed_at' );
	delete_option( 'gradenity_runner_page_id' );
	delete_option( 'gradenity_delete_data_on_uninstall' );

	if ( ! $delete_all_data ) {
		return;
	}

	$tables = array(
		$wpdb->prefix . 'gradenity_answers',
		$wpdb->prefix . 'gradenity_submissions',
		$wpdb->prefix . 'gradenity_questions',
		$wpdb->prefix . 'gradenity_worksheets',
	);

	foreach ( $tables as $table_name ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table_name ) );
	}
}

gradenity_run_uninstall();
