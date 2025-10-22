<?php

class Lesm_Membership {

    public $default_role = 'subscriber';
    public $member_role = 'member';
    public $executive_role = 'executive';
    public $administrator_role = 'administrator';

    public $repayment_option_name = 'ansek_membership_repayment_forminator_form';
    public $repayment_form_id;

    /**Private meta key access to this class only */
    private $payment_date_meta_key = 'payment-date';
    private $membership_expired_date_meta_key = 'membership-expired-date';
    private $membership_expired_reason_meta_key = 'membership-expired-reason';



    public function __construct() {

        $this->repayment_form_id = get_option($this->repayment_option_name);

        add_action('init', array($this, 'lesm_register_members_role'));
        // add_action('init', array($this, 'lesm_remove_old_roles'));
        add_filter('body_class', array($this, 'add_member_body_class'));

        /** After repayment update user role based on the form value */
        add_action('forminator_custom_form_submit_before_set_fields', array($this, 'lesm_update_user_role_after_repayment'), 10, 3);

        /**
         * Schedule the daily member expiration check
         */
        add_action('init', array($this, 'lesm_schedule_member_expiration_check'));
        add_action('lesm_check_member_expiration', array($this, 'lesm_check_member_expiration_callback'));
    }

    //  public function lesm_remove_old_roles( ) {
    //     $roles = array('student', 'initiate', 'associate');
    //     foreach ( $roles as $old ) {
    //         if ( get_role( $old ) ) {

    //             // delete the role from WP roles
    //             remove_role( $old );
    //         }
    //     }
    // }

    public function repayment_option_name(){
        return $this->repayment_option_name;
    }

    public function lesm_all_membership_roles(){
        return array($this->member_role, $this->executive_role, $this->administrator_role);
    }

    // registering the user roles needed for this website
    public function lesm_register_members_role() {
        $roles_to_register = array($this->member_role, $this->executive_role);
        foreach ($roles_to_register as $role) {
            if(!get_role($role)){
                    add_role($role, ucfirst($role), array(
                        'read' => true,
                        'edit_posts'=> false,
                        'edit_others_posts' => false,
                        'delete_posts' => false
                    ));
            }
        }
    }

    public function lesm_handle_membership_payment_date() {
        $user = wp_get_current_user();
        $user_id = $user->ID;
    
        $payment_date = get_user_meta($user_id, $this->payment_date_meta_key, true);
        $next_payment_date = date('Y-12-31');
    
        $current_year = date('Y');
        $payment_year = $payment_date ? date('Y', strtotime($payment_date)) : null;
    
        // $available_roles_to_check_payment = array('student', 'member', 'initiate', 'associate');
        // if (array_intersect($available_roles_to_check_payment, (array) $user->roles)) {
        // }
        if($payment_date && $payment_year == $current_year){
            $remaining_membership_days = (strtotime($next_payment_date) - strtotime($payment_date)) / (60 * 60 * 24);
        } else {
            $remaining_membership_days = 0;
        }
    
        return $remaining_membership_days;
    }

    // this filter will add member class to body tag so that we can hide non member element
    public function add_member_body_class($classes) {
        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            $roles_to_add_class = $this->lesm_all_membership_roles();
            $user_roles = (array) $user->roles;
            if (!empty($user_roles) && array_intersect($roles_to_add_class, $user_roles)) {
                $classes[] = 'member';
            }
        }
    
