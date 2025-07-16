<?php
$page_title = "Salles Management";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = trim($_POST['name']);
                $capacity = (int)$_POST['capacity'];
                $room_type = $_POST['room_type'];
                $building = trim($_POST['building']);
                $floor = trim($_POST['floor']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("INSERT INTO salles (name, capacity, room_type, building, floor, is_active) VALUES (?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$name, $capacity, $room_type, $building, $floor, $is_active])) {
                    $success_message = "Salle added successfully!";
                } else {
                    $error_message = "Error adding salle.";
                }
                break;
                
            case 'edit':
                $id = $_POST['id'];
                $name = trim($_POST['name']);
                $capacity = (int)$_POST['capacity'];
                $room_type = $_POST['room_type'];
                $building = trim($_POST['building']);
                $floor = trim($_POST['floor']);
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $stmt = $pdo->prepare("UPDATE salles SET name = ?, capacity = ?, room_type = ?, building = ?, floor = ?, is_active = ? WHERE id = ?");
                if ($stmt->execute([$name, $capacity, $room_type, $building, $floor, $is_active, $id])) {
                    $success_message = "Salle updated successfully!";
                } else {
                    $error_message = "Error updating salle.";
                }
                break;
        }
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM salles WHERE id = ?");
    if ($stmt->execute([$id])) {
        $success_message = "Salle deleted successfully!";
    } else {
        $error_message = "Error deleting salle.";
    }
}

// Get salle for editing
$edit_salle = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM salles WHERE id = ?");
    $stmt->execute([$id]);
    $edit_salle = $stmt->fetch();
}

// Get all salles with usage count
$stmt = $pdo->prepare("
    SELECT s.*, 
           COUNT(DISTINCT cs.id) as schedule_count,
           COUNT(DISTINCT es.id) as exam_count
    FROM salles s 
    LEFT JOIN class_schedules cs ON s.id = cs.salle_id
    LEFT JOIN exam_schedules es ON s.id = es.salle_id
    GROUP BY s.id
    ORDER BY s.name
");
$stmt->execute();
$salles = $stmt->fetchAll();
?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($error_message); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <?php echo $edit_salle ? 'Edit Salle' : 'Add New Salle'; ?>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="<?php echo $edit_salle ? 'edit' : 'add'; ?>">
                    <?php if ($edit_salle): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_salle['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label">Salle Name</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo $edit_salle ? htmlspecialchars($edit_salle['name']) : ''; ?>" 
                               placeholder="e.g., Salle 204" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacity" class="form-label">Capacity</label>
                        <input type="number" class="form-control" id="capacity" name="capacity" 
                               value="<?php echo $edit_salle ? $edit_salle['capacity'] : 30; ?>" 
                               min="1" max="100" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="room_type" class="form-label">Room Type</label>
                        <select class="form-control" id="room_type" name="room_type" required>
                            <option value="classroom" <?php echo ($edit_salle && $edit_salle['room_type'] == 'classroom') ? 'selected' : ''; ?>>Classroom</option>
                            <option value="laboratory" <?php echo ($edit_salle && $edit_salle['room_type'] == 'laboratory') ? 'selected' : ''; ?>>Laboratory</option>
                            <option value="computer_lab" <?php echo ($edit_salle && $edit_salle['room_type'] == 'computer_lab') ? 'selected' : ''; ?>>Computer Lab</option>
                            <option value="auditorium" <?php echo ($edit_salle && $edit_salle['room_type'] == 'auditorium') ? 'selected' : ''; ?>>Auditorium</option>
                            <option value="other" <?php echo ($edit_salle && $edit_salle['room_type'] == 'other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="building" class="form-label">Building</label>
                        <input type="text" class="form-control" id="building" name="building" 
                               value="<?php echo $edit_salle ? htmlspecialchars($edit_salle['building']) : ''; ?>" 
                               placeholder="e.g., Building A">
                    </div>
                    
                    <div class="mb-3">
                        <label for="floor" class="form-label">Floor</label>
                        <input type="text" class="form-control" id="floor" name="floor" 
                               value="<?php echo $edit_salle ? htmlspecialchars($edit_salle['floor']) : ''; ?>" 
                               placeholder="e.g., 2">
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                   <?php echo ($edit_salle && $edit_salle['is_active']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_active">
                                Active Salle
                            </label>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $edit_salle ? 'Update Salle' : 'Add Salle'; ?>
                        </button>
                        <?php if ($edit_salle): ?>
                            <a href="salles.php" class="btn btn-secondary">Cancel</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Salles List</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped datatable">
                        <thead>
                            <tr>
                                <th>Salle Name</th>
                                <th>Type</th>
                                <th>Capacity</th>
                                <th>Building</th>
                                <th>Floor</th>
                                <th>Usage</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salles as $salle): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($salle['name']); ?></strong></td>
                                    <td>
                                        <?php
                                        $type_colors = [
                                            'classroom' => 'bg-primary',
                                            'laboratory' => 'bg-success',
                                            'computer_lab' => 'bg-info',
                                            'auditorium' => 'bg-warning',
                                            'other' => 'bg-secondary'
                                        ];
                                        $color = $type_colors[$salle['room_type']] ?? 'bg-secondary';
                                        ?>
                                        <span class="badge <?php echo $color; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $salle['room_type'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $salle['capacity']; ?></td>
                                    <td><?php echo htmlspecialchars($salle['building'] ?: '-'); ?></td>
                                    <td><?php echo htmlspecialchars($salle['floor'] ?: '-'); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $salle['schedule_count']; ?> schedules</span>
                                        <span class="badge bg-warning"><?php echo $salle['exam_count']; ?> exams</span>
                                    </td>
                                    <td>
                                        <?php if ($salle['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="?edit=<?php echo $salle['id']; ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="salle_schedule.php?salle_id=<?php echo $salle['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="View Schedule">
                                            <i class="fas fa-clock"></i>
                                        </a>
                                        <button onclick="confirmDelete('?delete=<?php echo $salle['id']; ?>', 'Are you sure you want to delete this salle? This will also affect schedules and exams assigned to this room.')" 
                                                class="btn btn-sm btn-outline-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

<?php require_once 'includes/footer.php'; ?> 