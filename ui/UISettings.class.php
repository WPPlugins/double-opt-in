<?php

namespace forge12\contactform7\CF7DoubleOptIn {
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}

	/**
	 * Class UIDashboard
	 *
	 * @package forge12\contactform7\CF7DoubleOptIn
	 */
	class UISettings extends UIPageForm {
		/**
		 * Class constructor.
		 *
		 * @param TemplateHandler $templateHandler The template handler object used for rendering.
		 * @param string          $domain          The domain for the settings object.
		 *
		 * @return void
		 */
		public function __construct( TemplateHandler $templateHandler, string $domain ) {
			parent::__construct( $templateHandler, $domain, 'settings', __( 'Settings', 'double-opt-in' ) );
		}

		/**
		 * Render the license subpage content
		 */
		protected function theContent( $slug, $page, $settings ) {
			$deleteOptionItems = array(
				0 => 'never',
			);

			for ( $i = 1; $i < 31; $i ++ ) {
				$deleteOptionItems[ $i ] = $i;
			}

			$deleteOptionPeriod = array(
				'months' => 'months',
				'days'   => 'days',
				'years'  => 'years'
			)

			?>
            <h2>
				<?php _e( 'Settings', 'double-opt-in' ); ?>
            </h2>

            <div class="option">
                <div class="label">
                    <label for="delete"><?php _e( 'Delete Opt-Ins', 'double-opt-in' ); ?></label>
                </div>
                <div class="input">
                    <select id="delete" name="delete">
						<?php
						foreach ( $deleteOptionItems as $month => $label ):
							?>
                            <option value="<?php esc_attr_e( $month ); ?>" <?php echo $month == $settings['delete'] ? ' selected="selected" ' : ''; ?> >
								<?php _e( $label, 'double-opt-in' ); ?>
                            </option>
						<?php endforeach; ?>
                    </select>

                    <select id="delete_period" name="delete_period">
						<?php
						foreach ( $deleteOptionPeriod as $key => $value ):
							?>
                            <option value="<?php esc_attr_e( $key ); ?>" <?php echo $key == $settings['delete_period'] ? ' selected="selected" ' : ''; ?> >
								<?php _e( $value, 'double-opt-in' ); ?>
                            </option>
						<?php endforeach; ?>
                    </select>

                    <p>
						<?php _e( 'Select the period of time after which all data will be deleted automatically. As for the european GDPR it is recommend to use the smallest period of time as possible.', 'double-opt-in' ); ?>
                    </p>
                </div>
            </div>

            <div class="option">
                <div class="label">
                    <label for="delete_unconfirmed"><?php _e( 'Delete unconfirmed Opt-Ins', 'double-opt-in' ); ?></label>
                </div>
                <div class="input">
                    <select id="delete_unconfirmed" name="delete_unconfirmed">
						<?php
						foreach ( $deleteOptionItems as $month => $label ):
							?>
                            <option value="<?php esc_attr_e( $month ); ?>" <?php echo $month == $settings['delete_unconfirmed'] ? ' selected="selected" ' : ''; ?> >
								<?php _e( $label, 'double-opt-in' ); ?>
                            </option>
						<?php endforeach; ?>
                    </select>

                    <select id="delete_unconfirmed_period" name="delete_unconfirmed_period">
						<?php
						foreach ( $deleteOptionPeriod as $key => $value ):
							?>
                            <option value="<?php esc_attr_e( $key ); ?>" <?php echo $key == $settings['delete_unconfirmed_period'] ? ' selected="selected" ' : ''; ?> >
								<?php _e( $value, 'double-opt-in' ); ?>
                            </option>
						<?php endforeach; ?>
                    </select>
                    <p>
						<?php _e( 'Select the period of time after which all unconfirmed data will be deleted automatically. As for the european GDPR it is recommend to use the smallest period of time as possible.', 'double-opt-in' ); ?>
                    </p>
                </div>
            </div>

            <div class="option">
                <div class="label">
                    <label for="support"><?php _e( 'Support Forge12 Double Opt-in: ', 'double-opt-in' ); ?></label>
                </div>
                <div class="input">
                    <input type="hidden" class="toggle" name="support"
                           value="<?php esc_attr_e( $settings['support'] ); ?>"
                           data-before="<?php _e( 'On', 'double-opt-in' ); ?>"
                           data-after="<?php _e( 'Off', 'double-opt-in' ); ?>"/>

                    <p>
						<?php _e( 'The Footer will contain a noscript referral to support Forge12 Double Opt-in.', 'double-opt-in' ); ?>
                    </p>
                </div>
            </div>
			<?php
			do_action( 'f12_cf7_doubleoptin_ui_settings_render', $settings );
		}

		/**
		 * Display the sidebar content for the specified page.
		 *
		 * @param string $slug The slug of the current page.
		 * @param string $page The current page.
		 *
		 * @return void
		 */
		protected function theSidebar( $slug, $page ) {
			if ( $page != 'settings' ) {
				return;
			}
			?>
            <div class="box">
                <h2>
					<?php _e( 'Hint:', 'double-opt-in' ); ?>
                </h2>
                <p>
					<?php _e( "In the table on the left side, you'll find an list global settings. They will affect all forms using the double opt-in.", 'double-opt-in' ); ?>
                </p>
            </div>
			<?php
		}

		/**
		 * Retrieves the settings array.
		 *
		 * @param array $settings The existing settings array.
		 *
		 * @return array The updated settings array.
		 */
		public function getSettings( $settings ) {
			$settings = array_merge( $settings, array(
					'support'                   => 1,
					'delete'                    => 0,
					'delete_unconfirmed'        => 7,
					'delete_period'             => 'months',
					'delete_unconfirmed_period' => 'months',
				)
			);

			return $settings;
		}

		/**
		 * Update the settings based on the POST data.
		 *
		 * @param array $settings The current settings.
		 *
		 * @return array The updated settings.
		 */
		protected function onSave( $settings ) {
			if ( isset( $_POST['delete'] ) ) {
				$settings['delete'] = (int) $_POST['delete'];
			}

			if ( isset( $_POST['delete_unconfirmed'] ) ) {
				$settings['delete_unconfirmed'] = (int) $_POST['delete_unconfirmed'];
			}

			if ( isset( $_POST['support'] ) ) {
				$settings['support'] = (int) $_POST['support'];
			} else {
				$settings['support'] = 0;
			}

			if ( isset( $_POST['delete_period'] ) ) {
				$settings['delete_period'] = sanitize_text_field( $_POST['delete_period'] );
			}

			if ( isset( $_POST['delete_unconfirmed_period'] ) ) {
				$settings['delete_unconfirmed_period'] = sanitize_text_field( $_POST['delete_unconfirmed_period'] );
			}

			return $settings;
		}
	}
}