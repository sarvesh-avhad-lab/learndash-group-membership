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
 * Step 2: Get group leaders using LearnDash Group ID.
 */
function sva_ms_get_group_leaders( $group_id ) { // to get group leader ids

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

/**
 * Step 3: Get group leaders' details using Group ID.
 */
function sva_ms_get_group_leader_details( $group_id ) {

    // Fetch group leaders. from step 2
    $leaders = sva_ms_get_group_leaders( $group_id );

    // Store leader details.
    $leader_details = array();

    // Check whether leaders exist.
    if ( empty( $leaders ) ) {
        return $leader_details;
    }

    // Loop through each group leader.
    foreach ( $leaders as $leader ) {

        // Get WordPress User ID.
        $user_id = $leader->ID;

        // Fetch complete user information.
        $user = get_userdata( $user_id );

        // Check whether user exists.
        if ( ! $user ) {
            continue;
        }

        // Store required information.
        $leader_details[] = array(
            'user_id'      => $user->ID,
            'name'         => $user->display_name,
            'email'        => $user->user_email,
        );

    }

    // Return all group leader details.
    return $leader_details;
}

/**
 *  Step 4: Get student IDs from a LearnDash group.
 */
function sva_ms_get_group_students( $group_id ) {

    // Validate Group ID.
    $group_id = absint( $group_id );

    if ( ! $group_id ) {
        return array();
    }

    // Check whether LearnDash function exists.
    if ( ! function_exists( 'learndash_get_groups_user_ids' ) ) {
        return array();
    }

    // Fetch group user IDs.
    $student_ids = learndash_get_groups_user_ids( $group_id, true );

    // Make sure the result is an array.
    if ( ! is_array( $student_ids ) ) {
        return array();
    }

    // Convert all IDs into integers.
    $student_ids = array_map( 'intval', $student_ids );

    return $student_ids;
}

/**
 * Get student details from a LearnDash group.
 */
function sva_ms_get_group_student_details( $group_id ) {

    // Fetch student IDs.
    $student_ids = sva_ms_get_group_students( $group_id );

    // Store student details.
    $students = array();

    // Loop through student IDs.
    foreach ( $student_ids as $student_id ) {

        // Fetch WordPress user information.
        $user = get_userdata( $student_id );

        // Skip if user does not exist.
        if ( ! $user ) {
            continue;
        }

        // Store student details.
        $students[] = array(
            'user_id' => $user->ID,
            'name'    => $user->display_name,
            'email'   => $user->user_email,
        );
    }

    return $students;
}

/**
 * Step: 5 Get all WooCommerce Memberships belonging to a user.
 */
function sva_ms_get_user_memberships( $user_id ) {

    // Validate User ID.
    $user_id = absint( $user_id );

    if ( ! $user_id ) {
        return array();
    }

    // Check whether WooCommerce Memberships function exists.
    if ( ! function_exists( 'wc_memberships_get_user_memberships' ) ) {
        return array();
    }

    // Fetch all memberships belonging to the user.
    $memberships = wc_memberships_get_user_memberships( $user_id );

    // Return the memberships.
    return $memberships;
}


/**
 * Get the subscription ID associated with a membership.
 */
function sva_ms_get_membership_subscription_id( $membership ) {

    // Validate the membership object.
    if ( ! is_object( $membership ) ) {
        return 0;
    }

    // Get the Membership ID.
    $membership_id = $membership->get_id();

    // Fetch the associated Subscription ID.
    $subscription_id = get_post_meta(
        $membership_id,
        '_subscription_id',
        true
    );

    // Return the Subscription ID as an integer.
    return absint( $subscription_id );
}