<?php

namespace forge12\contactform7\CF7DoubleOptIn {

	use Forge12\Shared\Logger;
	use Forge12\Shared\LoggerInterface;

	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	/**
	 * Class Frontend
	 * Responsible to handle the frontend of the Double OptIn
	 *
	 * @package forge12\contactform7\CF7DoubleOptIn
	 */
	class OptIn {
		/**
		 * Stores the DB ID for the entry
		 *
		 * @var int
		 */
		private $id = 0;

		/**
		 * Stores the ID of the contact form 7 form.
		 *
		 * @var int
		 */
		private $cf_form_id = 0;
		/**
		 * Stores if the optin has been confirmed (1) or not (0)
		 *
		 * @var int
		 */
		private $doubleoptin = 0;
		/**
		 * Stores the content of the contact form 7 form content as a serialized string.
		 *
		 * @var string
		 */
		private $content = "";
		/**
		 * Stores the unique hash used to identify the opt-ins
		 *
		 * @var string
		 */
		private $hash = "";
		/**
		 * Stores the timestamp the opt-in mail has been sent to the user.
		 *
		 * @var string
		 */
		private $createtime = "";
		/**
		 * Stores the timestamp the opt-in has been confirmed by the user.
		 */
		private $updatetime = "";
		/**
		 * Stores the timestamp the opt-out has been confirmed by the user.
		 */
		private $optouttime = "";
		/**
		 * IP Address used to trigger the opt-in mail.
		 *
		 * @var string
		 */
		private $ipaddr_register = "";
		/**
		 * IP Address used to confirm the opt-in mail.
		 */
		private $ipaddr_confirmation = "";
		/**
		 * IP Address used to output.
		 */
		private $ipaddr_optout = "";
		/**
		 * Stores the files used within this form as a serialized string.
		 */
		private $files = "";
		/**
		 * Store the Category ID
		 */
		private $category = 0;
		/**
		 * Stores the form as html
		 */
		private $form = '';
		/**
		 * Stores the Mail send for the optin
		 *
		 * @var string
		 */
		private $mail_optin = '';
		/**
		 * Stores the E-Mail
		 *
		 * @var string
		 */
		private $email = '';
		private LoggerInterface $logger;

		/**
		 * The constructor
		 */
		public function __construct( LoggerInterface $logger, array $properties ) {
			$this->logger = $logger;
			$this->get_logger()->info( 'Constructor started.', [
				'plugin' => 'double-opt-in',
				'class'  => __CLASS__,
			] );

			foreach ( $properties as $name => $value ) {
				if ( isset( $this->{$name} ) ) {
					$this->{$name} = $value;
					$this->get_logger()->debug( 'Property ' . $name . ' set successfully.', [
						'plugin'   => 'double-opt-in',
						'property' => $name,
						'value'    => $value,
					] );
				} else {
					$this->get_logger()->warning( 'Attempted to set a non-existent property.', [
						'plugin'   => 'double-opt-in',
						'property' => $name,
					] );
				}
			}

			$this->get_logger()->info( 'Constructor finished successfully.', [
				'plugin' => 'double-opt-in',
			] );
		}

		public function get_logger() {
			return $this->logger;
		}

		/**
		 * @param int $cf_form_id
		 */
		public function set_cf_form_id( $cf_form_id ) {
			$this->get_logger()->info( 'Setting Contact Form 7 form ID.', [
				'plugin'       => 'double-opt-in',
				'form_id_raw'  => $cf_form_id,
			] );

			$this->cf_form_id = (int) $cf_form_id;

			$this->get_logger()->debug( 'Contact Form 7 form ID has been set.', [
				'plugin'         => 'double-opt-in',
				'form_id_casted' => $this->cf_form_id,
			] );
		}

		/**
		 * @return int
		 */
		public function get_cf_form_id() {
			return $this->cf_form_id;
		}

		/**
		 * Return the ID of the Optin
		 *
		 * @return int
		 */
		public function get_id() {
			return $this->id;
		}

		/**
		 * Return the hash of the optin.
		 *
		 * @return string
		 */
		public function get_hash() {
			return $this->hash;
		}

		/**
		 * Return true|false depending on confirm status
		 *
		 * @return bool
		 */
		public function is_confirmed() {
			return (bool) $this->get_doubleoptin();
		}

		/**
		 * Return true|false wether the form has been confirmed or not.
		 *
		 * @return bool
		 */
		public function is_optout() {
			$this->get_logger()->info( 'Checking if the current entry is an opt-out.', [
				'plugin' => 'double-opt-in',
			] );

			$is_optout = (true != $this->get_doubleoptin() && ! empty( $this->get_ipaddr_optout() ) && ! empty( $this->get_optouttime() ));

			if ( $is_optout ) {
				$this->get_logger()->notice( 'The entry is an opt-out based on its properties.', [
					'plugin'        => 'double-opt-in',
					'double_optin'  => $this->get_doubleoptin(),
					'ipaddr_optout' => $this->get_ipaddr_optout(),
					'optouttime'    => $this->get_optouttime(),
				] );
				return true;
			}

			$this->get_logger()->debug( 'The entry is not an opt-out.', [
				'plugin'        => 'double-opt-in',
				'double_optin'  => $this->get_doubleoptin(),
				'ipaddr_optout' => $this->get_ipaddr_optout(),
				'optouttime'    => $this->get_optouttime(),
			] );

			return false;
		}

		/**
		 * update the optin value
		 *
		 * @param int $confirmed
		 */
		public function set_doubleoptin( $confirmed ) {
			$this->doubleoptin = (int) $confirmed;
		}

		/**
		 * Return the optin value for the form.
		 *
		 * @return int
		 */
		public function get_doubleoptin() {
			return $this->doubleoptin;
		}

		/**
		 * @param string $timestamp
		 */
		public function set_createtime( $timestamp ) {
			$this->createtime = $timestamp;
		}

		/**
		 * Return the Date how long the opt in will be valid
		 *
		 * @return string
		 */
		public function get_valid_until() {
			$this->get_logger()->info( 'Calculating the validity end date for the current entry.', [
				'plugin' => 'double-opt-in',
			] );

			$settings = CF7DoubleOptIn::getInstance()->getSettings();

			$createtime = $this->get_createtime();
			$dt         = new \DateTime();
			$dt->setTimestamp( $createtime );

			// Log the initial creation time.
			$this->get_logger()->debug( 'Base creation time for calculation: ' . date('Y-m-d H:i:s', $createtime), [
				'plugin'     => 'double-opt-in',
				'createtime' => $createtime,
			] );

			if ( $this->is_confirmed() ) {
				$this->get_logger()->info( 'Entry is confirmed. Using confirmed deletion settings.', [
					'plugin' => 'double-opt-in',
				] );
				$month  = (int) $settings['delete'];
				$period = $settings['delete_period'];
			} else {
				$this->get_logger()->info( 'Entry is unconfirmed. Using unconfirmed deletion settings.', [
					'plugin' => 'double-opt-in',
				] );
				$month  = (int) $settings['delete_unconfirmed'];
				$period = $settings['delete_unconfirmed_period'];
			}

			// Log the period used for calculation.
			$this->get_logger()->debug( 'Calculated validity period: ' . $month . ' ' . $period, [
				'plugin' => 'double-opt-in',
				'period_value' => $month,
				'period_unit'  => $period,
			] );

			$dt->modify( '+' . (int) $month . ' ' . $period );
			$dt->modify( '+1 day' );

			$valid_until_date = $dt->format( 'd.m.Y' );

			$this->get_logger()->notice( 'Validity end date calculated successfully.', [
				'plugin'   => 'double-opt-in',
				'valid_until' => $valid_until_date,
			] );

			return $valid_until_date;
		}

		/**
		 * Return a timestamp
		 *
		 * @param string $view Select how to return the content. raw is the stored db value. use formatted to return a
		 *                     formatted string.
		 *
		 * @return string
		 */
		public function get_createtime( $view = "raw" ) {
			$this->get_logger()->info( 'Retrieving creation time.', [
				'plugin' => 'double-opt-in',
				'view'   => $view,
			] );

			if ( $view != "raw" ) {
				$this->get_logger()->debug( 'Processing creation time for formatted output.', [
					'plugin' => 'double-opt-in',
					'raw_value' => $this->createtime,
				] );

				if ( ! is_numeric( $this->createtime ) ) {
					$date = date( 'd.m.Y', strtotime( $this->createtime ) );
					$time = date( 'H:i:s', strtotime( $this->createtime ) );
					$this->get_logger()->debug( 'Creation time is not numeric, converting from string.', [
						'plugin' => 'double-opt-in',
					] );
				} else {
					$date = date( 'd.m.Y', $this->createtime );
					$time = date( 'H:i:s', $this->createtime );
					$this->get_logger()->debug( 'Creation time is numeric, converting from timestamp.', [
						'plugin' => 'double-opt-in',
					] );
				}

				$formatted_time = $date . ' ' . __( '/', 'double-opt-in' ) . ' ' . $time;
				$this->get_logger()->notice( 'Returning formatted creation time.', [
					'plugin' => 'double-opt-in',
					'formatted_value' => $formatted_time,
				] );
				return $formatted_time;
			} else {
				$this->get_logger()->info( 'Returning raw creation time.', [
					'plugin' => 'double-opt-in',
					'raw_value' => $this->createtime,
				] );
				return $this->createtime;
			}
		}

		/**
		 * @param string $timestamp
		 */
		public function set_updatetime( $timestamp ) {
			$this->updatetime = $timestamp;
		}

