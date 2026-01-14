/**
 * Quiz Timer System
 * Features:
 * - Countdown timer with minutes:seconds format
 * - Visual warning when time is running low
 * - Auto-submit when time expires
 * - Save remaining time if page is refreshed
 * - Progress bar visualization
 */

class QuizTimer {
    constructor(options = {}) {
        // Default options
        this.options = {
            totalTime: 600, // 10 minutes in seconds
            warningThreshold: 120, // 2 minutes
            dangerThreshold: 30, // 30 seconds
            updateInterval: 1000, // Update every second
            autoSubmit: true,
            localStorageKey: 'quiz_timer',
            ...options
        };
        
        // State
        this.timeRemaining = this.options.totalTime;
        this.isRunning = false;
        this.timerInterval = null;
        this.startTime = null;
        
        // DOM Elements
        this.timerElement = null;
        this.progressElement = null;
        this.warningElement = null;
        this.formElement = null;
        
        // Callbacks
        this.onTimeUpdate = null;
        this.onTimeWarning = null;
        this.onTimeDanger = null;
        this.onTimeExpired = null;
        
        // Initialize
        this.init();
    }
    
    init() {
        // Find DOM elements
        this.timerElement = document.getElementById('timer');
        this.progressElement = document.getElementById('progressFill');
        this.warningElement = document.getElementById('timeWarning');
        this.formElement = document.querySelector('form[data-timer-enabled]');
        
        // Try to restore from localStorage
        this.restoreFromStorage();
        
        // Set up auto-save on page unload
        window.addEventListener('beforeunload', () => this.saveToStorage());
        
        // Start timer if not already running
        if (!this.isRunning && this.timeRemaining > 0) {
            this.start();
        }
    }
    
    start() {
        if (this.isRunning || this.timeRemaining <= 0) {
            return;
        }
        
        this.isRunning = true;
        this.startTime = Date.now() - ((this.options.totalTime - this.timeRemaining) * 1000);
        
        // Clear any existing interval
        if (this.timerInterval) {
            clearInterval(this.timerInterval);
        }
        
        // Start new interval
        this.timerInterval = setInterval(() => {
            this.update();
        }, this.options.updateInterval);
        
        this.updateDisplay();
    }
    
    pause() {
        this.isRunning = false;
        if (this.timerInterval) {
            clearInterval(this.timerInterval);
            this.timerInterval = null;
        }
        this.saveToStorage();
    }
    
    resume() {
        if (!this.isRunning && this.timeRemaining > 0) {
            this.start();
        }
    }
    
    reset() {
        this.pause();
        this.timeRemaining = this.options.totalTime;
        this.startTime = Date.now();
        this.clearStorage();
        this.updateDisplay();
    }
    
    update() {
        const elapsed = Math.floor((Date.now() - this.startTime) / 1000);
        this.timeRemaining = Math.max(0, this.options.totalTime - elapsed);
        
        // Update display
        this.updateDisplay();
        
        // Check for warnings
        this.checkWarnings();
        
        // Check if time expired
        if (this.timeRemaining <= 0) {
            this.timeExpired();
        }
        
        // Save to storage periodically
        if (this.timeRemaining % 10 === 0) { // Save every 10 seconds
            this.saveToStorage();
        }
        
        // Call onTimeUpdate callback
        if (typeof this.onTimeUpdate === 'function') {
            this.onTimeUpdate(this.timeRemaining);
        }
    }
    
    updateDisplay() {
        // Update timer display
        if (this.timerElement) {
            const minutes = Math.floor(this.timeRemaining / 60);
            const seconds = this.timeRemaining % 60;
            this.timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
            
            // Add warning/danger classes
            this.timerElement.classList.remove('timer-warning', 'timer-danger');
            if (this.timeRemaining <= this.options.dangerThreshold) {
                this.timerElement.classList.add('timer-danger');
            } else if (this.timeRemaining <= this.options.warningThreshold) {
                this.timerElement.classList.add('timer-warning');
            }
        }
        
        // Update progress bar
        if (this.progressElement) {
            const progress = ((this.options.totalTime - this.timeRemaining) / this.options.totalTime) * 100;
            this.progressElement.style.width = `${progress}%`;
            
            // Update progress bar color
            this.progressElement.classList.remove('bg-warning', 'bg-danger');
            if (this.timeRemaining <= this.options.dangerThreshold) {
                this.progressElement.classList.add('bg-danger');
            } else if (this.timeRemaining <= this.options.warningThreshold) {
                this.progressElement.classList.add('bg-warning');
            }
        }
        
        // Update time remaining text if element exists
        const timeRemainingElement = document.getElementById('timeRemaining');
        if (timeRemainingElement) {
            const minutes = Math.floor(this.timeRemaining / 60);
            const seconds = this.timeRemaining % 60;
            timeRemainingElement.textContent = `Waktu: ${minutes}:${seconds.toString().padStart(2, '0')}`;
        }
        
        // Update hidden input for form submission
        const timeTakenInput = document.getElementById('timeTaken');
        if (timeTakenInput) {
            timeTakenInput.value = this.options.totalTime - this.timeRemaining;
        }
    }
    
