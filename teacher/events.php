<?php
session_start();
require_once '../config/database.php';

// Check if user is logged in and has teacher role
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getConnection();

// Get teacher info
$stmt = $conn->prepare('SELECT t.*, u.first_name, u.last_name, u.email FROM teachers t JOIN users u ON t.user_id = u.id WHERE t.user_id = ?');
$stmt->execute([$user_id]);
$teacher = $stmt->fetch(PDO::FETCH_ASSOC);

 // Get events with filters
 $selected_category = $_GET['category'] ?? '';
 
 // Get available event types
 $stmt = $conn->prepare('SELECT DISTINCT event_type FROM events WHERE event_type IS NOT NULL AND event_type != "" ORDER BY event_type');
 $stmt->execute();
 $event_types = $stmt->fetchAll(PDO::FETCH_COLUMN);
 
 // Build query with filters
 $where_conditions = ['1=1'];
 $params = [];
 
 if ($selected_category) {
     $where_conditions[] = 'event_type = ?';
     $params[] = $selected_category;
 }

$where_clause = implode(' AND ', $where_conditions);

// Get events
$stmt = $conn->prepare("
    SELECT e.*, 
           CASE 
               WHEN e.event_date < CURDATE() THEN 'past'
               WHEN e.event_date = CURDATE() THEN 'today'
               ELSE 'upcoming'
           END as event_status
    FROM events e 
    WHERE $where_clause
    ORDER BY e.event_date ASC, e.start_time ASC
");
$stmt->execute($params);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stmt = $conn->prepare('
    SELECT 
        COUNT(CASE WHEN event_date >= CURDATE() THEN 1 END) as upcoming_count,
        COUNT(CASE WHEN event_date < CURDATE() THEN 1 END) as past_count,
        COUNT(CASE WHEN event_date = CURDATE() THEN 1 END) as today_count
    FROM events
');
$stmt->execute();
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$page_title = 'School Events';
$active_page = 'events';

require_once 'includes/header.php';
?>

<div class="row mb-4">
            <div class="col-xl-4 col-md-6 col-6 mb-4">
                <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
                    <div class="stats-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-number"><?php echo $stats['upcoming_count']; ?></div>
                        <div class="stats-label">Upcoming Events</div>
                        <div class="stats-trend">
                            <i class="fas fa-arrow-up"></i>
                            <span>Planned</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6 col-6 mb-4">
                <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
                    <div class="stats-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-number"><?php echo $stats['today_count']; ?></div>
                        <div class="stats-label">Today's Events</div>
                        <div class="stats-trend">
                            <i class="fas fa-clock"></i>
                            <span>Happening now</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4 col-md-6 col-6 mb-4">
                <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
                    <div class="stats-icon">
                        <i class="fas fa-calendar-times"></i>
                    </div>
                    <div class="stats-content">
                        <div class="stats-number"><?php echo $stats['past_count']; ?></div>
                        <div class="stats-label">Past Events</div>
                        <div class="stats-trend">
                            <i class="fas fa-history"></i>
                            <span>Completed</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

<!-- Page Header -->
<div class="content-card mb-4">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-calendar-alt"></i>
                <h3>School Events</h3>
            </div>
                         
        </div>
    </div>
    
    <div class="card-body-modern">
        <!-- Statistics Cards -->
        

                 <!-- Filters -->
         <div class="row mb-4">
             <div class="col-lg-6 col-md-8 col-12">
                 <label for="categoryFilter" class="form-label"><strong>Filter by Event Type:</strong></label>
                 <select id="categoryFilter" class="form-select" onchange="applyFilters()">
                     <option value="">All Event Types</option>
                     <?php foreach ($event_types as $event_type): ?>
                         <option value="<?php echo htmlspecialchars($event_type); ?>" 
                                 <?php echo $event_type === $selected_category ? 'selected' : ''; ?>>
                             <?php echo ucfirst(htmlspecialchars($event_type)); ?>
                         </option>
                     <?php endforeach; ?>
                 </select>
             </div>
         </div>

        <!-- Events List -->
        <?php if (empty($events)): ?>
                         <div class="empty-state">
                 <i class="fas fa-calendar-times"></i>
                 <h4>No events found</h4>
                 <p>No events match your current filter. Try adjusting the event type.</p>
                 <p class="text-muted">Contact an administrator to add new events.</p>
             </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($events as $event): ?>
                    <div class="col-xl-6 col-lg-12 col-md-6 col-12 mb-4">
                        <div class="content-card event-card">
                            <div class="card-header-modern">
                                <div class="header-content">
                                    <div class="header-left">
                                        <i class="fas fa-calendar"></i>
                                        <h4 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h4>
                                    </div>
                                    <div class="header-right">
                                        <span class="badge bg-<?php 
                                            switch($event['event_status']) {
                                                case 'upcoming': echo 'info'; break;
                                                case 'today': echo 'success'; break;
                                                case 'past': echo 'secondary'; break;
                                                default: echo 'secondary';
                                            }
                                        ?>">
                                            <?php echo ucfirst($event['event_status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body-modern">
                                <div class="event-details">
                                    <div class="event-info">
                                        <div class="info-item">
                                            <i class="fas fa-calendar-day me-2"></i>
                                            <strong>Date:</strong> <?php echo date('l, F j, Y', strtotime($event['event_date'])); ?>
                                        </div>
                                        <div class="info-item">
                                            <i class="fas fa-clock me-2"></i>
                                            <strong>Time:</strong> 
                                            <?php 
                                            if ($event['start_time'] && $event['end_time']) {
                                                echo date('g:i A', strtotime($event['start_time'])) . ' - ' . date('g:i A', strtotime($event['end_time']));
                                            } elseif ($event['start_time']) {
                                                echo date('g:i A', strtotime($event['start_time'])) . ' onwards';
                                            } else {
                                                echo 'All day';
                                            }
                                            ?>
                                        </div>
                                        <?php if ($event['location']): ?>
                                        <div class="info-item">
                                            <i class="fas fa-map-marker-alt me-2"></i>
                                            <strong>Location:</strong> <?php echo htmlspecialchars($event['location']); ?>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($event['event_type']): ?>
                                         <div class="info-item">
                                             <i class="fas fa-tag me-2"></i>
                                             <strong>Event Type:</strong> 
                                             <span class="badge bg-primary"><?php echo ucfirst(htmlspecialchars($event['event_type'])); ?></span>
                                         </div>
                                         <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($event['description']): ?>
                                    <div class="event-description mt-3">
                                        <p class="text-muted"><?php echo nl2br(htmlspecialchars($event['description'])); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="event-actions mt-3">
                                        <?php if ($event['event_status'] === 'upcoming'): ?>
                                            <button class="btn btn-sm btn-outline-primary event-action-btn" onclick="setReminder(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>')">
                                                <i class="fas fa-bell me-1"></i><span class="action-text">Set Reminder</span>
                                            </button>
                                            <button class="btn btn-sm btn-outline-success event-action-btn" onclick="addToCalendar(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>', '<?php echo $event['event_date']; ?>', '<?php echo $event['start_time']; ?>', '<?php echo $event['end_time']; ?>', '<?php echo htmlspecialchars($event['location']); ?>')">
                                                <i class="fas fa-calendar-plus me-1"></i><span class="action-text">Add to Calendar</span>
                                            </button>
                                        <?php endif; ?>
                                        <button class="btn btn-sm btn-outline-info event-action-btn" onclick="shareEvent(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>')">
                                            <i class="fas fa-share me-1"></i><span class="action-text">Share</span>
                                        </button>
                                        <button class="btn btn-sm btn-outline-secondary event-action-btn" onclick="viewEventDetails(<?php echo $event['id']; ?>, '<?php echo htmlspecialchars($event['title']); ?>', '<?php echo htmlspecialchars($event['description']); ?>', '<?php echo $event['event_date']; ?>', '<?php echo $event['start_time']; ?>', '<?php echo $event['end_time']; ?>', '<?php echo htmlspecialchars($event['location']); ?>', '<?php echo htmlspecialchars($event['event_type']); ?>')">
                                            <i class="fas fa-eye me-1"></i><span class="action-text">Details</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

 <script>
 function applyFilters() {
     const category = document.getElementById('categoryFilter').value;
     
     let url = 'events.php?';
     if (category) url += 'category=' + encodeURIComponent(category);
     
     window.location.href = url;
 }
 
 function setReminder(eventId, eventTitle) {
     // Store reminder in localStorage
     const reminder = {
         id: eventId,
         title: eventTitle,
         timestamp: Date.now(),
         type: 'event_reminder'
     };
     
     let reminders = JSON.parse(localStorage.getItem('eventReminders') || '[]');
     reminders.push(reminder);
     localStorage.setItem('eventReminders', JSON.stringify(reminders));
     
     // Show success message
     Swal.fire({
         icon: 'success',
         title: 'Reminder Set!',
         text: `You'll be reminded about "${eventTitle}"`,
         timer: 2000,
         showConfirmButton: false
     });
 }
 
 function addToCalendar(eventId, title, date, startTime, endTime, location) {
     // Create calendar event data
     const eventData = {
         title: title,
         start: `${date}T${startTime || '00:00'}`,
         end: `${date}T${endTime || '23:59'}`,
         location: location || '',
         description: `Event: ${title}`
     };
     
     // Generate calendar file
     const calendarContent = generateCalendarFile(eventData);
     downloadCalendarFile(calendarContent, `${title.replace(/[^a-zA-Z0-9]/g, '_')}.ics`);
     
     Swal.fire({
         icon: 'success',
         title: 'Calendar Event Created!',
         text: 'The event has been added to your calendar file.',
         timer: 2000,
         showConfirmButton: false
     });
 }
 
 function generateCalendarFile(eventData) {
     const now = new Date();
     const eventStart = new Date(eventData.start);
     const eventEnd = new Date(eventData.end);
     
     return `BEGIN:VCALENDAR
VERSION:2.0
PRODID:-//School Events//EN
BEGIN:VEVENT
UID:${eventData.title.replace(/[^a-zA-Z0-9]/g, '')}${Date.now()}@school.com
DTSTAMP:${now.toISOString().replace(/[-:]/g, '').split('.')[0]}Z
DTSTART:${eventStart.toISOString().replace(/[-:]/g, '').split('.')[0]}Z
DTEND:${eventEnd.toISOString().replace(/[-:]/g, '').split('.')[0]}Z
SUMMARY:${eventData.title}
DESCRIPTION:${eventData.description}
LOCATION:${eventData.location}
END:VEVENT
END:VCALENDAR`;
 }
 
 function downloadCalendarFile(content, filename) {
     const blob = new Blob([content], { type: 'text/calendar' });
     const url = window.URL.createObjectURL(blob);
     const a = document.createElement('a');
     a.href = url;
     a.download = filename;
     document.body.appendChild(a);
     a.click();
     document.body.removeChild(a);
     window.URL.revokeObjectURL(url);
 }
 
 function shareEvent(eventId, eventTitle) {
     const shareData = {
         title: eventTitle,
         text: `Check out this school event: ${eventTitle}`,
         url: window.location.href
     };
     
     if (navigator.share) {
         navigator.share(shareData);
     } else {
         // Fallback: copy to clipboard
         const textToCopy = `${eventTitle}\n${window.location.href}`;
         navigator.clipboard.writeText(textToCopy).then(() => {
             Swal.fire({
                 icon: 'success',
                 title: 'Event Shared!',
                 text: 'Event details copied to clipboard.',
                 timer: 2000,
                 showConfirmButton: false
             });
         });
     }
 }
 
 function viewEventDetails(id, title, description, date, startTime, endTime, location, eventType) {
     const formattedDate = new Date(date).toLocaleDateString('en-US', {
         weekday: 'long',
         year: 'numeric',
         month: 'long',
         day: 'numeric'
     });
     
     const timeInfo = startTime && endTime 
         ? `${startTime} - ${endTime}`
         : startTime 
         ? `${startTime} onwards`
         : 'All day';
     
     Swal.fire({
         title: title,
         html: `
             <div class="text-start">
                 <p><strong>Date:</strong> ${formattedDate}</p>
                 <p><strong>Time:</strong> ${timeInfo}</p>
                 ${location ? `<p><strong>Location:</strong> ${location}</p>` : ''}
                 <p><strong>Type:</strong> ${eventType}</p>
                 ${description ? `<hr><p><strong>Description:</strong></p><p>${description}</p>` : ''}
             </div>
         `,
         icon: 'info',
         confirmButtonText: 'Close',
         width: '500px'
     });
 }
 
 // Check for reminders on page load
 document.addEventListener('DOMContentLoaded', function() {
     const reminders = JSON.parse(localStorage.getItem('eventReminders') || '[]');
     const now = Date.now();
     const oneDay = 24 * 60 * 60 * 1000; // 24 hours in milliseconds
     
     reminders.forEach((reminder, index) => {
         if (now - reminder.timestamp > oneDay) {
             // Remove old reminders
             reminders.splice(index, 1);
         }
     });
     
     localStorage.setItem('eventReminders', JSON.stringify(reminders));
 });
 </script>

<style>
/* Events Page Responsive Styles */

/* Event Card Styles */
.event-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}

.event-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

.event-title {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: #495057;
    line-height: 1.3;
}

/* Event Info Styles */
.event-info {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.info-item {
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
    font-size: 0.9rem;
    color: #495057;
}

.info-item i {
    color: #6c757d;
    margin-top: 0.1rem;
    flex-shrink: 0;
}

.info-item strong {
    color: #343a40;
    font-weight: 600;
}

/* Event Description */
.event-description {
    border-top: 1px solid #e9ecef;
    padding-top: 0.75rem;
}

.event-description p {
    margin: 0;
    font-size: 0.9rem;
    line-height: 1.5;
    color: #6c757d;
}

/* Event Actions */
.event-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    border-top: 1px solid #e9ecef;
    padding-top: 0.75rem;
}

.event-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    font-size: 0.8rem;
    font-weight: 500;
    border-radius: 6px;
    transition: all 0.2s ease;
    min-height: 36px;
}

.event-action-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

/* Action Text Responsive */
.action-text {
    display: inline;
}

/* Filter Section Styles */
.form-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 8px;
}

.form-select {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    padding: 10px 15px;
    font-size: 0.95rem;
    transition: all 0.3s ease;
}

.form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

/* Header Content Responsive */
.header-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 1rem;
}

