<?php
// Get student's payment records
$stmt = $pdo->prepare("
    SELECT sp.*, pc.name as category_name, pc.description as category_description,
           CONCAT(u.first_name, ' ', u.last_name) as admin_name
    FROM student_payments sp
    JOIN payment_categories pc ON sp.payment_category_id = pc.id
    LEFT JOIN users u ON sp.created_by = u.id
    WHERE sp.student_id = ?
    ORDER BY sp.payment_date DESC, sp.created_at DESC
");
$stmt->execute([$student['id']]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch payment category and amount for the student
$category_name = null;
$category_amount = null;
if (!empty($student['payment_category_id'])) {
    $stmt = $pdo->prepare("SELECT name, amount FROM payment_categories WHERE id = ?");
    $stmt->execute([$student['payment_category_id']]);
    $cat = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($cat) {
        $category_name = $cat['name'];
        $category_amount = $cat['amount'];
    }
}

$paid_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'paid' ? $payment['amount'] : 0;
}, $payments));
$pending_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'pending' ? $payment['amount'] : 0;
}, $payments));
$overdue_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'overdue' ? $payment['amount'] : 0;
}, $payments));
$remaining = $category_amount !== null ? max(0, $category_amount - $paid_amount) : null;
$payment_percentage = ($category_amount && $category_amount > 0) ? min(100, ($paid_amount / $category_amount) * 100) : 0;

?>
<div class="container-fluid pt-4">
    <!-- Summary Card -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-4 mb-2 mb-md-0">
                            <h5 class="mb-1"><i class="fas fa-user me-2"></i><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></h5>
                            <div class="text-muted">ID: <?php echo htmlspecialchars($student['student_id']); ?> | Classe: <?php echo htmlspecialchars($student['class_name']); ?></div>
                        </div>
                        <div class="col-md-3 mb-2 mb-md-0">
                            <strong>Catégorie:</strong> <?php echo $category_name ? '<span class="badge bg-info">' . htmlspecialchars($category_name) . '</span>' : '<span class="badge bg-warning">Non assignée</span>'; ?>
                        </div>
                        <div class="col-md-2 mb-2 mb-md-0">
                            <strong>Total à payer:</strong><br>
                            <?php echo $category_amount !== null ? number_format($category_amount, 2) . ' DH' : '<span class="text-muted">N/A</span>'; ?>
                        </div>
                        <div class="col-md-1 mb-2 mb-md-0">
                            <strong>Payé:</strong><br>
                            <span class="text-success"><?php echo number_format($paid_amount, 2); ?> DH</span>
                        </div>
                        <div class="col-md-2">
                            <strong>Reste:</strong><br>
                            <span class="<?php echo ($remaining > 0) ? 'text-warning' : 'text-success'; ?>">
                                <?php echo $remaining !== null ? number_format($remaining, 2) . ' DH' : '<span class="text-muted">N/A</span>'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Progress Bar -->
    <?php if ($category_amount): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <div class="progress" style="height: 30px;">
                                <div class="progress-bar <?php echo $payment_percentage >= 100 ? 'bg-success' : 'bg-warning'; ?>" role="progressbar" style="width: <?php echo $payment_percentage; ?>%">
                                    <?php echo round($payment_percentage, 1); ?>%
                                </div>
                            </div>
                        </div>
                        <div class="ms-4">
                            <span class="fw-bold">Progression du paiement</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Payment History Table -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Historique des paiements</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($payments)): ?>
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-money-bill-wave fa-4x mb-3"></i>
                            <h5>Aucun paiement trouvé</h5>
                            <p>Il n'y a aucun paiement enregistré pour vous.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover datatable">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Catégorie</th>
                                        <th>Montant</th>
                                        <th>Échéance</th>
                                        <th>Statut</th>
                                        <th>Méthode</th>
                                        <th>Remarques</th>
                                        <th>Reçu</th>
                                        <th>Enregistré par</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                        <?php $is_overdue = $payment['status'] === 'pending' && strtotime($payment['due_date']) < time(); ?>
                                        <tr class="<?php echo $is_overdue ? 'table-danger' : ''; ?>">
                                            <td>
                                                <strong><?php echo date('d/m/Y', strtotime($payment['payment_date'])); ?></strong><br>
                                                <small class="text-muted">
                                                    <?php echo date('H:i', strtotime($payment['created_at'])); ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($payment['category_name']); ?></strong><br>
                                                <small class="text-muted"><?php echo htmlspecialchars($payment['category_description']); ?></small>
                                            </td>
                                            <td><strong><?php echo number_format($payment['amount'], 2); ?> DH</strong></td>
                                            <td><strong><?php echo date('d/m/Y', strtotime($payment['due_date'])); ?></strong><?php if ($is_overdue): ?><br><span class="badge bg-danger">En retard</span><?php endif; ?></td>
                                            <td>
                                                <?php
                                                $status_class = '';
                                                $status_icon = '';
                                                switch ($payment['status']) {
                                                    case 'paid': $status_class = 'success'; $status_icon = 'check-circle'; break;
                                                    case 'pending': $status_class = 'warning'; $status_icon = 'clock'; break;
                                                    case 'overdue': $status_class = 'danger'; $status_icon = 'exclamation-triangle'; break;
                                                    case 'cancelled': $status_class = 'secondary'; $status_icon = 'times-circle'; break;
                                                }
                                                ?>
                                                <span class="badge bg-<?php echo $status_class; ?> payment-status">
                                                    <i class="fas fa-<?php echo $status_icon; ?> me-1"></i>
                                                    <?php 
                                                    switch ($payment['status']) {
                                                        case 'paid': echo 'Payé'; break;
                                                        case 'pending': echo 'En attente'; break;
                                                        case 'overdue': echo 'En retard'; break;
                                                        case 'cancelled': echo 'Annulé'; break;
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($payment['payment_method']): ?>
                                                    <span class="badge bg-info">
                                                        <?php 
                                                        switch ($payment['payment_method']) {
                                                            case 'cash': echo 'Espèces'; break;
                                                            case 'bank_transfer': echo 'Virement'; break;
                                                            case 'online': echo 'En ligne'; break;
                                                            case 'check': echo 'Chèque'; break;
                                                            default: echo ucfirst($payment['payment_method']);
                                                        }
                                                        ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($payment['remarks']): ?>
                                                    <span title="<?php echo htmlspecialchars($payment['remarks']); ?>">
                                                        <?php echo htmlspecialchars(substr($payment['remarks'], 0, 30)) . (strlen($payment['remarks']) > 30 ? '...' : ''); ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($payment['receipt_url']): ?>
                                                    <a href="<?php echo htmlspecialchars($payment['receipt_url']); ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-external-link-alt"></i> Voir
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($payment['admin_name'] ?? 'Système'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('.datatable').DataTable({
        "order": [[0, "desc"]],
        "pageLength": 25,
        "responsive": true
    });
});
</script> 