        return $classes;
    }


    public function lesm_schedule_member_expiration_check(){
        if (!wp_next_scheduled('lesm_check_member_expiration')) {
            wp_schedule_event(time(), 'daily', 'lesm_check_member_expiration');
        }
    }

    public function lesm_check_member_expiration_callback()
    {
        $current_date = current_time('Y-m-d'); // full date, WP timezone
        $current_year = date('Y', strtotime($current_date));

        $expiration_date = $current_year . '-12-31';
    
        // Only run on December 31st
        if ($current_date !== $expiration_date) {
            return;
        }
    
        // Get all users with member roles
        $member_roles = array($this->member_role, $this->executive_role);
        $expired_users = array();
    
        foreach ($member_roles as $role) {
            $users = get_users(array('role' => $role));
    
            foreach ($users as $user) {
                $payment_date = get_user_meta($user->ID, $this->payment_date_meta_key, true);
                $payment_year = $payment_date ? date('Y', strtotime($payment_date)) : null;
    
                // If user hasn't paid for current year, remove their role
                 if (!$payment_date || $payment_year != $current_year) {
                    $user->remove_role($role);
                    $user->add_role($this->default_role); // Default role
    
                    // Log the expiration
                    update_user_meta($user->ID, $this->membership_expired_date_meta_key, $current_date);
                    update_user_meta($user->ID, $this->membership_expired_reason_meta_key, 'Annual expiration - no payment for ' . $current_year);
    
                    $expired_users[] = array(
                        'user_id' => $user->ID,
                        'user_email' => $user->user_email,
                        'role' => $role,
                        'payment_date' => $payment_date
                    );
                 }
            }
        }
    
        // Log the expiration process
        if (!empty($expired_users)) {
            // Get existing logs (if any)
            $logs = get_option('lesm_expiration_logs', array());

            // Append new log entry
            $logs[] = array(
                'date'          => $current_date,
                'expired_count' => count($expired_users),
                'expired_users' => $expired_users
            );

            // Save back to option
            update_option('lesm_expiration_logs', $logs);

            // (Optional) also keep the latest one separately if needed
            update_option('lesm_last_expiration_log', end($logs));

            // Send notification email to admin
            $this->lesm_send_expiration_notification($expired_users);
        }
    }

    public function lesm_send_expiration_notification($expired_users){

        if (empty($expired_users) || !is_array($expired_users)) {
            return; // Nothing to do
        }
        $admin_email = get_option('admin_email');
        $site_name = get_bloginfo('name');

        $subject = 'Member Role Expiration Report - ' . $site_name;
        $headers = ['Content-Type: text/plain; charset=UTF-8'];
        $message = "The following member roles have been expired due to annual expiration:\n\n";

        foreach ($expired_users as $user) {
            $message .= "User ID: {$user['user_id']}\n";
            $message .= "Email: {$user['user_email']}\n";
            $message .= "Role: {$user['role']}\n";
            $message .= "Last Payment: " . ($user['payment_date'] ? $user['payment_date'] : 'None') . "\n\n";

            $user_subject = 'Your Membership Role Has Expired - ' . $site_name;
            $user_message = "Your membership role has expired due to annual expiration. Please renew your membership to continue accessing our resources.\n\n";
            $user_message .= "Role: {$user['role']}\n";
            $user_message .= "Last Payment: " . ($user['payment_date'] ? $user['payment_date'] : 'None') . "\n\n";
            $user_message .= "Thank you for your understanding.\n\n";
            $user_message .= "Best regards,\n";
            $user_message .= $site_name;

            wp_mail($user['user_email'], $user_subject, $user_message, $headers);
        }

        $message .= "Total expired: " . count($expired_users) . "\n";
        $message .= "Date: " . current_time('Y-m-d H:i:s');

        wp_mail($admin_email, $subject, $message, $headers);
    }

    public function lesm_update_user_role_after_repayment($entry, $form_id, $field_data_array) {
        $option_form_id    = $this->repayment_form_id;
        $current_user_id = get_current_user_id();

        if(intval( $option_form_id ) === intval( $form_id ) && is_array( $field_data_array )){

            $user_role_to_add = null;

            foreach($field_data_array as $field){
               // form user id field
                // if($field['name'] == 'hidden-1'){
                //     $form_user_id = $field['value'];
                // }
                // form user role field
                if($field['name'] == 'select-6'){
                    $user_role_to_add = $field['value'];
                }
            }

            update_user_meta( $current_user_id, $this->payment_date_meta_key, current_time('Y-m-d') );
            $this->add_user_role_after_repayment( $user_role_to_add);

        } else {
            error_log('form not matched or response is not success');
        }
    }



    public function check_user_has_access_to_the_membership(){
        $current_user_role = get_userdata(get_current_user_id())->roles;
        $all_membership_roles = $this->lesm_all_membership_roles();
        if(array_intersect($all_membership_roles, $current_user_role)){
            return true;
        }
        return false;
    }

    public function add_user_role_after_repayment($user_role){
        $user = get_user_by('id', get_current_user_id());
        $user->add_role(strtolower($user_role));

        // sending notification to the site admin
        // $admin_email = get_option('admin_email');
        // $headers = ['Content-Type: text/plain; charset=UTF-8'];
        // $subject = 'New Membership Payment - ' . $user_role;
        // $message = 'A new membership payment has been made by ' . $user->user_email . ' for the role ' . $user_role;
        // wp_mail($admin_email, $subject, $message, $headers);
    }


    public function check_user_has_member_role_or_payment_date(){
        $payment_date = get_user_meta(get_current_user_id(), $this->payment_date_meta_key, true);
        $payment_year = $payment_date ? date('Y', strtotime($payment_date)) : null;
        $current_year = date('Y');
        $membership_status = $this->check_user_has_access_to_the_membership();
        if( $payment_date && $payment_year == $current_year && $membership_status) {
            return true;
        } 
       return false;
    }
    
}

new Lesm_Membership();