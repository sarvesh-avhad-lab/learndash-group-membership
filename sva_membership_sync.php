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
	// returns array WordPress User Objects (WP_User).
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

        // Fetch complete user information. WP_User Object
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

    // Fetch group user IDs. Array of user ids (integers)
	// true = $bypass_transient for fasster data retrival.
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

        // Fetch WordPress user information. WP_user object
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
	// WC_Memberships_User_Membership objects.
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
	// WooCommerce stores the Subscription ID with meta key _sybscription_id.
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
 * Step 8 A: Get Membership Plan ID using Subscription Variation ID.
 */
function sva_ms_get_plan_id_from_variation( $variation_id ) {

    // Validate Variation ID.
    $variation_id = absint( $variation_id );

    if ( ! $variation_id ) {
        return 0;
    }

    // Fetch Membership Plan ID from variation metadata.
    $plan_id = get_post_meta(
        $variation_id,
        '_sva_membership_plan_id',
        true
    );

    // Return Membership Plan ID.
    return absint( $plan_id );
}

/**
 * 8 B: Add Membership Plan ID field to WooCommerce product variations.
 *      Display a custom field in the WooCommerce variation editing screen.
 */
function sva_ms_add_membership_plan_variation_field( $loop, $variation_data, $variation ) {

    woocommerce_wp_text_input(
        array(
            'id'            => '_sva_membership_plan_id[' . $loop . ']', // sent with the form -> name.
            'name'          => '_sva_membership_plan_id[' . $loop . ']', // eg. "_sva_membership_plan_id[1]" for standard.
            'value'         => get_post_meta(  // retrives previously saved membership plan id. OR '';
                $variation->ID,
                '_sva_membership_plan_id',
                true
            ),
            'label'         => 'Membership Plan ID',
            'desc_tip'      => true, // ? icon
            'description'   => 'Enter the WooCommerce Membership Plan ID associated with this variation. Go to WooCommerce > Memberships',
            'type'          => 'number', 
            'custom_attributes' => array( // custom attribute for number.
                'min'  => '1', 
                'step' => '1',
            ),
        )
    );
}

add_action(
    'woocommerce_product_after_variable_attributes',
    'sva_ms_add_membership_plan_variation_field',
    10,
    3
);

/**
 *  8 C: Save Membership Plan ID for WooCommerce variations.
 */
function sva_ms_save_membership_plan_variation_field( $variation_id, $loop ) {

    // Check user permission.
    if ( ! current_user_can( 'edit_post', $variation_id ) ) {
        return;
    }

    // Check whether the field exists.
    if ( ! isset( $_POST['_sva_membership_plan_id'][ $loop ] ) ) {
        return;
    }

    // Sanitize Membership Plan ID.
    $plan_id = absint(
        wp_unslash( $_POST['_sva_membership_plan_id'][ $loop ] )
    );

    // Save Membership Plan ID.
    if ( $plan_id ) {

        update_post_meta(
            $variation_id,
            '_sva_membership_plan_id',
            $plan_id
        );

    } else {

        delete_post_meta(
            $variation_id,
            '_sva_membership_plan_id'
        );
    }
}

add_action( // WooCommerce triggers this hook separately for each variation being saved.
    'woocommerce_save_product_variation',
    'sva_ms_save_membership_plan_variation_field',
    10,
    2
);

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
 * Phase 3 : Membership Assignment.
 */

/**
 *  Step 9;  Handle a student being added to a LearnDash group.
 *     Step 12J: Automatically assign membership
 *     when a student joins a LearnDash group.
 * 
 *  Whenever a student is added to a LearnDash group, automatically find the
 *  subscription associated with that group, identify the membership plan, 
 *  and assign the membership to the student.
 */
