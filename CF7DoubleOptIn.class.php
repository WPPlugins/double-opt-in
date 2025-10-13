<?php

namespace forge12\contactform7\CF7DoubleOptIn {

	use Forge12\Shared\Logger;
	use Forge12\Shared\LoggerInterface;

	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	/**
	 * Plugin Name: Double Opt-In (Contact Form 7, Avada) - GDPR Ready
	 * Plugin URI: https://www.forge12.com/blog/so-verwendest-du-das-double-opt-in-fuer-contact-form-7/
	 * Description: This plugin allows you to add a double OptIn System to your Contact Form 7 & Avada Forms.
	 * Text Domain: double-opt-in
	 * Domain Path: /languages
	 * Version: 3.1.2
	 * Author: Forge12 Interactive GmbH
	 * Author URI: https://www.forge12.com
	 */
	define( 'FORGE12_OPTIN_VERSION', '3.1.2' );
	define( 'FORGE12_OPTIN_SLUG', 'f12-cf7-doubleoptin' );
	define( 'FORGE12_OPTIN_BASENAME', plugin_basename( __FILE__ ) );


	/**
	 * Dependencies
	 */
	require_once( 'logger/logger.php' );
	require_once('core/helpers/uuid.php');
	require_once( 'core/telemetry.php' );
	require_once( 'core/review.php' );
	require_once( 'core/cron.php' );
	require_once( 'core/BaseController.class.php' );

	require_once( 'OnActivation.php' );
	require_once( 'OnDeactivation.php' );
	require_once( 'OnUpdate.php' );
	require_once( 'compatibility/OptInFrontend.class.php' );
    require_once ('core/SpamMechanics.class.php');

	require_once( 'core/Messages.class.php' );
	require_once( 'core/TemplateHandler.class.php' );
	require_once( 'core/IPHelper.class.php' );
	require_once( 'core/SanitizeHelper.class.php' );
	require_once( 'core/Ajax.class.php' );
	require_once( 'core/Compatibility.class.php' );
	require_once( 'core/CleanUp.class.php' );
	require_once( 'core/HTMLSelect.class.php' );
	require_once( 'core/UI.class.php' );
	require_once( 'core/UIPage.class.php' );
	require_once( 'core/UIPageForm.class.php' );
	require_once( 'core/OptIn.class.php' );
	require_once( 'core/OptInLimitFilter.class.php' );
	require_once( 'core/OptInSearchFilter.class.php' );
	require_once( 'core/Category.class.php' );
	require_once( 'core/CategoryOptions.class.php' );
	require_once( 'core/Pagination.class.php' );

	/**
	 * Class CF7DoubleOptIn
	 * Controller for the Custom Links.
	 *
	 * @package forge12\contactform7
	 */
	class CF7DoubleOptIn {
		private LoggerInterface $logger;
		/**
		 * @var CF7DoubleOptIn|Null
		 */
		private static $_instance = null;

		/**
		 * @var TemplateHandler|null
		 */
		private $TemplateHandler = null;

		/**
		 * Get the singleton instance of CF7DoubleOptIn.
		 *
		 * @return CF7DoubleOptIn The singleton instance.
		 */
		public static function getInstance() {
			if ( self::$_instance == null ) {
				self::$_instance = new self();
			}

			return self::$_instance;
		}

