<?php
/**
 * Quiz question builder and data management.
 *
 * @package Taaleem_Online_Quiz
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Register the question builder meta box.
 */
function toq_add_question_meta_box() {

    add_meta_box(
        'toq_question_builder',
        __( 'Quiz Question Builder', 'taaleem-online-quiz' ),
        'toq_render_question_builder',
        'toq_quiz',
        'normal',
        'high'
    );
}

add_action(
    'add_meta_boxes_toq_quiz',
    'toq_add_question_meta_box'
);

/**
 * Display the quiz question builder.
 *
 * @param WP_Post $post Current quiz post.
 */
function toq_render_question_builder( $post ) {

    $saved_questions = get_post_meta(
        $post->ID,
        '_toq_questions',
        true
    );

    // A new quiz does not have saved question metadata.
    if ( ! metadata_exists( 'post', $post->ID, '_toq_questions' ) ) {
        $saved_questions = array();
    }

    // Prevent accidental overwriting of invalid stored data.
    if (
        ! is_array( $saved_questions ) ||
        ! array_is_list( $saved_questions )
    ) {
        echo '<p class="notice notice-error">';
        esc_html_e(
            'The saved quiz data could not be loaded safely.',
            'taaleem-online-quiz'
        );
        echo '</p>';

        return;
    }

    $questions_json = wp_json_encode( $saved_questions );

    // Stop if the saved questions cannot be encoded.
    if ( false === $questions_json ) {
        echo '<p class="notice notice-error">';
        esc_html_e(
            'Unable to load the saved quiz questions.',
            'taaleem-online-quiz'
        );
        echo '</p>';

        return;
    }

    wp_nonce_field(
        'toq_save_questions',
        'toq_questions_nonce'
    );

    ?>

    <input
        type="hidden"
        name="toq_builder_ready"
        id="toq-builder-ready"
        value="0"
    >

    <input
        type="hidden"
        name="toq_questions_json"
        id="toq-questions-json"
        value=""
    >

    <div id="toq-question-builder">

        <p>
            <?php
            esc_html_e(
                'Add questions and answer options to your quiz.',
                'taaleem-online-quiz'
            );
            ?>
        </p>

        <div
            id="toq-questions-container"
            data-questions="<?php echo esc_attr( $questions_json ); ?>"
        ></div>

        <button
            type="button"
            id="toq-add-question"
            class="button button-primary"
        >
            <?php
            esc_html_e(
                '+ Add Question',
                'taaleem-online-quiz'
            );
            ?>
        </button>

    </div>

    <?php
}

/**
 * Schedule an error notice after saving a quiz.
 *
 * @param int $post_id Quiz post ID.
 */
function toq_set_question_save_error( $post_id ) {

    set_transient(
        'toq_save_error_' . get_current_user_id() . '_' . absint( $post_id ),
        1,
        5 * MINUTE_IN_SECONDS
    );
}

/**
 * Display a question saving error notice.
 */
function toq_display_question_save_error() {

    $screen = get_current_screen();

    if (
        ! $screen ||
        'toq_quiz' !== $screen->post_type ||
        'post' !== $screen->base ||
        ! current_user_can( 'manage_options' )
    ) {
        return;
    }

    global $post;

    if ( ! $post instanceof WP_Post ) {
        return;
    }

    $transient_key = 'toq_save_error_' .
        get_current_user_id() . '_' .
        absint( $post->ID );

    if ( ! get_transient( $transient_key ) ) {
        return;
    }

    delete_transient( $transient_key );

    ?>

    <div class="notice notice-error is-dismissible">
        <p>
            <?php
            esc_html_e(
                'Quiz question changes could not be saved. Previously saved questions have been preserved. Please review your questions and try again.',
                'taaleem-online-quiz'
            );
            ?>
        </p>
    </div>

    <?php
}

add_action(
    'admin_notices',
    'toq_display_question_save_error'
);

/**
 * Validate and save quiz questions.
 *
 * @param int $post_id Quiz post ID.
 */
