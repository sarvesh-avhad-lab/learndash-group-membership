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

/**
 * Get group leaders using LearnDash Group ID.
 */
function sva_ms_get_group_leaders( $group_id ) {

    // Make sure Group ID is a valid positive integer.
    $group_id = absint( $group_id );

    // Check whether a valid Group ID was provided.
    if ( ! $group_id ) {
        return array();
    }

    // Check whether LearnDash function exists.
    if ( ! function_exists( 'learndash_get_groups_administrators' ) ) {
        return array();
    }

    // Fetch group administrators.
    $group_leaders = learndash_get_groups_administrators( $group_id );

    // Return the administrators.
    return $group_leaders;
}