		/**
		 * Return a list containing the array with all data stored within the form
		 *
		 * @param int           $postID
		 *
		 * @formatter:off
		 *
		 * @return {
		 *      @type int       $enable     The Status of the OptIn, either 1 for enabled or 0 for disabled. Default: 0
		 *      @type string    $sender     The E-Mail of the sender of the optIn mail
		 *      @type string    $subject    The Subject of the OptIn Mail
		 *      @type string    $body       The Content of the OptIn Mail
		 *      @type string    $recipient  The Field that contains the E-Mail of the Recipient.
		 *      @type int       $page       The Post ID of the confirmation page. Default: -1
		 *      @type string    $conditions Additional condition to dynamically enable / disable the optin.
		 *                                  Default: disabled
		 *      @type string    $template   The Template used for the OptIn Mail
		 *      @type int       $category   The Category the OptIns will be assigned to.
		 * }
		 * @formatter:on
		 */
		public function getParameter( $postID ) {
			$this->get_logger()->debug( 'Fetching parameters', [
				'plugin'  => 'double-opt-in',
				'class'   => __CLASS__,
				'method'  => __METHOD__,
				'post_id' => $postID,
			] );

			$data = [
				'enable'      => 0,
				'sender'      => get_bloginfo( 'admin_email' ),
				'sender_name' => '',
				'subject'     => '',
				'body'        => '',
				'recipient'   => '',
				'page'        => - 1,
				'conditions'  => 'disabled',
				'template'    => '',
				'category'    => 0,
			];

			$data = apply_filters( 'f12_cf7_doubleoptin_get_parameter', $data );

			if ( ! $postID ) {
				$this->get_logger()->debug( 'No postID provided, returning defaults', [
					'plugin' => 'double-opt-in',
				] );

				return $data;
			}

			$options = get_post_meta( $postID, 'f12-cf7-doubleoptin', true );

			if ( ! $options ) {
				$this->get_logger()->debug( 'No options found for postID, returning defaults', [
					'plugin'  => 'double-opt-in',
					'post_id' => $postID,
				] );

				return $data;
			}

			$this->get_logger()->debug( 'Options merged with defaults', [
				'plugin'  => 'double-opt-in',
				'post_id' => $postID,
			] );

			return array_merge( $data, $options );
		}

		/**
		 * Private constructor to prevent direct instantiation.
		 */
		private function __construct() {
			$this->logger = Logger::getInstance();

			if ( ! get_option( 'f12_cf7_doubleoptin_installed_at' ) ) {
				update_option( 'f12_cf7_doubleoptin_installed_at', time() );
			}

            // Handle Spam Mechanics
            $SpamMechanics = new SpamMechanics($this->logger);

			$this->get_logger()->info( 'Initialization of Forge12 Double Opt-In started', [
				'plugin' => 'double-opt-in',
				'class'  => __CLASS__,
				'method' => __METHOD__,
			] );

			load_plugin_textdomain(
				'double-opt-in',
				false,
				dirname( plugin_basename( __FILE__ ) ) . '/languages'
			);
			$this->get_logger()->debug( 'Textdomain loaded', [
				'plugin' => 'double-opt-in',
				'domain' => 'double-opt-in',
			] );

			do_action( 'f12_cf7_doubleoptin_init', $this );
			$this->get_logger()->debug( 'Action f12_cf7_doubleoptin_init executed', [
				'plugin' => 'double-opt-in',
			] );

			$this->TemplateHandler = TemplateHandler::getInstance();
			$this->get_logger()->debug( 'TemplateHandler initialized', [
				'plugin' => 'double-opt-in',
			] );

			$UI = new UI( $this->get_logger(), $this->TemplateHandler, FORGE12_OPTIN_SLUG, 'Forge12 Double Opt-In', 'manage_options' );
			$this->get_logger()->debug( 'UI initialized', [
				'plugin' => 'double-opt-in',
			] );

			add_action( 'after_setup_theme', array( $this, 'init' ) );
			$this->get_logger()->debug( 'Hook after_setup_theme registered', [
				'plugin' => 'double-opt-in',
			] );

			$Compatibility = new Compatibility( $this );
			$this->get_logger()->debug( 'Compatibility initialized', [
				'plugin' => 'double-opt-in',
			] );

			$CleanUp = new CleanUp( $this->get_logger() );
			$this->get_logger()->debug( 'CleanUp initialized', [
				'plugin' => 'double-opt-in',
			] );

			// Pagination
			Pagination::getInstance();
			$this->get_logger()->debug( 'Pagination initialized', [
				'plugin' => 'double-opt-in',
			] );

			// initialize filter
			CategoryOptions::getInstance();
			$this->get_logger()->debug( 'CategoryOptions initialized', [
				'plugin' => 'double-opt-in',
			] );

			OptInLimitFilter::getInstance();
			$this->get_logger()->debug( 'OptInLimitFilter initialized', [
				'plugin' => 'double-opt-in',
			] );

			OptInSearchFilter::getInstance();
			$this->get_logger()->debug( 'OptInSearchFilter initialized', [
				'plugin' => 'double-opt-in',
			] );


			$this->get_logger()->info( 'Initialization of Forge12 Double Opt-In completed', [
				'plugin' => 'double-opt-in',
				'class'  => __CLASS__,
				'method' => __METHOD__,
			] );
		}