@media (max-width: 767px) {
    .header-content {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .header-left {
        text-align: center;
    }
    
    .header-right {
        display: flex;
        justify-content: center;
    }
}

/* Stats Card Responsive */
.stats-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    height: 100%;
}

.stats-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .form-select {
        padding: 8px 12px;
        font-size: 0.9rem;
    }
    
    .event-action-btn {
        padding: 0.4rem 0.6rem;
        font-size: 0.75rem;
        min-height: 32px;
    }
    
    .event-title {
        font-size: 1rem;
    }
    
    .info-item {
        font-size: 0.85rem;
    }
    
    .event-description p {
        font-size: 0.85rem;
    }
    
    .stats-card {
        margin-bottom: 1rem;
    }
    
    .stats-content .stats-number {
        font-size: 1.5rem;
    }
    
    .stats-content .stats-label {
        font-size: 0.9rem;
    }
    
    .stats-content .stats-trend {
        font-size: 0.8rem;
    }
}

@media (max-width: 576px) {
    .form-select {
        padding: 6px 10px;
        font-size: 0.85rem;
    }
    
    .event-action-btn {
        padding: 0.3rem 0.5rem;
        font-size: 0.7rem;
        min-height: 28px;
    }
    
    .event-title {
        font-size: 0.95rem;
    }
    
    .info-item {
        font-size: 0.8rem;
    }
    
    .event-description p {
        font-size: 0.8rem;
    }
    
    .event-actions {
        flex-direction: column;
        gap: 0.4rem;
    }
    
    .event-action-btn {
        width: 100%;
        justify-content: center;
    }
    
    .action-text {
        display: none;
    }
    
    .stats-content .stats-number {
        font-size: 1.3rem;
    }
    
    .stats-content .stats-label {
        font-size: 0.8rem;
    }
    
    .stats-content .stats-trend {
        font-size: 0.75rem;
    }
}

