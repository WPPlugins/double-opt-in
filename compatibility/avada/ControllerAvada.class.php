<?php

namespace forge12\contactform7\CF7DoubleOptIn {
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	/**
	 * Class AvadaOptIn
	 *
	 * @package forge12\contactform7\CF7OptIn
	 */
	class ControllerAvada extends BaseController {
		/**
		 * Admin constructor.
		 */
		public function on_init() {
			require_once( 'AvadaFormOptions.class.php' );
			$AFO = new AvadaFormOptions();

			require_once( 'AvadaFrontend.class.php' );
			$AF = new AvadaFrontend();

		}
	}
}