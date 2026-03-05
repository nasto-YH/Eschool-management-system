/**
 * Example usage of get_today_classes.php API
 * This file demonstrates how to integrate the API into a teacher dashboard
 */

// Function to fetch today's classes
async function getTodayClasses() {
    try {
        const response = await fetch('/teacher/api/get_today_classes.php', {
            method: 'GET',
            credentials: 'include'
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        return data;
    } catch (error) {
        console.error('Error fetching today\'s classes:', error);
        throw error;
    }
}

// Function to display today's schedule
function displayTodaySchedule(classes, summary) {
    const container = document.getElementById('today-schedule-container');
    
    if (!container) {
        console.error('Container element not found');
        return;
    }
    
    // Create summary section
    const summaryHTML = `
        <div class="schedule-summary">
            <h3>Today's Schedule (${summary.date})</h3>
            <div class="summary-stats">
                <div class="stat-item">
                    <span class="stat-number">${summary.total_classes}</span>
                    <span class="stat-label">Classes</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">${summary.total_students}</span>
                    <span class="stat-label">Students</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">${summary.unique_subjects}</span>
                    <span class="stat-label">Subjects</span>
                </div>
            </div>
        </div>
    `;
    
    // Create classes list
    let classesHTML = '';
    if (classes.length === 0) {
        classesHTML = `
            <div class="no-classes">
                <i class="fas fa-calendar-times"></i>
                <h4>No Classes Today</h4>
                <p>You have no classes scheduled for today.</p>
            </div>
        `;
    } else {
        classesHTML = `
            <div class="classes-list">
                ${classes.map((cls, index) => `
                    <div class="class-card" data-class-id="${cls.class_id}" data-schedule-id="${cls.schedule_id}">
                        <div class="class-time">
                            <span class="time">${formatTime(cls.start_time)} - ${formatTime(cls.end_time)}</span>
                        </div>
                        <div class="class-details">
                            <h4 class="subject-name">${cls.subject_name}</h4>
                            <p class="class-name">${cls.class_name}</p>
                            <p class="room-name"><i class="fas fa-map-marker-alt"></i> ${cls.salle_name}</p>
                            <p class="student-count"><i class="fas fa-users"></i> ${cls.student_count} students</p>
                        </div>
                        <div class="class-actions">
                            <button class="btn btn-primary btn-sm" onclick="viewClassDetails(${cls.class_id})">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <button class="btn btn-success btn-sm" onclick="takeAttendance(${cls.schedule_id})">
                                <i class="fas fa-clipboard-check"></i> Attendance
                            </button>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;
    }
    
    container.innerHTML = summaryHTML + classesHTML;
}

// Function to format time (convert 24-hour to 12-hour format)
function formatTime(timeString) {
    const [hours, minutes] = timeString.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour % 12 || 12;
    return `${displayHour}:${minutes} ${ampm}`;
}

// Function to handle class details view
function viewClassDetails(classId) {
    // Navigate to class details page or open modal
    window.location.href = `/teacher/class_details.php?class_id=${classId}`;
}

// Function to handle attendance taking
function takeAttendance(scheduleId) {
    // Navigate to attendance page
    window.location.href = `/teacher/attendance.php?schedule_id=${scheduleId}`;
}

// Function to refresh today's schedule
async function refreshTodaySchedule() {
    try {
        const data = await getTodayClasses();
        
        if (data.success) {
            displayTodaySchedule(data.data.classes, data.data.summary);
            
            // Update notification badge if there are classes
            const badge = document.getElementById('schedule-badge');
            if (badge) {
                badge.textContent = data.count;
                badge.style.display = data.count > 0 ? 'block' : 'none';
            }
        } else {
            console.error('Failed to get today\'s classes:', data.message);
            showError('Failed to load today\'s schedule');
        }
    } catch (error) {
        console.error('Error refreshing schedule:', error);
        showError('Error loading schedule');
    }
}

// Function to show error message
function showError(message) {
    const container = document.getElementById('today-schedule-container');
    if (container) {
        container.innerHTML = `
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i>
                <p>${message}</p>
                <button class="btn btn-primary" onclick="refreshTodaySchedule()">
                    <i class="fas fa-refresh"></i> Retry
                </button>
            </div>
        `;
    }
}

// Function to check if teacher has classes today
async function checkTodayClasses() {
    try {
        const data = await getTodayClasses();
        
        if (data.success) {
            if (data.count > 0) {
                // Show notification or update UI
                showNotification(`You have ${data.count} class(es) today`);
                return true;
            } else {
                // Show free day message
                showNotification('No classes scheduled for today');
                return false;
            }
        }
    } catch (error) {
        console.error('Error checking today\'s classes:', error);
    }
    return false;
}

// Function to show notification
function showNotification(message) {
    // Create notification element
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.innerHTML = `
        <div class="notification-content">
            <span>${message}</span>
            <button onclick="this.parentElement.parentElement.remove()">×</button>
        </div>
    `;
    
    // Add to page
    document.body.appendChild(notification);
    
    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 5000);
}

// Initialize when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Load today's schedule on page load
    refreshTodaySchedule();
    
    // Set up auto-refresh every 5 minutes
    setInterval(refreshTodaySchedule, 5 * 60 * 1000);
    
    // Check for classes on page load
    checkTodayClasses();
});

// Export functions for use in other modules
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        getTodayClasses,
        displayTodaySchedule,
        formatTime,
        viewClassDetails,
        takeAttendance,
        refreshTodaySchedule,
        checkTodayClasses,
        showNotification
    };
} 