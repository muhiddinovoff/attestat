// Easy Quizzy - Main JavaScript File

document.addEventListener('DOMContentLoaded', function() {
    // Initialize the application
    initApp();
});

function initApp() {
    // Initialize form handling
    initForms();
    
    // Initialize quiz functionality
    initQuiz();
    
    // Initialize navigation
    initNavigation();
}

// Form handling
function initForms() {
    // Handle join quiz form
    const joinForm = document.querySelector('.join-form');
    if (joinForm) {
        joinForm.addEventListener('submit', handleJoinQuiz);
    }
    
    // Handle quiz creation form
    const createQuizForm = document.querySelector('#createQuizForm');
    if (createQuizForm) {
        createQuizForm.addEventListener('submit', handleCreateQuiz);
    }
    
    // Handle question addition
    const addQuestionBtn = document.querySelector('#addQuestionBtn');
    if (addQuestionBtn) {
        addQuestionBtn.addEventListener('click', addQuestionField);
    }
}

// Handle join quiz form submission
function handleJoinQuiz(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const quizCode = formData.get('quiz_code').toUpperCase().trim();
    
    if (!quizCode) {
        showAlert('Please enter a quiz code', 'error');
        return;
    }
    
    // Redirect to join quiz page
    window.location.href = `join-quiz.php?code=${quizCode}`;
}

// Handle quiz creation form submission
function handleCreateQuiz(e) {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    const quizData = {
        title: formData.get('title'),
        description: formData.get('description'),
        duration: formData.get('duration'),
        questions: []
    };
    
    // Collect questions data
    const questionElements = document.querySelectorAll('.question-group');
    questionElements.forEach((questionEl, index) => {
        const questionText = questionEl.querySelector('.question-text').value;
        const questionType = questionEl.querySelector('.question-type').value;
        const options = [];
        
        if (questionType === 'multiple_choice') {
            const optionElements = questionEl.querySelectorAll('.option-input');
            optionElements.forEach((optionEl, optIndex) => {
                const optionText = optionEl.value;
                const isCorrect = questionEl.querySelector(`input[name="correct_${index}"]:checked`)?.value === optIndex.toString();
                
                if (optionText.trim()) {
                    options.push({
                        text: optionText,
                        isCorrect: isCorrect
                    });
                }
            });
        } else if (questionType === 'true_false') {
            const correctAnswer = questionEl.querySelector('input[name="correct_${index}"]:checked')?.value;
            options.push(
                { text: 'True', isCorrect: correctAnswer === 'true' },
                { text: 'False', isCorrect: correctAnswer === 'false' }
            );
        }
        
        if (questionText.trim() && options.length > 0) {
            quizData.questions.push({
                text: questionText,
                type: questionType,
                options: options
            });
        }
    });
    
    // Validate quiz data
    if (!quizData.title.trim()) {
        showAlert('Please enter a quiz title', 'error');
        return;
    }
    
    if (quizData.questions.length === 0) {
        showAlert('Please add at least one question', 'error');
        return;
    }
    
    // Submit quiz data
    submitQuiz(quizData);
}

