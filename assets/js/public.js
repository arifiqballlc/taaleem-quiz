/**
 * Taaleem Online Quiz - Public quiz engine.
 */

(function () {

    'use strict';

    /**
     * Initialize all quiz instances on the page.
     */
    function toqInitializeQuizzes() {

        const { __, _n, sprintf } = wp.i18n;

        const quizzes = document.querySelectorAll(
            '.toq-quiz-container'
        );

        quizzes.forEach(function (quiz) {

            // Prevent duplicate initialization.
            if (quiz.dataset.initialized === '1') {
                return;
            }

            const questions = quiz.querySelectorAll(
                '.toq-public-question'
            );

            const total = questions.length;

            const progressText = quiz.querySelector(
                '.toq-progress-text'
            );

            const progressTrack = quiz.querySelector(
                '.toq-progress-track'
            );

            const progressFill = quiz.querySelector(
                '.toq-progress-fill'
            );

            const submitButton = quiz.querySelector(
                '.toq-submit-quiz'
            );

            const submitMessage = quiz.querySelector(
                '.toq-submit-message'
            );

            const results = quiz.querySelector(
                '.toq-quiz-results'
            );

            const scoreDisplay = quiz.querySelector(
                '.toq-quiz-score'
            );

            const scoreDetails = quiz.querySelector(
                '.toq-score-details'
            );

            const resultMessage = quiz.querySelector(
                '.toq-result-message'
            );

            const retakeButton = quiz.querySelector(
                '.toq-retake-quiz'
            );

            // Verify all required quiz elements.
            if (
                !total ||
                !progressText ||
                !progressTrack ||
                !progressFill ||
                !submitButton ||
                !submitMessage ||
                !results ||
                !scoreDisplay ||
                !scoreDetails ||
                !resultMessage ||
                !retakeButton
            ) {
                return;
            }

            // Verify the question markup.
            const validQuestions = Array.from(
                questions
            ).every(function (question) {

                const options = question.querySelectorAll(
                    '.toq-public-answer'
                );

                const correctAnswer = question.dataset.correct;

                if (
                    options.length !== 4 ||
                    !['0', '1', '2', '3'].includes(correctAnswer)
                ) {
                    return false;
                }

                const values = Array.from(options).map(
                    function (option) {

                        const input = option.querySelector(
                            'input[type="radio"]'
                        );

                        return input ? input.value : null;

                    }
                );

                return ['0', '1', '2', '3'].every(
                    function (value) {
                        return values.includes(value);
                    }
                );

            });

            if (!validQuestions) {
                return;
            }

            quiz.dataset.initialized = '1';

            let submitted = false;

            /**
             * Update quiz progress and submission status.
             *
             * @return {number} Number of answered questions.
             */
            function updateProgress() {

                let answered = 0;

                questions.forEach(function (question) {

                    if (question.querySelector(
                        'input[type="radio"]:checked'
                    )) {
                        answered++;
                    }

                });

                const percentage = Math.round(
                    (answered / total) * 100
                );

                const progressMessage = sprintf(
                    /* translators: 1: Answered questions, 2: Total questions, 3: Percentage. */
                    _n(
                        '%1$d of %2$d question answered (%3$d%%)',
                        '%1$d of %2$d questions answered (%3$d%%)',
                        total,
                        'taaleem-online-quiz'
                    ),
                    answered,
                    total,
                    percentage
                );

                progressText.textContent = progressMessage;

                progressFill.style.width =
                    percentage + '%';

                progressTrack.setAttribute(
                    'aria-valuenow',
                    String(percentage)
                );

                progressTrack.setAttribute(
                    'aria-valuetext',
                    progressMessage
                );

                submitButton.disabled =
                    answered !== total || submitted;

                if (answered === total) {

                    submitMessage.textContent = __(
                        'Your quiz is ready to submit.',
                        'taaleem-online-quiz'
                    );

                } else {

                    submitMessage.textContent = __(
                        'Answer all questions to submit your quiz.',
                        'taaleem-online-quiz'
                    );

                }

                return answered;
            }

            /**
             * Track answer selection.
             */
            quiz.addEventListener('change', function (event) {

                if (
                    event.target.matches(
                        'input[type="radio"]'
                    ) &&
                    !submitted
                ) {
                    updateProgress();
                }

            });

            /**
             * Submit the quiz and calculate results.
             */
            submitButton.addEventListener('click', function () {

                if (submitted || updateProgress() !== total) {
                    return;
                }

                submitted = true;
                submitButton.disabled = true;

                let score = 0;

                questions.forEach(function (question) {

                    const correctAnswer =
                        question.dataset.correct;

                    const selectedAnswer =
                        question.querySelector(
                            'input[type="radio"]:checked'
                        );

                    const feedback = question.querySelector(
                        '.toq-answer-feedback'
                    );

                    const explanation = question.querySelector(
                        '.toq-explanation-box'
                    );

                    const options = question.querySelectorAll(
                        '.toq-public-answer'
                    );

                    const isCorrect =
                        selectedAnswer &&
                        selectedAnswer.value === correctAnswer;

                    if (isCorrect) {
                        score++;
                    }

                    // Highlight correct and incorrect answers.
                    options.forEach(function (option) {

                        const input = option.querySelector(
                            'input[type="radio"]'
                        );

                        if (!input) {
                            return;
                        }

                        option.classList.remove(
                            'toq-correct',
                            'toq-incorrect'
                        );

                        if (input.value === correctAnswer) {

                            option.classList.add(
                                'toq-correct'
                            );

                        } else if (input.checked) {

                            option.classList.add(
                                'toq-incorrect'
                            );

                        }

                        input.disabled = true;

                    });

                    // Display answer feedback.
                    if (feedback) {

                        feedback.classList.remove(
                            'toq-feedback-correct',
                            'toq-feedback-incorrect'
                        );

                        if (isCorrect) {

                            feedback.textContent = __(
                                'Correct!',
                                'taaleem-online-quiz'
                            );

                            feedback.classList.add(
                                'toq-feedback-correct'
                            );

                        } else {

                            const correctLetter =
                                String.fromCharCode(
                                    65 + Number(correctAnswer)
                                );

                            feedback.textContent = sprintf(
                                /* translators: %s: Correct answer option letter. */
                                __(
                                    'Incorrect. The correct answer is %s.',
                                    'taaleem-online-quiz'
                                ),
                                correctLetter
                            );

                            feedback.classList.add(
                                'toq-feedback-incorrect'
                            );

                        }

                        feedback.hidden = false;

                    }

                    // Reveal the answer explanation.
                    if (explanation) {
                        explanation.hidden = false;
                    }

                });

                // Calculate the final percentage.
                const percentage = Math.round(
                    (score / total) * 100
                );

                scoreDisplay.textContent =
                    percentage + '%';

                scoreDetails.textContent = sprintf(
                    /* translators: 1: Correct answers, 2: Total questions. */
                    _n(
                        'You answered %1$d out of %2$d question correctly.',
                        'You answered %1$d out of %2$d questions correctly.',
                        total,
                        'taaleem-online-quiz'
                    ),
                    score,
                    total
                );

                // Display a performance-based result message.
                if (score === total) {

                    resultMessage.textContent = __(
                        'Excellent! You got every question correct.',
                        'taaleem-online-quiz'
                    );

                } else if (percentage >= 80) {

                    resultMessage.textContent = __(
                        'Great job! Keep up the good work.',
                        'taaleem-online-quiz'
                    );

                } else if (percentage >= 60) {

                    resultMessage.textContent = __(
                        'Good effort! Keep practicing.',
                        'taaleem-online-quiz'
                    );

                } else {

                    resultMessage.textContent = __(
                        'Keep learning and try again.',
                        'taaleem-online-quiz'
                    );

                }

                // Hide submission controls.
                submitButton.hidden = true;
                submitButton.disabled = true;
                submitMessage.hidden = true;

                // Reveal results and move keyboard focus.
                results.hidden = false;
                results.focus();

            });

            /**
             * Reset the quiz for another attempt.
             */
            retakeButton.addEventListener('click', function () {

                submitted = false;

                questions.forEach(function (question) {

                    // Reset answer selections.
                    question.querySelectorAll(
                        'input[type="radio"]'
                    ).forEach(function (input) {

                        input.checked = false;
                        input.disabled = false;

                    });

                    // Remove answer highlighting.
                    question.querySelectorAll(
                        '.toq-public-answer'
                    ).forEach(function (option) {

                        option.classList.remove(
                            'toq-correct',
                            'toq-incorrect'
                        );

                    });

                    // Reset answer feedback.
                    const feedback = question.querySelector(
                        '.toq-answer-feedback'
                    );

                    if (feedback) {

                        feedback.hidden = true;
                        feedback.textContent = '';

                        feedback.classList.remove(
                            'toq-feedback-correct',
                            'toq-feedback-incorrect'
                        );

                    }

                    // Hide explanations.
                    const explanation = question.querySelector(
                        '.toq-explanation-box'
                    );

                    if (explanation) {
                        explanation.hidden = true;
                    }

                    // Close open hints.
                    const hint = question.querySelector(
                        '.toq-hint-box'
                    );

                    if (hint) {
                        hint.open = false;
                    }

                });

                // Reset the results section.
                results.hidden = true;

                scoreDisplay.textContent = '0%';
                scoreDetails.textContent = '';
                resultMessage.textContent = '';

                // Restore submission controls.
                submitButton.hidden = false;
                submitMessage.hidden = false;

                updateProgress();

                // Restore keyboard focus.
                const firstAnswer = quiz.querySelector(
                    'input[type="radio"]'
                );

                if (firstAnswer) {
                    firstAnswer.focus({
                        preventScroll: true
                    });
                }

                // Respect reduced-motion preferences.
                const reduceMotion = window.matchMedia(
                    '(prefers-reduced-motion: reduce)'
                ).matches;

                quiz.scrollIntoView({
                    behavior: reduceMotion ? 'auto' : 'smooth',
                    block: 'start'
                });

            });

            // Initialize quiz progress.
            updateProgress();

        });
    }

    /**
     * Initialize quizzes when the document is ready.
     */
    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            toqInitializeQuizzes
        );

    } else {

        toqInitializeQuizzes();

    }

})();