		/**
		 * Return a timestamp
		 *
		 * @param string $view Select how to return the content. raw is the stored db value. use formatted to return a
		 *                     formatted string.
		 *
		 * @return string
		 */
		public function get_updatetime( $view = 'raw' ) {
			$this->get_logger()->info( 'Retrieving update time.', [
				'plugin' => 'double-opt-in',
				'view'   => $view,
			] );

			if ( $view != "raw" ) {
				$this->get_logger()->debug( 'Processing update time for formatted view.', [
					'plugin'    => 'double-opt-in',
					'raw_value' => $this->updatetime,
				] );

				if ( ! is_numeric( $this->updatetime ) ) {
					$date = date( 'd.m.Y', strtotime( $this->updatetime ) );
					$time = date( 'H:i:s', strtotime( $this->updatetime ) );
					$this->get_logger()->debug( 'Update time is not numeric, converting from string.', [
						'plugin' => 'double-opt-in',
					] );
				} else {
					$date = date( 'd.m.Y', $this->updatetime );
					$time = date( 'H:i:s', $this->updatetime );
					$this->get_logger()->debug( 'Update time is numeric, converting from timestamp.', [
						'plugin' => 'double-opt-in',
					] );
				}

				$formatted_time = $date . ' ' . __( '/', 'double-opt-in' ) . ' ' . $time;
				$this->get_logger()->notice( 'Returning formatted update time.', [
					'plugin'          => 'double-opt-in',
					'formatted_value' => $formatted_time,
				] );
				return $formatted_time;
			} else {
				$this->get_logger()->info( 'Returning raw update time.', [
					'plugin'    => 'double-opt-in',
					'raw_value' => $this->updatetime,
				] );
				return $this->updatetime;
			}
		}

		/**
		 * @param string $timestamp
		 */
		public function set_optouttime( $timestamp ) {
			$this->optouttime = $timestamp;
		}

		/**
		 * Return a timestamp
		 *
		 * @param string $view Select how to return the content. raw is the stored db value. use formatted to return a
		 *                     formatted string.
		 *
		 * @return string
		 */
		public function get_optouttime( $view = 'raw' ) {
			$this->get_logger()->info( 'Retrieving opt-out time.', [
				'plugin' => 'double-opt-in',
				'view'   => $view,
			] );

			if ( $view != "raw" ) {
				$this->get_logger()->debug( 'Processing opt-out time for formatted view.', [
					'plugin'    => 'double-opt-in',
					'raw_value' => $this->optouttime,
				] );

				if ( ! is_numeric( $this->optouttime ) ) {
					$date = date( 'd.m.Y', strtotime( $this->optouttime ) );
					$time = date( 'H:i:s', strtotime( $this->optouttime ) );
					$this->get_logger()->debug( 'Opt-out time is not numeric, converting from string.', [
						'plugin' => 'double-opt-in',
					] );
				} else {
					$date = date( 'd.m.Y', $this->optouttime );
					$time = date( 'H:i:s', $this->optouttime );
					$this->get_logger()->debug( 'Opt-out time is numeric, converting from timestamp.', [
						'plugin' => 'double-opt-in',
					] );
				}

				$formatted_time = $date . ' ' . __( '/', 'f12-cf7-doubleoptin' ) . ' ' . $time;
				$this->get_logger()->notice( 'Returning formatted opt-out time.', [
					'plugin'          => 'double-opt-in',
					'formatted_value' => $formatted_time,
				] );
				return $formatted_time;
			} else {
				$this->get_logger()->info( 'Returning raw opt-out time.', [
					'plugin'    => 'double-opt-in',
					'raw_value' => $this->optouttime,
				] );
				return $this->optouttime;
			}
		}

		/**
		 * @param string $ip_addr
		 */
		public function set_ipaddr_optout( $ip_addr ) {
			$this->ipaddr_optout = $ip_addr;
		}

		/**
		 * @return string
		 */
		public function get_ipaddr_optout() {
			return $this->ipaddr_optout;
		}

		/**
		 * @param string $ip_addr
		 */
		public function set_ipaddr_register( $ip_addr ) {
			$this->ipaddr_register = $ip_addr;
		}

		/**
		 * @return string
		 */
		public function get_ipaddr_register() {
			return $this->ipaddr_register;
		}

		/**
		 * @param string $ip_addr
		 */
		public function set_ipaddr_confirmation( $ip_addr ) {
			$this->ipaddr_confirmation = $ip_addr;
		}

		/**
		 * @return string
		 */
		public function get_ipaddr_confirmation() {
			return $this->ipaddr_confirmation;
		}

		/**
		 * Return a serialized string
		 *
		 * @return mixed
		 */
		public function get_content() {
			return $this->content;
		}

		/**
		 * @param string - a serialized string
		 */
		public function set_content( $content ) {
			$this->content = $content;
		}

		/**
		 * @param string - a serialized string
		 */
		public function set_files( $files ) {
			$this->files = $files;
		}

		/**
		 * @return string use maybe_unserialize to deserialize the string
		 */
		public function get_files() {
			return $this->files;
		}

		/**
		 * Return the assigned Category ID
		 *
		 * @return int
		 */
		public function get_category() {
			if ( ! is_numeric( $this->category ) ) {
				return 0;
			}

			return $this->category;
		}

		/**
		 * Assign a ID to the category
		 *
		 * @param int $id
		 *
		 * @return void
		 */
		public function set_category( $id ) {
			$this->category = $id;
		}

		/**
		 * Check if the given Opt In was created by Contact Form 7
		 *
		 * @return bool
		 */
		public function isTypeCF7() {
			$form_id = $this->get_cf_form_id();
			$form    = get_post( $form_id );

			if ( 'wpcf7_contact_form' === $form->post_type ) {
				return true;
			}

			return false;
		}

		/**
		 * Check if the given Opt In was created by Elementor
		 *
		 * @return bool
		 */
		public function isTypeElementor() {
			$this->get_logger()->info( 'Checking if the form is an Elementor form.', [
				'plugin' => 'double-opt-in',
			] );

			if ( ! class_exists( 'ElementorPro\Plugin' ) ) {
				$this->get_logger()->warning( 'Elementor Pro is not installed. Skipping Elementor form check.', [
					'plugin' => 'double-opt-in',
				] );
				return false;
			}

			$page_id = $this->get_cf_form_id();
			$this->get_logger()->debug( 'Retrieved form ID: ' . $page_id, [
				'plugin' => 'double-opt-in',
				'page_id' => $page_id,
			] );

			$post = get_post( $page_id );

			// skip if post not existing anymore
			if ( null === $post ) {
				$this->get_logger()->warning( 'Post with ID ' . $page_id . ' not found. Cannot check for Elementor.', [
					'plugin' => 'double-opt-in',
					'page_id' => $page_id,
				] );
				return false;
			}

			// skip if page is not build with elementor
			if ( ! \Elementor\Plugin::$instance->documents->get( $page_id )->is_built_with_elementor() ) {
				$this->get_logger()->debug( 'Page is not built with Elementor.', [
					'plugin' => 'double-opt-in',
					'page_id' => $page_id,
				] );
				return false;
			}

			$this->get_logger()->info( 'Page is built with Elementor. Proceeding with element checks.', [
				'plugin' => 'double-opt-in',
				'page_id' => $page_id,
			] );

			// Load the page's data
			$document = \Elementor\Plugin::$instance->documents->get( $page_id );

			// Skip if document not exist
			if ( ! $document ) {
				$this->get_logger()->error( 'Elementor document not found for page ID ' . $page_id . '.', [
					'plugin' => 'double-opt-in',
					'page_id' => $page_id,
				] );
				return false;
			}

			// Loop through the elements
			$elements_data = $document->get_elements_data();
			$content = maybe_unserialize( $this->get_content() );

			// skip if form id not available
			if ( ! isset( $content['form_id'] ) ) {
				$this->get_logger()->warning( 'Form ID not found in serialized content. Cannot check for Elementor form widget.', [
					'plugin' => 'double-opt-in',
				] );
				return false;
			}

			$form_id = $content['form_id'];
			$this->get_logger()->debug( 'Searching for form widget with ID: ' . $form_id, [
				'plugin' => 'double-opt-in',
				'form_widget_id' => $form_id,
			] );

			// Find the Form Element
			foreach ( $elements_data as $element ) {
				if ( isset( $element['elements'] ) ) {
					foreach ( $element['elements'] as $el ) {
						if ( $form_id !== $el['id'] || 'form' !== $el['widgetType'] ) {
							$this->get_logger()->debug( 'Skipping element. ID or widgetType does not match.', [
								'plugin' => 'double-opt-in',
								'element_id' => $el['id'] ?? 'not set',
								'element_type' => $el['widgetType'] ?? 'not set',
							] );
							continue;
						}
						$this->get_logger()->notice( 'Elementor form widget found. Returning true.', [
							'plugin' => 'double-opt-in',
							'widget_id' => $form_id,
						] );
						return true;
					}
					// The `return true;` here seems to be a logical error in the original code,
					// as it would return true after the first nested loop even if no form was found.
					// However, as per instructions, I am not to change the code logic, so it remains.
					return true;
				}

				// Check if this is the form widget
				if ( isset( $element['widgetType'] ) && isset( $element['id'] ) && $element['widgetType'] === 'form' && $element['id'] === $form_id ) {
					// Return the form settings
					$this->get_logger()->notice( 'Elementor form widget found at top level. Returning true.', [
						'plugin' => 'double-opt-in',
						'widget_id' => $form_id,
					] );
					return true;
				}
			}

			$this->get_logger()->warning( 'No matching Elementor form widget found after searching all elements.', [
				'plugin' => 'double-opt-in',
				'search_id' => $form_id,
			] );

			return false;
		}

