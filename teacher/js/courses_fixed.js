$(document).ready(function() {
    // Load content when page loads
    loadContent();
    
    // Initialize select2 for better dropdowns
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: 'Select an option',
        allowClear: true,
        dropdownParent: $('#addMaterialModal')
    });
    
    // Initialize class dropdown
    function initClassDropdown() {
        $('#class_id').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'All Classes',
            allowClear: true,
            dropdownParent: $('#addMaterialModal')
        });
    }
    
    // Call the initialization function
    initClassDropdown();
    
    // Handle form submission (add/edit material)
    $(document).on('submit', '#addMaterialForm', function(e) {
        e.preventDefault();
        
        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');
        const originalBtnText = $submitBtn.html();
        const isEdit = $('#material_id').val() !== '';
        
        // Show loading state
        $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Saving...');
        
        // Prepare form data
        const formData = new FormData(this);
        const formDataObj = {};
        
        // Convert FormData to object
        formData.forEach((value, key) => {
            formDataObj[key] = value;
        });
        
        // Add class_id to the form data if selected
        const classId = $('#class_id').val();
        if (classId) {
            formDataObj.class_id = classId;
        }
        
        // Convert file inputs to their filenames for the API
        if (formDataObj.file && formDataObj.file.name) {
            formDataObj.filename = formDataObj.file.name;
        }
        
        // Add/update material
        console.log('FormDataObj to send:', formDataObj); // Log محتوى البيانات قبل الإرسال
        $.ajax({
            url: isEdit ? 'api/update_material.php' : 'api/upload_material.php',
            type: 'POST',
            data: isEdit ? JSON.stringify(formDataObj) : formData,
            processData: isEdit ? false : false,
            contentType: isEdit ? 'application/json' : false,
            dataType: 'json',
            success: function(response) {
                console.log('Response:', response); // Debug log
                if (response.success) {
                    showAlert('success', 'Success', isEdit ? 'Material updated successfully' : 'Material added successfully');
                    $('#addMaterialModal').modal('hide');
                    loadContent();
                } else {
                    showAlert('danger', 'Error', response.message || (isEdit ? 'Failed to update material' : 'Failed to add material'));
                }
            },
            error: function(xhr, status, error) {
                console.error('Error saving material:', error);
                console.error('Status:', status);
                console.error('Response:', xhr.responseText);
                
                let errorMessage = 'Error saving material. Please try again.';
                
                // Try to parse error response
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    try {
                        const errorResponse = JSON.parse(xhr.responseText);
                        if (errorResponse.message) {
                            errorMessage = errorResponse.message;
                        }
                    } catch (e) {
                        // If not JSON, use the raw response
                        errorMessage = xhr.responseText || errorMessage;
                    }
                }
                
                showAlert('danger', 'Error', errorMessage);
            },
            complete: function() {
                $submitBtn.prop('disabled', false).html(originalBtnText);
            }
        });
    });
    
    // Handle filter form submission
    $(document).on('submit', '#filterForm', function(e) {
        e.preventDefault();
        loadContent();
    });
    
    // Handle edit button click
    $(document).on('click', '.edit-material', function() {
        const materialId = $(this).data('id');
        if (materialId) {
            editMaterial(materialId);
        }
    });
    
    // Handle delete button click
    $(document).on('click', '.delete-material', function() {
        const materialId = $(this).data('id');
        const materialTitle = $(this).data('title') || 'this material';
        
        // Set the material details in the confirmation modal
        $('#materialToDeleteId').val(materialId);
        $('#materialToDeleteTitle').text(materialTitle);
        
        // Show the confirmation modal
        $('#deleteConfirmModal').modal('show');
    });
    
    // Handle confirm delete button click
    $(document).on('click', '#confirmDeleteBtn', function() {
        const materialId = $('#materialToDeleteId').val();
        const $btn = $(this);
        const originalText = $btn.html();
        
        // Disable button and show loading
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Deleting...');
        
        // Send delete request
        $.ajax({
            url: 'api/delete_material.php',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ id: materialId }),
            success: function(response) {
                if (response.success) {
                    // Close modal
                    $('#deleteConfirmModal').modal('hide');
                    
                    // Show success message
                    showAlert('success', 'Success', 'Material deleted successfully');
                    
                    // Reload the content
                    loadContent();
                } else {
                    showAlert('danger', 'Error', response.message || 'Failed to delete material');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error deleting material:', error);
                let errorMessage = 'Error deleting material. Please try again.';
                
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseText) {
                    try {
                        const errorResponse = JSON.parse(xhr.responseText);
                        if (errorResponse.message) {
                            errorMessage = errorResponse.message;
                        }
                    } catch (e) {
                        errorMessage = xhr.responseText || errorMessage;
                    }
                }
                
                showAlert('danger', 'Error', errorMessage);
            },
            complete: function() {
                // Re-enable button
                $btn.prop('disabled', false).html(originalText);
            }
        });
    });
    
    // Reset form when modal is closed
    $('#addMaterialModal').on('hidden.bs.modal', function() {
        const $form = $('#addMaterialForm');
        $form.trigger('reset');
        // Clear the material ID when adding a new material
        $('#material_id').val('');
        // Reset the class dropdown
        $('#class_id').val('').trigger('change');
        // Reset the modal title and submit button text
        $('#addMaterialModalLabel').html('<i class="fas fa-plus-circle me-2"></i>Add New Course Material');
        $('button[type="submit"]').html('<i class="fas fa-save me-1"></i> Save');
        // Clear any validation errors
        $form.find('.invalid-feedback').remove();
        $form.find('.is-invalid').removeClass('is-invalid');
        // Reset the file type badge
        $('#fileTypeBadge').html('<i class="fas fa-file"></i> No file selected');
        $('#clearFileBtn').hide();
        // عند إغلاق نافذة الإضافة/التعديل، أعد إظهار حقل رفع الملف
        $('#material_file').closest('.col-12').show();
        $('#material_file').prop('required', true); // أعد تفعيل required عند الإضافة
    });
    
    // Function to show alert messages
    function showAlert(type, title, message) {
        const alertId = 'alert-' + Date.now();
        const alertHtml = `
            <div id="${alertId}" class="alert alert-${type} alert-dismissible fade show shadow-sm" role="alert">
                <div class="d-flex align-items-center">
                    <i class="${type === 'success' ? 'fas fa-check-circle' : type === 'danger' ? 'fas fa-exclamation-circle' : 'fas fa-info-circle'} me-2"></i>
                    <div>
                        <strong class="me-2">${title}</strong>
                        ${message}
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        `;
        
        $('#alertsContainer').append(alertHtml);
        
        // Auto-remove alert after 5 seconds
        setTimeout(() => {
            $(`#${alertId}`).alert('close');
        }, 5000);
    }
    
    // Function to load content
    function loadContent() {
        const $contentList = $('#contentList');
        const formData = $('#filterForm').serialize();
        
        $contentList.html(`
            <div class="col-12 text-center my-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading materials...</p>
            </div>
        `);
        
        $.ajax({
            url: 'api/get_materials.php',
            type: 'GET',
            data: formData,
            dataType: 'json',
            success: function(response) {
                console.log('Materials loaded:', response); // Debug log
                if (response.success && response.data && response.data.length > 0) {
                    renderMaterials(response.data);
                } else {
                    $contentList.html(`
                        <div class="col-12">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                No materials found matching your criteria.
                            </div>
                        </div>
                    `);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading materials:', error);
                $contentList.html(`
                    <div class="col-12">
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error loading materials. Please refresh the page and try again.
                        </div>
                    </div>
                `);
            }
        });
    }
    
    // Function to handle editing a material
    function editMaterial(materialId) {
        // Fetch the material details
        $.ajax({
            url: 'api/get_material.php',
            type: 'GET',
            data: { id: materialId },
            dataType: 'json',
            success: function(response) {
                if (response.success && response.data) {
                    const material = response.data;
                    
                    // Set the form title and button text
                    $('#addMaterialModalLabel').html('<i class="fas fa-edit me-2"></i>Edit Material');
                    // غيّر فقط زر الحفظ داخل الفورم وليس زر الفلترة
                    $('#addMaterialForm button[type="submit"]').html('<i class="fas fa-save me-1"></i> Update');
                    
                    // Populate the form fields بشكل صريح
                    $('#material_id').val(material.id);
                    $('#title').val(material.title);
                    $('#description').val(material.description || '');
                    if (material.subject_id) {
                        $('#subject_id').val(material.subject_id).trigger('change');
                            } else {
                        $('#subject_id').val('').trigger('change');
                            }
                    if (material.academic_subsession_id) {
                        $('#academic_subsession_id').val(material.academic_subsession_id).trigger('change');
                    } else {
                        $('#academic_subsession_id').val('').trigger('change');
                    }
                    if (material.content_type) {
                        $('#content_type').val(material.content_type).trigger('change');
                    } else {
                        $('#content_type').val('lesson').trigger('change');
                    }
                    if (material.chapter_id) {
                        $('#chapter_id').val(material.chapter_id).trigger('change');
                    } else {
                        $('#chapter_id').val('').trigger('change');
                    }
                    if (material.class_id) {
                        $('#class_id').val(material.class_id).trigger('change');
                    } else {
                        $('#class_id').val('').trigger('change');
                    }
                    
                    // Show the modal
                    const modal = new bootstrap.Modal(document.getElementById('addMaterialModal'));
                    modal.show();
                    // أخفِ حقل رفع الملف عند التعديل وأزل خاصية required
                    $('#material_file').closest('.col-12').hide();
                    $('#material_file').prop('required', false); // أزل required عند التعديل
                } else {
                    showAlert('danger', 'Error', response.message || 'Failed to load material details');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error loading material:', error);
                showAlert('danger', 'Error', 'Failed to load material details. Please try again.');
            }
        });
    }
    
    // Function to render materials in the UI
    function renderMaterials(materials) {
        const $contentList = $('#contentList');
        
        // Debug: Log the materials data
        console.log('Rendering materials:', materials);
        
        if (!Array.isArray(materials) || materials.length === 0) {
            $contentList.html(`
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        No materials found. Click the "Add New Material" button to get started.
                    </div>
                </div>
            `);
            return;
        }
        
        let html = '<div class="row g-4">';
        
        materials.forEach(material => {
            try {
                const fileIcon = getFileIcon(material.file_type || '', material.file_name || '');
                const fileSize = formatFileSize(material.file_size || 0);
                const uploadDate = material.created_at ? new Date(material.created_at).toLocaleDateString() : 'N/A';
                const subjectName = material.subject_name || 'No Subject';
                const subsessionName = material.subsession_name || 'No Session';
                const chapterName = material.chapter_name ? `
                    <div class="mb-1">
                        <i class="fas fa-bookmark me-1 text-primary"></i> ${material.chapter_name}
                    </div>` : '';
                const className = material.class_name ? `
                    <div class="mb-1">
                        <i class="fas fa-users me-1 text-info"></i> ${material.class_name}
                    </div>` : '';
                const description = material.description ? `<p class="card-text small text-muted mt-2">${material.description}</p>` : '';
                // Get file extension from file_name if file_type is not available
                let fileTypeDisplay = material.file_type || '';
                if (!fileTypeDisplay && material.file_name) {
                    const ext = getFileExtension(material.file_name);
                    if (ext) {
                        fileTypeDisplay = ext.toUpperCase();
                    }
                }
                
                const fileBadge = material.file_url ? 
                    `<span class="badge bg-info text-dark me-2">
                        <i class="fas fa-paperclip me-1"></i> ${fileTypeDisplay || 'File'}
                    </span>` : '';
                
                html += `
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-start">
                                    <div class="bg-light rounded p-2 me-3">
                                        <i class="${fileIcon} fa-2x text-primary"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="card-title mb-1">${material.title || 'Untitled'}</h5>
                                        <div class="text-muted small mb-2">
                                            <div class="mb-1">
                                                <i class="fas fa-book me-1"></i> ${subjectName}
                                            </div>
                                            <div class="mb-1">
                                                <i class="fas fa-calendar-alt me-1"></i> ${subsessionName}
                                            </div>
                                            ${chapterName}
                                            ${className}
                                        </div>
                                        <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                            <span class="badge bg-${material.content_type === 'lesson' ? 'info' : 'success'}">
                                                ${material.content_type === 'lesson' ? 'Lesson' : 'Exercises'}
                                            </span>
                                            ${fileBadge}
                                            <small class="text-muted ms-auto">${fileSize}</small>
                                        </div>
                                        ${description}
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent border-top-0 pt-0">
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">
                                        <i class="far fa-calendar-alt me-1"></i> ${uploadDate}
                                    </small>
                                    <div class="btn-group">
                                        <a href="/Scratch_Eschoo/teacher/download.php?file=${encodeURIComponent((material.file_url || '').replace('/Scratch_Eschoo/', ''))}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           target="_blank"
                                           data-bs-toggle="tooltip" 
                                           title="Download">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <a href="view_material.php?id=${material.id}" 
                                           class="btn btn-sm btn-outline-secondary" 
                                           data-bs-toggle="tooltip" 
                                           title="View Details"
                                           target="_blank">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button class="btn btn-sm btn-outline-warning edit-material" 
                                                data-id="${material.id}" 
                                                data-bs-toggle="tooltip" 
                                                title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger delete-material" 
                                                data-id="${material.id}" 
                                                data-title="${material.title || 'this item'}"
                                                data-bs-toggle="tooltip" 
                                                title="Delete">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            } catch (error) {
                console.error('Error rendering material:', error, material);
            }
        });
        
        html += '</div>';
        $contentList.html(html);
        
        // Initialize tooltips for the new elements
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.forEach(tooltipTriggerEl => {
            new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }
    
    // Utility function to get file extension from filename
    function getFileExtension(filename) {
        return filename.split('.').pop().toLowerCase();
    }
    
    // Utility function to get file icon based on file type
    function getFileIcon(fileType, fileName = '') {
        // First try to use fileType, if empty, extract from fileName
        let fileExt = (fileType || '').toLowerCase();
        
        // If fileType is empty but we have a fileName, try to get extension from it
        if (!fileExt && fileName) {
            fileExt = getFileExtension(fileName);
        }
        
        const iconMap = {
            // Documents
            'pdf': 'far fa-file-pdf text-danger',
            'doc': 'far fa-file-word text-primary',
            'docx': 'far fa-file-word text-primary',
            'txt': 'far fa-file-alt text-secondary',
            'rtf': 'far fa-file-alt text-secondary',
            // Spreadsheets
            'xls': 'far fa-file-excel text-success',
            'xlsx': 'far fa-file-excel text-success',
            'csv': 'far fa-file-csv text-info',
            // Presentations
            'ppt': 'far fa-file-powerpoint text-orange',
            'pptx': 'far fa-file-powerpoint text-orange',
            // Images
            'jpg': 'far fa-file-image text-info',
            'jpeg': 'far fa-file-image text-info',
            'png': 'far fa-file-image text-info',
            'gif': 'far fa-file-image text-info',
            'svg': 'far fa-file-image text-info',
            'webp': 'far fa-file-image text-info',
            // Audio
            'mp3': 'far fa-file-audio text-purple',
            'wav': 'far fa-file-audio text-purple',
            'ogg': 'far fa-file-audio text-purple',
            'm4a': 'far fa-file-audio text-purple',
            // Video
            'mp4': 'far fa-file-video text-danger',
            'mov': 'far fa-file-video text-danger',
            'avi': 'far fa-file-video text-danger',
            'mkv': 'far fa-file-video text-danger',
            'webm': 'far fa-file-video text-danger',
            // Archives
            'zip': 'far fa-file-archive text-warning',
            'rar': 'far fa-file-archive text-warning',
            '7z': 'far fa-file-archive text-warning',
            'tar': 'far fa-file-archive text-warning',
            'gz': 'far fa-file-archive text-warning',
            // Code
            'html': 'far fa-file-code text-orange',
            'css': 'far fa-file-code text-primary',
            'js': 'far fa-file-code text-warning',
            'php': 'far fa-file-code text-primary',
            'json': 'far fa-file-code text-secondary'
        };
        
        return iconMap[fileExt] || 'far fa-file text-secondary';
    }
    
    // Utility function to format file size
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
});