function sva_ms_handle_group_student_added( $user_id, $group_id ) {

    // -----------------------------------------
    // STEP 1: Validate Student ID and Group ID.
    // -----------------------------------------

    $user_id  = absint( $user_id );
    $group_id = absint( $group_id );

    if ( ! $user_id || ! $group_id ) {
        return;
    }


    // -----------------------------------------
    // STEP 2: Get Group Subscription Details.
	// Its responsibility is to identify which subscription is associated with the LearnDash group.
	// returns: $subscription object -> subscription_id, plan_id.
    // -----------------------------------------

    $subscription_details = sva_ms_get_group_subscription_details( $group_id );

    if ( is_wp_error( $subscription_details ) ) {

        error_log(
            'SVA Membership Sync: ' .
            $subscription_details->get_error_message()
        );

        return;
    }


    // -----------------------------------------
    // STEP 3: Get Membership Plan ID.
    // -----------------------------------------
	
    $plan_id = absint( $subscription_details['plan_id'] ); // $plan_id: Determines which membership plan the student should receive.

    $subscription_id = absint( $subscription_details['subscription_id'] );  // $subscription_id: Identifies which HR subscription is responsible for granting the membership.

    if ( ! $plan_id || ! $subscription_id ) {
        return;
    }
	// Now I Know which membership plan to assign.

    // -----------------------------------------
    // STEP 4: Find or Create Student Membership.
    // -----------------------------------------

    $result = sva_ms_get_or_create_student_membership(
        $user_id,
        $plan_id
    );

    if ( is_wp_error( $result ) ) {

        error_log(
            'SVA Membership Sync: ' .
            $result->get_error_message()
        );

        return;
    }


    // -----------------------------------------
    // STEP 5: Get Membership Object.
    // -----------------------------------------

    $membership = $result['membership']; 

    $action = $result['action'];

    $created_by_plugin = ( 'created' === $action );


    // -----------------------------------------
    // STEP 6: Save Group Entitlement Metadata.
    // -----------------------------------------

    $saved = sva_ms_save_membership_metadata(
        $membership,
        $group_id,
        $subscription_id,
        $plan_id,
        $created_by_plugin
    );

    if ( ! $saved ) {

        error_log(
            'SVA Membership Sync: Failed to save membership metadata for User ID ' .
            $user_id
        );

        return;
    }


    // -----------------------------------------
    // STEP 7: Log Successful Assignment.
    // -----------------------------------------

    error_log(
        'SVA Membership Sync: Membership ' . $action .
        ' successfully for User ID ' . $user_id .
        ', Group ID ' . $group_id .
        ', Plan ID ' . $plan_id
    );
}

/**
 * Register the LearnDash group enrollment hook.
 */
add_action(
    'ld_added_group_access',
    'sva_ms_handle_group_student_added',
    10,
    2
);

/**
 * Step 10:  Create a WooCommerce Membership for a student.
 */
/**
 * Get an existing membership or create a new one.
 */
function sva_ms_get_or_create_student_membership( $user_id, $plan_id ) {

    // Validate IDs.
    $user_id = absint( $user_id );
    $plan_id = absint( $plan_id );

    if ( ! $user_id || ! $plan_id ) {
        return new WP_Error(
            'invalid_data',
            'Invalid User ID or Membership Plan ID.'
        );
    }

    // Check required WooCommerce Memberships functions.
    if (
        ! function_exists( 'wc_memberships_get_user_membership' ) ||
        ! function_exists( 'wc_memberships_is_user_active_member' ) ||
        ! function_exists( 'wc_memberships_create_user_membership' )
    ) {
        return new WP_Error(
            'memberships_unavailable',
            'WooCommerce Memberships is unavailable.'
        );
    }

    // Find an existing membership for this user and plan.
    $existing_membership = wc_memberships_get_user_membership(
        $user_id,
        $plan_id
    ); // Returns: WC_Memberships_User_Membership object.

    // If a membership record exists, inspect it.
    if ( $existing_membership ) {

        // Check whether the student currently has active access.
        $is_active = wc_memberships_is_user_active_member(
            $user_id,
            $plan_id
        );

        if ( $is_active ) {

            return array(
                'action'     => 'reused',
                'membership' => $existing_membership,
            );
        }

        // An existing but inactive membership needs reconciliation.
        return new WP_Error(
            'inactive_membership',
            'An existing inactive membership requires entitlement reconciliation.'
        );
    }

    // No existing membership: prepare creation arguments.
    $args = array(
        'user_id' => $user_id,
        'plan_id' => $plan_id,
    );

    // Create a new membership.
    $membership = wc_memberships_create_user_membership(
        $args,
        'create'
    );

    // Check whether creation failed.
    if ( is_wp_error( $membership ) ) {
        return $membership;
    }

    // Return the newly created membership.
    return array(
        'action'     => 'created',
        'membership' => $membership,
    );
}

/**
 * Step 10 A:  Get detailed information about a user's memberships.
 */
