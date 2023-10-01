<?php

namespace forge12\contactform7\CF7DoubleOptIn {
    if (!defined('ABSPATH')) {
        exit;
    }

    /**
     * Class AvadaOptIn
     *
     * @package forge12\contactform7\CF7OptIn
     */
    class ControllerAvada
    {
        /**
         * Admin constructor.
         */
        public function __construct()
        {
            require_once('AvadaFormOptions.class.php');
            $AFO = new AvadaFormOptions();

            require_once('AvadaFrontend.class.php');
            $AF = new AvadaFrontend();

        }
    }

    add_action('f12_cf7_doubleoptin_ui_after_load_compatibilities', function(){
        if(function_exists('Avada')) {
            $Controller = new ControllerAvada();
        }
    });
}