// Submit quiz to server
async function submitQuiz(quizData) {
    try {
        const response = await fetch('php/create-quiz.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(quizData)
        });
        
        const result = await response.json();
        
        if (result.success) {
            showAlert('Quiz created successfully!', 'success');
            setTimeout(() => {
                window.location.href = 'dashboard.php';
            }, 2000);
        } else {
            showAlert(result.message || 'Failed to create quiz', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('An error occurred while creating the quiz', 'error');
    }
}

// Add question field to quiz creation form
function addQuestionField() {
    const questionsContainer = document.querySelector('#questionsContainer');
    const questionIndex = questionsContainer.children.length;
    
    const questionHTML = `
        <div class="question-group" data-question="${questionIndex}">
            <div class="form-group">
                <label>Question ${questionIndex + 1}</label>
                <textarea class="question-text" name="question_${questionIndex}" placeholder="Enter your question" required></textarea>
            </div>
            
            <div class="form-group">
                <label>Question Type</label>
                <select class="question-type" name="type_${questionIndex}" onchange="toggleQuestionOptions(${questionIndex})">
                    <option value="multiple_choice">Multiple Choice</option>
                    <option value="true_false">True/False</option>
                </select>
            </div>
            
            <div class="question-options" id="options_${questionIndex}">
                <div class="form-group">
                    <label>Options</label>
                    <div class="options-container">
                        <div class="option-row">
                            <input type="text" class="option-input" placeholder="Option 1" required>
                            <input type="radio" name="correct_${questionIndex}" value="0" required>
                            <label>Correct</label>
                        </div>
                        <div class="option-row">
                            <input type="text" class="option-input" placeholder="Option 2" required>
                            <input type="radio" name="correct_${questionIndex}" value="1">
                            <label>Correct</label>
                        </div>
                        <div class="option-row">
                            <input type="text" class="option-input" placeholder="Option 3">
                            <input type="radio" name="correct_${questionIndex}" value="2">
                            <label>Correct</label>
                        </div>
                        <div class="option-row">
                            <input type="text" class="option-input" placeholder="Option 4">
                            <input type="radio" name="correct_${questionIndex}" value="3">
                            <label>Correct</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <button type="button" class="btn btn-secondary" onclick="removeQuestion(${questionIndex})">Remove Question</button>
        </div>
    `;
    
    questionsContainer.insertAdjacentHTML('beforeend', questionHTML);
}

// Toggle question options based on type
function toggleQuestionOptions(questionIndex) {
    const questionEl = document.querySelector(`[data-question="${questionIndex}"]`);
    const questionType = questionEl.querySelector('.question-type').value;
    const optionsContainer = questionEl.querySelector('.question-options');
    
    if (questionType === 'true_false') {
        optionsContainer.innerHTML = `
            <div class="form-group">
                <label>Correct Answer</label>
                <div class="options-container">
                    <div class="option-row">
                        <input type="radio" name="correct_${questionIndex}" value="true" required>
                        <label>True</label>
                    </div>
                    <div class="option-row">
                        <input type="radio" name="correct_${questionIndex}" value="false">
                        <label>False</label>
                    </div>
                </div>
            </div>
        `;
    } else {
        optionsContainer.innerHTML = `
            <div class="form-group">
                <label>Options</label>
                <div class="options-container">
                    <div class="option-row">
                        <input type="text" class="option-input" placeholder="Option 1" required>
                        <input type="radio" name="correct_${questionIndex}" value="0" required>
                        <label>Correct</label>
                    </div>
                    <div class="option-row">
                        <input type="text" class="option-input" placeholder="Option 2" required>
                        <input type="radio" name="correct_${questionIndex}" value="1">
                        <label>Correct</label>
                    </div>
                    <div class="option-row">
                        <input type="text" class="option-input" placeholder="Option 3">
                        <input type="radio" name="correct_${questionIndex}" value="2">
                        <label>Correct</label>
                    </div>
                    <div class="option-row">
                        <input type="text" class="option-input" placeholder="Option 4">
                        <input type="radio" name="correct_${questionIndex}" value="3">
                        <label>Correct</label>
                    </div>
                </div>
            </div>
        `;
    }
}

// Remove question from form
function removeQuestion(questionIndex) {
    const questionEl = document.querySelector(`[data-question="${questionIndex}"]`);
    if (questionEl) {
        questionEl.remove();
    }
}

// Quiz functionality
function initQuiz() {
    // Initialize quiz timer if present
    const quizTimer = document.querySelector('.quiz-timer');
    if (quizTimer) {
        initQuizTimer(quizTimer);
    }
    
    // Initialize quiz navigation
    initQuizNavigation();
    
    // Initialize option selection
    initOptionSelection();
}

// Initialize quiz timer
function initQuizTimer(timerElement) {
    const timeLimit = parseInt(timerElement.dataset.timeLimit) || 30;
    let timeLeft = timeLimit * 60; // Convert to seconds
    
    function updateTimer() {
        const minutes = Math.floor(timeLeft / 60);
        const seconds = timeLeft % 60;
        
        timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        if (timeLeft <= 0) {
            // Time's up - auto-submit quiz
            submitQuizAnswers();
            return;
        }
        
        timeLeft--;
        setTimeout(updateTimer, 1000);
    }
    
    updateTimer();
}

// Initialize quiz navigation
function initQuizNavigation() {
    const prevBtn = document.querySelector('.quiz-nav-prev');
    const nextBtn = document.querySelector('.quiz-nav-next');
    const submitBtn = document.querySelector('.quiz-submit');
    
    if (prevBtn) {
        prevBtn.addEventListener('click', () => navigateQuestion('prev'));
    }
    
    if (nextBtn) {
        nextBtn.addEventListener('click', () => navigateQuestion('next'));
    }
    
    if (submitBtn) {
        submitBtn.addEventListener('click', submitQuizAnswers);
    }
}

// Navigate between questions
function navigateQuestion(direction) {
    const currentQuestion = parseInt(document.querySelector('.question.active').dataset.question);
    const totalQuestions = document.querySelectorAll('.question').length;
    
    let nextQuestion;
    if (direction === 'prev') {
        nextQuestion = currentQuestion > 0 ? currentQuestion - 1 : totalQuestions - 1;
    } else {
        nextQuestion = currentQuestion < totalQuestions - 1 ? currentQuestion + 1 : 0;
    }
    
    showQuestion(nextQuestion);
}

// Show specific question
function showQuestion(questionIndex) {
    // Hide all questions
    document.querySelectorAll('.question').forEach(q => q.classList.remove('active'));
    
    // Show selected question
    const questionEl = document.querySelector(`[data-question="${questionIndex}"]`);
    if (questionEl) {
        questionEl.classList.add('active');
    }
    
    // Update navigation buttons
    updateQuizNavigation(questionIndex);
}

// Update quiz navigation buttons
function updateQuizNavigation(currentQuestion) {
    const totalQuestions = document.querySelectorAll('.question').length;
    const prevBtn = document.querySelector('.quiz-nav-prev');
    const nextBtn = document.querySelector('.quiz-nav-next');
    const submitBtn = document.querySelector('.quiz-submit');
    
    if (prevBtn) prevBtn.style.display = currentQuestion === 0 ? 'none' : 'inline-block';
    if (nextBtn) nextBtn.style.display = currentQuestion === totalQuestions - 1 ? 'none' : 'inline-block';
    if (submitBtn) submitBtn.style.display = currentQuestion === totalQuestions - 1 ? 'inline-block' : 'none';
}

// Initialize option selection
function initOptionSelection() {
    document.querySelectorAll('.option').forEach(option => {
        option.addEventListener('click', function() {
            const questionEl = this.closest('.question');
            const radioInput = this.querySelector('input[type="radio"]');
            
            // Remove selection from other options in this question
            questionEl.querySelectorAll('.option').forEach(opt => opt.classList.remove('selected'));
            
            // Select this option
            this.classList.add('selected');
            if (radioInput) {
                radioInput.checked = true;
            }
        });
    });
}

// Submit quiz answers
async function submitQuizAnswers() {
    if (!confirm('Are you sure you want to submit your answers? You cannot change them after submission.')) {
        return;
    }
    
    const answers = [];
    document.querySelectorAll('.question').forEach(question => {
        const questionId = question.dataset.questionId;
        const selectedOption = question.querySelector('input[type="radio"]:checked');
        
        if (selectedOption) {
            answers.push({
                question_id: questionId,
                option_id: selectedOption.value
            });
        }
    });
    
    try {
        const response = await fetch('php/submit-quiz.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ answers: answers })
        });
        
        const result = await response.json();
        
        if (result.success) {
            window.location.href = `quiz-results.php?attempt=${result.attempt_id}`;
        } else {
            showAlert(result.message || 'Failed to submit quiz', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showAlert('An error occurred while submitting the quiz', 'error');
    }
}

// Navigation functionality
function initNavigation() {
    // Mobile menu toggle
    const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
    const navMenu = document.querySelector('.nav-menu');
    
    if (mobileMenuBtn && navMenu) {
        mobileMenuBtn.addEventListener('click', function() {
            navMenu.classList.toggle('active');
        });
    }
    
    // Close mobile menu when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.nav') && navMenu && navMenu.classList.contains('active')) {
            navMenu.classList.remove('active');
        }
    });
}

