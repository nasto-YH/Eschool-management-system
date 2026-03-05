<?php
// Note: $card_gradients are already generated in header.php using interpolateColor()
// This uses the same dynamic color logic as other student pages

// Get events for the student
$stmt = $pdo->prepare("
    SELECT e.*, c.name as class_name
    FROM events e
    LEFT JOIN classes c ON e.class_id = c.id
    WHERE (e.target_audience = 'all' OR e.target_audience = 'students' OR 
           (e.target_audience = 'specific_class' AND e.class_id = ?))
    AND e.is_active = 1
    ORDER BY e.event_date ASC, e.start_time ASC
");
$stmt->execute([$student['class_id']]);
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate event statistics
$total_events = count($events);
$upcoming_events = count(array_filter($events, function($event) {
    return strtotime($event['event_date']) >= time();
}));
$past_events = count(array_filter($events, function($event) {
    return strtotime($event['event_date']) < time();
}));
$today_events = count(array_filter($events, function($event) {
    return $event['event_date'] === date('Y-m-d');
}));

// Get events by type
$events_by_type = [];
foreach ($events as $event) {
    $type = $event['event_type'];
    if (!isset($events_by_type[$type])) {
        $events_by_type[$type] = 0;
    }
    $events_by_type[$type]++;
}

// Get upcoming events (next 30 days)
$upcoming_events_list = array_filter($events, function($event) {
    $event_date = strtotime($event['event_date']);
    return $event_date >= time() && $event_date <= strtotime('+30 days');
});

// Filter events
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filtered_events = $events;

if ($filter === 'upcoming') {
    $filtered_events = array_filter($events, function($event) {
        return strtotime($event['event_date']) >= time();
    });
} elseif ($filter === 'past') {
    $filtered_events = array_filter($events, function($event) {
        return strtotime($event['event_date']) < time();
    });
} elseif ($filter === 'today') {
    $filtered_events = array_filter($events, function($event) {
        return $event['event_date'] === date('Y-m-d');
    });
} elseif ($filter === 'academic') {
    $filtered_events = array_filter($events, function($event) {
        return $event['event_type'] === 'academic';
    });
} elseif ($filter === 'sports') {
    $filtered_events = array_filter($events, function($event) {
        return $event['event_type'] === 'sports';
    });
} elseif ($filter === 'cultural') {
    $filtered_events = array_filter($events, function($event) {
        return $event['event_type'] === 'cultural';
    });
}
?>

<!-- Statistics Cards -->
<div class="row mb-4 mt-4">
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[0]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $total_events; ?></div>
                <div class="stats-label">Total Events</div>
                <div class="stats-trend">
                    <i class="fas fa-list"></i>
                    <span>Scheduled</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[1]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-plus"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $upcoming_events; ?></div>
                <div class="stats-label">Upcoming</div>
                <div class="stats-trend">
                    <i class="fas fa-arrow-up"></i>
                    <span>Coming</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[2]; ?>">
            <div class="stats-icon">
                <i class="fas fa-history"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $past_events; ?></div>
                <div class="stats-label">Past Events</div>
                <div class="stats-trend">
                    <i class="fas fa-check"></i>
                    <span>Completed</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 col-6 mb-4">
        <div class="stats-card" style="--card-gradient: <?php echo $card_gradients[3]; ?>">
            <div class="stats-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
            <div class="stats-content">
                <div class="stats-number"><?php echo $today_events; ?></div>
                <div class="stats-label">Today</div>
                <div class="stats-trend">
                    <i class="fas fa-clock"></i>
                    <span>Now</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Buttons -->
<div class="row mb-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-filter"></i>
                        <h3>Filter Events</h3>
                    </div>
                    <div class="header-right">
                        <!-- Desktop Actions -->
                        <div class="d-none d-md-block">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn-modern btn-sm" onclick="window.print()">
                                    <i class="fas fa-print"></i>
                                    Print
                                </button>
                                <button type="button" class="btn-modern btn-sm" onclick="exportEvents()">
                                    <i class="fas fa-download"></i>
                                    Export
                                </button>
                            </div>
                        </div>
                        
                        <!-- Mobile Actions -->
                        <div class="d-md-none">
                            <div class="dropdown">
                                <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                    Actions
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" onclick="window.print()">
                                        <i class="fas fa-print me-2"></i>Print
                                    </a></li>
                                    <li><a class="dropdown-item" href="#" onclick="exportEvents()">
                                        <i class="fas fa-download me-2"></i>Export
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <!-- Desktop Filter Buttons -->
                <div class="d-none d-md-block">
                    <div class="mb-3">
                        <div class="btn-group" role="group">
                            <a href="?page=events&filter=all" 
                               class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                                <i class="fas fa-list me-1"></i>
                                All (<?php echo $total_events; ?>)
                            </a>
                            <a href="?page=events&filter=upcoming" 
                               class="btn btn-<?php echo $filter === 'upcoming' ? 'success' : 'outline-success'; ?>">
                                <i class="fas fa-calendar-plus me-1"></i>
                                Upcoming (<?php echo $upcoming_events; ?>)
                            </a>
                            <a href="?page=events&filter=past" 
                               class="btn btn-<?php echo $filter === 'past' ? 'warning' : 'outline-warning'; ?>">
                                <i class="fas fa-history me-1"></i>
                                Past (<?php echo $past_events; ?>)
                            </a>
                            <a href="?page=events&filter=today" 
                               class="btn btn-<?php echo $filter === 'today' ? 'info' : 'outline-info'; ?>">
                                <i class="fas fa-calendar-day me-1"></i>
                                Today (<?php echo $today_events; ?>)
                            </a>
                        </div>
                    </div>
                    <div class="btn-group" role="group">
                        <a href="?page=events&filter=academic" 
                           class="btn btn-<?php echo $filter === 'academic' ? 'primary' : 'outline-primary'; ?>">
                            <i class="fas fa-graduation-cap me-1"></i>
                            Academic (<?php echo $events_by_type['academic'] ?? 0; ?>)
                        </a>
                        <a href="?page=events&filter=sports" 
                           class="btn btn-<?php echo $filter === 'sports' ? 'success' : 'outline-success'; ?>">
                            <i class="fas fa-running me-1"></i>
                            Sports (<?php echo $events_by_type['sports'] ?? 0; ?>)
                        </a>
                        <a href="?page=events&filter=cultural" 
                           class="btn btn-<?php echo $filter === 'cultural' ? 'warning' : 'outline-warning'; ?>">
                            <i class="fas fa-music me-1"></i>
                            Cultural (<?php echo $events_by_type['cultural'] ?? 0; ?>)
                        </a>
                    </div>
                </div>
                
                <!-- Mobile Filter Buttons -->
                <div class="d-md-none">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <a href="?page=events&filter=all" 
                               class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?> w-100">
                                <i class="fas fa-list me-1"></i>
                                All
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=events&filter=upcoming" 
                               class="btn btn-<?php echo $filter === 'upcoming' ? 'success' : 'outline-success'; ?> w-100">
                                <i class="fas fa-calendar-plus me-1"></i>
                                Upcoming
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=events&filter=past" 
                               class="btn btn-<?php echo $filter === 'past' ? 'warning' : 'outline-warning'; ?> w-100">
                                <i class="fas fa-history me-1"></i>
                                Past
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="?page=events&filter=today" 
                               class="btn btn-<?php echo $filter === 'today' ? 'info' : 'outline-info'; ?> w-100">
                                <i class="fas fa-calendar-day me-1"></i>
                                Today
                            </a>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-4">
                            <a href="?page=events&filter=academic" 
                               class="btn btn-<?php echo $filter === 'academic' ? 'primary' : 'outline-primary'; ?> w-100">
                                <i class="fas fa-graduation-cap me-1"></i>
                                Academic
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="?page=events&filter=sports" 
                               class="btn btn-<?php echo $filter === 'sports' ? 'success' : 'outline-success'; ?> w-100">
                                <i class="fas fa-running me-1"></i>
                                Sports
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="?page=events&filter=cultural" 
                               class="btn btn-<?php echo $filter === 'cultural' ? 'warning' : 'outline-warning'; ?> w-100">
                                <i class="fas fa-music me-1"></i>
                                Cultural
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Events List -->
<div class="content-card">
    <div class="card-header-modern">
        <div class="header-content">
            <div class="header-left">
                <i class="fas fa-calendar-alt"></i>
                <h3>Events List</h3>
            </div>
            <div class="header-right">
                <span class="badge bg-primary"><?php echo count($filtered_events); ?> events</span>
            </div>
        </div>
    </div>
    <div class="card-body-modern">
        <?php if (empty($filtered_events)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <h4>No Events Found</h4>
                <p>There are no events matching the selected criteria.</p>
            </div>
        <?php else: ?>
            <!-- Desktop Card View -->
            <div class="d-none d-lg-block">
                <div class="row">
                    <?php foreach ($filtered_events as $event): ?>
                        <?php 
                        $event_date = strtotime($event['event_date']);
                        $is_past = $event_date < time();
                        $is_today = $event['event_date'] === date('Y-m-d');
                        $is_upcoming = $event_date > time() && $event_date <= strtotime('+7 days');
                        ?>
                        <div class="col-lg-6 col-xl-4 mb-4">
                            <div class="card event-card event-<?php echo $event['event_type']; ?> h-100">
                                <div class="card-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h6 class="mb-0"><?php echo htmlspecialchars($event['title']); ?></h6>
                                        <span class="badge bg-<?php 
                                            switch ($event['event_type']) {
                                                case 'academic': echo 'primary'; break;
                                                case 'sports': echo 'success'; break;
                                                case 'cultural': echo 'warning'; break;
                                                case 'meeting': echo 'info'; break;
                                                default: echo 'secondary';
                                            }
                                        ?> event-type">
                                            <?php 
                                            switch ($event['event_type']) {
                                                case 'academic': echo 'Academic'; break;
                                                case 'sports': echo 'Sports'; break;
                                                case 'cultural': echo 'Cultural'; break;
                                                case 'meeting': echo 'Meeting'; break;
                                                default: echo ucfirst($event['event_type']);
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <p class="card-text"><?php echo htmlspecialchars(substr($event['description'], 0, 150)); ?>
                                        <?php if (strlen($event['description']) > 150): ?>...<?php endif; ?>
                                    </p>
                                    
                                    <div class="mb-2">
                                        <i class="fas fa-calendar text-primary me-2"></i>
                                        <strong><?php echo date('d/m/Y', $event_date); ?></strong>
                                        <?php if ($is_today): ?>
                                            <span class="badge bg-warning ms-2">Today</span>
                                        <?php elseif ($is_upcoming): ?>
                                            <span class="badge bg-info ms-2">Soon</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($event['start_time']): ?>
                                        <div class="mb-2">
                                            <i class="fas fa-clock text-success me-2"></i>
                                            <?php echo date('H:i', strtotime($event['start_time'])); ?>
                                            <?php if ($event['end_time']): ?>
                                                - <?php echo date('H:i', strtotime($event['end_time'])); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($event['location']): ?>
                                        <div class="mb-2">
                                            <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                            <?php echo htmlspecialchars($event['location']); ?>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($event['class_name']): ?>
                                        <div class="mb-2">
                                            <i class="fas fa-users text-info me-2"></i>
                                            <?php echo htmlspecialchars($event['class_name']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer bg-transparent">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <?php 
                                            if ($is_past) {
                                                echo 'Completed';
                                            } elseif ($is_today) {
                                                echo 'Today';
                                            } else {
                                                $days_left = ($event_date - time()) / (60 * 60 * 24);
                                                if ($days_left == 1) {
                                                    echo 'Tomorrow';
                                                } else {
                                                    echo round($days_left) . ' days';
                                                }
                                            }
                                            ?>
                                        </small>
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                data-bs-toggle="modal" data-bs-target="#eventModal<?php echo $event['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                            Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Mobile Event Cards -->
            <div class="d-lg-none">
                <div class="mobile-event-list">
                    <?php foreach ($filtered_events as $event): ?>
                        <?php 
                        $event_date = strtotime($event['event_date']);
                        $is_past = $event_date < time();
                        $is_today = $event['event_date'] === date('Y-m-d');
                        $is_upcoming = $event_date > time() && $event_date <= strtotime('+7 days');
                        ?>
                        <div class="mobile-event-card event-<?php echo $event['event_type']; ?>">
                            <div class="event-header">
                                <div class="event-title">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($event['title']); ?></h6>
                                    <span class="badge bg-<?php 
                                        switch ($event['event_type']) {
                                            case 'academic': echo 'primary'; break;
                                            case 'sports': echo 'success'; break;
                                            case 'cultural': echo 'warning'; break;
                                            case 'meeting': echo 'info'; break;
                                            default: echo 'secondary';
                                        }
                                    ?> event-type">
                                        <?php 
                                        switch ($event['event_type']) {
                                            case 'academic': echo 'Academic'; break;
                                            case 'sports': echo 'Sports'; break;
                                            case 'cultural': echo 'Cultural'; break;
                                            case 'meeting': echo 'Meeting'; break;
                                            default: echo ucfirst($event['event_type']);
                                        }
                                        ?>
                                    </span>
                                </div>
                                <div class="event-status">
                                    <?php if ($is_today): ?>
                                        <span class="badge bg-warning">Today</span>
                                    <?php elseif ($is_upcoming): ?>
                                        <span class="badge bg-info">Soon</span>
                                    <?php elseif ($is_past): ?>
                                        <span class="badge bg-secondary">Past</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="event-content">
                                <p class="event-description"><?php echo htmlspecialchars(substr($event['description'], 0, 120)); ?>
                                    <?php if (strlen($event['description']) > 120): ?>...<?php endif; ?>
                                </p>
                                
                                <div class="event-details">
                                    <div class="detail-item">
                                        <i class="fas fa-calendar text-primary"></i>
                                        <span><?php echo date('d/m/Y', $event_date); ?></span>
                                    </div>
                                    
                                    <?php if ($event['start_time']): ?>
                                        <div class="detail-item">
                                            <i class="fas fa-clock text-success"></i>
                                            <span><?php echo date('H:i', strtotime($event['start_time'])); ?>
                                                <?php if ($event['end_time']): ?>
                                                    - <?php echo date('H:i', strtotime($event['end_time'])); ?>
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($event['location']): ?>
                                        <div class="detail-item">
                                            <i class="fas fa-map-marker-alt text-danger"></i>
                                            <span><?php echo htmlspecialchars($event['location']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <?php if ($event['class_name']): ?>
                                        <div class="detail-item">
                                            <i class="fas fa-users text-info"></i>
                                            <span><?php echo htmlspecialchars($event['class_name']); ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="event-footer">
                                <div class="event-timing">
                                    <small class="text-muted">
                                        <?php 
                                        if ($is_past) {
                                            echo 'Completed';
                                        } elseif ($is_today) {
                                            echo 'Today';
                                        } else {
                                            $days_left = ($event_date - time()) / (60 * 60 * 24);
                                            if ($days_left == 1) {
                                                echo 'Tomorrow';
                                            } else {
                                                echo round($days_left) . ' days';
                                            }
                                        }
                                        ?>
                                    </small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary" 
                                        data-bs-toggle="modal" data-bs-target="#eventModal<?php echo $event['id']; ?>">
                                    <i class="fas fa-eye me-1"></i>
                                    Details
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Upcoming Events Summary -->
<?php if (!empty($upcoming_events_list)): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="content-card">
            <div class="card-header-modern">
                <div class="header-content">
                    <div class="header-left">
                        <i class="fas fa-calendar-week"></i>
                        <h3>Upcoming Events (30 days)</h3>
                    </div>
                    <div class="header-right">
                        <span class="badge bg-info"><?php echo count($upcoming_events_list); ?> upcoming</span>
                    </div>
                </div>
            </div>
            <div class="card-body-modern">
                <!-- Desktop Table View -->
                <div class="d-none d-lg-block">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Event</th>
                                    <th>Type</th>
                                    <th>Time</th>
                                    <th>Location</th>
                                    <th>Days Left</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($upcoming_events_list as $event): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo date('d/m/Y', strtotime($event['event_date'])); ?></strong>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php 
                                                switch ($event['event_type']) {
                                                    case 'academic': echo 'primary'; break;
                                                    case 'sports': echo 'success'; break;
                                                    case 'cultural': echo 'warning'; break;
                                                    case 'meeting': echo 'info'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>">
                                                <?php 
                                                switch ($event['event_type']) {
                                                    case 'academic': echo 'Academic'; break;
                                                    case 'sports': echo 'Sports'; break;
                                                    case 'cultural': echo 'Cultural'; break;
                                                    case 'meeting': echo 'Meeting'; break;
                                                    default: echo ucfirst($event['event_type']);
                                                }
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($event['start_time']): ?>
                                                <?php echo date('H:i', strtotime($event['start_time'])); ?>
                                                <?php if ($event['end_time']): ?>
                                                    - <?php echo date('H:i', strtotime($event['end_time'])); ?>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo $event['location'] ? htmlspecialchars($event['location']) : '<span class="text-muted">-</span>'; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $days_left = (strtotime($event['event_date']) - time()) / (60 * 60 * 24);
                                            if ($days_left == 0) {
                                                echo '<span class="badge bg-warning">Today</span>';
                                            } elseif ($days_left == 1) {
                                                echo '<span class="badge bg-info">Tomorrow</span>';
                                            } else {
                                                echo '<span class="badge bg-secondary">' . round($days_left) . ' days</span>';
                                            }
                                            ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Mobile Upcoming Events -->
                <div class="d-lg-none">
                    <div class="mobile-upcoming-list">
                        <?php foreach ($upcoming_events_list as $event): ?>
                            <?php 
                            $days_left = (strtotime($event['event_date']) - time()) / (60 * 60 * 24);
                            ?>
                            <div class="mobile-upcoming-item">
                                <div class="upcoming-date">
                                    <span class="date-number"><?php echo date('d', strtotime($event['event_date'])); ?></span>
                                    <span class="date-month"><?php echo date('M', strtotime($event['event_date'])); ?></span>
                                </div>
                                <div class="upcoming-content">
                                    <h6 class="upcoming-title"><?php echo htmlspecialchars($event['title']); ?></h6>
                                    <div class="upcoming-meta">
                                        <span class="badge bg-<?php 
                                            switch ($event['event_type']) {
                                                case 'academic': echo 'primary'; break;
                                                case 'sports': echo 'success'; break;
                                                case 'cultural': echo 'warning'; break;
                                                case 'meeting': echo 'info'; break;
                                                default: echo 'secondary';
                                            }
                                        ?> me-2">
                                            <?php 
                                            switch ($event['event_type']) {
                                                case 'academic': echo 'Academic'; break;
                                                case 'sports': echo 'Sports'; break;
                                                case 'cultural': echo 'Cultural'; break;
                                                case 'meeting': echo 'Meeting'; break;
                                                default: echo ucfirst($event['event_type']);
                                            }
                                            ?>
                                        </span>
                                        <?php if ($event['start_time']): ?>
                                            <small class="text-muted">
                                                <i class="fas fa-clock me-1"></i>
                                                <?php echo date('H:i', strtotime($event['start_time'])); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($event['location']): ?>
                                        <small class="text-muted d-block mt-1">
                                            <i class="fas fa-map-marker-alt me-1"></i>
                                            <?php echo htmlspecialchars($event['location']); ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                                <div class="upcoming-timing">
                                    <?php 
                                    if ($days_left == 0) {
                                        echo '<span class="badge bg-warning">Today</span>';
                                    } elseif ($days_left == 1) {
                                        echo '<span class="badge bg-info">Tomorrow</span>';
                                    } else {
                                        echo '<span class="badge bg-secondary">' . round($days_left) . ' days</span>';
                                    }
                                    ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Event Detail Modals -->
<?php foreach ($filtered_events as $event): ?>
    <div class="modal fade" id="eventModal<?php echo $event['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-calendar me-2"></i>
                        Event Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h4><?php echo htmlspecialchars($event['title']); ?></h4>
                            <p class="text-muted"><?php echo htmlspecialchars($event['description']); ?></p>
                        </div>
                        <div class="col-md-4">
                            <span class="badge bg-<?php 
                                switch ($event['event_type']) {
                                    case 'academic': echo 'primary'; break;
                                    case 'sports': echo 'success'; break;
                                    case 'cultural': echo 'warning'; break;
                                    case 'meeting': echo 'info'; break;
                                    default: echo 'secondary';
                                }
                            ?> fs-6">
                                <?php 
                                switch ($event['event_type']) {
                                    case 'academic': echo 'Academic'; break;
                                    case 'sports': echo 'Sports'; break;
                                    case 'cultural': echo 'Cultural'; break;
                                    case 'meeting': echo 'Meeting'; break;
                                    default: echo ucfirst($event['event_type']);
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Event Information</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($event['event_date'])); ?></td>
                                </tr>
                                <?php if ($event['start_time']): ?>
                                <tr>
                                    <td><strong>Time:</strong></td>
                                    <td>
                                        <?php echo date('H:i', strtotime($event['start_time'])); ?>
                                        <?php if ($event['end_time']): ?>
                                            - <?php echo date('H:i', strtotime($event['end_time'])); ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($event['location']): ?>
                                <tr>
                                    <td><strong>Location:</strong></td>
                                    <td><?php echo htmlspecialchars($event['location']); ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($event['class_name']): ?>
                                <tr>
                                    <td><strong>Class:</strong></td>
                                    <td><?php echo htmlspecialchars($event['class_name']); ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Status</h6>
                            <?php 
                            $event_date = strtotime($event['event_date']);
                            $is_past = $event_date < time();
                            $is_today = $event['event_date'] === date('Y-m-d');
                            ?>
                            <div class="text-center">
                                <?php if ($is_past): ?>
                                    <div class="alert alert-secondary">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <h6>Event Completed</h6>
                                        <p class="mb-0">This event took place on <?php echo date('d/m/Y', $event_date); ?></p>
                                    </div>
                                <?php elseif ($is_today): ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-calendar-day fa-2x mb-2"></i>
                                        <h6>Event Today</h6>
                                        <p class="mb-0">This event is happening today</p>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-calendar-plus fa-2x mb-2"></i>
                                        <h6>Upcoming Event</h6>
                                        <?php 
                                        $days_left = ($event_date - time()) / (60 * 60 * 24);
                                        if ($days_left == 1) {
                                            echo '<p class="mb-0">This event is happening tomorrow</p>';
                                        } else {
                                            echo '<p class="mb-0">This event is happening in ' . round($days_left) . ' days</p>';
                                        }
                                        ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <?php if (!$is_past): ?>
                        <button type="button" class="btn btn-success" 
                                onclick="addToCalendar('<?php echo addslashes($event['title']); ?>', '<?php echo $event['event_date']; ?>', '<?php echo $event['start_time']; ?>')">
                            <i class="fas fa-calendar-plus me-1"></i>
                            Add to Calendar
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
function addToCalendar(title, date, time) {
    // Create calendar event data
    const eventData = {
        title: title,
        start: date + (time ? 'T' + time : ''),
        end: date + (time ? 'T' + time : ''),
        description: 'School event: ' + title
    };
    
    // For demo purposes, show a notification
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Added to Calendar',
            text: 'The event has been added to your calendar',
            icon: 'success',
            timer: 2000,
            showConfirmButton: false
        });
    } else {
        alert('Event added to calendar: ' + title);
    }
    
    // In a real implementation, you would integrate with Google Calendar, Outlook, etc.
    console.log('Calendar event:', eventData);
}

function exportEvents() {
    // Simple export functionality - can be enhanced
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Export Events',
            text: 'Export functionality to be implemented',
            icon: 'info'
        });
    } else {
        alert('Export functionality to be implemented');
    }
}
</script>

