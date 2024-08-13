<?php

namespace forge12\contactform7\CF7DoubleOptIn;

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	die;
}

function drop_table_optin() {
	global $wpdb;

	// Backup Table
	$tableName   = 'f12_cf7_doubleoptin';
	$wpTableName = $wpdb->prefix . $tableName;

	$wpdb->query( "DROP TABLE IF EXISTS " . $wpTableName );
}

function drop_table_categories() {
	global $wpdb;

	// Backup Table
	$tableName   = 'f12_cf7_doubleoptin_categories';
	$wpTableName = $wpdb->prefix . $tableName;

	$wpdb->query( "DROP TABLE IF EXISTS " . $wpTableName );
}

drop_table_categories();
drop_table_optin();