// Utility functions
function showAlert(message, type = 'info') {
    // Remove existing alerts
    const existingAlerts = document.querySelectorAll('.alert');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create new alert
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    // Insert alert at the top of the container
    const container = document.querySelector('.container') || document.body;
    container.insertBefore(alertDiv, container.firstChild);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}

// Copy to clipboard functionality
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(() => {
            showAlert('Copied to clipboard!', 'success');
        }).catch(() => {
            fallbackCopyToClipboard(text);
        });
    } else {
        fallbackCopyToClipboard(text);
    }
}

function fallbackCopyToClipboard(text) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    document.body.appendChild(textArea);
    textArea.focus();
    textArea.select();
    
    try {
        document.execCommand('copy');
        showAlert('Copied to clipboard!', 'success');
    } catch (err) {
        showAlert('Failed to copy to clipboard', 'error');
    }
    
    document.body.removeChild(textArea);
}

// Debounce function for search inputs
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Search functionality
function initSearch() {
    const searchInput = document.querySelector('.search-input');
    if (searchInput) {
        const debouncedSearch = debounce(performSearch, 300);
        searchInput.addEventListener('input', debouncedSearch);
    }
}

async function performSearch(query) {
    if (query.length < 2) return;
    
    try {
        const response = await fetch(`php/search.php?q=${encodeURIComponent(query)}`);
        const results = await response.json();
        displaySearchResults(results);
    } catch (error) {
        console.error('Search error:', error);
    }
}

function displaySearchResults(results) {
    const resultsContainer = document.querySelector('.search-results');
    if (!resultsContainer) return;
    
    if (results.length === 0) {
        resultsContainer.innerHTML = '<p>No results found</p>';
        return;
    }
    
    const resultsHTML = results.map(result => `
        <div class="search-result">
            <h4>${result.title}</h4>
            <p>${result.description}</p>
            <a href="quiz.php?id=${result.id}" class="btn btn-primary">Take Quiz</a>
        </div>
    `).join('');
    
    resultsContainer.innerHTML = resultsHTML;
}
