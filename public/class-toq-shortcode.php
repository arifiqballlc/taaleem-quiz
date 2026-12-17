<?php
/**
 * Public quiz shortcode functionality.
 *
 * @package Taaleem_Online_Quiz
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Validate stored quiz questions before rendering.
 *
 * @param mixed $questions Stored quiz questions.
 * @return bool Whether the question data is valid.
 */
function toq_validate_public_questions( $questions ) {

    if (
        ! is_array( $questions ) ||
        empty( $questions ) ||
        ! array_is_list( $questions )
    ) {
        return false;
    }

    foreach ( $questions as $question ) {

        if (
            ! is_array( $question ) ||
            ! isset( $question['question'] ) ||
            ! is_string( $question['question'] ) ||
            '' === trim( $question['question'] )
        ) {
            return false;
        }

        // Validate the four answer options.
        if (
            ! isset( $question['answers'] ) ||
            ! is_array( $question['answers'] ) ||
            ! array_is_list( $question['answers'] ) ||
            4 !== count( $question['answers'] )
        ) {
            return false;
        }

        foreach ( $question['answers'] as $answer ) {

            if (
                ! is_string( $answer ) ||
                '' === trim( $answer )
            ) {
                return false;
            }
        }

        // Validate the correct answer index.
        if (
            ! isset( $question['correct'] ) ||
            ! in_array(
                $question['correct'],
                array( 0, 1, 2, 3, '0', '1', '2', '3' ),
                true
            )
        ) {
            return false;
        }

        // Validate optional question fields.
        foreach ( array( 'hint', 'explanation' ) as $field ) {

            if (
                array_key_exists( $field, $question ) &&
                ! is_string( $question[ $field ] )
            ) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Render an educational quiz using its shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string Rendered quiz HTML.
 */
function toq_render_quiz_shortcode( $atts ) {

    $atts = shortcode_atts(
        array(
            'id' => 0,
        ),
        $atts,
        'taaleem_quiz'
    );

    // Validate the shortcode ID.
    $quiz_id = filter_var(
        $atts['id'],
        FILTER_VALIDATE_INT,
        array(
            'options' => array(
                'min_range' => 1,
            ),
        )
    );

    if ( false === $quiz_id ) {
        return '<p>' . esc_html__(
            'Invalid quiz ID.',
            'taaleem-online-quiz'
        ) . '</p>';
    }

    $quiz = get_post( $quiz_id );

    // Allow only published and unprotected quiz posts.
    if (
        ! $quiz ||
        'toq_quiz' !== $quiz->post_type ||
        'publish' !== $quiz->post_status ||
        ! empty( $quiz->post_password )
    ) {
        return '<p>' . esc_html__(
            'Quiz not available.',
            'taaleem-online-quiz'
        ) . '</p>';
    }

    // Retrieve saved quiz questions.
    $questions = get_post_meta(
        $quiz_id,
        '_toq_questions',
        true
    );

    if ( empty( $questions ) ) {
        return '<p>' . esc_html__(
            'No questions available.',
            'taaleem-online-quiz'
        ) . '</p>';
    }

    // Prevent malformed question data from being rendered.
    if ( ! toq_validate_public_questions( $questions ) ) {
        return '<p>' . esc_html__(
            'This quiz is temporarily unavailable.',
            'taaleem-online-quiz'
        ) . '</p>';
    }

    // Ensure public assets are registered.
    if (
        ! wp_style_is( 'toq-public-style', 'registered' ) ||
        ! wp_script_is( 'toq-public-script', 'registered' )
    ) {
        toq_register_public_assets();
    }

    // Load assets when the shortcode is rendered.
    wp_enqueue_style( 'toq-public-style' );
    wp_enqueue_script( 'toq-public-script' );

    // Generate a unique identifier for each quiz instance.
    $instance_id     = wp_unique_id( 'toq-quiz-' );
    $title_id        = $instance_id . '-title';
    $total_questions = count( $questions );

    ob_start();

    ?>

    <div
        class="toq-quiz-container"
        id="<?php echo esc_attr( $instance_id ); ?>"
        role="region"
        aria-labelledby="<?php echo esc_attr( $title_id ); ?>"
        data-quiz-id="<?php echo esc_attr( $quiz_id ); ?>"
        data-total="<?php echo esc_attr( $total_questions ); ?>"
    >

        <h2
            class="toq-quiz-title"
            id="<?php echo esc_attr( $title_id ); ?>"
        >
            <?php echo esc_html( $quiz->post_title ); ?>
        </h2>

        <p class="toq-quiz-description">
            <?php
            esc_html_e(
                'Test your knowledge by answering the following questions. Select one correct answer for each question.',
                'taaleem-online-quiz'
            );
            ?>
        </p>

        <p class="toq-question-count">
            <?php
            printf(
                /* translators: %d: Total number of quiz questions. */
                esc_html__(
                    'Total Questions: %d',
                    'taaleem-online-quiz'
                ),
                absint( $total_questions )
            );
            ?>
        </p>

        <!-- Quiz progress -->

        <div class="toq-progress-wrapper">

            <p
                class="toq-progress-text"
                aria-live="polite"
                aria-atomic="true"
            >
                <?php
                printf(
                    esc_html(
                        /* translators: %d: Total number of quiz questions. */
                        _n(
                            '0 of %d question answered',
                            '0 of %d questions answered',
                            $total_questions,
                            'taaleem-online-quiz'
                        )
                    ),
                    absint( $total_questions )
                );
                ?>
            </p>

            <div
                class="toq-progress-track"
                role="progressbar"
                aria-label="<?php esc_attr_e(
                    'Quiz progress',
                    'taaleem-online-quiz'
                ); ?>"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="0"
            >

                <div class="toq-progress-fill"></div>

            </div>

        </div>

        <!-- Quiz questions -->

        <div class="toq-quiz-questions">

            <?php foreach ( $questions as $index => $question ) : ?>

                <fieldset
                    class="toq-public-question"
                    data-correct="<?php echo esc_attr(
                        $question['correct']
                    ); ?>"
                >

                    <legend>
                        <?php
                        echo esc_html(
                            ( $index + 1 ) . '. ' .
                            $question['question']
                        );
                        ?>
                    </legend>

                    <?php foreach ( $question['answers'] as $key => $answer ) : ?>

                        <label class="toq-public-answer">

                            <input
                                type="radio"
                                name="<?php echo esc_attr(
                                    $instance_id . '-question-' . $index
                                ); ?>"
                                value="<?php echo esc_attr( $key ); ?>"
                            >

                            <span>
                                <?php
                                echo esc_html(
                                    chr( 65 + (int) $key ) .
                                    '. ' . $answer
                                );
                                ?>
                            </span>

                        </label>

                    <?php endforeach; ?>

                    <?php if ( ! empty( $question['hint'] ) ) : ?>

                        <details class="toq-hint-box">

                            <summary>
                                <?php
                                esc_html_e(
                                    'Show Hint',
                                    'taaleem-online-quiz'
                                );
                                ?>
                            </summary>

                            <p>
                                <?php echo esc_html(
                                    $question['hint']
                                ); ?>
                            </p>

                        </details>

                    <?php endif; ?>

                    <div
                        class="toq-answer-feedback"
                        aria-live="polite"
                        hidden
                    ></div>

                    <?php if ( ! empty( $question['explanation'] ) ) : ?>

                        <div
                            class="toq-explanation-box"
                            hidden
                        >

                            <strong>
                                <?php
                                esc_html_e(
                                    'Explanation:',
                                    'taaleem-online-quiz'
                                );
                                ?>
                            </strong>

                            <p>
                                <?php echo esc_html(
                                    $question['explanation']
                                ); ?>
                            </p>

                        </div>

                    <?php endif; ?>

                </fieldset>

            <?php endforeach; ?>

        </div>

        <!-- Submit button -->

        <div class="toq-quiz-actions">

            <button
                type="button"
                class="toq-submit-quiz"
                disabled
            >
                <?php
                esc_html_e(
                    'Submit Quiz',
                    'taaleem-online-quiz'
                );
                ?>
            </button>

            <p class="toq-submit-message">
                <?php
                esc_html_e(
                    'Answer all questions to submit your quiz.',
                    'taaleem-online-quiz'
                );
                ?>
            </p>

        </div>

        <!-- Quiz results -->

        <div
            class="toq-quiz-results"
            tabindex="-1"
            aria-live="polite"
            hidden
        >

            <h3>
                <?php
                esc_html_e(
                    'Quiz Results',
                    'taaleem-online-quiz'
                );
                ?>
            </h3>

            <div class="toq-quiz-score">
                0%
            </div>

            <p class="toq-score-details"></p>

            <p class="toq-result-message"></p>

            <button
                type="button"
                class="toq-retake-quiz"
            >
                <?php
                esc_html_e(
                    'Retake Quiz',
                    'taaleem-online-quiz'
                );
                ?>
            </button>

        </div>

        <noscript>

            <p>
                <?php
                esc_html_e(
                    'Please enable JavaScript to submit this quiz and view your results.',
                    'taaleem-online-quiz'
                );
                ?>
            </p>

        </noscript>

    </div>

    <?php

    return ob_get_clean();
}

add_shortcode(
    'taaleem_quiz',
    'toq_render_quiz_shortcode'
);