function toq_save_quiz_questions( $post_id ) {

    // Prevent autosave and revision conflicts.
    if (
        ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ||
        wp_is_post_autosave( $post_id ) ||
        wp_is_post_revision( $post_id )
    ) {
        return;
    }

    // Verify the correct post type.
    if ( 'toq_quiz' !== get_post_type( $post_id ) ) {
        return;
    }

    // Verify user permissions.
    if (
        ! current_user_can( 'manage_options' ) ||
        ! current_user_can( 'edit_post', $post_id )
    ) {
        return;
    }

    // Verify the security nonce.
    if (
        ! isset( $_POST['toq_questions_nonce'] ) ||
        ! is_string( $_POST['toq_questions_nonce'] )
    ) {
        return;
    }

    if (
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash( $_POST['toq_questions_nonce'] )
            ),
            'toq_save_questions'
        )
    ) {
        return;
    }

    // Ensure the question builder loaded successfully.
    if (
        ! isset( $_POST['toq_builder_ready'] ) ||
        '1' !== $_POST['toq_builder_ready']
    ) {
        toq_set_question_save_error( $post_id );
        return;
    }

    // Verify that question data was submitted.
    if (
        ! isset( $_POST['toq_questions_json'] ) ||
        ! is_string( $_POST['toq_questions_json'] )
    ) {
        toq_set_question_save_error( $post_id );
        return;
    }

    // Decode the submitted JSON without altering its structure.
    // Raw JSON must be decoded before sanitizing individual fields.
    // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- All decoded fields are validated and sanitized before storage.
    $json = wp_unslash( $_POST['toq_questions_json'] );

    $raw_questions = json_decode( $json, true );

    // Reject invalid JSON or non-list question data.
    if (
        JSON_ERROR_NONE !== json_last_error() ||
        ! is_array( $raw_questions ) ||
        ! array_is_list( $raw_questions ) ||
        '[' !== substr( ltrim( $json ), 0, 1 )
    ) {
        toq_set_question_save_error( $post_id );
        return;
    }

    $questions = array();

    foreach ( $raw_questions as $item ) {

        // Validate the question structure.
        if (
            ! is_array( $item ) ||
            ! isset( $item['question'] ) ||
            ! is_string( $item['question'] )
        ) {
            toq_set_question_save_error( $post_id );
            return;
        }

        $question = sanitize_textarea_field(
            $item['question']
        );

        if ( '' === trim( $question ) ) {
            toq_set_question_save_error( $post_id );
            return;
        }

        // Validate all four answer options.
        if (
            ! isset( $item['answers'] ) ||
            ! is_array( $item['answers'] ) ||
            ! array_is_list( $item['answers'] ) ||
            4 !== count( $item['answers'] )
        ) {
            toq_set_question_save_error( $post_id );
            return;
        }

        $answers = array();

        foreach ( $item['answers'] as $raw_answer ) {

            if ( ! is_string( $raw_answer ) ) {
                toq_set_question_save_error( $post_id );
                return;
            }

            $answer = sanitize_text_field( $raw_answer );

            if ( '' === trim( $answer ) ) {
                toq_set_question_save_error( $post_id );
                return;
            }

            $answers[] = $answer;
        }

        // Validate the correct answer index.
        $correct = $item['correct'] ?? '';

        if (
            ! in_array(
                $correct,
                array( '0', '1', '2', '3' ),
                true
            )
        ) {
            toq_set_question_save_error( $post_id );
            return;
        }

        // Validate optional explanation and hint fields.
        $explanation = $item['explanation'] ?? '';
        $hint        = $item['hint'] ?? '';

        if (
            ! is_string( $explanation ) ||
            ! is_string( $hint )
        ) {
            toq_set_question_save_error( $post_id );
            return;
        }

        // Store only validated and sanitized fields.
        $questions[] = array(
            'question'    => $question,
            'answers'     => $answers,
            'correct'     => (int) $correct,
            'explanation' => sanitize_textarea_field( $explanation ),
            'hint'        => sanitize_text_field( $hint ),
        );
    }

    // Save only after every question passes validation.
    $updated = update_post_meta(
        $post_id,
        '_toq_questions',
        wp_slash( $questions )
    );

    // WordPress also returns false when data is unchanged.
    if (
        false === $updated &&
        get_post_meta( $post_id, '_toq_questions', true ) !== $questions
    ) {
        toq_set_question_save_error( $post_id );
        return;
    }

    // Clear any previous saving error.
    delete_transient(
        'toq_save_error_' .
        get_current_user_id() . '_' .
        absint( $post_id )
    );
}

add_action(
    'save_post_toq_quiz',
    'toq_save_quiz_questions'
);
