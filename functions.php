<?php

add_action('wp_enqueue_scripts', 'salient_child_enqueue_styles', 100);
function salient_child_enqueue_styles()
{
    $nectar_theme_version = nectar_get_theme_version();
    wp_enqueue_style('slick', get_stylesheet_directory_uri() . '/css/slick.css');
    wp_enqueue_style('salient-child-style', get_stylesheet_directory_uri() . '/style.css', '', $nectar_theme_version);
    wp_enqueue_style('custom-child-style', get_stylesheet_directory_uri() . '/css/custom.css', '', $nectar_theme_version);
    wp_enqueue_style('font-matter', get_stylesheet_directory_uri() . '/fonts/matter/stylesheet.css', array(), $nectar_theme_version, 'all');
    if (is_rtl()) {
        wp_enqueue_style('salient-rtl',  get_template_directory_uri() . '/rtl.css', array(), '1', 'screen');
    }

    wp_enqueue_script('slick', get_stylesheet_directory_uri() . '/js/slick.js', array('jquery'), true);
    wp_enqueue_script('custom-script', get_stylesheet_directory_uri() . '/js/custom-script.js', array('jquery'), true);

    $wp_ajx_array = array('wp_ajax_url' => admin_url('admin-ajax.php'));
    wp_localize_script('custom-script', 'admin_ajax', $wp_ajx_array); // localize ajax url in script
}

require_once(get_stylesheet_directory() . "/includes/custom-function.php");
require_once(get_stylesheet_directory() . "/includes/api-function.php");
require_once(get_stylesheet_directory() . "/includes/ansek-membership.php");

add_shortcode('built_by_bison', 'built_by_bison_shortcode');

function built_by_bison_shortcode()
{
    ob_start();

    echo '<a class="built-by-bison" style="font-size: 10px;letter-spacing: 1px;text-transform: uppercase" target="_blank" href="https://bison.studio">Built by Bison</a>';

    return ob_get_clean();
}


//add SVG to allowed file uploads
add_action('upload_mimes', 'add_file_types_to_uploads');
function add_file_types_to_uploads($file_types)
{
    $new_filetypes = array();
    $new_filetypes['svg'] = 'image/svg+xml';
    $file_types = array_merge($file_types, $new_filetypes);
    return $file_types;
}

add_filter("redux/salient_redux/field/typography/custom_fonts", "salient_redux_custom_fonts");
function salient_redux_custom_fonts()
{
    return array(
        'Custom Fonts' => array(
            'Matter-TRIAL' => 'Matter Trial',
        )
    );
}


