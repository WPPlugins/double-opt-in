<?php

namespace forge12\contactform7\CF7DoubleOptIn {
    if (!defined('ABSPATH')) {
        exit;
    }

    /**
     * Class ControllerCF7
     *
     * @package forge12\contactform7\CF7OptIn
     */
    class ControllerCF7
    {
        /**
         * Admin constructor.
         */
        public function __construct()
        {
            require_once('Frontend.class.php');
            $Frontend = new Frontend();

            require_once('Backend.class.php');
            $Backend = new Backend();

            require_once('ConditionalFields.class.php');
            $CF = new ConditionalFields();
        }
    }

    add_action('f12_cf7_doubleoptin_ui_after_load_compatibilities', function(){
        if(function_exists('wpcf7')) {
            $Controller = new ControllerCF7();
        }
    });
}