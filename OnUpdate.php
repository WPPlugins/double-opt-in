<?php

namespace forge12\contactform7\CF7DoubleOptIn;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function onUpdate() {
	// Only run if the version installed not exist or the version is < 1.7
	// this will add categories to already existing plugins
	if ( version_compare( get_site_option( FORGE12_OPTIN_SLUG . '_version' ), '1.7' ) < 0 ) {
		createTableOptinCategories();
		createTableOptin();

		update_option( FORGE12_OPTIN_SLUG . '_version', '1.7' );
	}

	// Only run if the version installed not exist or the version is < 2.0
	// this will add categories to already existing plugins
	if ( version_compare( get_site_option( FORGE12_OPTIN_SLUG . '_version' ), '2.0' ) < 0 ) {
		createTableOptin();

		update_option( FORGE12_OPTIN_SLUG . '_version', '2.0' );
	}

	if ( version_compare( get_site_option( FORGE12_OPTIN_SLUG . '_version' ), '3.0.1' ) < 0 ) {
		createTableOptin();

		update_option( FORGE12_OPTIN_SLUG . '_version', '3.0.1' );
	}
}

onUpdate();