add_shortcode('ansek_resources', 'ansek_resources_shortcode');
function ansek_resources_shortcode()
{
    ob_start();

    $resources_terms = get_terms(
        array(
            'taxonomy' => 'resource_category',
            'hide_empty' => true,
        )
    );

    // var_dump($resources_terms);
    echo '<div class="ansek_resource_wrapper">';

    echo '<div class="resource_item_filter_wrapper">';
    echo '<div class="resource_search_wrapper">';
    echo '<img src="' . get_stylesheet_directory_uri() . '/images/search-icon.png" alt="Search Icon">';
    echo '<input type="text" class="resource_search_input" placeholder="Search Resources...">';
    echo '</div>';
    echo '</div>';

    if (count($resources_terms) > 0) {
        $count = 0;
        echo '<div class="resources_category_wrapper">';
        echo '<ul class="resources_categories">';
        foreach ($resources_terms as $term) {
            $count++;
            echo '<li data-term="' . $term->slug . '" class="' . ($count == 1 ? "active" : "") . '">' . $term->name . '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }


    if (count($resources_terms) > 0) {
        $loop_count = 0;
        foreach ($resources_terms as $term) {
            $loop_count++;
            echo '<div class="resource_category_item_wrapper ' . ($loop_count == 1 ? 'active' : '') . '" data-wrapper="' . $term->slug .  '">';
            echo '<div class="category_item_title">';
            echo '<h4>' . $term->name . ' Notices</h4>';
            echo '</div>';
            $resource_args = array(
                'post_type' => 'resource',
                'posts_per_page' => -1,
                'tax_query' => array(
                    'relation' => 'AND',
                    array(
                        'taxonomy' => 'resource_category',
                        'field' => 'id',
                        'terms' => $term->term_id,
                    )
                )
            );

            $resource_posts = new WP_Query($resource_args);

            if ($resource_posts->have_posts()) {
                while ($resource_posts->have_posts()) {
                    $resource_posts->the_post();
                    $type = get_field('label', get_the_ID());
                    $link_mt = get_field('link_mt', get_the_ID());
                    $link_en = get_field('link_en', get_the_ID());
                    $date = null;
                    echo ' <div class="category_item_wrapper">';
                    echo '<div class="item_information">';
                    if ($type) {
                        echo '<h6 class="item_type">Legal</h6>';
                    }
                    echo '<h4 class="item_title">' . get_the_title() . '</h4>';
                    if ($date) {
                        echo '<span class="date">Sep 22 - 1996</span>';
                    }
                    echo ' </div>';
                    if ($link_mt && $link_en) {
                        echo '<div class="item_link">';
?>
                        <a href="<?php echo $link_mt; ?>" target="_blank" class="item_link_arrow link_mt">View in MT
                        </a>
                        <a href="<?php echo $link_en; ?>" target="_blank" class="item_link_arrow link_en">View in EN
                        </a>
                    <?php
                        echo '</div>';
                    } else {
                        echo '<div class="item_link">';
                    ?>
                        <a href="<?php echo $link_en; ?>" target="_blank" class="item_link_arrow">
                            <img src="<?php echo get_stylesheet_directory_uri() . '/images/item-arrow.png'; ?> " alt="Item title">
                        </a>
    <?php
                        echo '</div>';
                    }
                    echo ' </div>';
                }
                wp_reset_postdata();
            } else {
                echo 'No Posts founds for <b>' . $term->name . '</b> category';
            }
            echo '</div>';
        }
    } else {
        echo 'No Posts founds';
    }

    echo '</div>';
    return ob_get_clean();
}


add_action('wp_footer', 'ansek_membership_registration_popup');

function ansek_membership_registration_popup()
{
    ?>
    <div class="ansek-membership-registration-form-wrapper">
        <div class="popup-wrapper">
            <div class="popup-header">
                <div class="popup-container">
                    <div class="popup-header-content">
                        <div class="back-button">
                            <img src="<?php echo get_stylesheet_directory_uri() . '/images/arrow-back.png'; ?>" alt="popup back button">
                            Back
                        </div>
                        <h2>ANSEK Membership Form</h2>
                    </div>
                </div>
            </div>
            <div class="popup-form-content">
                <div class="popup-container">
                    <?php echo do_shortcode('[forminator_form id="313"]'); ?>
                </div>
            </div>
        </div>
    </div>

<?php
}


add_action('init', 'ansek_custom_post_type_registration');

function ansek_custom_post_type_registration()
{

    $resource_labels = array(
        'name' => 'Resources',
        'singular_name' => 'Resource',
        'menu_name' => 'Resources',
        'name_admin_bar' => 'Resource',
        'add_new' => 'Add New',
        'add_new_item' => 'Add New Resource',
        'edit_item' => 'Edit Resource',
        'new_item' => 'New Resource',
        'view_item' => 'View Resource',
        'search_items' => 'Search Resources',
        'not_found' => 'No resources found.',
        'not_found_in_trash' => 'No resources found in Trash.',
        'all_items' => 'All Resources'
    );

    $resource_args = array(
        'labels' => $resource_labels,
        'public' => true,
        'show_in_menu' => true,
        'has_archive' => false,
        'rewrite' => array('slug' => 'resource'),
        'supports' => array('title', 'editor', 'thumbnail'),
        'menu_position' => 20,
        'menu_icon' => 'dashicons-media-document',
        'show_in_rest' => true,
    );


    register_post_type('resource', $resource_args);

    $resource_tax_args = array(
        'label' => 'Resource Category',
        'rewrite' => array('slug' => 'resource-category'),
        'hierarchical' => true,
        'labels' => array(
            'name' => 'Resource Category',
            'singular_name' => 'Resource Category'
        ),
        'show_admin_column' => true,
        'show_ui' => true,
        'public' => true,
        'show_in_rest' => true,
    );

    register_taxonomy('resource_category', 'resource', $resource_tax_args);
}


function lesm_user_has_membership_access()
{

    $lesm_membership = new Lesm_Membership();

    if (!is_user_logged_in()) {
        return false;
    }
    if ($lesm_membership->check_user_has_member_role_or_payment_date()) {
        return true;
    }
    return false;
}

// Redirect non-admins after login
function lesm_custom_login_redirect($redirect_to, $request, $user)
{
    if (isset($user->roles) && is_array($user->roles) && ! in_array('administrator', $user->roles)) {
        // If they're trying to access wp-admin, redirect to member area
        if (strpos($redirect_to, admin_url()) !== false) {
            return home_url('/member-area');
        }
        // Otherwise, redirect to the permalink they came from
        return $redirect_to;
    }
    return $redirect_to; // default for admins
}
add_filter('login_redirect', 'lesm_custom_login_redirect', 10, 3);

add_action( 'vc_before_init', 'redorange_custom_widgets' );

function redorange_custom_widgets(){

    vc_map( array(
        "name" => __("Ansek Posts Grid", "salient"),
        "base" => "ansek_posts_grid", 
        "category" => __("ANSEK Widgets", "salient"),
        "params" => array(
            array(
                "type" => "textfield",
                "heading" => __("Number of post to show", "salient"),
                "param_name" => "posts_per_page",
                "description" => __("Enter the number of post to show.", "salient")
            ),
            array(
                'type' => 'checkbox',
                 'heading' => 'Exclude Current Post',
                 'param_name' => 'exclude_current_post',
                 'value' => array( 'Yes' => 'yes' ),
                 'description' => __('Check to exclude the current post from the grid.', 'salient')
            ),
        ),
    ));

    vc_map( array(
        "name" => __("Ansek Posts Grid with Filter", "salient"),
        "base" => "ansek_posts_grid_with_filter", 
        "category" => __("ANSEK Widgets", "salient"),
        "params" => array(
            array(
                "type" => "textfield",
                "heading" => __("Number of post to show", "salient"),
                "param_name" => "posts_per_page",
                "description" => __("Enter the number of post to show.", "salient")
            ),
        ),
    ));
}

add_shortcode('ansek_posts_grid', 'ansek_posts_grid_function');

function ansek_posts_grid_function($atts) {
    ob_start();

    extract(shortcode_atts(array(
        'posts_per_page' => '',
        'exclude_current_post' => '',
    ), $atts));

    $args = array(
        'post_type' => 'post',
        'posts_per_page' => $posts_per_page ? $posts_per_page : 6,
        'post__not_in' => ($exclude_current_post === 'yes' && is_singular('post')) ? array(get_the_ID()): array(),
    );

    $query = new WP_Query($args);

    echo '<div class="ansek_posts_grid_wrapper">';
    echo '<div class="ansek_posts_grid">';

    if($query->have_posts()){
        while($query->have_posts()){
            $query->the_post();
            render_ansek_post_card(get_the_ID());
        }
        wp_reset_postdata();
    }

    echo '</div>';
    echo '</div>';

    return ob_get_clean();
}

add_shortcode( 'ansek_posts_grid_with_filter', 'ansek_posts_grid_with_filter_shortcode' );

function ansek_posts_grid_with_filter_shortcode( $atts ) {
    ob_start();

    extract(shortcode_atts(array(
        'posts_per_page' => '',
    ), $atts));

    $args = array(
        'post_type' => 'post',
        'posts_per_page' => $posts_per_page ? $posts_per_page : 6,
    );

    $query = new WP_Query($args);

    echo '<div class="ansek_posts_grid_with_filter_wrapper">';
    echo '<div class="ansek_posts_grid_filter">';

    // list all the terms 
    $terms = get_terms(array(
        'taxonomy' => 'category',
        'hide_empty' => true,
    ));

    if(!empty($terms) && !is_wp_error($terms)){
        echo '<ul class="ansek_posts_grid_filter_terms">';
        echo '<li class="active all" data-term="all">All</li>';
        foreach($terms as $term){
            echo '<li class="'. $term->slug .'" data-term="' . $term->slug . '">' . $term->name . '</li>';
        }
        echo '</ul>';
    }

    echo '</div>';
    echo '<div class="ansek_posts_grid_with_filter ansek_posts_grid">';

    if($query->have_posts()){
        while($query->have_posts()){
            $query->the_post();
            render_ansek_post_card(get_the_ID());
        }
        wp_reset_postdata();
    }

    echo '</div>';
    echo '</div>';

    return ob_get_clean();
}

function render_ansek_post_card($post_id = null) {
    $event_date = get_field('date', get_the_ID());
    $members_only = get_field('membership', get_the_ID());
    $categories = get_the_category();

    echo '<div class="ansek_post_item ' . ($members_only ? 'members_only' : '') .'">';
    if(has_post_thumbnail()){
        echo '<div class="post_thumbnail">';
        the_post_thumbnail('full');
        render_membership_badge(get_the_ID());
        echo '</div>';
    }
    echo '<div class="post_content">';
    echo '<div class="post-term">';
    if($categories){
        $name = $categories[0]->name;
        $slug = $categories[0]->slug;
        echo '<span class="post_category ' . $slug . '">'.$name.'</span>';
    }
    if($event_date){
        echo '<span class="post_event_date">' . $event_date .'</span>';
    }
    echo '</div>';
    echo '<h4 class="post_title">'.get_the_title().'</h4>';
    echo '</div>';
    render_ansek_post_button($post_id);
    echo '</div>';
}

function render_membership_badge( $post_id = null ) {
    if(!$post_id) {
       $post_id = get_the_ID(); 
    }
    $member_access = get_field('membership', $post_id);
    if($member_access){
       echo '<span class="membership_badge">Members Only</span>';
    }
}
function render_ansek_post_button($post_id = null) {
    if ( ! $post_id ) {
        $post_id = get_the_ID();
    }

    $member_access = get_field('membership', $post_id);
    $lesm_membership = new Lesm_Membership();

    if ( $member_access ) {
        if ( ! is_user_logged_in() ) {
            echo '<a href="' . esc_url( wp_login_url( get_the_permalink( $post_id ) ) ) . '" class="read_more_link"><span>Login to View</span></a>';
            return;
        }
        if ( $lesm_membership->check_user_has_access_to_the_membership() ) {
            echo '<a href="' . esc_url( get_the_permalink( $post_id ) ) . '" class="read_more_link"><span>Read More</span></a>';
        } else {
            echo '<a href="' . esc_url( home_url( '/member-area' ) ) . '" class="read_more_link">
            <span>Membership Required</span></a>';
        }

    } else {
        echo '<a href="' . esc_url( get_the_permalink( $post_id ) ) . '" class="read_more_link"><span>Read More</span></a>';
    }
}

function lesm_login_styles() {
    wp_enqueue_style('lesm-login', get_stylesheet_directory_uri() .  '/login.css' , array(), '1.0.0', 'all');
}
add_action('login_enqueue_scripts', 'lesm_login_styles');

// hide wordpress admin topbar for non admin users
add_action('after_setup_theme', 'remove_admin_bar');
function remove_admin_bar() {

    // check admin, editor, author
    if (!current_user_can('administrator') && !current_user_can('editor') && !current_user_can('author')) {
        show_admin_bar(false);
    }
}

function my_custom_login_url() {
    return home_url(); // Or your preferred URL
}
add_filter('login_headerurl', 'my_custom_login_url');

// hide single post for non logged in users if post is member only
add_action('template_redirect', 'ansek_restrict_single_post_view');
function ansek_restrict_single_post_view() {
    if (is_singular('post')) {
        global $post;
        $member_access = get_field('membership', $post->ID);
        if ($member_access && !is_user_logged_in()) {
            wp_redirect(wp_login_url(get_permalink($post->ID)));
            exit;
        }
        if ($member_access && is_user_logged_in()) {
            $lesm_membership = new Lesm_Membership();
            if (!$lesm_membership->check_user_has_access_to_the_membership()) {
                // echo '<h2 style="text-align:center; margin-top:50px;">Membership Required to view this post. <a href="' . esc_url(home_url('/member-area')) . '">Click here to get membership</a></h2>';
                // exit;
                include get_stylesheet_directory(  ) . '/includes/restricted.php';
                exit;
            }
        }
    }
}

// write ajax function to filter posts by category
add_action('wp_ajax_ansek_filter_posts_by_category', 'ansek_filter_posts_by_category');
add_action('wp_ajax_nopriv_ansek_filter_posts_by_category', 'ansek_filter_posts_by_category');
function ansek_filter_posts_by_category() {
    if ( ! isset( $_POST['category'] ) ) {
        wp_send_json_error( 'No category provided' );
        wp_die();
    }

    $category = sanitize_text_field( $_POST['category'] );

    $args = array(
        'post_type' => 'post',
        'posts_per_page' => -1,
    );

    if($category !== 'all'){
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'category',
                'field' => 'slug',
                'terms' => $category,
            ),
        );
    }

    $query = new WP_Query( $args );

    if ( $query->have_posts() ) {
        while ( $query->have_posts() ) {
            $query->the_post();
            render_ansek_post_card( get_the_ID() );
        }
        wp_reset_postdata();
    } else {
        echo '<p>No posts found in this category.</p>';
    }

    wp_die();
}