/* Empty State Responsive */
.empty-state {
    text-align: center;
    padding: 2rem 1rem;
    color: #6c757d;
}

.empty-state i {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    color: #dee2e6;
}

.empty-state h4 {
    margin-bottom: 0.5rem;
    color: #495057;
}

.empty-state p {
    margin-bottom: 1rem;
    font-size: 0.95rem;
}

@media (max-width: 576px) {
    .empty-state {
        padding: 1.5rem 0.75rem;
    }
    
    .empty-state i {
        font-size: 2rem;
    }
    
    .empty-state h4 {
        font-size: 1.1rem;
    }
    
    .empty-state p {
        font-size: 0.9rem;
    }
}

/* Content Card Responsive */
.content-card {
    margin-bottom: 1.5rem;
    height: 100%;
}

@media (max-width: 768px) {
    .content-card {
        margin-bottom: 1rem;
    }
}

/* Card Header Modern Responsive */
.card-header-modern {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    padding: 1rem;
}

@media (max-width: 576px) {
    .card-header-modern {
        padding: 0.75rem;
    }
}

/* Card Body Modern Responsive */
.card-body-modern {
    padding: 1rem;
}

@media (max-width: 576px) {
    .card-body-modern {
        padding: 0.75rem;
    }
}

/* Badge Responsive */
.badge {
    font-size: 0.75rem;
    padding: 0.4rem 0.6rem;
    border-radius: 6px;
}

