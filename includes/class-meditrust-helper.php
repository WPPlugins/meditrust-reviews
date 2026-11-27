<?php
/**
 * Helper functions for Meditrust plugin.
 *
 * @package Meditrust
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Meditrust_Helper.
 */
class Meditrust_Helper {

	/**
	 * Encrypt the private key before storing it in the database.
	 *
	 * @param string $token Token to encrypt.
	 *
	 * @return string
	 */
	public static function encrypt_token( $token ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return $token;
		}
		$key       = wp_salt( 'secure_auth' );
		$iv        = random_bytes( 16 );
		$encrypted = openssl_encrypt( $token, 'aes-256-cbc', $key, 0, $iv );
		return base64_encode( $iv . '::' . $encrypted ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Stores binary IV with the encrypted key.
	}

	/**
	 * Decrypt the stored private key.
	 *
	 * @param string $token Encrypted token.
	 *
	 * @return string
	 */
	public static function decrypt_token( $token ) {
		if ( empty( $token ) || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$data = base64_decode( $token, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Reads the value written by encrypt_token().
		if ( false === $data || false === strpos( $data, '::' ) ) {
			return '';
		}
		list( $iv, $encrypted ) = explode( '::', $data, 2 );
		if ( 16 !== strlen( $iv ) ) {
			return '';
		}
		$plain = openssl_decrypt( $encrypted, 'aes-256-cbc', wp_salt( 'secure_auth' ), 0, $iv );
		return false === $plain ? '' : $plain;
	}

	/**
	 * Get the decrypted private key, or an empty string.
	 *
	 * @return string
	 */
	public static function private_key() {
		return self::decrypt_token( (string) get_option( 'meditrust_private_key', '' ) );
	}
}
