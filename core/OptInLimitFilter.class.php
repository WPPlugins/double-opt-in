<?php

namespace forge12\contactform7\CF7DoubleOptIn {
    if (!defined('ABSPATH')) {
        exit;
    }

    /**
     * Class OptInLimitFilter
     *
     * @package forge12\contactform7\CF7DoubleOptIn
     */
    class OptInLimitFilter
    {
        private static $_instance = null;

        public static function getInstance()
        {
            if (null === self::$_instance) {
                self::$_instance = new OptInLimitFilter();
            }
            return self::$_instance;
        }

        private function __construct()
        {
            // Add additional actions
            add_action('f12_cf7_doubleoptin_ui_table_filter', array($this, 'addFilter'));
        }

        /**
         * Return an Select Field for Categories
         *
         * @return string
         */
        private function select_limit($selected = 10)
        {
            $list = array(
                10 => '10',
                25 => '25',
                50 => '50',
                100 => '100'
            );

            $response = '';
            foreach ($list as $key => $value) {
                $selected_html = '';

                if ($key == $selected) {
                    $selected_html = 'selected="selected"';
                }
                $response .= '<option value="' . esc_attr($key) . '" ' . $selected_html . '>' . esc_attr($value) . '</option>';
            }
            return '<select name="perPage">' . $response . '</select>';
        }

        /**
         * Add a Option to update the given Categories
         *
         * @return string
         */
        public function addFilter()
        {
            $selected = 10;

            if (isset($_GET['perPage'])) {
                $selected = (int)$_GET['perPage'];
            }

            ?>
            <li>
                <?php _e('Show: '); ?>
                <?php echo wp_kses($this->select_limit($selected), array('select' => array('name' => array()), 'option' => array('value' => array(), 'selected' => array()))); ?>
                <input type="submit" class="button" name="update-limit"
                       value="<?php _e('Show', 'double-opt-in'); ?>"/>
            </li>
            <?php
        }
    }
}