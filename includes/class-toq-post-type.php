<?php
/**
 * Register and manage the Quiz custom post type.
 *
 * @package Taaleem_Online_Quiz
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the Quiz custom post type.
 */
function toq_register_quiz_post_type() {

    $labels = array(
        'name'               => __( 'Quizzes', 'taaleem-online-quiz' ),
        'singular_name'      => __( 'Quiz', 'taaleem-online-quiz' ),
        'menu_name'          => __( 'All Quizzes', 'taaleem-online-quiz' ),
        'add_new'            => __( 'Add New Quiz', 'taaleem-online-quiz' ),
        'add_new_item'       => __( 'Add New Quiz', 'taaleem-online-quiz' ),
        'edit_item'          => __( 'Edit Quiz', 'taaleem-online-quiz' ),
        'new_item'           => __( 'New Quiz', 'taaleem-online-quiz' ),
        'view_item'          => __( 'View Quiz', 'taaleem-online-quiz' ),
        'search_items'       => __( 'Search Quizzes', 'taaleem-online-quiz' ),
        'not_found'          => __( 'No quizzes found', 'taaleem-online-quiz' ),
        'not_found_in_trash' => __( 'No quizzes found in Trash', 'taaleem-online-quiz' ),
        'all_items'          => __( 'All Quizzes', 'taaleem-online-quiz' ),
    );

    $args = array(
        'labels'              => $labels,
        'public'              => false,
        'publicly_queryable'  => false,
        'exclude_from_search' => true,
        'show_ui'             => true,
        'show_in_menu'        => 'taaleem-online-quiz',
        'show_in_nav_menus'   => false,
        'show_in_admin_bar'   => false,
        'supports'           => array( 'title' ),

        'capability_type'    => 'post',
        'map_meta_cap'       => false,

        'capabilities'       => array(
            'edit_post'              => 'manage_options',
            'read_post'              => 'manage_options',
            'delete_post'            => 'manage_options',
            'edit_posts'             => 'manage_options',
            'edit_others_posts'      => 'manage_options',
            'publish_posts'          => 'manage_options',
            'read_private_posts'     => 'manage_options',
            'delete_posts'           => 'manage_options',
            'delete_private_posts'   => 'manage_options',
            'delete_published_posts' => 'manage_options',
            'delete_others_posts'    => 'manage_options',
            'edit_private_posts'     => 'manage_options',
            'edit_published_posts'   => 'manage_options',
            'create_posts'           => 'manage_options',
        ),

        'has_archive'        => false,
        'rewrite'            => false,
        'query_var'          => false,
        'show_in_rest'       => false,
    );

    register_post_type( 'toq_quiz', $args );
}

add_action(
    'init',
    'toq_register_quiz_post_type'
);

/**
 * Add a shortcode column to the quiz list.
 *
 * @param array $columns Existing list columns.
 * @return array Updated list columns.
 */
function toq_add_shortcode_column( $columns ) {

    $columns['toq_shortcode'] = __(
        'Shortcode',
        'taaleem-online-quiz'
    );

    return $columns;
}

add_filter(
    'manage_toq_quiz_posts_columns',
    'toq_add_shortcode_column'
);

/**
 * Display the shortcode for each quiz.
 *
 * @param string $column  Current column name.
 * @param int    $post_id Quiz post ID.
 */
function toq_display_shortcode_column( $column, $post_id ) {

    if ( 'toq_shortcode' !== $column ) {
        return;
    }

    $shortcode = sprintf(
        '[taaleem_quiz id="%d"]',
        absint( $post_id )
    );

    ?>
    <input
        type="text"
        readonly
        aria-label="<?php esc_attr_e(
            'Quiz shortcode',
            'taaleem-online-quiz'
        ); ?>"
        class="widefat"
        value="<?php echo esc_attr( $shortcode ); ?>"
    >
    <?php
}

add_action(
    'manage_toq_quiz_posts_custom_column',
    'toq_display_shortcode_column',
    10,
    2
);