		public function get_logger() {
			return $this->logger;
		}

		/**
		 * Retrieve the template handler instance.
		 *
		 * @return TemplateHandler The template handler instance.
		 */
		public function get_template_handler() {
			$this->get_logger()->debug( 'TemplateHandler retrieved', [
				'plugin' => 'double-opt-in',
				'class'  => __CLASS__,
				'method' => __METHOD__,
			] );

			return $this->TemplateHandler;
		}

		/**
		 * @private WordPress Hook
		 */
		public function init() {
			$this->get_logger()->debug( 'Init started', [
				'plugin' => 'double-opt-in',
				'class'  => __CLASS__,
				'method' => __METHOD__,
			] );

			do_action( 'f12_cf7_doubleoptin_register_implementations' );

			$this->get_logger()->debug( 'Action f12_cf7_doubleoptin_register_implementations executed', [
				'plugin' => 'double-opt-in',
			] );
		}


		/**
		 * Return the settings for the optin.
		 *
		 * @param string        $single                     The Key of the setting to return only the required setting
		 *
		 * @formatter:off
		 * @return {
		 *     // Returns the Settings for the DOI
		 *
		 *      @type string    $optout_subject             The Subject for the OptOut Mail
		 *      @type string    $optout_body                The Content for the OptOut Mail
		 *      @type int       $optout_page                The Post ID for the OptOut Page
		 *      @type int       $support                    Defines if the Support link will be added to the footer
		 *      @type int       $delete                     An integer from 1 to 30
		 *      @type int       $delete_unconfirmed         An integer from 1 to 30
		 *      @type string    $delete_period              The time period, either months, days, years
		 *      @type string    $delete_unconfirmed_period  The time period, either months, days, years
		 * }
		 * @formatter:on
		 */
		public function getSettings( $single = '', $container = null ) {
			$this->get_logger()->debug( 'Fetching settings', [
				'plugin'    => 'double-opt-in',
				'class'     => __CLASS__,
				'method'    => __METHOD__,
				'single'    => $single,
				'container' => $container,
			] );

			$default = array();

			$default = apply_filters( 'f12_cf7_doubleoptin_settings', $default );

			$settings = get_option( 'f12-doi-settings' );

			if ( ! is_array( $settings ) ) {
				$this->get_logger()->debug( 'No settings found in options, using empty array', [
					'plugin' => 'double-opt-in',
				] );
				$settings = array();
			}

			foreach ( $default as $key => $data ) {
				if ( isset( $settings[ $key ] ) ) {
					if ( is_array( $default[ $key ] ) ) {
						$default[ $key ] = array_merge( $default[ $key ], $settings[ $key ] );
					} else {
						$default[ $key ] = $settings[ $key ];
					}
					$this->get_logger()->debug( 'Merged settings for key', [
						'plugin' => 'double-opt-in',
						'key'    => $key,
					] );
				}
			}

			$settings = $default;

			if ( ! empty( $single ) ) {
				if ( $container != null ) {
					if ( isset( $settings[ $container ] ) && isset( $settings[ $container ][ $single ] ) ) {
						$this->get_logger()->debug( 'Returning single setting from container', [
							'plugin'    => 'double-opt-in',
							'container' => $container,
							'single'    => $single,
						] );
						$settings = $settings[ $container ][ $single ];
					}
				}
			} else {
				if ( isset( $settings[ $single ] ) ) {
					$this->get_logger()->debug( 'Returning single setting', [
						'plugin' => 'double-opt-in',
						'single' => $single,
					] );
					$settings = $settings[ $single ];
				}
			}

			return $settings;
		}
	}


	add_action( 'plugins_loaded', function () {
		add_cron_jobs();
		CF7DoubleOptIn::getInstance();
	} );

}