/**
 * Taaleem Online Quiz - Administration question builder.
 */

(function () {

    'use strict';

    function toqInitializeQuestionBuilder() {

        const container = document.getElementById(
            'toq-questions-container'
        );

        const addButton = document.getElementById(
            'toq-add-question'
        );

        const builderReady = document.getElementById(
            'toq-builder-ready'
        );

        const questionsJson = document.getElementById(
            'toq-questions-json'
        );

        if (
            !container ||
            !addButton ||
            !builderReady ||
            !questionsJson
        ) {
            return;
        }

        const quizForm = container.closest('form');

        if (!quizForm || container.dataset.initialized === '1') {
            return;
        }

        container.dataset.initialized = '1';

        const { __, sprintf } = wp.i18n;

        const domain = 'taaleem-online-quiz';

        let questionIndex = 0;
        let savedQuestions = [];

        builderReady.value = '0';
        questionsJson.value = '';

        /**
         * Validate previously saved question data.
         */
        function isValidQuestion(data) {

            return (
                data !== null &&
                typeof data === 'object' &&
                !Array.isArray(data) &&
                typeof data.question === 'string' &&
                data.question.trim() !== '' &&
                Array.isArray(data.answers) &&
                data.answers.length === 4 &&
                data.answers.every(function (answer) {
                    return (
                        typeof answer === 'string' &&
                        answer.trim() !== ''
                    );
                }) &&
                [0, 1, 2, 3, '0', '1', '2', '3'].includes(
                    data.correct
                ) &&
                (
                    data.explanation === undefined ||
                    typeof data.explanation === 'string'
                ) &&
                (
                    data.hint === undefined ||
                    typeof data.hint === 'string'
                )
            );
        }

        /**
         * Update visible question numbering.
         */
        function updateQuestionNumbers() {

            const questions = container.querySelectorAll(
                '.toq-question'
            );

            questions.forEach(function (question, index) {

                question.querySelector(
                    '.toq-question-number'
                ).textContent = sprintf(
                    /* translators: %d: Question number. */
                    __('Question %d', domain),
                    index + 1
                );

            });
        }

        /**
         * Create a new question card.
         */
        function addQuestion(
            data = {},
            updateNumbers = true,
            focusQuestion = false
        ) {

            const index = questionIndex++;

            const question = document.createElement('div');

            question.className = 'toq-question';

            // Use static markup and assign text safely.
            question.innerHTML = `
                <div class="toq-question-header">
                    <h3 class="toq-question-number"></h3>

                    <button type="button"
                        class="button toq-remove-question">
                    </button>
                </div>

                <p><strong class="toq-question-label"></strong></p>

                <textarea
                    name="toq_questions[${index}][question]"
                    rows="3"
                    class="widefat toq-question-text"
                    required
                ></textarea>

                <p><strong class="toq-answers-label"></strong></p>

                ${['A', 'B', 'C', 'D'].map(function (letter, i) {
                    return `
                        <div class="toq-answer-row">

                            <label>
                                <input type="radio"
                                    name="toq_questions[${index}][correct]"
                                    value="${i}"
                                    required>
                                ${letter}.
                            </label>

                            <input type="text"
                                name="toq_questions[${index}][answers][${i}]"
                                class="widefat toq-answer-input"
                                required>
                        </div>
                    `;
                }).join('')}

                <p><strong class="toq-explanation-label"></strong></p>

                <textarea
                    name="toq_questions[${index}][explanation]"
                    rows="3"
                    class="widefat toq-explanation"
                ></textarea>

                <p><strong class="toq-hint-label"></strong></p>

                <input type="text"
                    name="toq_questions[${index}][hint]"
                    class="widefat toq-hint">
            `;

            const questionField = question.querySelector(
                '.toq-question-text'
            );

            const explanationField = question.querySelector(
                '.toq-explanation'
            );

            const hintField = question.querySelector(
                '.toq-hint'
            );

            const removeButton = question.querySelector(
                '.toq-remove-question'
            );

            // Assign translated interface text.
            removeButton.textContent = __(
                'Remove Question',
                domain
            );

            question.querySelector(
                '.toq-question-label'
            ).textContent = __('Question', domain);

            question.querySelector(
                '.toq-answers-label'
            ).textContent = __('Answer Options', domain);

            question.querySelector(
                '.toq-explanation-label'
            ).textContent = __('Answer Explanation', domain);

            question.querySelector(
                '.toq-hint-label'
            ).textContent = __('Hint (Optional)', domain);

            // Set accessible labels and placeholders.
            questionField.setAttribute(
                'aria-label',
                __('Question', domain)
            );

            questionField.placeholder = __(
                'Enter your question',
                domain
            );

            explanationField.setAttribute(
                'aria-label',
                __('Answer explanation', domain)
            );

            explanationField.placeholder = __(
                'Explain the correct answer',
                domain
            );

            hintField.setAttribute(
                'aria-label',
                __('Hint', domain)
            );

            hintField.placeholder = __(
                'Enter an optional hint',
                domain
            );

            // Restore the saved question.
            questionField.value = data.question ?? '';

            // Restore answer options.
            question.querySelectorAll(
                '.toq-answer-input'
            ).forEach(function (input, i) {

                const letter = ['A', 'B', 'C', 'D'][i];

                input.value = data.answers?.[i] ?? '';

                input.placeholder = sprintf(
                    /* translators: %s: Answer option letter. */
                    __('Enter option %s', domain),
                    letter
                );

                input.setAttribute(
                    'aria-label',
                    sprintf(
                        /* translators: %s: Answer option letter. */
                        __('Option %s', domain),
                        letter
                    )
                );

            });

            // Restore the correct answer.
            question.querySelectorAll(
                'input[type="radio"]'
            ).forEach(function (radio, i) {

                const letter = ['A', 'B', 'C', 'D'][i];

                radio.checked =
                    String(data.correct) === radio.value;

                radio.setAttribute(
                    'aria-label',
                    sprintf(
                        /* translators: %s: Answer option letter. */
                        __('Option %s is correct', domain),
                        letter
                    )
                );

            });

            // Restore optional fields.
            explanationField.value = data.explanation ?? '';
            hintField.value = data.hint ?? '';

            // Remove a question safely.
            removeButton.addEventListener('click', function () {

                if (!window.confirm(
                    __('Remove this question?', domain)
                )) {
                    return;
                }

                const nextQuestion = question.nextElementSibling;
                const previousQuestion = question.previousElementSibling;

                question.remove();

                updateQuestionNumbers();

                const remainingQuestion =
                    nextQuestion || previousQuestion;

                if (remainingQuestion) {

                    const focusField = remainingQuestion.querySelector(
                        '.toq-question-text'
                    );

                    if (focusField) {
                        focusField.focus();
                    } else {
                        addButton.focus();
                    }

                } else {
                    addButton.focus();
                }

            });

            container.appendChild(question);

            if (updateNumbers) {
                updateQuestionNumbers();
            }

            if (focusQuestion) {
                questionField.focus();
            }
        }

        /**
         * Prevent editing when stored data cannot be loaded.
         */
        function preventUnsafeEditing() {

            builderReady.value = '0';
            questionsJson.value = '';

            container.textContent = __(
                'Unable to load saved questions. Reload this page before editing.',
                domain
            );

            container.setAttribute('role', 'alert');

            addButton.disabled = true;

            quizForm.addEventListener(
                'submit',
                function (event) {
                    event.preventDefault();
                }
            );
        }

        /**
         * Retrieve and validate saved questions.
         */
        try {

            savedQuestions = JSON.parse(
                container.dataset.questions
            );

            if (
                !Array.isArray(savedQuestions) ||
                !savedQuestions.every(isValidQuestion)
            ) {
                throw new Error('Invalid quiz data');
            }

        } catch (error) {

            preventUnsafeEditing();

            return;
        }

        // Restore all saved questions.
        savedQuestions.forEach(function (data) {

            addQuestion(data, false, false);

        });

        updateQuestionNumbers();

        // Add a new question and move keyboard focus.
        addButton.addEventListener('click', function () {

            addQuestion({}, true, true);

        });

        /**
         * Reset prepared data whenever questions change.
         */
        function resetSubmissionData() {

            builderReady.value = '0';
            questionsJson.value = '';
        }

        container.addEventListener(
            'input',
            resetSubmissionData
        );

        container.addEventListener(
            'change',
            resetSubmissionData
        );

        container.addEventListener(
            'click',
            function (event) {

                if (event.target.closest('.toq-remove-question')) {
                    resetSubmissionData();
                }

            }
        );

        addButton.addEventListener(
            'click',
            resetSubmissionData
        );

        /**
         * Validate and serialize all questions.
         */
        quizForm.addEventListener('submit', function (event) {

            resetSubmissionData();

            const questionCards = container.querySelectorAll(
                '.toq-question'
            );

            const quizQuestions = [];

            for (const card of questionCards) {

                const questionField = card.querySelector(
                    '.toq-question-text'
                );

                const questionText = questionField.value.trim();

                const answerFields = Array.from(
                    card.querySelectorAll('.toq-answer-input')
                );

                const answers = answerFields.map(function (input) {
                    return input.value.trim();
                });

                const correctAnswer = card.querySelector(
                    'input[type="radio"]:checked'
                );

                const explanation = card.querySelector(
                    '.toq-explanation'
                ).value.trim();

                const hint = card.querySelector(
                    '.toq-hint'
                ).value.trim();

                let invalidField = null;

                if (!questionText) {

                    invalidField = questionField;

                } else if (answers.length !== 4) {

                    invalidField = questionField;

                } else if (answers.some(function (answer) {
                    return !answer;
                })) {

                    invalidField = answerFields.find(
                        function (input) {
                            return !input.value.trim();
                        }
                    );

                } else if (
                    !correctAnswer ||
                    !['0', '1', '2', '3'].includes(
                        correctAnswer.value
                    )
                ) {

                    invalidField = card.querySelector(
                        'input[type="radio"]'
                    ) || questionField;

                }

                if (invalidField) {

                    event.preventDefault();

                    window.alert(
                        __(
                            'Please complete every question, all four answer options, and select the correct answer.',
                            domain
                        )
                    );

                    invalidField.focus();

                    return;
                }

                quizQuestions.push({
                    question: questionText,
                    answers: answers,
                    correct: correctAnswer.value,
                    explanation: explanation,
                    hint: hint
                });
            }

            // Confirm intentional removal of all saved questions.
            if (
                quizQuestions.length === 0 &&
                savedQuestions.length > 0
            ) {

                if (!window.confirm(
                    __(
                        'Delete all saved questions from this quiz?',
                        domain
                    )
                )) {

                    event.preventDefault();

                    addButton.focus();

                    return;
                }
            }

            // Serialize validated question data.
            try {

                questionsJson.value = JSON.stringify(
                    quizQuestions
                );

                builderReady.value = '1';

            } catch (error) {

                event.preventDefault();

                resetSubmissionData();

                window.alert(
                    __(
                        'Unable to prepare quiz questions for saving. Please try again.',
                        domain
                    )
                );
            }

        });

        /**
         * Exclude redundant fields without modifying controls.
         */
        quizForm.addEventListener('formdata', function (event) {

            container.querySelectorAll(
                'input, textarea, select'
            ).forEach(function (field) {

                if (field.name) {
                    event.formData.delete(field.name);
                }

            });

        });

    }

    /**
     * Initialize when the document is ready.
     */
    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            toqInitializeQuestionBuilder
        );

    } else {

        toqInitializeQuestionBuilder();

    }

})();