// ansek settings page

add_action('admin_menu', 'ansek_add_settings_page');
add_action('admin_init', 'ansek_settings_init');

function ansek_add_settings_page() {
    add_menu_page(
        'ANSEK Settings',
        'ANSEK Settings',
        'manage_options',
        'Ansek-settings',
        'ansek_settings_page_callback'
    );
}

function ansek_settings_init() {

    $ansek_membership = new Lesm_Membership();
    $option_name = $ansek_membership->repayment_option_name();
    register_setting('ansek_settings_group', $option_name);
    
    // Add settings section
    add_settings_section(
        'ansek_main_section',
        'Main Settings',
        'ansek_section_callback',
        'ansek-settings'
    );
    
    add_settings_field(
        $option_name,
        'Membership Repayment Form',
        'ansek_membership_repayment_form_callback',
        'ansek-settings',
        'ansek_main_section'
    );
}

function ansek_section_callback() {
    echo '<p>Configure your settings below:</p>';
}

function ansek_membership_repayment_form_callback() {
    $ansek_membership = new Lesm_Membership();
    $option_name = $ansek_membership->repayment_option_name();
    $all_forminator_form = Forminator_API::get_forms();
    $value = get_option($option_name);

    if ($all_forminator_form) {
        echo '<select name="ansek_membership_repayment_forminator_form" style="width: 400px;">';
        echo '<option value="">Select Membership Repayment Form</option>';
        foreach ($all_forminator_form as $form) {
            echo '<option value="' . esc_attr($form->id) . '" ' . 
                selected($value, $form->id, false) . 
                '>' . esc_html( ucfirst( str_replace('-', ' ', $form->name) ) ) . '</option>';
        }
        echo '</select>';
    } else {
        echo 'Please install Forminator plugin for this feature to work.';
    }
}


function ansek_settings_page_callback() {
    ?>
    <div class="wrap">
        <h1>ansek Settings</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields('ansek_settings_group');
            do_settings_sections('ansek-settings');
            submit_button();
            ?>
        </form>
    </div>
    <?php
}