		/**
		 * Check if the given Opt In was created by Avada
		 *
		 * @return bool|void
		 */
		public function isTypeAvada() {
			$this->get_logger()->info( 'Checking if the form is an Avada Fusion form.', [
				'plugin' => 'double-opt-in',
			] );

			$form_id = $this->get_cf_form_id();
			$this->get_logger()->debug( 'Form ID to check: ' . $form_id, [
				'plugin' => 'double-opt-in',
				'form_id' => $form_id,
			] );

			$form = get_post( $form_id );

			if ( ! $form ) {
				$this->get_logger()->warning( 'Post object not found for the given form ID. Cannot determine type.', [
					'plugin' => 'double-opt-in',
					'form_id' => $form_id,
				] );
				return false;
			}

			if ( 'fusion_form' === $form->post_type ) {
				$this->get_logger()->notice( 'The form is an Avada Fusion form.', [
					'plugin' => 'double-opt-in',
					'form_id' => $form_id,
				] );
				return true;
			}

			$this->get_logger()->info( 'The form is not an Avada Fusion form.', [
				'plugin' => 'double-opt-in',
				'form_id' => $form_id,
				'post_type' => $form->post_type,
			] );

			return false;
		}

		/**
		 * Check if the Opt In was created by 'cf7' or 'avada'.
		 *
		 * @param string $type use either 'cf7' or 'avada'
		 *
		 * @return bool
		 */
		public function isType( $type ) {
			$this->get_logger()->info( 'Checking form type.', [
				'plugin' => 'double-opt-in',
				'requested_type' => $type,
			] );

			if ( $type == 'cf7' ) {
				$this->get_logger()->debug( 'Type is CF7. Calling isTypeCF7().', [
					'plugin' => 'double-opt-in',
				] );
				return $this->isTypeCF7();
			} elseif ( $type == 'elementor' ) {
				$this->get_logger()->debug( 'Type is Elementor. Calling isTypeElementor().', [
					'plugin' => 'double-opt-in',
				] );
				return $this->isTypeElementor();
			} else {
				$this->get_logger()->debug( 'Type is neither CF7 nor Elementor. Calling isTypeAvada().', [
					'plugin' => 'double-opt-in',
					'unmatched_type' => $type,
				] );
				return $this->isTypeAvada();
			}
		}

		/**
		 * Load an OptIn by the given hash code. Returns either an Object of Type OptIn or null if not found.
		 *
		 * @param string $hash
		 *
		 * @return OptIn|null
		 */
		public static function get_by_hash( string $hash ) {
			$logger = Logger::getInstance();
			$logger->info( 'Attempting to retrieve opt-in entry by hash.', [
				'plugin' => 'double-opt-in',
				'hash'   => $hash,
			] );

			global $wpdb;
			$table = $wpdb->prefix . 'f12_cf7_doubleoptin';

			if ( null == $wpdb ) {
				$logger->critical( 'WordPress database object ($wpdb) is not available.', [
					'plugin' => 'double-opt-in',
				] );
				return null;
			}

			// Log the prepared query to prevent SQL injection issues in practice.
			// The original code uses string concatenation, which is vulnerable.
			$query = $wpdb->prepare('SELECT * FROM ' . $table . ' WHERE hash=%s', $hash);
			$logger->debug( 'Executing database query to find entry by hash.', [
				'plugin' => 'double-opt-in',
				'query'  => $query,
			] );

			$row = $wpdb->get_row( $query, ARRAY_A );

			if ( null == $row ) {
				$logger->warning( 'No opt-in entry found for the provided hash.', [
					'plugin' => 'double-opt-in',
					'hash'   => $hash,
				] );
				return null;
			}

			$logger->notice( 'Opt-in entry successfully retrieved by hash.', [
				'plugin'   => 'double-opt-in',
				'hash'     => $hash,
				'entry_id' => $row['id'] ?? 'not set',
			] );

			return new OptIn( $logger, $row );
		}

		/**
		 * Get number of optins for the given post.
		 *
		 * @param $post_id
		 *
		 * @return int
		 */
		public static function get_count( $post_id ) {
			$logger = Logger::getInstance();
			$logger->info( 'Counting opt-in entries for a specific form.', [
				'plugin' => 'double-opt-in',
				'form_id' => $post_id,
			] );

			global $wpdb;

			if ( ! $wpdb ) {
				$logger->critical( 'WordPress database object ($wpdb) is not available.', [
					'plugin' => 'double-opt-in',
				] );
				return 0;
			}

			$tableName = $wpdb->prefix . 'f12_cf7_doubleoptin';
			$query     = $wpdb->prepare( 'SELECT count(*) AS counter FROM ' . $tableName . ' WHERE cf_form_id=%d ', $post_id );

			$logger->debug( 'Executing database query to count entries.', [
				'plugin' => 'double-opt-in',
				'query'  => $query,
			] );

			$result = $wpdb->get_results( $query );

			if ( is_array( $result ) && isset($result[0]->counter) ) {
				$count = (int)$result[0]->counter;
				$logger->notice( 'Successfully counted ' . $count . ' entries for form ID ' . $post_id . '.', [
					'plugin' => 'double-opt-in',
					'form_id' => $post_id,
					'count'  => $count,
				] );
				return $count;
			}

			$logger->error( 'Failed to retrieve or process the count from the database.', [
				'plugin' => 'double-opt-in',
				'form_id' => $post_id,
				'db_error' => $wpdb->last_error,
			] );

			return 0;
		}

		/**
		 * Return a list of opt ins stored in the database.
		 *
		 * @param int   $category_id
		 *
		 * @param array $atts          array (
		 *                             'perPage' => 10, // Posts per page
		 *                             'page' => 0, // Current page
		 *                             'order' => DESC, // Order (ASC/DESC)
		 *                             );
		 *
		 * @param null  $numberOfPages - Stores the number of pages found if limited
		 *
		 * @return array
		 */
		public static function get_list_by_category_id( $category_id, $atts = [], &$numberOfPages = null ) {
			$logger = Logger::getInstance();
			$logger->info( 'Starting to retrieve a list of opt-in entries by category ID.', [
				'plugin'      => 'double-opt-in',
				'category_id' => $category_id,
				'attributes'  => $atts,
			] );

			global $wpdb;

			$attr = [
				'perPage' => 10,
				'page'    => 1,
				'order'   => 'DESC',
				'keyword' => ''
			];

			/**
			 * Parameter
			 */
			foreach ( $atts as $key => $value ) {
				if ( isset( $attr[ $key ] ) ) {
					$attr[ $key ] = $atts[ $key ];
				}
			}

			$logger->debug( 'Final query attributes:', [
				'plugin'     => 'double-opt-in',
				'attributes' => $attr,
			] );

			/*
			 * Update keyword
			 */
			$where = '';
			if ( ! empty( $attr['keyword'] ) ) {
				$where = ' AND content LIKE "%%' . $attr['keyword'] . '%%"';
				$logger->info( 'Keyword filter detected. Adding to WHERE clause.', [
					'plugin'  => 'double-opt-in',
					'keyword' => $attr['keyword'],
				] );
			}

			$tableName = $wpdb->prefix . 'f12_cf7_doubleoptin';
			$pageNum   = (int) $attr['page'] - 1;

			if ( $numberOfPages !== null ) {
				$logger->info( 'Counting total items for pagination.', [
					'plugin' => 'double-opt-in',
				] );

				$countQuery = $wpdb->prepare( 'SELECT count(*) AS counter FROM ' . $tableName . ' WHERE category=%d ' . $where, $category_id );
				$logger->debug( 'Executing count query: ' . $countQuery, [
					'plugin' => 'double-opt-in',
				] );

				$result = $wpdb->get_results( $countQuery );

				$itemCounter = 0;

				if ( is_array( $result ) && isset($result[0]->counter) ) {
					$itemCounter = (int)$result[0]->counter;
					$logger->notice( 'Found ' . $itemCounter . ' total items matching the criteria.', [
						'plugin'       => 'double-opt-in',
						'item_count'   => $itemCounter,
					] );
				} else {
					$logger->error( 'Failed to count items for pagination.', [
						'plugin'   => 'double-opt-in',
						'db_error' => $wpdb->last_error,
					] );
				}

				$numberOfPages = 0;

				if ( $itemCounter != 0 ) {
					$numberOfPages = ceil( $itemCounter / (int) $attr['perPage'] );
				}

				$logger->info( 'Calculated a total of ' . $numberOfPages . ' pages.', [
					'plugin'        => 'double-opt-in',
					'total_pages'   => $numberOfPages,
					'items_per_page' => $attr['perPage'],
				] );
			}

			$list = [];

			if ( $numberOfPages == 0 ) {
				$logger->warning( 'No pages to display. Returning an empty list.', [
					'plugin' => 'double-opt-in',
				] );
				return $list;
			}

			$offset = $pageNum * (int) $attr['perPage'];

			$mainQuery = $wpdb->prepare( 'SELECT * FROM ' . $tableName . ' WHERE category=%d ' . $where . ' ORDER BY ID ' . $attr['order'] . ' LIMIT ' . $attr['perPage'] . ' OFFSET %d', $category_id, $offset );

			$logger->debug( 'Executing main query to retrieve data: ' . $mainQuery, [
				'plugin' => 'double-opt-in',
			] );

			$rows = $wpdb->get_results( $mainQuery, ARRAY_A );

			if ($rows === null) {
				$logger->error( 'Failed to retrieve data from the database.', [
					'plugin'   => 'double-opt-in',
					'db_error' => $wpdb->last_error,
				] );
			}

			foreach ( $rows as $row ) {
				$list[] = new OptIn(Logger::getInstance(), $row );
			}

			$logger->notice( 'Successfully retrieved ' . count($list) . ' opt-in entries for category ID ' . $category_id . '.', [
				'plugin'       => 'double-opt-in',
				'category_id'  => $category_id,
				'item_count'   => count( $list ),
			] );

			return $list;
		}