function sva_ms_get_user_membership_details( $user_id ) {

    // Fetch all memberships belonging to the user.
    $memberships = sva_ms_get_user_memberships( $user_id );

    // Store membership details.
    $membership_details = array();

    // Loop through membership objects.
    foreach ( $memberships as $membership ) {

        // Get Membership Plan ID.
        $plan_id = $membership->get_plan_id();

        // Get Membership Plan Name.
        $plan_name = sva_ms_get_membership_plan_name( $plan_id );

        // Get membership expiry date.
        $end_date = $membership->get_end_date( 'Y-m-d H:i:s' );

        // Store membership information.
        $membership_details[] = array(
            'membership_id' => $membership->get_id(),
            'user_id'       => $membership->get_user_id(),
            'plan_id'       => $plan_id,
            'plan_name'     => $plan_name,
            'status'        => $membership->get_status(),
            'start_date'    => $membership->get_start_date( 'Y-m-d H:i:s' ),
            'end_date'      => $end_date,
        );
    }

    return $membership_details;
}

/**
 * Step 10B: Add a group entitlement for a student.
 */
function sva_ms_add_group_entitlement(
    $user_id,
    $group_id,
    $subscription_id,
    $plan_id,
    $membership_id
) {

    // Validate IDs.
    $user_id       = absint( $user_id );
    $group_id      = absint( $group_id );
    $subscription_id = absint( $subscription_id );
    $plan_id       = absint( $plan_id );
    $membership_id = absint( $membership_id );

    if (
        ! $user_id ||
        ! $group_id ||
        ! $subscription_id ||
        ! $plan_id ||
        ! $membership_id
    ) {
        return false;
    }

    // Fetch existing entitlements.
    $entitlements = get_user_meta(
        $user_id,
        '_gms_granted_by_groups',
        true
    );

    if ( ! is_array( $entitlements ) ) {
        $entitlements = array();
    }

    // Generate a unique entitlement key.
    $entitlement_key = $group_id . ':' . $subscription_id . ':' . $plan_id;

    // Add or update the entitlement.
    $entitlements[ $entitlement_key ] = array(
        'group_id'        => $group_id,
        'subscription_id' => $subscription_id,
        'plan_id'         => $plan_id,
        'membership_id'   => $membership_id,
        'granted_at'      => current_time( 'mysql' ),
    );

    // Save entitlements.
    update_user_meta(
        $user_id,
        '_gms_granted_by_groups',
        $entitlements
    );

    return true;
}

/**
 * Mark a membership as created by our plugin.
 */
/**
 * Mark a membership as created by our plugin.
 */
function sva_ms_mark_membership_created_by_plugin( $membership ) {

    // Validate membership object.
    if ( ! is_object( $membership ) ) {
        return false;
    }

    // Get Membership ID.
    $membership_id = $membership->get_id();

    if ( ! $membership_id ) {
        return false;
    }

    // Save custom metadata.
    update_post_meta(
        $membership_id,
        '_gms_created_by_plugin',
        'yes'
    );

    // Verify that metadata was actually saved.
    $saved_value = get_post_meta(
        $membership_id,
        '_gms_created_by_plugin',
        true
    );

    return ( 'yes' === $saved_value );
}

/**
 * Save group and membership metadata.
 */
function sva_ms_save_membership_metadata(
    $membership,
    $group_id,
    $subscription_id,
    $plan_id,
    $created_by_plugin = false
) {

    // Validate membership object.
    if ( ! is_object( $membership ) ) {
        return false;
    }

    // Get Membership and User IDs.
    $membership_id = $membership->get_id();
    $user_id       = $membership->get_user_id();

    if ( ! $membership_id || ! $user_id ) {
        return false;
    }

    // Save group entitlement.
    $saved = sva_ms_add_group_entitlement(
        $user_id,
        $group_id,
        $subscription_id,
        $plan_id,
        $membership_id
    );

    if ( ! $saved ) {
        return false;
    }

    // Mark only memberships actually created by our plugin.
    if ( $created_by_plugin ) {

		$marked = sva_ms_mark_membership_created_by_plugin( $membership );

		if ( ! $marked ) {
			return false;
		}
	}

    return true;
}

/**
 *  Step 10 B part 2: Get all group entitlements belonging to a student.
 */
