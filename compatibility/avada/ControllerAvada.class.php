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
			$this->get_logger()->debug( 'Avada integration on_init started', [
				'plugin' => 'double-opt-in',
				'class'  => __CLASS__,
				'method' => __METHOD__,
			] );

			require_once( 'AvadaFormOptions.class.php' );
			$AFO = new AvadaFormOptions( $this->get_logger() );
			$this->get_logger()->debug( 'AvadaFormOptions initialized', [
				'plugin' => 'double-opt-in',
			] );

			require_once( 'AvadaFrontend.class.php' );
			$AF = new AvadaFrontend( $this->get_logger() );
			$this->get_logger()->debug( 'AvadaFrontend initialized', [
				'plugin' => 'double-opt-in',
			] );
		}

	}
}