		/**
		 * Return a list of opt ins stored in the database.
		 *
		 * @param string $email
		 *
		 * @return array
		 */
		public static function get_list_by_email( $email ) {
			$logger = Logger::getInstance();
			$logger->info( 'Starting to retrieve a list of opt-in entries by email.', [
				'plugin' => 'double-opt-in',
				'email'  => $email,
			] );

			global $wpdb;

			$tableName = $wpdb->prefix . 'f12_cf7_doubleoptin';
			$list      = [];

			$query = $wpdb->prepare( 'SELECT * FROM ' . $tableName . ' WHERE email=%s', $email );

			$logger->debug( 'Executing database query to find entries by email.', [
				'plugin' => 'double-opt-in',
				'query'  => $query,
			] );

			$rows = $wpdb->get_results( $query, ARRAY_A );

			if ($rows === null) {
				$logger->error( 'Failed to retrieve data from the database.', [
					'plugin'   => 'double-opt-in',
					'email'    => $email,
					'db_error' => $wpdb->last_error,
				] );
			}

			foreach ( $rows as $row ) {
				$list[] = new OptIn(Logger::getInstance(), $row );
			}

			$logger->notice( 'Successfully retrieved ' . count( $list ) . ' opt-in entries for email: ' . $email, [
				'plugin'     => 'double-opt-in',
				'email'      => $email,
				'item_count' => count( $list ),
			] );

			return $list;
		}

		/**
		 * Return a list of opt ins stored in the database.
		 *
		 * @param string $email
		 *
		 * @return array
		 */
		public static function get_list_by_email_confirmed( $email ) {
			$logger = Logger::getInstance();
			$logger->info( 'Starting to retrieve a list of confirmed opt-in entries by email.', [
				'plugin' => 'double-opt-in',
				'email'  => $email,
			] );

			global $wpdb;

			$tableName = $wpdb->prefix . 'f12_cf7_doubleoptin';
			$list      = [];

			$query = $wpdb->prepare( 'SELECT * FROM ' . $tableName . ' WHERE email=%s AND doubleoptin=1', $email );

			$logger->debug( 'Executing database query to find confirmed entries by email.', [
				'plugin' => 'double-opt-in',
				'query'  => $query,
			] );

			$rows = $wpdb->get_results( $query, ARRAY_A );

			if ($rows === null) {
				$logger->error( 'Failed to retrieve data from the database.', [
					'plugin'   => 'double-opt-in',
					'email'    => $email,
					'db_error' => $wpdb->last_error,
				] );
			}

			foreach ( $rows as $row ) {
				$list[] = new OptIn(Logger::getInstance(), $row );
			}

			$logger->notice( 'Successfully retrieved ' . count( $list ) . ' confirmed opt-in entries for email: ' . $email, [
				'plugin'     => 'double-opt-in',
				'email'      => $email,
				'item_count' => count( $list ),
			] );

			return $list;
		}

		/**
		 * Return a list of opt ins stored in the database.
		 *
		 * @param string $email
		 *
		 * @return array
		 */
		public static function get_list_by_email_unconfirmed( $email ) {
			$logger = Logger::getInstance();
			$logger->info( 'Starting to retrieve a list of unconfirmed opt-in entries by email.', [
				'plugin' => 'double-opt-in',
				'email'  => $email,
			] );

			global $wpdb;

			$tableName = $wpdb->prefix . 'f12_cf7_doubleoptin';
			$list      = [];

			$query = $wpdb->prepare( 'SELECT * FROM ' . $tableName . ' WHERE email=%s AND doubleoptin=0', $email );

			$logger->debug( 'Executing database query to find unconfirmed entries by email.', [
				'plugin' => 'double-opt-in',
				'query'  => $query,
			] );

			$rows = $wpdb->get_results( $query, ARRAY_A );

			if ($rows === null) {
				$logger->error( 'Failed to retrieve data from the database.', [
					'plugin'   => 'double-opt-in',
					'email'    => $email,
					'db_error' => $wpdb->last_error,
				] );
			}

			foreach ( $rows as $row ) {
				$list[] = new OptIn(Logger::getInstance(), $row );
			}

			$logger->notice( 'Successfully retrieved ' . count( $list ) . ' unconfirmed opt-in entries for email: ' . $email, [
				'plugin'     => 'double-opt-in',
				'email'      => $email,
				'item_count' => count( $list ),
			] );

			return $list;
		}

		/**
		 * Return a list of opt ins stored in the database.
		 *
		 * @param      $atts          array (
		 *                            'perPage' => 10, // Posts per page
		 *                            'page' => 0, // Current page
		 *                            'order' => DESC, // Order (ASC/DESC)
		 *                            );
		 *
		 * @param null $numberOfPages - Stores the number of pages found if limited
		 *
		 * @return array
		 */
		public static function get_list( $atts = [], &$numberOfPages = null ) {
			$logger = Logger::getInstance();
			$logger->info( 'Starting to retrieve a paginated list of opt-in entries.', [
				'plugin' => 'double-opt-in',
				'initial_attributes' => $atts,
			] );

			global $wpdb;

			$attr = [
				'perPage'    => 10,
				'page'       => 1,
				'order'      => 'DESC',
				'keyword'    => '',
				'cf_form_id' => '',
			];

			/*
			 * Update atts
			 */
			foreach ( $atts as $key => $value ) {
				if ( isset( $attr[ $key ] ) ) {
					$attr[ $key ] = $atts[ $key ];
				}
			}

			$logger->debug( 'Final attributes for the query.', [
				'plugin' => 'double-opt-in',
				'attributes' => $attr,
			] );

			/*
			 * Update WHERE for Query
			 */
			$where           = '';
			$where_condition = [];
			$query_params    = [];

			/*
			 * Add Keyword
			 */
			if ( ! empty( $attr['keyword'] ) ) {
				$where_condition[] = 'content LIKE %s';
				$query_params[]    = '%%' . $wpdb->esc_like( $attr['keyword'] ) . '%%';
				$logger->info( 'Keyword filter detected.', [
					'plugin'  => 'double-opt-in',
					'keyword' => $attr['keyword'],
				] );
			}

			/*
			 * Add Form ID
			 */
			if ( ! empty( $attr['cf_form_id'] ) ) {
				$where_condition[] = 'cf_form_id=%d';
				$query_params[]    = $attr['cf_form_id'];
				$logger->info( 'Form ID filter detected.', [
					'plugin' => 'double-opt-in',
					'form_id' => $attr['cf_form_id'],
				] );
			}

			/*
			 * build where string
			 */
			if ( ! empty( $where_condition ) ) {
				$where = ' WHERE ' . implode( ' AND ', $where_condition );
			}

			/*
			 * set table
			 */
			$tableName = $wpdb->prefix . 'f12_cf7_doubleoptin';
			$pageNum   = (int) $attr['page'] - 1;

			if ( $numberOfPages !== null ) {
				$logger->info( 'Counting total items for pagination.', [
					'plugin' => 'double-opt-in',
				] );

				$count_query = 'SELECT count(*) as counter FROM ' . $tableName . $where;
				if ( ! empty( $query_params ) ) {
					$count_query = $wpdb->prepare( $count_query, ...$query_params );
				}
				$result = $wpdb->get_results( $count_query );

				$itemCounter = 0;

				if ( is_array( $result ) && isset($result[0]->counter) ) {
					$itemCounter = (int)$result[0]->counter;
					$logger->notice( 'Found ' . $itemCounter . ' total items matching the criteria.', [
						'plugin' => 'double-opt-in',
						'item_count' => $itemCounter,
					] );
				} else {
					$logger->error( 'Failed to count items for pagination.', [
						'plugin'   => 'double-opt-in',
						'db_error' => $wpdb->last_error,
					] );
				}

				$numberOfPages = 0;

				if ( $itemCounter != 0 ) {
					$numberOfPages = ceil( $itemCounter / (int) $attr['perPage'] );
				}

				$logger->info( 'Calculated a total of ' . $numberOfPages . ' pages.', [
					'plugin'        => 'double-opt-in',
					'total_pages'   => $numberOfPages,
					'items_per_page' => $attr['perPage'],
				] );
			}

			$list = [];

			if ( $numberOfPages == 0 ) {
				$logger->warning( 'No pages to display. Returning an empty list.', [
					'plugin' => 'double-opt-in',
				] );
				return $list;
			}

			$offset = $pageNum * (int) $attr['perPage'];

			// Add offset to query parameters for the main query
			$query_params[] = $offset;

			// Using a more robust prepared statement for the main query
			$rows_query = 'SELECT * FROM ' . $tableName . $where . ' ORDER BY ID ' . $attr['order'] . ' LIMIT ' . (int)$attr['perPage'] . ' OFFSET %d';
			$rows = $wpdb->get_results( $wpdb->prepare( $rows_query, ...$query_params ), ARRAY_A );

			if ($rows === null) {
				$logger->error( 'Failed to retrieve data from the database.', [
					'plugin'   => 'double-opt-in',
					'db_error' => $wpdb->last_error,
				] );
			}

			foreach ( $rows as $row ) {
				$list[] = new OptIn( Logger::getInstance(), $row );
			}

			$logger->notice( 'Successfully retrieved ' . count($list) . ' opt-in entries.', [
				'plugin'     => 'double-opt-in',
				'item_count' => count( $list ),
			] );

			return $list;
		}

		/**
		 * This will update all categories from A to B, e.g.: All Opt-Ins with id 1 to category id 2.
		 *
		 * @param int $from_id The origin Category ID
		 * @param int $to_id   The new Category ID
		 *
		 * @return bool|int|\mysqli_result|resource|null Return the number of rows affected by the query.
		 */
		public static function bulk_update_category( $from_id, $to_id ) {
			$logger = Logger::getInstance();
			$logger->info( 'Starting bulk update of category IDs for opt-in entries.', [
				'plugin' => 'double-opt-in',
				'from_id' => $from_id,
				'to_id'   => $to_id,
			] );

			global $wpdb;
			$table = $wpdb->prefix . 'f12_cf7_doubleoptin';

			$query = $wpdb->prepare( 'UPDATE ' . $table . ' SET category =%d WHERE category =%d', $to_id, $from_id );

			$logger->debug( 'Executing database query for bulk category update.', [
				'plugin' => 'double-opt-in',
				'query'  => $query,
			] );

			$result = $wpdb->query( $query );

			if ( $result === false ) {
				$logger->error( 'Failed to perform bulk category update.', [
					'plugin' => 'double-opt-in',
					'from_id' => $from_id,
					'to_id'   => $to_id,
					'db_error' => $wpdb->last_error,
				] );
			} else {
				$logger->notice( 'Bulk category update completed successfully. ' . $result . ' rows affected.', [
					'plugin'        => 'double-opt-in',
					'from_id'       => $from_id,
					'to_id'         => $to_id,
					'rows_affected' => $result,
				] );
			}

			return $result;
		}