function sva_ms_get_group_entitlements( $user_id ) {

    $user_id = absint( $user_id );

    if ( ! $user_id ) {
        return array();
    }

    $entitlements = get_user_meta(
        $user_id,
        '_gms_granted_by_groups',
        true
    );

    if ( ! is_array( $entitlements ) ) {
        return array();
    }

    return $entitlements;
}

/**
 * Step 10 C: Find an existing membership for a user and plan.
 */
function sva_ms_find_existing_membership( $user_id, $plan_id ) {

    // Validate IDs.
    $user_id = absint( $user_id );
    $plan_id = absint( $plan_id );

    if ( ! $user_id || ! $plan_id ) {
        return false;
    }

    // Check whether WooCommerce Memberships is available.
    if ( ! function_exists( 'wc_memberships_get_user_membership' ) ) {
        return false;
    }

    // Find the user's membership for this plan.
    $membership = wc_memberships_get_user_membership(
        $user_id,
        $plan_id
    );

    return $membership;
}

/**
 * Step 12H: Get HR subscription and membership plan details.
 */
function sva_ms_get_hr_subscription_details( $hr_user_id ) {

    // Validate HR User ID.
    $hr_user_id = absint( $hr_user_id );

    if ( ! $hr_user_id ) {
        return array();
    }

	if ( ! function_exists( 'wcs_get_subscription' ) ) {
		return array();
	}

    // Fetch all memberships belonging to HR.
    $memberships = sva_ms_get_user_memberships( $hr_user_id );

    $subscription_details = array();

    // Loop through HR memberships.
    foreach ( $memberships as $membership ) {

        // Get Membership ID and status.
        $membership_id = $membership->get_id();
        $membership_status = $membership->get_status();

        // Get associated Subscription ID.
        $subscription_id = sva_ms_get_membership_subscription_id( $membership );

        if ( ! $subscription_id ) {
            continue;
        }

        // Fetch Subscription object.
        $subscription = wcs_get_subscription( $subscription_id );

        if ( ! $subscription ) {
            continue;
        }

        // Get Subscription status.
        $subscription_status = $subscription->get_status();

        // Fetch subscription products.
        $items = sva_ms_get_subscription_items( $subscription_id );

        // Loop through subscription products.
        foreach ( $items as $item ) {

            // Get Membership Plan ID from Variation ID.
            $plan_id = sva_ms_get_plan_id_from_variation(
                $item['variation_id']
            );

            if ( ! $plan_id ) {
                continue;
            }

            // Get Membership Plan Name.
            $plan_name = sva_ms_get_membership_plan_name( $plan_id );

            // Store all relevant information.
            $subscription_details[] = array(

                'hr_user_id'         => $hr_user_id,

                'membership_id'      => $membership_id,
                'membership_status'  => $membership_status,

                'subscription_id'    => $subscription_id,
                'subscription_status' => $subscription_status,

                'product_id'         => $item['product_id'],
                'product_name'       => $item['product_name'],
                'variation_id'       => $item['variation_id'],
                'quantity'           => $item['quantity'],

                'plan_id'            => $plan_id,
                'plan_name'          => $plan_name,
            );
        }
    }

    return $subscription_details;
}

/**
 * Step 12I: Get valid subscription details for a LearnDash group.
 */
function sva_ms_get_group_subscription_details( $group_id ) {

    // Validate Group ID.
    $group_id = absint( $group_id );

    if ( ! $group_id ) {
        return new WP_Error(
            'invalid_group',
            'Invalid Group ID.'
        );
    }

    // Fetch group administrators.
    $administrators = sva_ms_get_group_leader_details( $group_id );

    // We currently expect exactly one administrator.
    if ( count( $administrators ) !== 1 ) {
        return new WP_Error(
            'invalid_group_administrator',
            'Expected exactly one group administrator.'
        );
    }

    // Get HR User ID.
    $hr_user_id = absint( $administrators[0]['user_id'] );

    // Fetch HR subscription details.
    $subscriptions = sva_ms_get_hr_subscription_details( $hr_user_id );

    if ( empty( $subscriptions ) ) {
        return new WP_Error(
            'no_subscription',
            'No subscription details found for the group administrator.'
        );
    }

    // Find a subscription with active membership and subscription statuses.
    foreach ( $subscriptions as $subscription ) {

        if (
            'active' === $subscription['membership_status'] &&
            'active' === $subscription['subscription_status']
        ) {
            return $subscription;
        }
    }

    return new WP_Error(
        'no_active_subscription',
        'No active membership and subscription combination found.'
    );
}