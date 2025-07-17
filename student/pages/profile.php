<?php
// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    $errors = [];
    
    // Validation
    if (empty($first_name)) $errors[] = "Le prénom est requis";
    if (empty($last_name)) $errors[] = "Le nom de famille est requis";
    if (empty($email)) $errors[] = "L'email est requis";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Format d'email invalide";
    
    // Check if email already exists (excluding current user)
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $student['user_id']]);
        if ($stmt->fetch()) {
            $errors[] = "Cet email est déjà utilisé";
        }
    }
    
    // Update profile if no errors
    if (empty($errors)) {
        $stmt = $pdo->prepare("
            UPDATE users 
            SET first_name = ?, last_name = ?, email = ?, phone = ?, address = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?
        ");
        
        if ($stmt->execute([$first_name, $last_name, $email, $phone, $address, $student['user_id']])) {
            $success_message = "Profil mis à jour avec succès!";
            
            // Update session data
            $_SESSION['user_name'] = $first_name . ' ' . $last_name;
            
            // Refresh student data
            $stmt = $pdo->prepare("
                SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.address, u.profile_picture,
                       c.name as class_name, acs.name as session_name
                FROM students s
                JOIN users u ON s.user_id = u.id
                JOIN classes c ON s.class_id = c.id
                JOIN academic_sessions acs ON s.academic_session_id = acs.id
                WHERE s.user_id = ?
            ");
            $stmt->execute([$student['user_id']]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $errors[] = "Erreur lors de la mise à jour du profil";
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $password_errors = [];
    
    // Validation
    if (empty($current_password)) $password_errors[] = "Le mot de passe actuel est requis";
    if (empty($new_password)) $password_errors[] = "Le nouveau mot de passe est requis";
    if (strlen($new_password) < 6) $password_errors[] = "Le nouveau mot de passe doit contenir au moins 6 caractères";
    if ($new_password !== $confirm_password) $password_errors[] = "Les mots de passe ne correspondent pas";
    
    // Verify current password
    if (empty($password_errors)) {
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmt->execute([$student['user_id']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!password_verify($current_password, $user['password_hash'])) {
            $password_errors[] = "Le mot de passe actuel est incorrect";
        }
    }
    
    // Update password if no errors
    if (empty($password_errors)) {
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        
        if ($stmt->execute([$new_password_hash, $student['user_id']])) {
            $password_success = "Mot de passe modifié avec succès!";
        } else {
            $password_errors[] = "Erreur lors de la modification du mot de passe";
        }
    }
}

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_picture'])) {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['profile_picture'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        $upload_errors = [];
        
        // Validation
        if (!in_array($file['type'], $allowed_types)) {
            $upload_errors[] = "Type de fichier non autorisé. Utilisez JPG, PNG ou GIF.";
        }
        
        if ($file['size'] > $max_size) {
            $upload_errors[] = "Le fichier est trop volumineux. Taille maximale: 5MB.";
        }
        
        if (empty($upload_errors)) {
            $upload_dir = '../uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $student['user_id'] . '_' . time() . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Update database
                $stmt = $pdo->prepare("UPDATE users SET profile_picture = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                if ($stmt->execute([$filename, $student['user_id']])) {
                    $upload_success = "Photo de profil mise à jour avec succès!";
                    
                    // Refresh student data
                    $stmt = $pdo->prepare("
                        SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.address, u.profile_picture,
                               c.name as class_name, acs.name as session_name
                        FROM students s
                        JOIN users u ON s.user_id = u.id
                        JOIN classes c ON s.class_id = c.id
                        JOIN academic_sessions acs ON s.academic_session_id = acs.id
                        WHERE s.user_id = ?
                    ");
                    $stmt->execute([$student['user_id']]);
                    $student = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $upload_errors[] = "Erreur lors de la mise à jour de la base de données";
                }
            } else {
                $upload_errors[] = "Erreur lors du téléchargement du fichier";
            }
        }
    } else {
        $upload_errors[] = "Veuillez sélectionner un fichier";
    }
}
?>

<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">Mon Profil</h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <button type="button" class="btn btn-sm btn-outline-secondary btn-print">
                <i class="fas fa-print me-1"></i>
                Imprimer
            </button>
        </div>
    </div>
</div>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $success_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($password_success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $password_success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($upload_success)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i>
        <?php echo $upload_success; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($errors) && !empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($password_errors) && !empty($password_errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($password_errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (isset($upload_errors) && !empty($upload_errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <ul class="mb-0">
            <?php foreach ($upload_errors as $error): ?>
                <li><?php echo $error; ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <!-- Profile Picture Section -->
    <div class="col-lg-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-user-circle me-2"></i>
                    Photo de profil
                </h5>
            </div>
            <div class="card-body text-center">
                <img src="<?php echo $student['profile_picture'] ? '../uploads/' . $student['profile_picture'] : 'assets/images/default-avatar.png'; ?>" 
                     class="profile-avatar mb-3" alt="Profile Picture">
                
                <form method="POST" enctype="multipart/form-data" class="mt-3">
                    <div class="mb-3">
                        <label for="profile_picture" class="form-label">Changer la photo</label>
                        <input type="file" class="form-control" id="profile_picture" name="profile_picture" 
                               accept="image/jpeg,image/png,image/gif">
                        <div class="form-text">Formats acceptés: JPG, PNG, GIF. Taille max: 5MB</div>
                    </div>
                    <button type="submit" name="upload_picture" class="btn btn-primary">
                        <i class="fas fa-upload me-1"></i>
                        Télécharger
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Profile Information -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-user me-2"></i>
                    Informations personnelles
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label">Prénom *</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" 
                                   value="<?php echo htmlspecialchars($student['first_name']); ?>" required>
                            <div class="invalid-feedback">
                                Le prénom est requis.
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label">Nom de famille *</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" 
                                   value="<?php echo htmlspecialchars($student['last_name']); ?>" required>
                            <div class="invalid-feedback">
                                Le nom de famille est requis.
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?php echo htmlspecialchars($student['email']); ?>" required>
                            <div class="invalid-feedback">
                                Veuillez entrer un email valide.
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label">Téléphone</label>
                            <input type="tel" class="form-control" id="phone" name="phone" 
                                   value="<?php echo htmlspecialchars($student['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label">Adresse</label>
                        <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($student['address'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i>
                        Mettre à jour le profil
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Academic Information -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-graduation-cap me-2"></i>
                    Informations académiques
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-muted">Numéro étudiant</label>
                        <p class="form-control-plaintext"><strong><?php echo htmlspecialchars($student['student_id']); ?></strong></p>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-muted">Classe</label>
                        <p class="form-control-plaintext"><strong><?php echo htmlspecialchars($student['class_name']); ?></strong></p>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-muted">Session académique</label>
                        <p class="form-control-plaintext"><strong><?php echo htmlspecialchars($student['session_name']); ?></strong></p>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-muted">Date d'inscription</label>
                        <p class="form-control-plaintext"><strong><?php echo date('d/m/Y', strtotime($student['enrollment_date'])); ?></strong></p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-muted">Date de naissance</label>
                        <p class="form-control-plaintext">
                            <strong><?php echo $student['date_of_birth'] ? date('d/m/Y', strtotime($student['date_of_birth'])) : 'Non spécifié'; ?></strong>
                        </p>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-muted">Genre</label>
                        <p class="form-control-plaintext">
                            <strong>
                                <?php 
                                switch ($student['gender']) {
                                    case 'male': echo 'Masculin'; break;
                                    case 'female': echo 'Féminin'; break;
                                    case 'other': echo 'Autre'; break;
                                    default: echo 'Non spécifié';
                                }
                                ?>
                            </strong>
                        </p>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-muted">Contact d'urgence</label>
                        <p class="form-control-plaintext">
                            <strong><?php echo htmlspecialchars($student['emergency_contact'] ?? 'Non spécifié'); ?></strong>
                        </p>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-muted">Statut</label>
                        <p class="form-control-plaintext">
                            <span class="badge bg-<?php echo $student['is_active'] ? 'success' : 'danger'; ?>">
                                <?php echo $student['is_active'] ? 'Actif' : 'Inactif'; ?>
                            </span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Change Password -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-lock me-2"></i>
                    Changer le mot de passe
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="current_password" class="form-label">Mot de passe actuel *</label>
                            <input type="password" class="form-control" id="current_password" name="current_password" required>
                            <div class="invalid-feedback">
                                Le mot de passe actuel est requis.
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="new_password" class="form-label">Nouveau mot de passe *</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" 
                                   minlength="6" required>
                            <div class="invalid-feedback">
                                Le nouveau mot de passe doit contenir au moins 6 caractères.
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="confirm_password" class="form-label">Confirmer le mot de passe *</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                            <div class="invalid-feedback">
                                Veuillez confirmer le nouveau mot de passe.
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="change_password" class="btn btn-warning">
                        <i class="fas fa-key me-1"></i>
                        Changer le mot de passe
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Account Statistics -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>
                    Statistiques du compte
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <div class="text-center">
                            <h4 class="text-primary"><?php echo date('d/m/Y', strtotime($student['created_at'])); ?></h4>
                            <p class="text-muted">Date de création du compte</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center">
                            <h4 class="text-success"><?php echo $student['last_login'] ? date('d/m/Y H:i', strtotime($student['last_login'])) : 'Jamais'; ?></h4>
                            <p class="text-muted">Dernière connexion</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center">
                            <h4 class="text-info"><?php echo date('d/m/Y', strtotime($student['updated_at'])); ?></h4>
                            <p class="text-muted">Dernière mise à jour</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="text-center">
                            <h4 class="text-warning"><?php echo $student['is_active'] ? 'Actif' : 'Inactif'; ?></h4>
                            <p class="text-muted">Statut du compte</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    var newPassword = document.getElementById('new_password').value;
    var confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('Les mots de passe ne correspondent pas');
    } else {
        this.setCustomValidity('');
    }
});

document.getElementById('new_password').addEventListener('input', function() {
    var confirmPassword = document.getElementById('confirm_password').value;
    if (confirmPassword && this.value !== confirmPassword) {
        document.getElementById('confirm_password').setCustomValidity('Les mots de passe ne correspondent pas');
    } else {
        document.getElementById('confirm_password').setCustomValidity('');
    }
});
</script> 