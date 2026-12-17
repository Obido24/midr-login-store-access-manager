<?php
/**
 * Uninstall cleanup for MIDR Login & Store Access Manager.
 *
 * @package MIDR_Login_Store_Access_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

delete_option( 'midr_lsam_login_settings' );
delete_option( 'midr_lsam_version' );