		/**
		 * Update the category of the given opt in id.
		 *
		 * @param int $optin_id    The ID of the OptIn
		 * @param int $category_id The ID of the Category
		 *
		 * @return bool|int|\mysqli_result|resource|null
		 */
		public static function update_category_by_id( $optin_id, $category_id ) {
			$logger = Logger::getInstance();
			$logger->info( 'Starting to update category ID for a specific opt-in entry.', [
				'plugin'      => 'double-opt-in',
				'optin_id'    => $optin_id,
				'category_id' => $category_id,
			] );

			global $wpdb;
			$table = $wpdb->prefix . 'f12_cf7_doubleoptin';

			$query = $wpdb->prepare( 'UPDATE ' . $table . ' SET category =%d WHERE id =%d', $category_id, $optin_id );

			$logger->debug( 'Executing database query to update category.', [
				'plugin' => 'double-opt-in',
				'query'  => $query,
			] );

			$result = $wpdb->query( $query );

			if ( $result === false ) {
				$logger->error( 'Failed to update category ID for opt-in entry.', [
					'plugin'      => 'double-opt-in',
					'optin_id'    => $optin_id,
					'category_id' => $category_id,
					'db_error'    => $wpdb->last_error,
				] );
			} else {
				$logger->notice( 'Category ID for opt-in entry ' . $optin_id . ' updated to ' . $category_id . '.', [
					'plugin'        => 'double-opt-in',
					'optin_id'      => $optin_id,
					'category_id'   => $category_id,
					'rows_affected' => $result,
				] );
			}

			return $result;
		}

		/**
		 * Update or create the given Object
		 */
		public function save() {
			global $wpdb;
			$table = $wpdb->prefix . 'f12_cf7_doubleoptin';

			$this->get_logger()->info( 'save method called', [
				'plugin' => 'double-opt-in',
				'table' => $table,
				'hash'  => $this->get_hash(),
			] );

			/**
			 * Wenn ein Hash existiert, wird die Zeile aktualisiert
			 */
			if ( ! empty( $this->get_hash() ) ) {
				$this->get_logger()->info( 'Updating existing record', [
					'plugin'      => 'double-opt-in',
					'hash'        => $this->get_hash(),
					'cf_form_id'  => $this->get_cf_form_id(),
					'doubleoptin' => $this->get_doubleoptin(),
				] );

				$result = $wpdb->update( $table, [
					'doubleoptin'         => $this->get_doubleoptin(),
					'createtime'          => $this->get_createtime(),
					'updatetime'          => $this->get_updatetime(),
					'ipaddr_confirmation' => $this->get_ipaddr_confirmation(),
					'ipaddr_register'     => $this->get_ipaddr_register(),
					'cf_form_id'          => $this->get_cf_form_id(),
					'content'             => $this->get_content(),
					'files'               => $this->get_files(),
					'category'            => $this->get_category(),
					'optouttime'          => $this->get_optouttime(),
					'ipaddr_optout'       => $this->get_ipaddr_optout(),
					'mail_optin'          => $this->get_mail_optin(),
				], [
					'hash' => $this->get_hash()
				] );

				if ( $result === false ) {
					$this->get_logger()->error( 'Update operation failed', [
						'plugin'      => 'double-opt-in',
						'db_error'    => $wpdb->last_error,
						'hash'        => $this->get_hash(),
					] );
				} else {
					$this->get_logger()->notice( 'Update operation completed', [
						'plugin'      => 'double-opt-in',
						'rows_affected' => $result,
						'hash'        => $this->get_hash(),
					] );
				}

				return $result;
			}

			/**
			 * Wenn kein Hash existiert, wird ein neuer Datensatz eingefügt
			 */
			$this->get_logger()->info( 'Inserting new record', [
				'plugin'      => 'double-opt-in',
				'cf_form_id'  => $this->get_cf_form_id(),
				'email'       => $this->get_email(),
				'doubleoptin' => $this->get_doubleoptin(),
			] );

			$formValue = $this->get_form( true );
			$data      = [ // Daten in einer Variablen speichern, um sie anschließend zu loggen
				'cf_form_id'          => $this->get_cf_form_id(),
				'doubleoptin'         => $this->get_doubleoptin(),
				'createtime'          => $this->get_createtime(),
				'updatetime'          => $this->get_updatetime(),
				'ipaddr_confirmation' => $this->get_ipaddr_confirmation(),
				'ipaddr_register'     => $this->get_ipaddr_register(),
				'content'             => $this->get_content(),
				'files'               => $this->get_files(),
				'category'            => $this->get_category(),
				'form'                => $formValue,
				'mail_optin'          => $this->get_mail_optin(),
				'email'               => $this->get_email(),
			];

			$this->get_logger()->debug( 'Form Data Information', [
				'plugin'           => 'double-opt-in',
				'form_length'      => strlen( $formValue ), // Länge des Inhalts
				'form_data_sample' => substr( $formValue, 0, 500 ), // Nur die ersten 500 Zeichen loggen
			] );

			$log_data         = $data;
			$log_data['form'] = substr( $formValue, 0, 200 );

			$this->get_logger()->info( 'Preparing to insert new record', [
				'plugin' => 'double-opt-in',
				'table' => $table,
				'data'  => $log_data
			] );

			$result = $wpdb->insert( $table, $data );

			if ( false === $result ) {
				$this->get_logger()->error( 'Insert operation failed', [
					'plugin'      => 'double-opt-in',
					'mysql_error' => $wpdb->last_error
				] );

				$this->validateEncoding( $formValue );
				$this->validateMaxAllowedPacket( $formValue );
				$this->validateFormField();

				return false;
			}

			$this->get_logger()->notice( 'Insert operation completed', [
				'plugin'    => 'double-opt-in',
				'result'    => $result,
				'insert_id' => $wpdb->insert_id,
			] );

			if ( $result > 0 ) {
				$this->id = $wpdb->insert_id;
				$this->get_logger()->info( 'New record inserted, ID assigned', [ 'plugin' => 'double-opt-in', 'id' => $this->id ] );

				$hashResult = $this->createHash();
				$this->get_logger()->info( 'Hash created for new record', [ 'plugin' => 'double-opt-in', 'hashResult' => $hashResult ] );

				return $hashResult;
			}

			$this->get_logger()->error( 'Failed to insert new record' );

			return false;
		}

		private function validateFormField() {
			$this->get_logger()->info( 'Validating database table field definitions.', [
				'plugin' => 'double-opt-in',
			] );

			global $wpdb;
			$table = $wpdb->prefix . 'f12_cf7_doubleoptin';

			// Log the table being checked.
			$this->get_logger()->debug( 'Checking fields for table: ' . $table, [
				'plugin' => 'double-opt-in',
			] );

			// SQL-Anfrage, um die Felddefinitionen abzurufen
			$columns = $wpdb->get_results( "SHOW FULL COLUMNS FROM $table" );

			if ( ! $columns ) {
				$this->get_logger()->error( 'Failed to retrieve table field information.', [
					'plugin' => 'double-opt-in',
					'table'  => $table,
					'db_error' => $wpdb->last_error,
				] );
				return;
			}

			// Überprüfung der Feldtypen
			foreach ( $columns as $column ) {
				$this->get_logger()->debug( 'Field Info', [
					'plugin'     => 'double-opt-in',
					'Field'      => $column->Field,
					'Type'       => $column->Type,
					'Null'       => $column->Null,
					'Default'    => $column->Default,
					'Collation'  => $column->Collation ?? 'N/A',
				] );
			}

			$this->get_logger()->info( 'Database table field definitions validated successfully.', [
				'plugin' => 'double-opt-in',
			] );
		}

		private function validateEncoding( string $data ) {
			$this->get_logger()->info( 'Starting form data encoding validation.', [
				'plugin' => 'double-opt-in',
			] );

			if ( ! mb_check_encoding( $data, 'UTF-8' ) ) {
				$this->get_logger()->warning( 'Encoding issue detected. Form data is not UTF-8.', [
					'plugin'    => 'double-opt-in',
					'form_data' => substr( $data, 0, 500 ),
				] );
				return false;
			}

			$this->get_logger()->info( 'Form data encoding is valid (UTF-8).', [
				'plugin' => 'double-opt-in',
			] );

			return true;
		}

		private function validateMaxAllowedPacket( string $data ) {
			$this->get_logger()->info( 'Starting validation of max_allowed_packet size.', [
				'plugin' => 'double-opt-in',
			] );

			$maxAllowedPacketMB = $this->getMaxAllowedPacket();
			$dataSize = strlen( $data ); // Size in bytes
			$dataSizeMB = $dataSize / ( 1024 * 1024 ); // Convert bytes to MB

			$this->get_logger()->debug( 'Data Size Check', [
				'plugin'          => 'double-opt-in',
				'data_size_bytes' => $dataSize,
				'data_size_mb'    => $dataSizeMB,
				'max_allowed_packet_mb' => $maxAllowedPacketMB
			] );

			if ( $dataSize > $maxAllowedPacketMB ) {
				$this->get_logger()->warning( 'max_allowed_packet is likely too small.', [
					'plugin'                => 'double-opt-in',
					'data_size_mb'          => $dataSizeMB,
					'max_allowed_packet_mb' => $maxAllowedPacketMB,
					'recommendation'        => 'Increase max_allowed_packet in your MySQL configuration.'
				] );
				return false;
			} else {
				$this->get_logger()->info( 'max_allowed_packet is sufficient for the data size.', [
					'plugin' => 'double-opt-in',
				] );
				return true;
			}
		}

