<?php

namespace forge12\contactform7\CF7DoubleOptIn {
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	/**
	 * Class ControllerCF7
	 *
	 * @package forge12\contactform7\CF7OptIn
	 */
	class ControllerCF7 extends BaseController {
		/**
		 * Admin constructor.
		 */
		public function on_init() {
			require_once( 'CF7Frontend.class.php' );
			$Frontend = new CF7Frontend();

			require_once( 'CF7Backend.class.php' );
			$Backend = new CF7Backend();

			require_once( 'CF7ConditionalFields.class.php' );
			$CF = new CF7ConditionalFields();
		}
	}
}