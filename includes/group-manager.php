<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Get group administrators using LearnDash Group ID.
 */
function sva_ms_get_group_leaders( $group_id ) {

    // Step 1: Validate Group ID.
    $group_id = absint( $group_id );

    if ( ! $group_id ) {
        return array();
    }

    // Step 2: Check whether LearnDash function exists.
    if ( ! function_exists( 'learndash_get_groups_administrators' ) ) {
        return array();
    }

    // Step 3: Fetch group administrators.
    $group_leaders = learndash_get_groups_administrators( $group_id );

    // Step 4: Check whether administrators were found.
    if ( empty( $group_leaders ) || ! is_array( $group_leaders ) ) {
        return array();
    }

    // Step 5: Return the administrators.
    return $group_leaders;
}

// fetch HR info

function sva_ms_get_group_leader_details( $group_id ) {

    // Fetch group leaders.
    $group_leaders = sva_ms_get_group_leaders( $group_id );

    $leaders_data = array();

    // Loop through all group leaders.
    foreach ( $group_leaders as $leader ) {

        $leaders_data[] = array(

            'user_id' => $leader->ID,
            'name' => $leader->display_name,
            'email' => $leader->user_email,

        );
    }

    return $leaders_data;
}