<?php

namespace forge12\contactform7\CF7DoubleOptIn {
    if (!defined('ABSPATH')) {
        exit;
    }

    /**
     * Class OptInSearchFilter
     *
     * @package forge12\contactform7\CF7DoubleOptIn
     */
    class OptInSearchFilter
    {
        private static $_instance = null;

        public static function getInstance()
        {
            if (null === self::$_instance) {
                self::$_instance = new OptInSearchFilter();
            }
            return self::$_instance;
        }

        private function __construct()
        {
            // Add additional actions
            add_action('f12_cf7_doubleoptin_ui_table_filter', array($this, 'addFilter'));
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
                <?php _e('Search: '); ?>
                <input type="text" name="keyword" value=""/>
                <input type="submit" class="button" name="search"
                       value="<?php _e('Search', 'double-opt-in'); ?>"/>
            </li>
            <?php
        }
    }
}