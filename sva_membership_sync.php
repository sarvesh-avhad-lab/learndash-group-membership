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

/**
 * Check required plugins.
 */
function sva_ms_check_dependencies() {

    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            ?>
<div class="notice notice-error">
	<p>
		SVA Membership Sync requires WooCommerce.
	</p>
</div>
<?php
        } );

        return false;
    }

    return true;
}

/**
 * Initialize plugin.
 */
function sva_ms_init() {

    if ( ! sva_ms_check_dependencies() ) {
        return;
    }

    // Load Group Manager.
    require_once SVA_MS_PLUGIN_DIR . 'includes/group-manager.php';

	$group_id = 2007;

	$group_leaders = sva_ms_get_group_leaders( $group_id );

	echo '<pre>';

	print_r( $group_leaders );

	echo '</pre>';

}

add_action( 'plugins_loaded', 'sva_ms_init' );