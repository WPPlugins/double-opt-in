<?php

namespace forge12\contactform7\CF7DoubleOptIn;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class IPHelper {
	/**
	 * Retrieves the IP address of the current client.
	 *
	 * The method checks if the IP address is obtained from a shared internet, proxy, or remote address.
	 *
	 * @return string The IP address of the current client.
	 */
	public static function getIPAdress(): string {
		//whether ip is from share internet
		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip_address = sanitize_text_field( $_SERVER['HTTP_CLIENT_IP'] );
		} //whether ip is from proxy
		elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ip_address = sanitize_text_field( $_SERVER['HTTP_X_FORWARDED_FOR'] );
		} //whether ip is from remote address
		else {
			$ip_address = sanitize_text_field( $_SERVER['REMOTE_ADDR'] );
		}

		return $ip_address;
	}
}