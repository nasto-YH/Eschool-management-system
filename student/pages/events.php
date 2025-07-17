<?php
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

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Événements</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <button type="button" class="btn btn-sm btn-outline-secondary btn-print">
                <i class="fas fa-print me-1"></i>
                Imprimer
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary btn-export">
                <i class="fas fa-download me-1"></i>
                Exporter
            </button>
        </div>
    </div>
</div>

<!-- Event Statistics -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $total_events; ?></div>
                    <div class="stats-label">Total événements</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-calendar"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card success">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $upcoming_events; ?></div>
                    <div class="stats-label">À venir</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-calendar-plus"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card warning">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $past_events; ?></div>
                    <div class="stats-label">Passés</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-history"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card info">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo $today_events; ?></div>
                    <div class="stats-label">Aujourd'hui</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-calendar-day"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Buttons -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="?page=events&filter=all" 
                       class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list me-1"></i>
                        Tous (<?php echo $total_events; ?>)
                    </a>
                    <a href="?page=events&filter=upcoming" 
                       class="btn btn-<?php echo $filter === 'upcoming' ? 'success' : 'outline-success'; ?>">
                        <i class="fas fa-calendar-plus me-1"></i>
                        À venir (<?php echo $upcoming_events; ?>)
                    </a>
                    <a href="?page=events&filter=past" 
                       class="btn btn-<?php echo $filter === 'past' ? 'warning' : 'outline-warning'; ?>">
                        <i class="fas fa-history me-1"></i>
                        Passés (<?php echo $past_events; ?>)
                    </a>
                    <a href="?page=events&filter=today" 
                       class="btn btn-<?php echo $filter === 'today' ? 'info' : 'outline-info'; ?>">
                        <i class="fas fa-calendar-day me-1"></i>
                        Aujourd'hui (<?php echo $today_events; ?>)
                    </a>
                </div>
                <hr>
                <div class="btn-group" role="group">
                    <a href="?page=events&filter=academic" 
                       class="btn btn-<?php echo $filter === 'academic' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-graduation-cap me-1"></i>
                        Académiques (<?php echo $events_by_type['academic'] ?? 0; ?>)
                    </a>
                    <a href="?page=events&filter=sports" 
                       class="btn btn-<?php echo $filter === 'sports' ? 'success' : 'outline-success'; ?>">
                        <i class="fas fa-running me-1"></i>
                        Sports (<?php echo $events_by_type['sports'] ?? 0; ?>)
                    </a>
                    <a href="?page=events&filter=cultural" 
                       class="btn btn-<?php echo $filter === 'cultural' ? 'warning' : 'outline-warning'; ?>">
                        <i class="fas fa-music me-1"></i>
                        Culturels (<?php echo $events_by_type['cultural'] ?? 0; ?>)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Events List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-calendar-alt me-2"></i>
            Liste des événements
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($filtered_events)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-calendar-times fa-4x mb-3"></i>
                <h5>Aucun événement trouvé</h5>
                <p>Il n'y a aucun événement correspondant aux critères sélectionnés.</p>
            </div>
        <?php else: ?>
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
                                            case 'academic': echo 'Académique'; break;
                                            case 'sports': echo 'Sport'; break;
                                            case 'cultural': echo 'Culturel'; break;
                                            case 'meeting': echo 'Réunion'; break;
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
                                        <span class="badge bg-warning ms-2">Aujourd'hui</span>
                                    <?php elseif ($is_upcoming): ?>
                                        <span class="badge bg-info ms-2">Prochainement</span>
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
                                            echo 'Terminé';
                                        } elseif ($is_today) {
                                            echo 'Aujourd\'hui';
                                        } else {
                                            $days_left = ($event_date - time()) / (60 * 60 * 24);
                                            if ($days_left == 1) {
                                                echo 'Demain';
                                            } else {
                                                echo round($days_left) . ' jours';
                                            }
                                        }
                                        ?>
                                    </small>
                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                            data-bs-toggle="modal" data-bs-target="#eventModal<?php echo $event['id']; ?>">
                                        <i class="fas fa-eye"></i>
                                        Détails
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Upcoming Events Summary -->
<?php if (!empty($upcoming_events_list)): ?>
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-calendar-week me-2"></i>
                    Prochains événements (30 jours)
                </h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Événement</th>
                                <th>Type</th>
                                <th>Heure</th>
                                <th>Lieu</th>
                                <th>Jours restants</th>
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
                                                case 'academic': echo 'Académique'; break;
                                                case 'sports': echo 'Sport'; break;
                                                case 'cultural': echo 'Culturel'; break;
                                                case 'meeting': echo 'Réunion'; break;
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
                                            echo '<span class="badge bg-warning">Aujourd\'hui</span>';
                                        } elseif ($days_left == 1) {
                                            echo '<span class="badge bg-info">Demain</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary">' . round($days_left) . ' jours</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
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
                        Détails de l'événement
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
                                    case 'academic': echo 'Académique'; break;
                                    case 'sports': echo 'Sport'; break;
                                    case 'cultural': echo 'Culturel'; break;
                                    case 'meeting': echo 'Réunion'; break;
                                    default: echo ucfirst($event['event_type']);
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Informations pratiques</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Date:</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($event['event_date'])); ?></td>
                                </tr>
                                <?php if ($event['start_time']): ?>
                                <tr>
                                    <td><strong>Heure:</strong></td>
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
                                    <td><strong>Lieu:</strong></td>
                                    <td><?php echo htmlspecialchars($event['location']); ?></td>
                                </tr>
                                <?php endif; ?>
                                <?php if ($event['class_name']): ?>
                                <tr>
                                    <td><strong>Classe:</strong></td>
                                    <td><?php echo htmlspecialchars($event['class_name']); ?></td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Statut</h6>
                            <?php 
                            $event_date = strtotime($event['event_date']);
                            $is_past = $event_date < time();
                            $is_today = $event['event_date'] === date('Y-m-d');
                            ?>
                            <div class="text-center">
                                <?php if ($is_past): ?>
                                    <div class="alert alert-secondary">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <h6>Événement terminé</h6>
                                        <p class="mb-0">Cet événement s'est déroulé le <?php echo date('d/m/Y', $event_date); ?></p>
                                    </div>
                                <?php elseif ($is_today): ?>
                                    <div class="alert alert-warning">
                                        <i class="fas fa-calendar-day fa-2x mb-2"></i>
                                        <h6>Événement aujourd'hui</h6>
                                        <p class="mb-0">Cet événement se déroule aujourd'hui</p>
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-info">
                                        <i class="fas fa-calendar-plus fa-2x mb-2"></i>
                                        <h6>Événement à venir</h6>
                                        <?php 
                                        $days_left = ($event_date - time()) / (60 * 60 * 24);
                                        if ($days_left == 1) {
                                            echo '<p class="mb-0">Cet événement se déroule demain</p>';
                                        } else {
                                            echo '<p class="mb-0">Cet événement se déroule dans ' . round($days_left) . ' jours</p>';
                                        }
                                        ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <?php if (!$is_past): ?>
                        <button type="button" class="btn btn-success" 
                                onclick="addToCalendar('<?php echo addslashes($event['title']); ?>', '<?php echo $event['event_date']; ?>', '<?php echo $event['start_time']; ?>')">
                            <i class="fas fa-calendar-plus me-1"></i>
                            Ajouter au calendrier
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
        description: 'Événement scolaire: ' + title
    };
    
    // For demo purposes, show a notification
    Swal.fire({
        title: 'Ajouté au calendrier',
        text: 'L\'événement a été ajouté à votre calendrier',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
    });
    
    // In a real implementation, you would integrate with Google Calendar, Outlook, etc.
    console.log('Calendar event:', eventData);
}
</script> 