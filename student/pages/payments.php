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

// Calculate payment statistics
$total_payments = count($payments);
$total_amount = array_sum(array_column($payments, 'amount'));
$paid_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'paid' ? $payment['amount'] : 0;
}, $payments));
$pending_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'pending' ? $payment['amount'] : 0;
}, $payments));
$overdue_amount = array_sum(array_map(function($payment) {
    return $payment['status'] === 'overdue' ? $payment['amount'] : 0;
}, $payments));

$payment_percentage = $total_amount > 0 ? ($paid_amount / $total_amount) * 100 : 0;

// Get payments by category
$payments_by_category = [];
foreach ($payments as $payment) {
    $category = $payment['category_name'];
    if (!isset($payments_by_category[$category])) {
        $payments_by_category[$category] = [
            'total' => 0,
            'paid' => 0,
            'pending' => 0,
            'overdue' => 0,
            'count' => 0
        ];
    }
    $payments_by_category[$category]['total'] += $payment['amount'];
    $payments_by_category[$category]['count']++;
    if ($payment['status'] === 'paid') {
        $payments_by_category[$category]['paid'] += $payment['amount'];
    } elseif ($payment['status'] === 'pending') {
        $payments_by_category[$category]['pending'] += $payment['amount'];
    } elseif ($payment['status'] === 'overdue') {
        $payments_by_category[$category]['overdue'] += $payment['amount'];
    }
}

// Calculate percentage for each category
foreach ($payments_by_category as $category => &$data) {
    $data['percentage'] = $data['total'] > 0 ? ($data['paid'] / $data['total']) * 100 : 0;
}

// Get recent payments (last 30 days)
$recent_payments = array_filter($payments, function($payment) {
    return strtotime($payment['payment_date']) >= strtotime('-30 days');
});

// Filter payments
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filtered_payments = $payments;

