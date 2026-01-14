// Quiz Manager
class QuizManager {
    constructor() {
        this.currentQuestion = 1;
        this.totalQuestions = document.querySelectorAll('.question-container').length;
        this.answers = new Map();
        this.timeRemaining = 600; // 10 minutes in seconds
        this.timerInterval = null;
        this.questionsAnswered = new Set();
    }
    
    init() {
        this.setupEventListeners();
        this.updateProgress();
        this.startTimer();
    }
    
    setupEventListeners() {
        // Navigation buttons
        document.getElementById('prevBtn').addEventListener('click', () => this.prevQuestion());
        document.getElementById('nextBtn').addEventListener('click', () => this.nextQuestion());
        
        // Question indicators
        document.querySelectorAll('.indicator').forEach(indicator => {
            indicator.addEventListener('click', (e) => {
                const questionNum = parseInt(e.target.dataset.question);
                this.goToQuestion(questionNum);
            });
        });
        
        // Answer selection
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', (e) => {
                const questionId = e.target.name.match(/\[(\d+)\]/)[1];
                this.answers.set(parseInt(questionId), e.target.value);
                this.updateQuestionIndicator(parseInt(questionId));
                
                // Auto-advance to next question if enabled
                if (document.getElementById('autoAdvance')?.checked) {
                    setTimeout(() => this.nextQuestion(), 500);
                }
            });
        });
        
        // Form submission
        document.getElementById('quizForm').addEventListener('submit', (e) => {
            if (this.answers.size < this.totalQuestions) {
                e.preventDefault();
                const confirmSubmit = confirm(`Anda belum menjawab ${this.totalQuestions - this.answers.size} soal. Lanjutkan?`);
                if (confirmSubmit) {
                    // Update time taken before submit
                    document.getElementById('timeTaken').value = 600 - this.timeRemaining;
                    return true;
                }
            } else {
                document.getElementById('timeTaken').value = 600 - this.timeRemaining;
            }
        });
    }
    
    startTimer() {
        this.updateTimerDisplay();
        
        this.timerInterval = setInterval(() => {
            this.timeRemaining--;
            this.updateTimerDisplay();
            
            if (this.timeRemaining <= 0) {
                this.endQuiz();
            }
            
            // Warning at 2 minutes
            if (this.timeRemaining === 120) {
                this.showTimeWarning();
            }
            
            // Danger at 30 seconds
            if (this.timeRemaining === 30) {
                this.showTimeDanger();
            }
        }, 1000);
    }
    
    updateTimerDisplay() {
        const minutes = Math.floor(this.timeRemaining / 60);
        const seconds = this.timeRemaining % 60;
        const timerElement = document.getElementById('timer');
        
        timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
        
        // Update time remaining text
        const timeRemainingElement = document.getElementById('timeRemaining');
        if (timeRemainingElement) {
            timeRemainingElement.textContent = `Waktu: ${minutes}:${seconds.toString().padStart(2, '0')}`;
        }
        
        // Update progress bar based on time
        const timeProgress = ((600 - this.timeRemaining) / 600) * 100;
        const progressFill = document.getElementById('progressFill');
        if (progressFill) {
            progressFill.style.width = `${timeProgress}%`;
        }
    }
    
    showTimeWarning() {
        const timerElement = document.getElementById('timer');
        timerElement.classList.add('timer-warning');
        
        // Show notification
        this.showNotification('Waktu tersisa 2 menit!', 'warning');
    }
    
    showTimeDanger() {
        const timerElement = document.getElementById('timer');
        timerElement.classList.remove('timer-warning');
        timerElement.classList.add('timer-danger');
        
        // Show notification
        this.showNotification('Waktu tersisa 30 detik!', 'danger');
    }
    
    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'}"></i>
            <span>${message}</span>
        `;
        
        // Add to page
        document.body.appendChild(notification);
        
        // Remove after 3 seconds
        setTimeout(() => {
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }
    
    updateProgress() {
        const answeredQuestions = this.answers.size;
        const progress = (answeredQuestions / this.totalQuestions) * 100;
        
        const progressFill = document.getElementById('progressFill');
        if (progressFill) {
            progressFill.style.width = `${progress}%`;
        }
        
        document.getElementById('currentQuestion').textContent = this.currentQuestion;
    }
    
    goToQuestion(questionNum) {
        if (questionNum < 1 || questionNum > this.totalQuestions) return;
        
        // Hide current question
        document.querySelector('.question-container.active').classList.remove('active');
        document.querySelector(`.indicator.active`).classList.remove('active');
        
        // Show selected question
        document.querySelector(`.question-container[data-question="${questionNum}"]`).classList.add('active');
        document.querySelector(`.indicator[data-question="${questionNum}"]`).classList.add('active');
        
        this.currentQuestion = questionNum;
        
        // Update navigation buttons
        this.updateNavigationButtons();
    }
    
    nextQuestion() {
        if (this.currentQuestion < this.totalQuestions) {
            this.goToQuestion(this.currentQuestion + 1);
        }
    }
    
    prevQuestion() {
        if (this.currentQuestion > 1) {
            this.goToQuestion(this.currentQuestion - 1);
        }
    }
    
    updateNavigationButtons() {
        const prevBtn = document.getElementById('prevBtn');
        const nextBtn = document.getElementById('nextBtn');
        
        prevBtn.disabled = this.currentQuestion === 1;
        nextBtn.disabled = this.currentQuestion === this.totalQuestions;
    }
    
    updateQuestionIndicator(questionId) {
        // Find the question number for this question ID
        const questionElement = document.querySelector(`input[name="answers[${questionId}]"]`);
        if (questionElement) {
            const container = questionElement.closest('.question-container');
            if (container) {
                const questionNum = parseInt(container.dataset.question);
                const indicator = document.querySelector(`.indicator[data-question="${questionNum}"]`);
                if (indicator) {
                    indicator.classList.add('answered');
                }
            }
        }
        
        this.updateProgress();
    }
    
    endQuiz() {
        clearInterval(this.timerInterval);
        
        // Show time's up message
        this.showNotification('Waktu habis! Quiz akan dikumpulkan otomatis.', 'danger');
        
        // Auto-submit after 3 seconds
        setTimeout(() => {
            document.getElementById('timeTaken').value = 600;
            document.getElementById('quizForm').submit();
        }, 3000);
    }
    
    destroy() {
        if (this.timerInterval) {
            clearInterval(this.timerInterval);
        }
    }
}

// Initialize quiz when page loads
if (document.querySelector('.quiz-container')) {
    document.addEventListener('DOMContentLoaded', () => {
        window.quizManager = new QuizManager();
    });
    
    // Clean up on page unload
    window.addEventListener('beforeunload', () => {
        if (window.quizManager) {
            window.quizManager.destroy();
        }
    });
}