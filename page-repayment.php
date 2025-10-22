<?php

/**Template Name: Membership Re-payment */

if(!is_user_logged_in()) {
    wp_redirect(wp_login_url( get_permalink() ));
    exit;
}

get_header(); 

$Lesm_membership = new Lesm_Membership();

if(!$Lesm_membership->check_user_has_member_role_or_payment_date()) {
    $forminatro_form_id = get_option('ansek_membership_repayment_forminator_form'); ?>
    <div class="lesm-membership-repayment-container">
        <?php echo do_shortcode('[forminator_form id="'.$forminatro_form_id.'"]'); ?>
    </div>
    <?php
} else {
    ?>
    <div class="lesm-membership-repayment-container">
        <h2>You're already a member of the association also you already paid for current year</h2>
        <a href="<?php echo home_url('/member-area/'); ?>" class="member-area">Member Area</a>
    </div>
    <?php
}


get_footer();