if ($filter === 'recent') {
    $filtered_payments = $recent_payments;
} elseif ($filter === 'paid') {
    $filtered_payments = array_filter($payments, function($payment) {
        return $payment['status'] === 'paid';
    });
} elseif ($filter === 'pending') {
    $filtered_payments = array_filter($payments, function($payment) {
        return $payment['status'] === 'pending';
    });
} elseif ($filter === 'overdue') {
    $filtered_payments = array_filter($payments, function($payment) {
        return $payment['status'] === 'overdue';
    });
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Paiements</h1>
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

<!-- Payment Statistics -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo number_format($total_amount, 2); ?> DH</div>
                    <div class="stats-label">Total facturé</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card success">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo round($payment_percentage, 1); ?>%</div>
                    <div class="stats-label">Taux de paiement</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card warning">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo number_format($paid_amount, 2); ?> DH</div>
                    <div class="stats-label">Payé</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="stats-card info">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="stats-number"><?php echo number_format($pending_amount + $overdue_amount, 2); ?> DH</div>
                    <div class="stats-label">En attente</div>
                </div>
                <div class="stats-icon">
                    <i class="fas fa-clock"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payment Overview -->
<div class="row mb-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>
                    Paiements par catégorie
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($payments_by_category)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="fas fa-chart-bar fa-3x mb-3"></i>
                        <p>Aucun paiement disponible</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Catégorie</th>
                                    <th>Total</th>
                                    <th>Payé</th>
                                    <th>En attente</th>
                                    <th>En retard</th>
                                    <th>Taux</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments_by_category as $category => $data): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($category); ?></strong><br>
                                            <small class="text-muted"><?php echo $data['count']; ?> paiements</small>
                                        </td>
                                        <td>
                                            <strong><?php echo number_format($data['total'], 2); ?> DH</strong>
                                        </td>
                                        <td>
                                            <span class="badge bg-success"><?php echo number_format($data['paid'], 2); ?> DH</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning"><?php echo number_format($data['pending'], 2); ?> DH</span>
                                        </td>
                                        <td>
                                            <span class="badge bg-danger"><?php echo number_format($data['overdue'], 2); ?> DH</span>
                                        </td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-<?php 
                                                    if ($data['percentage'] >= 90) echo 'success';
                                                    elseif ($data['percentage'] >= 75) echo 'info';
                                                    elseif ($data['percentage'] >= 50) echo 'warning';
                                                    else echo 'danger';
                                                ?>" role="progressbar" 
                                                     style="width: <?php echo $data['percentage']; ?>%"
                                                     aria-valuenow="<?php echo $data['percentage']; ?>" 
                                                     aria-valuemin="0" aria-valuemax="100">
                                                    <?php echo round($data['percentage'], 1); ?>%
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-pie me-2"></i>
                    Répartition
                </h5>
            </div>
            <div class="card-body">
                <canvas id="paymentChart" width="300" height="300"></canvas>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Payé</span>
                        <span class="badge bg-success"><?php echo number_format($paid_amount, 2); ?> DH</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>En attente</span>
                        <span class="badge bg-warning"><?php echo number_format($pending_amount, 2); ?> DH</span>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span>En retard</span>
                        <span class="badge bg-danger"><?php echo number_format($overdue_amount, 2); ?> DH</span>
                    </div>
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
                    <a href="?page=payments&filter=all" 
                       class="btn btn-<?php echo $filter === 'all' ? 'primary' : 'outline-primary'; ?>">
                        <i class="fas fa-list me-1"></i>
                        Tous (<?php echo $total_payments; ?>)
                    </a>
                    <a href="?page=payments&filter=recent" 
                       class="btn btn-<?php echo $filter === 'recent' ? 'success' : 'outline-success'; ?>">
                        <i class="fas fa-clock me-1"></i>
                        Récents (<?php echo count($recent_payments); ?>)
                    </a>
                    <a href="?page=payments&filter=paid" 
                       class="btn btn-<?php echo $filter === 'paid' ? 'warning' : 'outline-warning'; ?>">
                        <i class="fas fa-check me-1"></i>
                        Payés (<?php echo count(array_filter($payments, function($p) { return $p['status'] === 'paid'; })); ?>)
                    </a>
                    <a href="?page=payments&filter=pending" 
                       class="btn btn-<?php echo $filter === 'pending' ? 'info' : 'outline-info'; ?>">
                        <i class="fas fa-clock me-1"></i>
                        En attente (<?php echo count(array_filter($payments, function($p) { return $p['status'] === 'pending'; })); ?>)
                    </a>
                    <a href="?page=payments&filter=overdue" 
                       class="btn btn-<?php echo $filter === 'overdue' ? 'danger' : 'outline-danger'; ?>">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        En retard (<?php echo count(array_filter($payments, function($p) { return $p['status'] === 'overdue'; })); ?>)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Payments List -->