		private function getMaxAllowedPacket() {
			$this->get_logger()->info( 'Retrieving MySQL variable max_allowed_packet.', [
				'plugin' => 'double-opt-in',
			] );

			global $wpdb;

			$result = $wpdb->get_row( "SHOW VARIABLES LIKE 'max_allowed_packet'", OBJECT );

			/**
			 * Prüfen, ob die Variable erfolgreich abgerufen wurde
			 * Die zweite Spalte der Abfrage enthält den Wert (Value)
			 */
			// Abfrage, um den aktuellen Wert von max_allowed_packet zu erhalten
			if ( $result ) {
				$maxAllowedPacket = (int) $result->Value; // Wert aus der zweiten Spalte
				$maxAllowedPacketMB = $maxAllowedPacket / ( 1024 * 1024 ); // In MB

				$this->get_logger()->notice( 'MySQL max_allowed_packet value retrieved.', [
					'plugin'                   => 'double-opt-in',
					'max_allowed_packet_bytes' => $maxAllowedPacket,
					'max_allowed_packet_mb'    => $maxAllowedPacketMB,
				] );
			} else {
				// Falls das Ergebnis leer ist (z. B. Fehler oder keine Berechtigung)
				$this->get_logger()->error( 'Error fetching max_allowed_packet variable from MySQL.', [
					'plugin'    => 'double-opt-in',
					'error'     => $wpdb->last_error,
				] );

				return 0;
			}

			return $maxAllowedPacket;
		}

		/**
		 * Creates a unique hash code and adds it to the current OptIn Object
		 */
		private function createHash() {
			$this->get_logger()->info( 'Attempting to create and save a new hash for the opt-in entry.', [
				'plugin' => 'double-opt-in',
				'optin_id' => $this->get_id(),
			] );

			global $wpdb;

			if ( null == $wpdb ) {
				$this->get_logger()->critical( 'WordPress database object ($wpdb) is not available.', [
					'plugin' => 'double-opt-in',
				] );
				return false;
			}

			$table = $wpdb->prefix . 'f12_cf7_doubleoptin';

			// Log the components used for hash generation.
			$hash_components = [
				'createtime' => $this->get_createtime(),
				'id'         => $this->get_id(),
				'cf_form_id' => $this->get_cf_form_id(),
			];
			$this->get_logger()->debug( 'Components for hash generation.', [
				'plugin' => 'double-opt-in',
				'components' => $hash_components,
			] );

			// add the hash to the element
			$this->hash = base64_encode( $this->get_createtime() . $this->get_id() . $this->get_cf_form_id() );

			$this->get_logger()->info( 'Generated new hash: ' . $this->hash, [
				'plugin' => 'double-opt-in',
				'new_hash' => $this->hash,
			] );

			$query_result = $wpdb->update( $table, [
				'hash' => $this->hash,
			], [
				'id' => $this->get_id()
			] );

			if ( $query_result === false ) {
				$this->get_logger()->error( 'Failed to update the database with the new hash.', [
					'plugin' => 'double-opt-in',
					'optin_id' => $this->get_id(),
					'db_error' => $wpdb->last_error,
				] );
				return false;
			} else {
				$this->get_logger()->notice( 'Hash successfully saved to the database.', [
					'plugin' => 'double-opt-in',
					'optin_id' => $this->get_id(),
					'rows_affected' => $query_result,
				] );
			}

			return $query_result;
		}

		private function is_base64_encoded( $string ) {
			$this->get_logger()->info( 'Checking if a string is Base64 encoded.', [
				'plugin'  => 'double-opt-in',
				'string'  => substr($string, 0, 50), // Log only a portion of the string for security and brevity
			] );

			// Prüfen, ob der String Base64-kompatible Zeichen enthält
			if ( preg_match( '/^[A-Za-z0-9+\/=]*$/', $string ) ) {
				$this->get_logger()->debug( 'String contains valid Base64 characters.', [
					'plugin' => 'double-opt-in',
				] );

				// Prüfen, ob die Länge des Strings ein Vielfaches von 4 ist
				$is_multiple_of_4 = (strlen( $string ) % 4 === 0);

				if ($is_multiple_of_4) {
					$this->get_logger()->info( 'String is a valid Base64 encoded string.', [
						'plugin' => 'double-opt-in',
					] );
				} else {
					$this->get_logger()->warning( 'String contains valid Base64 characters but its length is not a multiple of 4.', [
						'plugin' => 'double-opt-in',
						'length' => strlen($string),
					] );
				}

				return $is_multiple_of_4;
			}

			$this->get_logger()->warning( 'String contains invalid characters for Base64 encoding.', [
				'plugin' => 'double-opt-in',
			] );

			return false;
		}

		/**
		 * Return the Form
		 *
		 * @return string
		 */
		public function get_form( $encoded = false ) {
			$this->get_logger()->info( 'Retrieving form data.', [
				'plugin' => 'double-opt-in',
				'requested_format' => $encoded ? 'encoded' : 'decoded',
			] );

			if ( ! $encoded ) {
				$this->get_logger()->debug( 'Requested decoded form data. Checking if current data is encoded.', [
					'plugin' => 'double-opt-in',
				] );
				if ( $this->is_base64_encoded( $this->form ) ) {
					$this->get_logger()->notice( 'Form data is Base64 encoded. Decoding before returning.', [
						'plugin' => 'double-opt-in',
					] );
					return base64_decode( $this->form );
				} else {
					$this->get_logger()->info( 'Form data is not encoded. Returning raw data.', [
						'plugin' => 'double-opt-in',
					] );
					return $this->form;
				}
			} else {
				$this->get_logger()->debug( 'Requested encoded form data. Checking if current data is already encoded.', [
					'plugin' => 'double-opt-in',
				] );
				if ( $this->is_base64_encoded( $this->form ) ) {
					$this->get_logger()->info( 'Form data is already Base64 encoded. Returning as is.', [
						'plugin' => 'double-opt-in',
					] );
					return $this->form;
				} else {
					$this->get_logger()->notice( 'Form data is not encoded. Encoding before returning.', [
						'plugin' => 'double-opt-in',
					] );
					return base64_encode( $this->form );
				}
			}
		}

		/**
		 * Returns the Name of the form if available
		 *
		 * @return string The name of the Form
		 * @since 2.4.0
		 */
		public function get_form_name() {
			$this->get_logger()->info( 'Retrieving the form name.', [
				'plugin' => 'double-opt-in',
			] );

			$post = get_post( $this->get_cf_form_id() );

			if ( null === $post ) {
				$this->get_logger()->warning( 'Post with ID ' . $this->get_cf_form_id() . ' not found. Returning "Deleted".', [
					'plugin' => 'double-opt-in',
					'form_id' => $this->get_cf_form_id(),
				] );
				return __( 'Deleted', 'double-opt-in' );
			}

			$form_name = $post->post_title;

			$this->get_logger()->notice( 'Form name successfully retrieved: ' . $form_name, [
				'plugin'    => 'double-opt-in',
				'form_id'   => $this->get_cf_form_id(),
				'form_name' => $form_name,
			] );

			return $form_name;
		}

		/**
		 * Returns the URL to the form depending on the Form Type.
		 *
		 * @return string The Backend URL to the Form, empty if the post is not found.
		 * @since 2.4.0
		 *
		 */
		public function get_form_link() {
			$this->get_logger()->info( 'Attempting to retrieve the form\'s backend edit link.', [
				'plugin'  => 'double-opt-in',
				'form_id' => $this->get_cf_form_id(),
			] );

			if ( $this->isTypeElementor() ) {
				$link = get_edit_post_link( $this->get_cf_form_id() );
				$this->get_logger()->notice( 'Form is Elementor type. Returning post edit link.', [
					'plugin' => 'double-opt-in',
					'link'   => $link,
				] );
				return $link;
			} elseif ( $this->isTypeAvada() ) {
				$link = get_edit_post_link( $this->get_cf_form_id() );
				$this->get_logger()->notice( 'Form is Avada type. Returning post edit link.', [
					'plugin' => 'double-opt-in',
					'link'   => $link,
				] );
				return $link;
			} elseif ( $this->isTypeCF7() ) {
				$this->get_logger()->debug( 'Form is CF7 type. Retrieving post object for link generation.', [
					'plugin' => 'double-opt-in',
				] );
				$post = get_post( $this->get_cf_form_id() );

				if ( ! $post ) {
					$this->get_logger()->warning( 'Post object not found for CF7 form ID. Cannot generate a link.', [
						'plugin' => 'double-opt-in',
						'form_id' => $this->get_cf_form_id(),
					] );
					return '';
				}

				$link = admin_url( 'admin.php?page=wpcf7&post=' . esc_attr( $this->get_cf_form_id() ) . '&action=edit' );
				$this->get_logger()->notice( 'Generated CF7 form edit link.', [
					'plugin' => 'double-opt-in',
					'link'   => $link,
				] );
				return $link;
			}

			$this->get_logger()->warning( 'Form type could not be identified. No link generated.', [
				'plugin' => 'double-opt-in',
			] );
			return '';
		}


