<?php
$page_title = "Platform Settings";
require_once 'includes/header.php';

// Get current settings first
$stmt = $pdo->prepare("SELECT * FROM platform_settings WHERE id = 1");
$stmt->execute();
$settings = $stmt->fetch();

// If no settings exist, create default ones
if (!$settings) {
    $stmt = $pdo->prepare("
        INSERT INTO platform_settings (
            school_name, school_tagline, logo_url, primary_color, secondary_color, 
            home_page_content, about_us_content, contact_address, contact_phone, 
            contact_email, contact_email_support
        ) VALUES (
            'WEUL E-School', 'Empowering education through technology', '/assets/images/logo.png', 
            '#007bff', '#6c757d', 'Welcome to WEUL E-School', 'About WEUL E-School',
            '123 Education Street, Learning City, LC 12345', '+1 (555) 123-4567', 
            'info@weul.com', 'support@weul.com'
        )
    ");
    $stmt->execute();
    $settings = [
        'school_name' => 'WEUL E-School',
        'school_tagline' => 'Empowering education through technology',
        'logo_url' => '/assets/images/logo.png',
        'primary_color' => '#007bff',
        'secondary_color' => '#6c757d',
        'home_page_content' => 'Welcome to WEUL E-School',
        'about_us_content' => 'About WEUL E-School',
        'contact_address' => '123 Education Street, Learning City, LC 12345',
        'contact_phone' => '+1 (555) 123-4567',
        'contact_email' => 'info@weul.com',
        'contact_email_support' => 'support@weul.com'
    ];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_settings':
                $school_name = trim($_POST['school_name']);
                $school_tagline = trim($_POST['school_tagline']);
                $primary_color = trim($_POST['primary_color']);
                $secondary_color = trim($_POST['secondary_color']);
                $home_page_content = trim($_POST['home_page_content']);
                $about_us_content = trim($_POST['about_us_content']);
                $contact_address = trim($_POST['contact_address']);
                $contact_phone = trim($_POST['contact_phone']);
                $contact_email = trim($_POST['contact_email']);
                $contact_email_support = trim($_POST['contact_email_support']);
                
                // Handle logo upload
                $logo_url = $settings['logo_url'] ?? '/assets/images/logo.png'; // Keep existing if no new upload
                if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = '../assets/images/';
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($upload_dir)) {
                        if (!mkdir($upload_dir, 0755, true)) {
                            $error_message = "Failed to create upload directory.";
                            break;
                        }
                    }
                    
                    // Validate file size (2MB max)
                    if ($_FILES['logo']['size'] > 2 * 1024 * 1024) {
                        $error_message = "Logo file is too large. Maximum size is 2MB.";
                        break;
                    }
                    
                    $file_extension = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                    
                    if (!in_array($file_extension, $allowed_extensions)) {
                        $error_message = "Invalid file type. Allowed types: JPG, PNG, GIF, WebP.";
                        break;
                    }
                    
                    $new_filename = 'logo_' . time() . '.' . $file_extension;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_path)) {
                        // Store the web-accessible path using PHP script
                        $logo_url = '/Scratch_Eschoo/serve_logo.php?file=' . urlencode($new_filename);
                    } else {
                        $error_message = "Failed to upload logo file.";
                        break;
                    }
                }
                
                $stmt = $pdo->prepare("
                    UPDATE platform_settings SET 
                        school_name = ?, school_tagline = ?, logo_url = ?, primary_color = ?, 
                        secondary_color = ?, home_page_content = ?, about_us_content = ?,
                        contact_address = ?, contact_phone = ?, contact_email = ?, contact_email_support = ?,
                        updated_at = NOW() 
                    WHERE id = 1
                ");
                if ($stmt->execute([$school_name, $school_tagline, $logo_url, $primary_color, $secondary_color, 
                                   $home_page_content, $about_us_content, $contact_address, $contact_phone, 
                                   $contact_email, $contact_email_support])) {
                    $success_message = "Platform settings updated successfully!";
                    // Refresh settings
                    $stmt = $pdo->prepare("SELECT * FROM platform_settings WHERE id = 1");
                    $stmt->execute();
                    $settings = $stmt->fetch();
                } else {
                    $error_message = "Error updating platform settings.";
                }
                break;
        }
    }
}
?>