<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <i class="fas fa-list me-2"></i>
            Détail des paiements
        </h5>
    </div>
    <div class="card-body">
        <?php if (empty($filtered_payments)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-money-bill-wave fa-4x mb-3"></i>
                <h5>Aucun paiement trouvé</h5>
                <p>Il n'y a aucun paiement correspondant aux critères sélectionnés.</p>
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
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($filtered_payments as $payment): ?>
                            <?php 
                            $is_overdue = $payment['status'] === 'pending' && strtotime($payment['due_date']) < time();
                            ?>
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
                                <td>
                                    <strong><?php echo number_format($payment['amount'], 2); ?> DH</strong>
                                </td>
                                <td>
                                    <strong><?php echo date('d/m/Y', strtotime($payment['due_date'])); ?></strong>
                                    <?php if ($is_overdue): ?>
                                        <br><span class="badge bg-danger">En retard</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    $status_icon = '';
                                    switch ($payment['status']) {
                                        case 'paid':
                                            $status_class = 'success';
                                            $status_icon = 'check-circle';
                                            break;
                                        case 'pending':
                                            $status_class = 'warning';
                                            $status_icon = 'clock';
                                            break;
                                        case 'overdue':
                                            $status_class = 'danger';
                                            $status_icon = 'exclamation-triangle';
                                            break;
                                        case 'cancelled':
                                            $status_class = 'secondary';
                                            $status_icon = 'times-circle';
                                            break;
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
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-primary" 
                                                data-bs-toggle="modal" data-bs-target="#paymentModal<?php echo $payment['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($payment['receipt_url']): ?>
                                            <a href="<?php echo htmlspecialchars($payment['receipt_url']); ?>" 
                                               target="_blank" class="btn btn-outline-success">
                                                <i class="fas fa-receipt"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Payment Detail Modals -->
<?php foreach ($filtered_payments as $payment): ?>
    <div class="modal fade" id="paymentModal<?php echo $payment['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-money-bill-wave me-2"></i>
                        Détails du paiement
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Informations générales</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Catégorie:</strong></td>
                                    <td><?php echo htmlspecialchars($payment['category_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Description:</strong></td>
                                    <td><?php echo htmlspecialchars($payment['category_description']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Montant:</strong></td>
                                    <td><strong><?php echo number_format($payment['amount'], 2); ?> DH</strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Date de paiement:</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($payment['payment_date'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Échéance:</strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($payment['due_date'])); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Statut et méthode</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Statut:</strong></td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        switch ($payment['status']) {
                                            case 'paid': $status_class = 'success'; break;
                                            case 'pending': $status_class = 'warning'; break;
                                            case 'overdue': $status_class = 'danger'; break;
                                            case 'cancelled': $status_class = 'secondary'; break;
                                        }
                                        ?>
                                        <span class="badge bg-<?php echo $status_class; ?>">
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
                                </tr>
                                <tr>
                                    <td><strong>Méthode:</strong></td>
                                    <td>
                                        <?php if ($payment['payment_method']): ?>
                                            <?php 
                                            switch ($payment['payment_method']) {
                                                case 'cash': echo 'Espèces'; break;
                                                case 'bank_transfer': echo 'Virement bancaire'; break;
                                                case 'online': echo 'Paiement en ligne'; break;
                                                case 'check': echo 'Chèque'; break;
                                                default: echo ucfirst($payment['payment_method']);
                                            }
                                            ?>
                                        <?php else: ?>
                                            <span class="text-muted">Non spécifié</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php if ($payment['transaction_id']): ?>
                                <tr>
                                    <td><strong>Transaction ID:</strong></td>
                                    <td><code><?php echo htmlspecialchars($payment['transaction_id']); ?></code></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td><strong>Enregistré par:</strong></td>
                                    <td><?php echo htmlspecialchars($payment['admin_name'] ?? 'Système'); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <?php if ($payment['remarks']): ?>
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6>Remarques</h6>
                                <div class="alert alert-info">
                                    <?php echo nl2br(htmlspecialchars($payment['remarks'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($payment['receipt_url']): ?>
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6>Reçu</h6>
                                <a href="<?php echo htmlspecialchars($payment['receipt_url']); ?>" 
                                   target="_blank" class="btn btn-success">
                                    <i class="fas fa-receipt me-1"></i>
                                    Voir le reçu
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                    <?php if ($payment['receipt_url']): ?>
                        <a href="<?php echo htmlspecialchars($payment['receipt_url']); ?>" 
                           target="_blank" class="btn btn-success">
                            <i class="fas fa-download me-1"></i>
                            Télécharger le reçu
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Chart.js for visualizations -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Payment distribution chart
const paymentCtx = document.getElementById('paymentChart');
if (paymentCtx) {
    new Chart(paymentCtx, {
        type: 'doughnut',
        data: {
            labels: ['Payé', 'En attente', 'En retard'],
            datasets: [{
                data: [
                    <?php echo $paid_amount; ?>,
                    <?php echo $pending_amount; ?>,
                    <?php echo $overdue_amount; ?>
                ],
                backgroundColor: ['#28a745', '#ffc107', '#dc3545']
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
</script> 