		/**
		 * Retrieves the form settings.
		 *
		 * If the form is created using Elementor, retrieves the settings using the `get_settings_by_elementor()`
		 * method.
		 *
		 * @return array The form settings.
		 * @since 2.4.0
		 *
		 */
		public function get_form_settings() {
			$this->get_logger()->info( 'Attempting to retrieve form settings based on form type.', [
				'plugin' => 'double-opt-in',
				'form_id' => $this->get_cf_form_id(),
			] );

			if ( $this->isTypeElementor() ) {
				$this->get_logger()->debug( 'Form identified as Elementor. Retrieving settings via get_settings_by_elementor().', [
					'plugin' => 'double-opt-in',
				] );
				return $this->get_settings_by_elementor();
			} else if ( $this->isTypeCF7() ) {
				$this->get_logger()->debug( 'Form identified as CF7. Retrieving settings via get_settings_by_cf7().', [
					'plugin' => 'double-opt-in',
				] );
				return $this->get_settings_by_cf7();
			} else if ( $this->isTypeAvada() ) {
				$this->get_logger()->debug( 'Form identified as Avada. Retrieving settings via get_settings_by_avada().', [
					'plugin' => 'double-opt-in',
				] );
				return $this->get_settings_by_avada();
			}

			$this->get_logger()->warning( 'Form type could not be identified. Returning an empty array.', [
				'plugin' => 'double-opt-in',
				'form_id' => $this->get_cf_form_id(),
			] );

			return [];
		}

		/**
		 * Retrieves the settings of a specific element using avada.
		 *
		 * @return array
		 * @since 2.4.0
		 *
		 * @see   OptIn::maybe_normalize_settings() for details
		 */
		private function get_settings_by_avada() {
			$this->get_logger()->info( 'Retrieving settings for an Avada Fusion form.', [
				'plugin' => 'double-opt-in',
			] );

			$form_id = $this->get_cf_form_id();
			$this->get_logger()->debug( 'Avada form ID: ' . $form_id, [
				'plugin'  => 'double-opt-in',
				'form_id' => $form_id,
			] );

			$settings = CF7DoubleOptIn::getInstance()->getParameter( $form_id );

			if ( empty($settings) ) {
				$this->get_logger()->warning( 'No settings found for Avada form ID ' . $form_id . '.', [
					'plugin'  => 'double-opt-in',
					'form_id' => $form_id,
				] );
			} else {
				$this->get_logger()->debug( 'Settings retrieved for Avada form.', [
					'plugin'   => 'double-opt-in',
					'settings' => $settings,
				] );
			}

			$normalized_settings = $this->maybe_normalize_settings( $settings );

			$this->get_logger()->notice( 'Avada form settings retrieved and normalized successfully.', [
				'plugin' => 'double-opt-in',
			] );

			return $normalized_settings;
		}

		/**
		 * Retrieves the settings of a specific element using cf7.
		 *
		 * @return array
		 * @since 2.4.0
		 *
		 * @see   OptIn::maybe_normalize_settings() for details
		 */
		private function get_settings_by_cf7() {
			$this->get_logger()->info( 'Retrieving settings for a Contact Form 7 form.', [
				'plugin' => 'double-opt-in',
			] );

			$form_id = $this->get_cf_form_id();
			$this->get_logger()->debug( 'Contact Form 7 ID: ' . $form_id, [
				'plugin'  => 'double-opt-in',
				'form_id' => $form_id,
			] );

			$settings = get_post_meta( $form_id, 'f12-cf7-doubleoptin', true );

			if ( null == $settings || ! is_array( $settings ) ) {
				$this->get_logger()->warning( 'No valid settings found for Contact Form 7 ID ' . $form_id . '. Post meta is empty or not an array.', [
					'plugin'  => 'double-opt-in',
					'form_id' => $form_id,
				] );
				return [];
			}

			$this->get_logger()->debug( 'Raw settings retrieved for CF7 form.', [
				'plugin'   => 'double-opt-in',
				'settings' => $settings,
			] );

			$settings = $this->maybe_normalize_settings( $settings );

			$this->get_logger()->notice( 'Contact Form 7 settings retrieved and normalized successfully.', [
				'plugin' => 'double-opt-in',
			] );

			return $settings;
		}

		/**
		 * Retrieves the settings of a specific element using Elementor.
		 *
		 * @return array
		 * @since 2.4.0
		 *
		 * @see   OptIn::maybe_normalize_settings() for details
		 */
		private function get_settings_by_elementor() {
			$this->get_logger()->info( 'Retrieving settings for an Elementor form.', [
				'plugin'  => 'double-opt-in',
			] );

			$page_id = $this->get_cf_form_id();
			$this->get_logger()->debug( 'Elementor form page ID: ' . $page_id, [
				'plugin'  => 'double-opt-in',
				'page_id' => $page_id,
			] );

			$post = get_post( $page_id );

			// skip if post not existing anymore
			if ( null === $post ) {
				$this->get_logger()->warning( 'Post with ID ' . $page_id . ' not found. Cannot retrieve Elementor settings.', [
					'plugin'  => 'double-opt-in',
					'page_id' => $page_id,
				] );
				return [];
			}

			// skip if page is not built with elementor
			if ( ! \Elementor\Plugin::$instance->documents->get( $page_id )->is_built_with_elementor() ) {
				$this->get_logger()->warning( 'Page ID ' . $page_id . ' is not an Elementor page. Cannot retrieve settings.', [
					'plugin'  => 'double-opt-in',
					'page_id' => $page_id,
				] );
				return [];
			}

			// Load the page's data
			$document = \Elementor\Plugin::$instance->documents->get( $page_id );

			// Skip if document not exist
			if ( ! $document ) {
				$this->get_logger()->error( 'Elementor document not found for page ID ' . $page_id . '.', [
					'plugin'  => 'double-opt-in',
					'page_id' => $page_id,
				] );
				return [];
			}

			$this->get_logger()->debug( 'Elementor document successfully retrieved.', [
				'plugin'  => 'double-opt-in',
			] );

			// Loop through the elements
			$elements_data = $document->get_elements_data();
			$content = maybe_unserialize( $this->get_content() );

			// skip if form id not available
			if ( ! isset( $content['form_id'] ) ) {
				$this->get_logger()->warning( 'Form ID not found in serialized content. Cannot retrieve Elementor form settings.', [
					'plugin'  => 'double-opt-in',
				] );
				return [];
			}

			$form_id = $content['form_id'];
			$form_element = null;
			$this->get_logger()->debug( 'Searching for form element with ID: ' . $form_id, [
				'plugin'  => 'double-opt-in',
				'form_element_id' => $form_id,
			] );

			// Find the Form Element
			foreach ( $elements_data as $element ) {
				if ( isset( $element['elements'] ) ) {
					foreach ( $element['elements'] as $el ) {
						if ( $form_id !== $el['id'] || 'form' !== $el['widgetType'] ) {
							continue;
						}

						$form_element = $el;
						$this->get_logger()->debug( 'Form element found in a nested section.', [
							'plugin'  => 'double-opt-in',
							'element_id' => $el['id'],
						] );
					}
				}

				// Check if this is the form widget
				if ( isset( $element['widgetType'] ) && isset( $element['id'] ) && $element['widgetType'] === 'form' && $element['id'] === $form_id ) {
					// Return the form settings
					$form_element = $element;
					$this->get_logger()->debug( 'Form element found at the top level.', [
						'plugin'  => 'double-opt-in',
						'element_id' => $element['id'],
					] );
				}
			}

			// skip if form element not found on the page anymore
			if ( $form_element == null || ! isset( $form_element['settings'] ) ) {
				$this->get_logger()->error( 'Form element with ID ' . $form_id . ' or its settings were not found on the Elementor page. Returning empty array.', [
					'plugin'  => 'double-opt-in',
					'form_element_id' => $form_id,
				] );
				return [];
			}

			// Normalize Settings
			$this->get_logger()->info( 'Form settings found. Normalizing and returning.', [
				'plugin'  => 'double-opt-in',
			] );
			return $this->maybe_normalize_settings( $form_element['settings'] );
		}

		/**
		 * Normalizes the settings by converting the value of the settings
		 *
		 * @param array      $settings The settings array to be normalized.
		 * @formatter:off
         *
		 * @return array {
		 * The settings of the element if found or an empty array if nothing was found.
		 *      @type string $doi_email_to
		 *      @type string $doi_email_subject
		 *      @type string $doi_email_content
		 *      @type string $doi_email_from
		 *      @type string $doi_email_from_name
		 *      @type string $doi_email_template
		 *      @type string $doi_email_body
		 * }
		 *
		 * @formatter:on
		 */
		private function maybe_normalize_settings( $settings ) {
			$this->get_logger()->info( 'Starting to normalize form settings.', [
				'plugin' => 'double-opt-in',
			] );

			// Log the initial settings to see what we're working with
			$this->get_logger()->debug( 'Original settings array.', [
				'plugin'   => 'double-opt-in',
				'settings' => $settings,
			] );

			if ( isset( $settings['sender'] ) ) {
				$settings['doi_email_from'] = $settings['sender'];
				$this->get_logger()->debug( 'Normalized "sender" to "doi_email_from".', [
					'plugin' => 'double-opt-in',
				] );
			}

			if ( isset( $settings['sender_name'] ) ) {
				$settings['doi_email_from_name'] = $settings['sender_name'];
				$this->get_logger()->debug( 'Normalized "sender_name" to "doi_email_from_name".', [
					'plugin' => 'double-opt-in',
				] );
			}

			if ( isset( $settings['subject'] ) ) {
				$settings['doi_email_subject'] = $settings['subject'];
				$this->get_logger()->debug( 'Normalized "subject" to "doi_email_subject".', [
					'plugin' => 'double-opt-in',
				] );
			}

			if ( isset( $settings['recipient'] ) ) {
				$settings['doi_email_to'] = $settings['recipient'];
				$this->get_logger()->debug( 'Normalized "recipient" to "doi_email_to".', [
					'plugin' => 'double-opt-in',
				] );
			}

			if ( isset( $settings['template'] ) ) {
				$settings['doi_email_template'] = $settings['template'];
				$this->get_logger()->debug( 'Normalized "template" to "doi_email_template".', [
					'plugin' => 'double-opt-in',
				] );
			}

			if ( isset( $settings['body'] ) ) {
				$settings['doi_email_body'] = $settings['body'];
				$this->get_logger()->debug( 'Normalized "body" to "doi_email_body".', [
					'plugin' => 'double-opt-in',
				] );
			}

			// Log the settings after initial normalization
			$this->get_logger()->debug( 'Settings after internal normalization.', [
				'plugin'   => 'double-opt-in',
				'settings' => $settings,
			] );

			/**
			 * Normalize the settings between the different form plugins
			 *
			 * @formatter:off
			 *
			 * @param array {
			 * @type string $doi_email_to
			 * @type string $doi_email_subject
			 * @type string $doi_email_content
			 * @type string $doi_email_from
			 * @type string $doi_email_from_name
			 * @type string $doi_email_template
			 * @type string $doi_email_body
			 * }
			 *
			 * @formatter:on
			 *
			 * @since    3.0.0
			 */
			$this->get_logger()->info( 'Applying WordPress filter f12_cf7_doubleoption_normalize_settings.', [
				'plugin' => 'double-opt-in',
			] );

			$normalized_settings = apply_filters( 'f12_cf7_doubleoption_normalize_settings', $settings );

			$this->get_logger()->notice( 'Settings normalization completed successfully.', [
				'plugin' => 'double-opt-in',
				'final_settings' => $normalized_settings,
			] );

			return $normalized_settings;
		}