    checkWarnings() {
        // Show warning at 2 minutes
        if (this.timeRemaining === this.options.warningThreshold) {
            this.showWarning('Waktu tersisa 2 menit!');
            
            if (typeof this.onTimeWarning === 'function') {
                this.onTimeWarning();
            }
        }
        
        // Show danger at 30 seconds
        if (this.timeRemaining === this.options.dangerThreshold) {
            this.showWarning('Waktu tersisa 30 detik!', 'danger');
            
            // Start pulsing animation
            if (this.timerElement) {
                this.timerElement.classList.add('timer-pulse');
            }
            
            if (typeof this.onTimeDanger === 'function') {
                this.onTimeDanger();
            }
        }
    }
    
    showWarning(message, type = 'warning') {
        // Create or update warning element
        if (!this.warningElement) {
            this.warningElement = document.createElement('div');
            this.warningElement.id = 'timeWarning';
            this.warningElement.className = `alert alert-${type} alert-dismissible fade show`;
            this.warningElement.style.position = 'fixed';
            this.warningElement.style.top = '20px';
            this.warningElement.style.right = '20px';
            this.warningElement.style.zIndex = '9999';
            this.warningElement.style.maxWidth = '300px';
            
            document.body.appendChild(this.warningElement);
        }
        
        this.warningElement.className = `alert alert-${type} alert-dismissible fade show`;
        this.warningElement.innerHTML = `
            <i class="fas fa-${type === 'warning' ? 'exclamation-triangle' : 'exclamation-circle'}"></i>
            <strong>${message}</strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (this.warningElement) {
                const bsAlert = new bootstrap.Alert(this.warningElement);
                bsAlert.close();
            }
        }, 5000);
    }
    
    timeExpired() {
        this.pause();
        
        // Remove pulsing animation
        if (this.timerElement) {
            this.timerElement.classList.remove('timer-pulse');
        }
        
        // Show expired message
        this.showWarning('Waktu habis! Quiz akan dikumpulkan otomatis.', 'danger');
        
        // Call onTimeExpired callback
        if (typeof this.onTimeExpired === 'function') {
            this.onTimeExpired();
        }
        
        // Auto-submit if enabled
        if (this.options.autoSubmit && this.formElement) {
            setTimeout(() => {
                if (this.formElement) {
                    // Add time taken to form
                    const timeTakenInput = document.createElement('input');
                    timeTakenInput.type = 'hidden';
                    timeTakenInput.name = 'time_taken';
                    timeTakenInput.value = this.options.totalTime;
                    this.formElement.appendChild(timeTakenInput);
                    
                    // Submit form
                    this.formElement.submit();
                }
            }, 3000); // Wait 3 seconds before auto-submitting
        }
    }
    
    saveToStorage() {
        if (typeof Storage !== 'undefined') {
            const timerData = {
                timeRemaining: this.timeRemaining,
                startTime: this.startTime,
                isRunning: this.isRunning,
                totalTime: this.options.totalTime,
                quizId: window.location.pathname // Use pathname as quiz identifier
            };
            
            localStorage.setItem(this.options.localStorageKey, JSON.stringify(timerData));
        }
    }
    
    restoreFromStorage() {
        if (typeof Storage !== 'undefined') {
            const savedData = localStorage.getItem(this.options.localStorageKey);
            
            if (savedData) {
                try {
                    const timerData = JSON.parse(savedData);
                    
                    // Check if this is the same quiz
                    if (timerData.quizId === window.location.pathname) {
                        this.timeRemaining = timerData.timeRemaining;
                        this.startTime = timerData.startTime;
                        this.isRunning = timerData.isRunning;
                        
                        // Adjust time if timer was running
                        if (this.isRunning && this.startTime) {
                            const elapsed = Math.floor((Date.now() - this.startTime) / 1000);
                            this.timeRemaining = Math.max(0, timerData.totalTime - elapsed);
                            
                            // If time has expired since last save
                            if (this.timeRemaining <= 0) {
                                this.timeRemaining = 0;
                                this.isRunning = false;
                            }
                        }
                    }
                } catch (e) {
                    console.error('Error restoring timer from storage:', e);
                    this.clearStorage();
                }
            }
        }
    }
    
    clearStorage() {
        if (typeof Storage !== 'undefined') {
            localStorage.removeItem(this.options.localStorageKey);
        }
    }
    
    getFormattedTime() {
        const minutes = Math.floor(this.timeRemaining / 60);
        const seconds = this.timeRemaining % 60;
        return {
            minutes,
            seconds,
            totalSeconds: this.timeRemaining,
            formatted: `${minutes}:${seconds.toString().padStart(2, '0')}`,
            percentage: (this.timeRemaining / this.options.totalTime) * 100
        };
    }
    
    destroy() {
        this.pause();
        window.removeEventListener('beforeunload', () => this.saveToStorage());
        
        // Remove warning element
        if (this.warningElement && this.warningElement.parentNode) {
            this.warningElement.parentNode.removeChild(this.warningElement);
        }
    }
}

// Auto-initialize timer if timer element exists
document.addEventListener('DOMContentLoaded', function() {
    const timerElement = document.getElementById('timer');
    
    if (timerElement) {
        // Initialize quiz timer
        window.quizTimer = new QuizTimer({
            onTimeUpdate: function(timeRemaining) {
                // Optional: Add additional update logic here
                console.log('Time remaining:', timeRemaining);
            },
            onTimeWarning: function() {
                // Play warning sound
                playSound('warning');
            },
            onTimeDanger: function() {
                // Play danger sound
                playSound('danger');
            },
            onTimeExpired: function() {
                // Show final warning
                alert('Waktu telah habis! Jawaban Anda akan dikumpulkan otomatis.');
            }
        });
        
        // Add pause/resume functionality on visibility change
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                window.quizTimer.pause();
            } else {
                window.quizTimer.resume();
            }
        });
        
        // Add keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Alt+P to pause/resume
            if (e.altKey && e.key === 'p') {
                e.preventDefault();
                if (window.quizTimer.isRunning) {
                    window.quizTimer.pause();
                } else {
                    window.quizTimer.resume();
                }
            }
            
            // Alt+R to reset (debugging only)
            if (e.altKey && e.key === 'r' && window.location.hostname === 'localhost') {
                e.preventDefault();
                if (confirm('Reset timer to 10 minutes?')) {
                    window.quizTimer.reset();
                }
            }
        });
        
        // Add timer controls if debug mode
        if (window.location.hostname === 'localhost') {
            addTimerControls();
        }
    }
});

// Helper function to play sounds
function playSound(type) {
    if (typeof Audio !== 'undefined') {
        try {
            const sound = new Audio();
            
            if (type === 'warning') {
                // Simple beep sound for warning
                sound.src = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAZGF0YQQAAAAAAA==';
            } else if (type === 'danger') {
                // More urgent sound for danger
                sound.src = 'data:audio/wav;base64,UklGRigAAABXQVZFZm10IBIAAAABAAEARKwAAIhYAQACABAAZGF0YQQAAAAAAA==';
            }
            
            sound.volume = 0.3;
            sound.play().catch(e => console.log('Sound play failed:', e));
        } catch (e) {
            console.log('Sound not supported');
        }
    }
}

// Add debug controls for development
function addTimerControls() {
    const controls = document.createElement('div');
    controls.className = 'timer-controls';
    controls.style.position = 'fixed';
    controls.style.bottom = '10px';
    controls.style.right = '10px';
    controls.style.zIndex = '9999';
    controls.style.background = 'rgba(0,0,0,0.7)';
    controls.style.color = 'white';
    controls.style.padding = '10px';
    controls.style.borderRadius = '5px';
    controls.style.fontSize = '12px';
    
    controls.innerHTML = `
        <div style="margin-bottom: 5px;"><strong>Timer Controls (Dev)</strong></div>
        <button onclick="window.quizTimer.pause()" style="margin-right: 5px;">Pause</button>
        <button onclick="window.quizTimer.resume()" style="margin-right: 5px;">Resume</button>
        <button onclick="window.quizTimer.reset()">Reset</button>
        <div style="margin-top: 5px;">
            <input type="number" id="addTime" placeholder="Add seconds" style="width: 60px; margin-right: 5px;">
            <button onclick="addTime()">Add</button>
        </div>
    `;
    
    document.body.appendChild(controls);
    
    window.addTime = function() {
        const input = document.getElementById('addTime');
        const seconds = parseInt(input.value) || 0;
        if (seconds > 0) {
            window.quizTimer.timeRemaining += seconds;
            window.quizTimer.updateDisplay();
            input.value = '';
        }
    };
}

// Export for module usage
if (typeof module !== 'undefined' && module.exports) {
    module.exports = QuizTimer;
}