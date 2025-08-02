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
    <script>showSuccess("<?php echo htmlspecialchars($success_message); ?>");</script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>showError("<?php echo htmlspecialchars($error_message); ?>");</script>
<?php endif; ?>

<div class="row">
    <div class="col-12 mb-4 text-end">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#salleModal" id="addNewSalleBtn">
            <i class="fas fa-plus me-2"></i>Add New Salle
        </button>
    </div>
    <div class="col-12">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-door-open me-2"></i>Salles List</h5>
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
                                <th class="text-center">Usage</th>
                                <th>Status</th>
                                <th class="text-center">Actions</th>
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
                                    <td class="text-center">
                                        <span class="badge bg-info"><i class="fas fa-calendar-alt me-1"></i><?php echo $salle['schedule_count']; ?></span>
                                        <span class="badge bg-warning ms-1"><i class="fas fa-file-alt me-1"></i><?php echo $salle['exam_count']; ?></span>
                                    </td>
                                    <td>
                                        <?php if ($salle['is_active']): ?>
                                            <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i>Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><i class="fas fa-minus-circle me-1"></i>Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-primary edit-salle-btn me-1" 
                                                data-id="<?php echo $salle['id']; ?>"
                                                data-name="<?php echo htmlspecialchars($salle['name']); ?>"
                                                data-capacity="<?php echo $salle['capacity']; ?>"
                                                data-room_type="<?php echo $salle['room_type']; ?>"
                                                data-building="<?php echo htmlspecialchars($salle['building']); ?>"
                                                data-floor="<?php echo htmlspecialchars($salle['floor']); ?>"
                                                data-is_active="<?php echo $salle['is_active']; ?>"
                                                title="Edit Salle">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        <button onclick="confirmDelete('?delete=<?php echo $salle['id']; ?>', 'Are you sure you want to delete this salle? This will also affect schedules and exams assigned to this room.')" 
                                                class="btn btn-sm btn-danger" title="Delete Salle">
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

<!-- Salle Modal -->
<div class="modal fade" id="salleModal" tabindex="-1" aria-labelledby="salleModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="salleModalLabel"><i class="fas fa-plus me-2"></i>Add New Salle</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" id="salleForm">
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="salleId">
                    
                    <div class="mb-3">
                        <label for="name" class="form-label form-label-sm">Salle Name</label>
                        <input type="text" class="form-control form-control-sm" id="name" name="name" 
                               placeholder="e.g., Salle 204" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="capacity" class="form-label form-label-sm">Capacity</label>
                        <input type="number" class="form-control form-control-sm" id="capacity" name="capacity" 
                               min="1" max="100" value="30" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="room_type" class="form-label form-label-sm">Room Type</label>
                        <select class="form-control form-control-sm" id="room_type" name="room_type" required>
                            <option value="classroom">Classroom</option>
                            <option value="laboratory">Laboratory</option>
                            <option value="computer_lab">Computer Lab</option>
                            <option value="auditorium">Auditorium</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="building" class="form-label form-label-sm">Building</label>
                        <input type="text" class="form-control form-control-sm" id="building" name="building" 
                               placeholder="e.g., Building A">
                    </div>
                    
                    <div class="mb-3">
                        <label for="floor" class="form-label form-label-sm">Floor</label>
                        <input type="text" class="form-control form-control-sm" id="floor" name="floor" 
                               placeholder="e.g., 2">
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" role="switch" checked>
                            <label class="form-check-label" for="is_active">
                                Active Salle
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal"><i class="fas fa-times-circle me-2"></i>Close</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="submitModalBtn"><i class="fas fa-save me-2"></i>Add Salle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const salleModal = new bootstrap.Modal(document.getElementById('salleModal'));
    const salleForm = document.getElementById('salleForm');
    const modalTitle = document.getElementById('salleModalLabel');
    const formAction = document.getElementById('formAction');
    const salleId = document.getElementById('salleId');
    const nameInput = document.querySelector('#salleModal #name');
    const capacityInput = document.querySelector('#salleModal #capacity');
    const roomTypeSelect = document.querySelector('#salleModal #room_type');
    const buildingInput = document.querySelector('#salleModal #building');
    const floorInput = document.querySelector('#salleModal #floor');
    const isActiveInput = document.querySelector('#salleModal #is_active');
    const submitModalBtn = document.getElementById('submitModalBtn');

    // Function to reset the form
    function resetForm() {
        salleForm.reset();
        formAction.value = 'add';
        salleId.value = '';
        modalTitle.innerHTML = '<i class="fas fa-plus me-2"></i>Add New Salle';
        submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Add Salle';
        isActiveInput.checked = true; // Default to active for new salle
    }

    // Open modal for adding new salle
    document.getElementById('addNewSalleBtn').addEventListener('click', function() {
        resetForm();
    });

    // Open modal for editing salle
    document.querySelectorAll('.edit-salle-btn').forEach(button => {
        button.addEventListener('click', function() {
            resetForm(); // Reset first to clear any previous state
            
            const data = this.dataset;
            formAction.value = 'edit';
            salleId.value = data.id;
            nameInput.value = data.name;
            capacityInput.value = data.capacity;
            roomTypeSelect.value = data.room_type;
            buildingInput.value = data.building;
            floorInput.value = data.floor;
            isActiveInput.checked = data.is_active == '1';

            modalTitle.innerHTML = '<i class="fas fa-edit me-2"></i>Edit Salle';
            submitModalBtn.innerHTML = '<i class="fas fa-save me-2"></i>Update Salle';

            salleModal.show();
        });
    });

    // Clear form when modal is hidden
    document.getElementById('salleModal').addEventListener('hidden.bs.modal', function () {
        resetForm();
    });
});
</script>

<?php require_once 'includes/footer.php'; ?> 