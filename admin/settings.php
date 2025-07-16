<?php
$page_title = "Platform Settings";
require_once 'includes/header.php';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_settings':
                $logo_url = trim($_POST['logo_url']);
                $primary_color = trim($_POST['primary_color']);
                $secondary_color = trim($_POST['secondary_color']);
                $home_page_content = trim($_POST['home_page_content']);
                $about_us_content = trim($_POST['about_us_content']);
                
                $stmt = $pdo->prepare("UPDATE platform_settings SET logo_url = ?, primary_color = ?, secondary_color = ?, home_page_content = ?, about_us_content = ? WHERE id = 1");
                if ($stmt->execute([$logo_url, $primary_color, $secondary_color, $home_page_content, $about_us_content])) {
                    $success_message = "Platform settings updated successfully!";
                } else {
                    $error_message = "Error updating platform settings.";
                }
                break;
        }
    }
}

// Get current settings
$stmt = $pdo->prepare("SELECT * FROM platform_settings WHERE id = 1");
$stmt->execute();
$settings = $stmt->fetch();

// If no settings exist, create default ones
if (!$settings) {
    $stmt = $pdo->prepare("INSERT INTO platform_settings (logo_url, primary_color, secondary_color, home_page_content, about_us_content) VALUES ('/assets/images/logo.png', '#007bff', '#6c757d', 'Welcome to Scratch E-School', 'About Scratch E-School')");
    $stmt->execute();
    $settings = [
        'logo_url' => '/assets/images/logo.png',
        'primary_color' => '#007bff',
        'secondary_color' => '#6c757d',
        'home_page_content' => 'Welcome to Scratch E-School',
        'about_us_content' => 'About Scratch E-School'
    ];
}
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
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Platform Settings</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="logo_url" class="form-label">Logo URL</label>
                                <input type="text" class="form-control" id="logo_url" name="logo_url" 
                                       value="<?php echo htmlspecialchars($settings['logo_url']); ?>">
                                <small class="form-text text-muted">Path to your logo image (e.g., /assets/images/logo.png)</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="primary_color" class="form-label">Primary Color</label>
                                <input type="color" class="form-control form-control-color" id="primary_color" name="primary_color" 
                                       value="<?php echo htmlspecialchars($settings['primary_color']); ?>" title="Choose primary color">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="secondary_color" class="form-label">Secondary Color</label>
                                <input type="color" class="form-control form-control-color" id="secondary_color" name="secondary_color" 
                                       value="<?php echo htmlspecialchars($settings['secondary_color']); ?>" title="Choose secondary color">
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="home_page_content" class="form-label">Home Page Content</label>
                        <textarea class="form-control" id="home_page_content" name="home_page_content" rows="4"><?php echo htmlspecialchars($settings['home_page_content']); ?></textarea>
                        <small class="form-text text-muted">This content will be displayed on the main home page</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="about_us_content" class="form-label">About Us Content</label>
                        <textarea class="form-control" id="about_us_content" name="about_us_content" rows="6"><?php echo htmlspecialchars($settings['about_us_content']); ?></textarea>
                        <small class="form-text text-muted">This content will be displayed on the about us page</small>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Update Settings</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Preview</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-3">
                    <?php if ($settings['logo_url']): ?>
                        <img src="<?php echo htmlspecialchars($settings['logo_url']); ?>" alt="Logo" class="img-fluid" style="max-height: 100px;">
                    <?php else: ?>
                        <div class="bg-light p-3 rounded">
                            <i class="fas fa-image fa-3x text-muted"></i>
                            <p class="mt-2 text-muted">No logo set</p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="mb-3">
                    <strong>Primary Color:</strong>
                    <div class="d-flex align-items-center mt-1">
                        <div class="color-preview me-2" style="width: 30px; height: 30px; background-color: <?php echo htmlspecialchars($settings['primary_color']); ?>; border-radius: 4px;"></div>
                        <code><?php echo htmlspecialchars($settings['primary_color']); ?></code>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Secondary Color:</strong>
                    <div class="d-flex align-items-center mt-1">
                        <div class="color-preview me-2" style="width: 30px; height: 30px; background-color: <?php echo htmlspecialchars($settings['secondary_color']); ?>; border-radius: 4px;"></div>
                        <code><?php echo htmlspecialchars($settings['secondary_color']); ?></code>
                    </div>
                </div>
                
                <div class="mb-3">
                    <strong>Home Page Content Preview:</strong>
                    <div class="border rounded p-2 mt-1 bg-light" style="max-height: 100px; overflow-y: auto;">
                        <small><?php echo htmlspecialchars(substr($settings['home_page_content'], 0, 100)); ?><?php echo strlen($settings['home_page_content']) > 100 ? '...' : ''; ?></small>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card mt-3">
            <div class="card-header">
                <h5 class="mb-0">System Information</h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>PHP Version:</strong> <?php echo PHP_VERSION; ?>
                </div>
                <div class="mb-2">
                    <strong>Database:</strong> MySQL
                </div>
                <div class="mb-2">
                    <strong>Server:</strong> <?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?>
                </div>
                <div class="mb-2">
                    <strong>Last Updated:</strong> <?php echo $settings['updated_at'] ? date('M j, Y H:i', strtotime($settings['updated_at'])) : 'Never'; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Live preview of color changes
document.getElementById('primary_color').addEventListener('change', function() {
    document.querySelector('.color-preview').style.backgroundColor = this.value;
});

document.getElementById('secondary_color').addEventListener('change', function() {
    document.querySelectorAll('.color-preview')[1].style.backgroundColor = this.value;
});
</script>

<?php require_once 'includes/footer.php'; ?> 