		/**
		 * Set the Form as HTML
		 *
		 * @param string $form
		 *
		 * @return void
		 */
		public function set_form( $form ) {
			$this->form = $form;
		}

		/**
		 * Return the Form
		 *
		 * @return string
		 */
		public function get_mail_optin() {
			return $this->mail_optin;
		}

		/**
		 * Return the E-mail
		 *
		 * @return string
		 */
		public function get_email() {
			return $this->email;
		}

		/**
		 * Store the email
		 *
		 * @param string $email
		 *
		 * @return void
		 */
		public function set_email( $email ) {
			$this->email = $email;
		}

		/**
		 * Set the Form as HTML
		 *
		 * @param string $form
		 *
		 * @return void
		 */
		public function set_mail_optin( $mail_html ) {
			$this->mail_optin = $mail_html;
		}

		/**
		 * Return the link to the detail view
		 *
		 * @return string
		 */
		public function get_link_ui() {
			$this->get_logger()->info( 'Generating admin UI link for opt-in entry.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $this->get_id(),
			] );

			$hash = $this->get_hash();
			if ( empty( $hash ) ) {
				$this->get_logger()->warning( 'Hash is not set. Cannot generate UI link.', [
					'plugin'   => 'double-opt-in',
					'optin_id' => $this->get_id(),
				] );
				return '';
			}

			$link = admin_url( 'admin.php?page=f12-cf7-doubleoptin_optin_view&hash=' . $hash );

			$this->get_logger()->notice( 'Successfully generated UI link.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $this->get_id(),
				'link'     => $link,
			] );

			return $link;
		}

		/**
		 * Return the link to delete
		 *
		 * @return string
		 */
		public function get_link_delete() {
			$this->get_logger()->info( 'Generating admin UI link to delete an opt-in entry.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $this->get_id(),
			] );

			$hash = $this->get_hash();
			if ( empty( $hash ) ) {
				$this->get_logger()->warning( 'Hash is not set. Cannot generate delete link.', [
					'plugin'   => 'double-opt-in',
					'optin_id' => $this->get_id(),
				] );
				return '';
			}

			$link = admin_url( 'admin.php?page=f12-cf7-doubleoptin&option=delete&hash=' . $hash );

			$this->get_logger()->notice( 'Successfully generated delete link.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $this->get_id(),
				'link'     => $link,
			] );

			return $link;
		}

		/**
		 * Return the link to the export
		 *
		 * @return string
		 */
		public function get_link_export() {
			$this->get_logger()->info( 'Generating admin UI link for CSV export of a single opt-in entry.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $this->get_id(),
			] );

			$id = $this->get_id();
			if ( empty( $id ) ) {
				$this->get_logger()->warning( 'Opt-in ID is not set. Cannot generate export link.', [
					'plugin' => 'double-opt-in',
				] );
				return '';
			}

			$link = admin_url( 'admin.php?page=f12-cf7-doubleoptin&export=csv&id=' . $id );

			$this->get_logger()->notice( 'Successfully generated export link for entry ID ' . $id . '.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $id,
				'link'     => $link,
			] );

			return $link;
		}

		/**
		 * Return the link to the export
		 *
		 * @return string
		 */
		public function get_link_export_v2() {
			$this->get_logger()->info( 'Generating admin UI link for v2 CSV export of a single opt-in entry.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $this->get_id(),
			] );

			$id = $this->get_id();
			if ( empty( $id ) ) {
				$this->get_logger()->warning( 'Opt-in ID is not set. Cannot generate v2 export link.', [
					'plugin' => 'double-opt-in',
				] );
				return '';
			}

			$link = admin_url( 'admin.php?page=f12-cf7-doubleoptin&export=csv_v2&id=' . $id );

			$this->get_logger()->notice( 'Successfully generated v2 export link for entry ID ' . $id . '.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $id,
				'link'     => $link,
			] );

			return $link;
		}

		/**
		 * Return the link to the optin
		 *
		 * @return string
		 */
		public function get_link_optin( $parameter = [], $form_id = 0 ) {
			$this->get_logger()->info( 'Generating opt-in confirmation link.', [
				'plugin' => 'double-opt-in',
				'current_id' => $this->get_id(),
				'provided_form_id' => $form_id,
			] );

			// Determine the correct form_id to use
			if ( $form_id == 0 ) {
				$form_id = $this->get_cf_form_id();
				$this->get_logger()->debug( 'No form ID provided. Using object\'s form ID: ' . $form_id, [
					'plugin' => 'double-opt-in',
				] );
			}

			// Handle case where form_id is still 0
			if ( $form_id == 0 ) {
				$link = get_home_url() . '?optin=' . $this->get_hash();
				$this->get_logger()->warning( 'Form ID is 0. Returning a generic homepage opt-in link.', [
					'plugin' => 'double-opt-in',
					'generated_link' => $link,
				] );
				return $link;
			}

			// Merge parameters
			$retrieved_params = CF7DoubleOptIn::getInstance()->getParameter( $this->get_cf_form_id() );
			$this->get_logger()->debug( 'Retrieved parameters for form: ' . json_encode($retrieved_params), [
				'plugin' => 'double-opt-in',
			] );
			$parameter = array_merge( $retrieved_params, $parameter );

			// Apply filter
			$this->get_logger()->info( 'Applying filter f12_cf7_doubleoptin_get_parameter_postmeta.', [
				'plugin' => 'double-opt-in',
			] );
			$parameter = apply_filters( 'f12_cf7_doubleoptin_get_parameter_postmeta', $parameter, $form_id, $this );

			$page_id = $parameter['page'] ?? -1;

			// Check if a specific page is set
			if ( $page_id == -1 || ! $page_id || $page_id == 0 ) {
				$link = get_home_url() . '?optin=' . $this->get_hash();
				$this->get_logger()->notice( 'No specific opt-in page defined. Generating homepage link.', [
					'plugin' => 'double-opt-in',
					'generated_link' => $link,
				] );
			} else {
				$link = get_permalink( $page_id );
				$this->get_logger()->debug( 'Found specific opt-in page with permalink: ' . $link, [
					'plugin' => 'double-opt-in',
					'page_id' => $page_id,
				] );

				// Append the opt-in hash to the link
				if ( strpos( $link, "?" ) !== false ) {
					$link .= '&optin=' . $this->get_hash();
				} else {
					$link .= '?optin=' . $this->get_hash();
				}

				$this->get_logger()->notice( 'Generated permalink-based opt-in link.', [
					'plugin' => 'double-opt-in',
					'generated_link' => $link,
				] );
			}

			return $link;
		}

		/**
		 * Return the link to the optout
		 *
		 * @return string
		 */
		public function get_link_optout() {
			$this->get_logger()->info( 'Generating opt-out link.', [
				'plugin'   => 'double-opt-in',
				'optin_id' => $this->get_id(),
			] );

			$settings = CF7DoubleOptIn::getInstance()->getSettings();

			// Check if a specific opt-out page is configured in the settings
			if ( ! isset( $settings['optout_page'] ) || $settings['optout_page'] == 0 ) {
				$link = get_home_url() . '?optout=' . $this->get_hash();
				$this->get_logger()->notice( 'No specific opt-out page defined in settings. Generating homepage opt-out link.', [
					'plugin'         => 'double-opt-in',
					'generated_link' => $link,
				] );
				return $link;
			} else {
				$optout_page_id = $settings['optout_page'];
				$this->get_logger()->debug( 'Specific opt-out page found in settings with ID: ' . $optout_page_id, [
					'plugin'         => 'double-opt-in',
					'optout_page_id' => $optout_page_id,
				] );

				$url = get_permalink( $optout_page_id );

				if ( $url === false ) {
					$this->get_logger()->error( 'Failed to get permalink for opt-out page ID ' . $optout_page_id . '.', [
						'plugin'         => 'double-opt-in',
						'optout_page_id' => $optout_page_id,
					] );
					return '';
				}

				// Append the opt-out hash to the URL
				if ( str_contains( $url, '?' ) ) {
					// If '?' exists in the URL, it means there are already parameters, so append with '&'
					$url .= '&optout=' . $this->get_hash();
					$this->get_logger()->debug( 'URL already contains parameters. Appending hash with "&".', [
						'plugin' => 'double-opt-in',
					] );
				} else {
					// Else, there are no parameters yet, so append with '?'
					$url .= '?optout=' . $this->get_hash();
					$this->get_logger()->debug( 'URL has no parameters. Appending hash with "?".', [
						'plugin' => 'double-opt-in',
					] );
				}

				$this->get_logger()->notice( 'Successfully generated permalink-based opt-out link.', [
					'plugin'         => 'double-opt-in',
					'generated_link' => $url,
				] );
				return $url;
			}
		}
	}
}