<!-- Success/Error Messages -->
<?php if (isset($success_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: '<?php echo htmlspecialchars($success_message); ?>',
                    confirmButtonColor: 'var(--primary-color)'
                });
            } else {
                alert('<?php echo htmlspecialchars($success_message); ?>');
            }
        });
    </script>
<?php endif; ?>

<?php if (isset($error_message)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: '<?php echo htmlspecialchars($error_message); ?>',
                    confirmButtonColor: 'var(--primary-color)'
                });
            } else {
                alert('<?php echo htmlspecialchars($error_message); ?>');
            }
        });
    </script>
<?php endif; ?>

<!-- Enhanced Responsive Content Section -->
<div class="row g-3 g-md-4">
    <div class="col-12 mb-3 mb-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
            <h4 class="mb-2 mb-sm-0 fw-bold text-dark">
                <i class="fas fa-cogs me-2 text-primary"></i>Platform Settings
            </h4>
        </div>
    </div>
    
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header p-3 p-md-4 bg-transparent">
                <h5 class="mb-0 fw-bold"><i class="fas fa-cogs me-2"></i>Platform Settings</h5>
            </div>
            <div class="card-body p-3 p-md-4">
                <!-- Enhanced Responsive Navigation Pills -->
                <ul class="nav nav-pills mb-4 flex-column flex-sm-row" id="settingsTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="general-tab" data-bs-toggle="pill" data-bs-target="#general" type="button" role="tab">
                            <i class="fas fa-home me-2"></i>
                            <span class="d-none d-sm-inline">General</span>
                            <span class="d-sm-none">General</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="appearance-tab" data-bs-toggle="pill" data-bs-target="#appearance" type="button" role="tab">
                            <i class="fas fa-palette me-2"></i>
                            <span class="d-none d-sm-inline">Appearance</span>
                            <span class="d-sm-none">Style</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="content-tab" data-bs-toggle="pill" data-bs-target="#content" type="button" role="tab">
                            <i class="fas fa-file-alt me-2"></i>
                            <span class="d-none d-sm-inline">Content</span>
                            <span class="d-sm-none">Content</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="contact-tab" data-bs-toggle="pill" data-bs-target="#contact" type="button" role="tab">
                            <i class="fas fa-address-book me-2"></i>
                            <span class="d-none d-sm-inline">Contact</span>
                            <span class="d-sm-none">Contact</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="preview-tab" data-bs-toggle="pill" data-bs-target="#preview" type="button" role="tab">
                            <i class="fas fa-eye me-2"></i>
                            <span class="d-none d-sm-inline">Preview</span>
                            <span class="d-sm-none">Preview</span>
                        </button>
                    </li>
                </ul>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update_settings">
                    
                    <div class="tab-content" id="settingsTabContent">
                        <!-- Enhanced Responsive General Settings Tab -->
                        <div class="tab-pane fade show active" id="general" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="school_name" class="form-label form-label-sm fw-bold">School Name</label>
                                    <input type="text" class="form-control form-control-sm" id="school_name" name="school_name" 
                                           value="<?php echo htmlspecialchars($settings['school_name'] ?? ''); ?>" 
                                           placeholder="Enter school name" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="school_tagline" class="form-label form-label-sm fw-bold">School Tagline</label>
                                    <input type="text" class="form-control form-control-sm" id="school_tagline" name="school_tagline" 
                                           value="<?php echo htmlspecialchars($settings['school_tagline'] ?? ''); ?>"
                                           placeholder="Enter school tagline">
                                </div>
                            </div>
                            
                            <div class="mt-3">
                                <label for="logo" class="form-label form-label-sm fw-bold">Logo Upload</label>
                                <input type="file" class="form-control form-control-sm" id="logo" name="logo" accept="image/*">
                                <small class="form-text text-muted">Upload a new logo (JPG, PNG, GIF, WebP). Max size: 2MB</small>
                            </div>
                            
                            <?php if ($settings['logo_url']): ?>
                                <div class="mt-3">
                                    <label class="form-label form-label-sm fw-bold">Current Logo</label>
                                    <div>
                                        <img src="<?php echo htmlspecialchars($settings['logo_url']); ?>" 
                                             alt="Current Logo" class="logo-preview" 
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                        <div style="display:none; padding: 10px; background: #f8f9fa; border: 1px dashed #dee2e6; border-radius: 4px; text-align: center; color: #6c757d;">
                                            <i class="fas fa-image fa-2x mb-2"></i><br>
                                            <small>Logo not found: <?php echo htmlspecialchars($settings['logo_url']); ?></small>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Enhanced Responsive Appearance Settings Tab -->
                        <div class="tab-pane fade" id="appearance" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="primary_color" class="form-label form-label-sm fw-bold">Primary Color</label>
                                    <input type="color" class="form-control form-control-color" id="primary_color" name="primary_color" 
                                           value="<?php echo htmlspecialchars($settings['primary_color']); ?>" title="Choose primary color">
                                </div>
                                <div class="col-12 col-md-6">
                                    <label for="secondary_color" class="form-label form-label-sm fw-bold">Secondary Color</label>
                                    <input type="color" class="form-control form-control-color" id="secondary_color" name="secondary_color" 
                                           value="<?php echo htmlspecialchars($settings['secondary_color']); ?>" title="Choose secondary color">
                                </div>
                            </div>
                            
                            <div class="row g-3 mt-3">
                                <div class="col-12 col-md-6">
                                    <strong class="fw-bold">Primary Color Preview:</strong>
                                    <div class="d-flex align-items-center mt-2">
                                        <div class="color-preview-box me-2" style="background-color: <?php echo htmlspecialchars($settings['primary_color']); ?>;"></div>
                                        <code class="text-muted small"><?php echo htmlspecialchars($settings['primary_color']); ?></code>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6">
                                    <strong class="fw-bold">Secondary Color Preview:</strong>
                                    <div class="d-flex align-items-center mt-2">
                                        <div class="color-preview-box me-2" style="background-color: <?php echo htmlspecialchars($settings['secondary_color']); ?>;"></div>
                                        <code class="text-muted small"><?php echo htmlspecialchars($settings['secondary_color']); ?></code>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Enhanced Responsive Content Settings Tab -->
                        <div class="tab-pane fade" id="content" role="tabpanel">
                            <div class="mb-3">
                                <label for="home_page_content" class="form-label form-label-sm fw-bold">Hero Section Content</label>
                                <textarea class="form-control form-control-sm" id="home_page_content" name="home_page_content" 
                                          rows="4" placeholder="Enter hero section content"><?php echo htmlspecialchars($settings['home_page_content'] ?? ''); ?></textarea>
                                <small class="form-text text-muted">This content will be displayed in the hero section of the home page</small>
                            </div>
                            
                            <div class="mb-3">
                                <label for="about_us_content" class="form-label form-label-sm fw-bold">About Us Content</label>
                                <textarea class="form-control form-control-sm" id="about_us_content" name="about_us_content" 
                                          rows="6" placeholder="Enter about us content"><?php echo htmlspecialchars($settings['about_us_content'] ?? ''); ?></textarea>
                                <small class="form-text text-muted">This content will be displayed in the about us section</small>
                            </div>
                        </div>

                        <!-- Enhanced Responsive Contact Settings Tab -->
                        <div class="tab-pane fade" id="contact" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label for="contact_address" class="form-label form-label-sm fw-bold">Contact Address</label>
                                    <textarea class="form-control form-control-sm" id="contact_address" name="contact_address" 
                                              rows="2" placeholder="Enter contact address"><?php echo htmlspecialchars($settings['contact_address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="row g-3 mt-3">
                                <div class="col-12 col-md-4">
                                    <label for="contact_phone" class="form-label form-label-sm fw-bold">Contact Phone</label>
                                    <input type="text" class="form-control form-control-sm" id="contact_phone" name="contact_phone" 
                                           value="<?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?>"
                                           placeholder="Enter contact phone">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="contact_email" class="form-label form-label-sm fw-bold">Contact Email</label>
                                    <input type="email" class="form-control form-control-sm" id="contact_email" name="contact_email" 
                                           value="<?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?>"
                                           placeholder="Enter contact email">
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="contact_email_support" class="form-label form-label-sm fw-bold">Support Email</label>
                                    <input type="email" class="form-control form-control-sm" id="contact_email_support" name="contact_email_support" 
                                           value="<?php echo htmlspecialchars($settings['contact_email_support'] ?? ''); ?>"
                                           placeholder="Enter support email">
                                </div>
                            </div>
                        </div>

                        <!-- Enhanced Responsive Preview Tab -->
                        <div class="tab-pane fade" id="preview" role="tabpanel">
                            <div class="preview-section">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-lg-6">
                                        <h1 class="display-6 fw-bold mb-3"><?php echo htmlspecialchars($settings['school_name'] ?? 'Scratch E-School'); ?></h1>
                                        <p class="lead mb-4"><?php echo htmlspecialchars($settings['home_page_content'] ?? 'Welcome to Scratch E-School'); ?></p>
                                        <div class="d-flex gap-3 flex-wrap">
                                            <button class="btn btn-light btn-sm">Get Started</button>
                                            <button class="btn btn-outline-light btn-sm">Learn More</button>
                                        </div>
                                    </div>
                                    <div class="col-12 col-lg-6 text-center">
                                        <?php if ($settings['logo_url']): ?>
                                            <img src="<?php echo htmlspecialchars($settings['logo_url']); ?>" 
                                                  alt="Logo" class="logo-preview"
                                                  onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                            <i class="fas fa-graduation-cap" style="font-size: 4rem; opacity: 0.8; display: none;"></i>
                                        <?php else: ?>
                                            <i class="fas fa-graduation-cap" style="font-size: 4rem; opacity: 0.8;"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row g-3 mt-3">
                                <div class="col-12 col-md-4">
                                    <div class="card shadow-sm">
                                        <div class="card-body text-center p-3 p-md-4">
                                            <h6 class="fw-bold">Contact Information</h6>
                                            <p class="small mb-1"><?php echo htmlspecialchars($settings['contact_address'] ?? ''); ?></p>
                                            <p class="small mb-1"><?php echo htmlspecialchars($settings['contact_phone'] ?? ''); ?></p>
                                            <p class="small mb-0"><?php echo htmlspecialchars($settings['contact_email'] ?? ''); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-8">
                                    <div class="card shadow-sm">
                                        <div class="card-body p-3 p-md-4">
                                            <h6 class="fw-bold">About Us Preview</h6>
                                            <p class="small"><?php echo htmlspecialchars(substr($settings['about_us_content'] ?? '', 0, 200)); ?><?php echo strlen($settings['about_us_content'] ?? '') > 200 ? '...' : ''; ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg-md">
                            <i class="fas fa-save me-2"></i>
                            <span class="d-none d-sm-inline">Update Settings</span>
                            <span class="d-sm-none">Save</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Enhanced Responsive CSS Styles -->
<style>
    /* Mobile-first responsive utilities */
    .btn-lg-md {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }
    
    @media (min-width: 768px) {
        .btn-lg-md {
            padding: 0.75rem 1.5rem;
            font-size: 1rem;
        }
    }
    
    /* Enhanced responsive styles for settings */
    .nav-pills {
        gap: 0.5rem;
    }
    
    .nav-pills .nav-link {
        font-size: 0.875rem;
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        white-space: nowrap;
        transition: all 0.2s ease;
    }
    
    .nav-pills .nav-link.active {
        background-color: var(--primary-color);
        color: white;
        box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
    }
    
    .nav-pills .nav-link:hover:not(.active) {
        background-color: rgba(0, 123, 255, 0.1);
        color: var(--primary-color);
    }
    
    /* Form controls responsive styling */
    .form-control-color {
        height: calc(1.5em + 0.75rem + 2px);
        padding: 0.25rem 0.5rem;
        border-radius: 0.375rem;
        border: 1px solid #dee2e6;
        transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
    }
    
    .form-control-color:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    
    /* Color preview boxes */
    .color-preview-box {
        width: 40px;
        height: 40px;
        border-radius: 0.375rem;
        border: 2px solid #dee2e6;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    
    .color-preview-box:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    /* Logo preview */
    .logo-preview {
        max-height: 80px;
        max-width: 200px;
        object-fit: contain;
        border-radius: 0.5rem;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s ease;
    }
    
    .logo-preview:hover {
        transform: scale(1.02);
    }
    
    /* Preview section */
    .preview-section {
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        color: white;
        padding: 1.5rem;
        border-radius: 0.75rem;
        margin-bottom: 1rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    @media (min-width: 768px) {
        .preview-section {
            padding: 2rem;
        }
    }
    
    /* Tab content responsive */
    .tab-pane {
        animation: fadeIn 0.3s ease-in-out;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    /* Form labels and inputs */
    .form-label {
        font-weight: 600;
        color: #495057;
        margin-bottom: 0.5rem;
    }
    
    .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    }
    
    /* Card enhancements */
    .card {
        border: 1px solid rgba(0, 0, 0, 0.125);
        transition: all 0.2s ease;
    }
    
    .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
    }
    
    /* Button enhancements */
    .btn {
        border-radius: 0.5rem;
        font-weight: 500;
        transition: all 0.2s ease;
    }
    
    .btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
    }
    
    /* Responsive spacing */
    @media (max-width: 767.98px) {
        .nav-pills .nav-link {
            font-size: 0.8rem;
            padding: 0.4rem 0.8rem;
        }
        
        .preview-section h1 {
            font-size: 1.5rem;
        }
        
        .preview-section .lead {
            font-size: 1rem;
        }
        
        .color-preview-box {
            width: 35px;
            height: 35px;
        }
        
        .logo-preview {
            max-height: 60px;
            max-width: 150px;
        }
    }
    
    /* Enhanced mobile experience */
    @media (max-width: 575.98px) {
        .nav-pills {
            flex-direction: column;
            align-items: stretch;
        }
        
        .nav-pills .nav-link {
            text-align: center;
            margin-bottom: 0.25rem;
        }
        
        .preview-section {
            padding: 1rem;
            text-align: center;
        }
        
        .preview-section .row {
            text-align: center;
        }
        
        .preview-section .d-flex {
            justify-content: center;
        }
    }
    
    /* Accessibility improvements */
    .form-control:focus,
    .form-control-color:focus,
    .btn:focus {
        outline: none;
    }
    
    /* Smooth transitions */
    * {
        transition: color 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const primaryColorInput = document.getElementById('primary_color');
    const secondaryColorInput = document.getElementById('secondary_color');

    // Get the preview boxes
    const colorPreviewBoxes = document.querySelectorAll('.color-preview-box');
    const primaryPreviewBox = colorPreviewBoxes[0];
    const secondaryPreviewBox = colorPreviewBoxes[1];

    // Update primary color preview and code
    if (primaryColorInput && primaryPreviewBox) {
        primaryColorInput.addEventListener('input', function() {
            primaryPreviewBox.style.backgroundColor = this.value;
            primaryPreviewBox.nextElementSibling.textContent = this.value;
        });
    }

    // Update secondary color preview and code
    if (secondaryColorInput && secondaryPreviewBox) {
        secondaryColorInput.addEventListener('input', function() {
            secondaryPreviewBox.style.backgroundColor = this.value;
            secondaryPreviewBox.nextElementSibling.textContent = this.value;
        });
    }

    // File upload preview
    const logoInput = document.getElementById('logo');
    if (logoInput) {
        logoInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // You could add a preview here if needed
                    console.log('Logo file selected:', file.name);
                };
                reader.readAsDataURL(file);
            }
        });
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 