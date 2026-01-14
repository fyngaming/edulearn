// Dashboard specific JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Chart initialization
    if (typeof Chart !== 'undefined') {
        initializeCharts();
    }
    
    // Notification bell
    const notificationBell = document.querySelector('.notification-bell');
    if (notificationBell) {
        notificationBell.addEventListener('click', function() {
            showNotifications();
        });
    }
    
    // Quick stats update
    updateQuickStats();
    
    // Sidebar toggle for mobile
    const sidebarToggle = document.querySelector('.sidebar-toggle');
    const dashboardSidebar = document.querySelector('.dashboard-sidebar');
    
    if (sidebarToggle && dashboardSidebar) {
        sidebarToggle.addEventListener('click', function() {
            dashboardSidebar.classList.toggle('collapsed');
            document.querySelector('.dashboard-main').classList.toggle('expanded');
        });
    }
});

function initializeCharts() {
    // Performance chart
    const performanceCtx = document.getElementById('performanceChart');
    if (performanceCtx) {
        new Chart(performanceCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Benar', 'Salah'],
                datasets: [{
                    data: [70, 30],
                    backgroundColor: ['#10b981', '#ef4444'],
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    // Progress chart
    const progressCtx = document.getElementById('progressChart');
    if (progressCtx) {
        new Chart(progressCtx.getContext('2d'), {
            type: 'line',
            data: {
                labels: ['Minggu 1', 'Minggu 2', 'Minggu 3', 'Minggu 4'],
                datasets: [{
                    label: 'Nilai Rata-rata',
                    data: [65, 72, 78, 85],
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: false,
                        min: 50,
                        max: 100
                    }
                }
            }
        });
    }
}

function showNotifications() {
    // Create notifications modal
    const modal = document.createElement('div');
    modal.className = 'notifications-modal';
    modal.innerHTML = `
        <div class="modal-content">
            <div class="modal-header">
                <h3>Notifikasi</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="notification-item">
                    <i class="fas fa-check-circle text-success"></i>
                    <div>
                        <p>Quiz Matematika berhasil dikerjakan</p>
                        <small>5 menit yang lalu</small>
                    </div>
                </div>
                <div class="notification-item">
                    <i class="fas fa-exclamation-triangle text-warning"></i>
                    <div>
                        <p>Ada quiz baru untuk pelajaran IPA</p>
                        <small>2 jam yang lalu</small>
                    </div>
                </div>
                <div class="notification-item">
                    <i class="fas fa-trophy text-primary"></i>
                    <div>
                        <p>Selamat! Anda mendapatkan badge "Rajin Belajar"</p>
                        <small>1 hari yang lalu</small>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary btn-sm">Tandai Semua Sudah Dibaca</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    
    // Add styles
    const style = document.createElement('style');
    style.textContent = `
        .notifications-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        .notifications-modal .modal-content {
            background: white;
            border-radius: 10px;
            width: 90%;
            max-width: 400px;
            max-height: 80vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .notifications-modal .modal-header {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .notifications-modal .modal-body {
            padding: 1rem;
            overflow-y: auto;
            flex: 1;
        }
        .notifications-modal .modal-footer {
            padding: 1rem;
            border-top: 1px solid #e5e7eb;
        }
        .notification-item {
            display: flex;
            gap: 1rem;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            background: #f8f9fa;
        }
        .notification-item:hover {
            background: #e9ecef;
        }
        .notification-item i {
            font-size: 1.2rem;
            margin-top: 0.2rem;
        }
        .notification-item div {
            flex: 1;
        }
        .notification-item p {
            margin: 0 0 0.25rem 0;
            font-size: 0.9rem;
        }
        .notification-item small {
            color: #6c757d;
            font-size: 0.8rem;
        }
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #6c757d;
        }
    `;
    document.head.appendChild(style);
    
    // Close modal functionality
    const closeBtn = modal.querySelector('.close-modal');
    closeBtn.addEventListener('click', () => modal.remove());
    
    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.remove();
        }
    });
    
    // Mark all as read
    const markAsReadBtn = modal.querySelector('.modal-footer button');
    markAsReadBtn.addEventListener('click', () => {
        // Update notification badge
        const badge = document.querySelector('.notification-badge');
        if (badge) {
            badge.style.display = 'none';
        }
        modal.remove();
    });
}

function updateQuickStats() {
    // This function would typically fetch data from an API
    // For now, we'll just update with sample data
    setTimeout(() => {
        const stats = {
            todayQuizzes: 3,
            avgScore: 78,
            studyTime: 45,
            streak: 5
        };
        
        // Update DOM elements if they exist
        Object.keys(stats).forEach(key => {
            const element = document.getElementById(key);
            if (element) {
                element.textContent = stats[key];
            }
        });
    }, 1000);
}

// Real-time updates (simulated)
function simulateRealTimeUpdates() {
    setInterval(() => {
        // Update study time every minute
        const studyTimeElement = document.getElementById('studyTime');
        if (studyTimeElement) {
            const currentTime = parseInt(studyTimeElement.textContent);
            studyTimeElement.textContent = currentTime + 1;
        }
        
        // Randomly update other stats
        if (Math.random() > 0.8) {
            const avgScoreElement = document.getElementById('avgScore');
            if (avgScoreElement) {
                const currentScore = parseInt(avgScoreElement.textContent);
                const newScore = Math.min(100, currentScore + Math.floor(Math.random() * 3));
                avgScoreElement.textContent = newScore;
            }
        }
    }, 60000); // Update every minute
}

// Start real-time updates when page loads
if (document.querySelector('.dashboard-container')) {
    simulateRealTimeUpdates();
}