<style>
/* Mobile Event Cards */
.mobile-event-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-event-card {
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    transition: all 0.2s ease;
}

.mobile-event-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.event-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.event-title h6 {
    margin: 0;
    font-weight: 600;
    color: #495057;
}

.event-type {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
}

.event-status .badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

.event-content {
    margin-bottom: 1rem;
}

.event-description {
    color: #6c757d;
    font-size: 0.9rem;
    line-height: 1.4;
    margin-bottom: 0.75rem;
}

.event-details {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.detail-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
}

.detail-item i {
    width: 16px;
    text-align: center;
    flex-shrink: 0;
}

.event-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 0.75rem;
    border-top: 1px solid #e9ecef;
}

.event-timing small {
    font-size: 0.8rem;
}

/* Mobile Upcoming Events */
.mobile-upcoming-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.mobile-upcoming-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    background: #fff;
    border: 1px solid #e9ecef;
    border-radius: 12px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.upcoming-date {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    min-width: 60px;
}

.date-number {
    font-size: 1.5rem;
    font-weight: 700;
    color: #007bff;
    line-height: 1;
}

.date-month {
    font-size: 0.8rem;
    color: #6c757d;
    text-transform: uppercase;
    font-weight: 500;
}

.upcoming-content {
    flex: 1;
    min-width: 0;
}

.upcoming-title {
    margin: 0 0 0.5rem 0;
    font-size: 0.95rem;
    font-weight: 600;
    color: #495057;
}

.upcoming-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.25rem;
}

.upcoming-meta .badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

.upcoming-timing .badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .stats-card {
        margin-bottom: 1rem;
    }
    
    .content-card {
        margin-bottom: 1.5rem;
    }
    
    .btn-group {
        flex-wrap: wrap;
    }
    
    .btn-group .btn {
        margin-bottom: 0.5rem;
    }
}

@media (max-width: 576px) {
    .mobile-event-card,
    .mobile-upcoming-item {
        padding: 0.75rem;
    }
    
    .event-header {
        flex-direction: column;
        gap: 0.75rem;
        align-items: flex-start;
    }
    
    .event-status {
        align-self: flex-end;
    }
    
    .upcoming-date {
        min-width: 50px;
    }
    
    .date-number {
        font-size: 1.25rem;
    }
    
    .date-month {
        font-size: 0.7rem;
    }
}
</style> 