@media (max-width: 576px) {
    .badge {
        font-size: 0.7rem;
        padding: 0.3rem 0.5rem;
    }
}

/* Button Hover Effects */
.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Ensure proper display on different screen sizes */
@media (max-width: 767px) {
    .d-none.d-md-block {
        display: none !important;
    }
}

@media (min-width: 768px) {
    .d-md-none {
        display: none !important;
    }
}

/* Event Grid Responsive */
@media (max-width: 1199px) {
    .col-xl-6 {
        width: 100%;
    }
}

@media (max-width: 767px) {
    .col-md-6 {
        width: 100%;
    }
}

/* Filter Responsive */
@media (max-width: 991px) {
    .col-lg-6 {
        width: 100%;
    }
}

@media (max-width: 767px) {
    .col-md-8 {
        width: 100%;
    }
}

/* Stats Grid Responsive */
@media (max-width: 1199px) {
    .col-xl-4 {
        width: 50%;
    }
}

@media (max-width: 767px) {
    .col-md-6 {
        width: 50%;
    }
}

@media (max-width: 575px) {
    .col-6 {
        width: 100%;
    }
}

/* Event Actions Mobile Optimization */
@media (max-width: 576px) {
    .event-actions {
        padding-top: 0.5rem;
    }
    
    .event-action-btn {
        border-radius: 8px;
        font-weight: 500;
    }
    
    .event-action-btn i {
        font-size: 0.9rem;
    }
}

/* Info Items Mobile */
@media (max-width: 576px) {
    .info-item {
        gap: 0.4rem;
    }
    
    .info-item i {
        font-size: 0.8rem;
    }
}

/* Event Description Mobile */
@media (max-width: 576px) {
    .event-description {
        margin-top: 0.5rem;
        padding-top: 0.5rem;
    }
}

/* Filter Mobile */
@media (max-width: 576px) {
    .form-label {
        font-size: 0.9rem;
        margin-bottom: 6px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?> 