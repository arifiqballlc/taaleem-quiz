
<?php
/**
 * Plugin Name: Taaleem Online Quiz
 * Description: Create interactive educational quizzes with automatic scoring, progress tracking, answer explanations, hints, and shortcodes.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: Taaleem Online
 * Author URI: https://taaleemonline.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: taaleem-online-quiz
 * Domain Path: /languages
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin constants.
 */
define( 'TOQ_VERSION', '1.0.0' );
define( 'TOQ_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'TOQ_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load plugin components.
 */
require_once TOQ_PLUGIN_PATH . 'includes/class-toq-post-type.php';
require_once TOQ_PLUGIN_PATH . 'admin/class-toq-question-builder.php';
require_once TOQ_PLUGIN_PATH . 'public/class-toq-shortcode.php';

/**
 * Load admin assets on quiz editing screens.
 *
 * @param string $hook Current admin page hook.
 */
function toq_enqueue_admin_assets( $hook ) {

    if ( ! in_array(
        $hook,
        array( 'post.php', 'post-new.php' ),
        true
    ) ) {
        return;
    }

    $screen = get_current_screen();

    if ( ! $screen || 'toq_quiz' !== $screen->post_type ) {
        return;
    }

    wp_enqueue_style(
        'toq-admin-style',
        TOQ_PLUGIN_URL . 'assets/css/admin.css',
        array(),
        TOQ_VERSION
    );

    wp_enqueue_script(
        'toq-admin-script',
        TOQ_PLUGIN_URL . 'assets/js/admin.js',
        array( 'wp-i18n' ),
        TOQ_VERSION,
        true
    );

    wp_set_script_translations(
        'toq-admin-script',
        'taaleem-online-quiz',
        TOQ_PLUGIN_PATH . 'languages'
    );
}

add_action(
    'admin_enqueue_scripts',
    'toq_enqueue_admin_assets'
);

/**
 * Register public quiz assets.
 */
function toq_register_public_assets() {

    wp_register_style(
        'toq-public-style',
        TOQ_PLUGIN_URL . 'assets/css/public.css',
        array(),
        TOQ_VERSION
    );

    wp_register_script(
        'toq-public-script',
        TOQ_PLUGIN_URL . 'assets/js/public.js',
        array( 'wp-i18n' ),
        TOQ_VERSION,
        true
    );

    wp_set_script_translations(
        'toq-public-script',
        'taaleem-online-quiz',
        TOQ_PLUGIN_PATH . 'languages'
    );
}

add_action(
    'wp_enqueue_scripts',
    'toq_register_public_assets'
);

/**
 * Load public assets when a quiz shortcode
 * is detected in singular page content.
 */
function toq_maybe_enqueue_public_assets() {

    if ( ! is_singular() ) {
        return;
    }

    $post = get_queried_object();

    if (
        $post instanceof WP_Post &&
        has_shortcode(
            $post->post_content,
            'taaleem_quiz'
        )
    ) {
        wp_enqueue_style( 'toq-public-style' );
        wp_enqueue_script( 'toq-public-script' );
    }
}

add_action(
    'wp_enqueue_scripts',
    'toq_maybe_enqueue_public_assets',
    20
);

/**
 * Register the plugin administration menu.
 */
function toq_register_admin_menu() {

    add_menu_page(
        __( 'Taaleem Online Quiz', 'taaleem-online-quiz' ),
        __( 'Taaleem Quiz', 'taaleem-online-quiz' ),
        'manage_options',
        'taaleem-online-quiz',
        'toq_admin_dashboard',
        'dashicons-clipboard',
        25
    );
}

add_action(
    'admin_menu',
    'toq_register_admin_menu'
);

/**
 * Display the plugin administration dashboard.
 */
function toq_admin_dashboard() {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    ?>
    <div class="wrap">

        <h1>
            <?php
            esc_html_e(
                'Taaleem Online Quiz',
                'taaleem-online-quiz'
            );
            ?>
        </h1>

        <p>
            <?php
            esc_html_e(
                'Welcome to Taaleem Online Quiz.',
                'taaleem-online-quiz'
            );
            ?>
        </p>

        <p>
            <?php
            esc_html_e(
                'Create and manage interactive educational quizzes for your website.',
                'taaleem-online-quiz'
            );
            ?>
        </p>

        <p>
            <a href="<?php echo esc_url(
                admin_url( 'post-new.php?post_type=toq_quiz' )
            ); ?>" class="button button-primary">

                <?php
                esc_html_e(
                    '+ Create New Quiz',
                    'taaleem-online-quiz'
                );
                ?>

            </a>

            <a href="<?php echo esc_url(
                admin_url( 'edit.php?post_type=toq_quiz' )
            ); ?>" class="button">

                <?php
                esc_html_e(
                    'View All Quizzes',
                    'taaleem-online-quiz'
                );
                ?>

            </a>
        </p>

    </div>
    <?php
}
