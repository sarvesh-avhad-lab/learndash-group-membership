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
 * Step 6:Get the subscription ID associated with a membership.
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

/**
 * Step 7:  Get product details from a WooCommerce Subscription.
 */
function sva_ms_get_subscription_items( $subscription_id ) {

    // Validate Subscription ID.
    $subscription_id = absint( $subscription_id );

    if ( ! $subscription_id ) {
        return array();
    }

    // Check whether WooCommerce Subscriptions is available.
    if ( ! function_exists( 'wcs_get_subscription' ) ) {
        return array();
    }

    // Fetch the subscription object.
    $subscription = wcs_get_subscription( $subscription_id );

    // Check whether subscription exists.
    if ( ! $subscription ) {
        return array();
    }

    // Fetch all subscription items.
    $items = $subscription->get_items();

    // Store product details.
    $subscription_items = array();

    // Loop through subscription items.
    foreach ( $items as $item ) {

        // Get product and variation IDs.
        $product_id   = $item->get_product_id();
        $variation_id = $item->get_variation_id();

        // Store item details.
        $subscription_items[] = array(
            'product_id'   => $product_id,
            'variation_id' => $variation_id,
            'product_name' => $item->get_name(),
            'quantity'     => $item->get_quantity(),
        );
    }

    return $subscription_items;
}

/**
 * Get Membership Plan ID using Subscription Variation ID.
 */
function sva_ms_get_plan_id_from_variation( $variation_id ) {

    // Validate Variation ID.
    $variation_id = absint( $variation_id );

    if ( ! $variation_id ) {
        return 0;
    }

    // Map Subscription Variation IDs to Membership Plan IDs.
    $membership_mapping = array(
        1952 => 1851, // Premium
    );

    // Check whether the variation exists in our mapping.
    if ( ! isset( $membership_mapping[ $variation_id ] ) ) {
        return 0;
    }

    // Return the corresponding Membership Plan ID.
    return $membership_mapping[ $variation_id ];
}

/**
 * Get Membership Plan name using Plan ID.
 */
function sva_ms_get_membership_plan_name( $plan_id ) {

    $plan_id = absint( $plan_id );

    if ( ! $plan_id ) {
        return '';
    }

    if ( ! function_exists( 'wc_memberships_get_membership_plan' ) ) {
        return '';
    }

    // Fetch Membership Plan object.
    $plan = wc_memberships_get_membership_plan( $plan_id );

    if ( ! $plan ) {
        return '';
    }

    // Return Membership Plan name.
    return $plan->get_name();
}

/**
 * Temporary test: verify Variation to Membership Plan mapping.
 */
function sva_ms_test_user_memberships() {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // HR User ID.
    $user_id = 33;

    // Fetch HR memberships.
    $memberships = sva_ms_get_user_memberships( $user_id );

    echo '<div class="notice notice-info">';
    echo '<h3>Variation to Membership Plan Mapping Test</h3>';

    if ( empty( $memberships ) ) {

        echo '<p>No memberships found.</p>';

    } else {

        foreach ( $memberships as $membership ) {

            // Get actual Membership Plan ID.
            $actual_plan_id = $membership->get_plan_id();

            // Get Subscription ID.
            $subscription_id =
                sva_ms_get_membership_subscription_id( $membership );

            // Get actual Membership Plan name.
            $actual_plan_name =
                sva_ms_get_membership_plan_name( $actual_plan_id );

            echo '<hr>';

            echo '<p>Membership ID: '
                . esc_html( $membership->get_id() ) . '</p>';

            echo '<p>Actual Membership Plan ID: '
                . esc_html( $actual_plan_id ) . '</p>';

            echo '<p>Actual Membership Plan Name: '
                . esc_html( $actual_plan_name ) . '</p>';

            if ( ! $subscription_id ) {
                echo '<p>No associated subscription.</p>';
                continue;
            }

            // Fetch subscription products.
            $items = sva_ms_get_subscription_items( $subscription_id );

            foreach ( $items as $item ) {

                // Get Variation ID.
                $variation_id = $item['variation_id'];

                // Map Variation ID to Membership Plan ID.
                $mapped_plan_id =
                    sva_ms_get_plan_id_from_variation( $variation_id );

                echo '<hr>';

                echo '<p>Product Name: '
                    . esc_html( $item['product_name'] ) . '</p>';

                echo '<p>Variation ID: '
                    . esc_html( $variation_id ) . '</p>';

                echo '<p>Mapped Membership Plan ID: '
                    . esc_html( $mapped_plan_id ) . '</p>';

                if ( $mapped_plan_id ) {

                    $mapped_plan_name =
                        sva_ms_get_membership_plan_name( $mapped_plan_id );

                    echo '<p>Mapped Membership Plan Name: '
                        . esc_html( $mapped_plan_name ) . '</p>';

                    if ( $mapped_plan_id === $actual_plan_id ) {
                        echo '<p><strong>Mapping verified successfully!</strong></p>';
                    } else {
                        echo '<p><strong>Mapping mismatch!</strong></p>';
                    }

                } else {

                    echo '<p>Variation is not mapped yet.</p>';
                }
            }
        }
    }

    echo '</div>';
}

add_action( 'admin_notices', 'sva_ms_test_user_memberships' );