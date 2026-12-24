<?php
/**
 * Plugin Name: SVA Membership Sync
 * Description: Synchronizes LearnDash group students with WooCommerce Memberships.
 * Version: 1.0.0
 * Author: Sarvesh Avhad
 * License: GPL-2.0-or-later
 * Text Domain: sva-membership-sync
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

//  Plugin constants

define( 'SVA_MS_VERSION', '1.0.0' );
define( 'SVA_MS_PLUGIN_FILE', __FILE__ );
define( 'SVA_MS_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SVA_MS_PLUGIN_URL', plugin_dir_url( __FILE__ ) );



// Check Learndash, woocommerce plugins are  loaded or not 