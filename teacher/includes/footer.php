            </main>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.js"></script>
    <!-- Select2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Course Materials Specific Scripts -->
    <?php if ($active_page === 'courses'): ?>
    <script src="js/courses_fixed.js"></script>
    <script src="js/chapters.js"></script>
    <?php endif; ?>
    
    <!-- Chat Interface Scripts -->
    <?php if ($active_page === 'parent_chat'): ?>
    <script src="js/chat.js"></script>
    <?php endif; ?>
    
    <script>
        // Utility Functions
        function showSuccess(message) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: message,
                timer: 3000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        }

        function showError(message) {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: message,
                timer: 4000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        }

        function showWarning(message) {
            Swal.fire({
                icon: 'warning',
                title: 'Warning!',
                text: message,
                timer: 4000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        }

        function showInfo(message) {
            Swal.fire({
                icon: 'info',
                title: 'Info',
                text: message,
                timer: 3000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        }

        function confirmDelete(url, message = 'Are you sure you want to delete this item?') {
            Swal.fire({
                title: 'Are you sure?',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        }

        function confirmAction(url, message = 'Are you sure you want to perform this action?') {
            Swal.fire({
                title: 'Confirm Action',
                text: message,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Yes, proceed!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        }

        // AJAX Utility Functions
        function ajaxRequest(url, data, successCallback, errorCallback) {
            $.ajax({
                url: url,
                type: 'POST',
                data: data,
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        if (successCallback) successCallback(response);
                        if (response.message) showSuccess(response.message);
                    } else {
                        if (errorCallback) errorCallback(response);
                        if (response.message) showError(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    showError('An error occurred while processing your request.');
                    if (errorCallback) errorCallback({ error: error });
                }
            });
        }

        function ajaxGet(url, successCallback, errorCallback) {
            $.ajax({
                url: url,
                type: 'GET',
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        if (successCallback) successCallback(response);
                    } else {
                        if (errorCallback) errorCallback(response);
                        if (response.message) showError(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    showError('An error occurred while processing your request.');
                    if (errorCallback) errorCallback({ error: error });
                }
            });
        }

        // File Upload Utility
        function uploadFile(input, uploadUrl, successCallback, errorCallback) {
            const file = input.files[0];
            if (!file) {
                showError('Please select a file to upload.');
                return;
            }

            const formData = new FormData();
            formData.append('file', file);

            $.ajax({
                url: uploadUrl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        if (successCallback) successCallback(response);
                        if (response.message) showSuccess(response.message);
                    } else {
                        if (errorCallback) errorCallback(response);
                        if (response.message) showError(response.message);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Upload Error:', error);
                    showError('An error occurred while uploading the file.');
                    if (errorCallback) errorCallback({ error: error });
                }
            });
        }

        // DataTable Initialization
        function initializeDataTable(tableId, options = {}) {
            const defaultOptions = {
                responsive: true,
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ entries",
                    infoEmpty: "Showing 0 to 0 of 0 entries",
                    infoFiltered: "(filtered from _MAX_ total entries)",
                    paginate: {
                        first: "First",
                        last: "Last",
                        next: "Next",
                        previous: "Previous"
                    }
                },
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                order: [[0, 'asc']]
            };

            const finalOptions = { ...defaultOptions, ...options };
            return $(tableId).DataTable(finalOptions);
        }

        // Form Validation Utility
        function validateForm(formId) {
            const form = document.getElementById(formId);
            if (!form) return false;

            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            let isValid = true;

            inputs.forEach(input => {
                if (!input.value.trim()) {
                    input.classList.add('is-invalid');
                    isValid = false;
                } else {
                    input.classList.remove('is-invalid');
                }
            });

            return isValid;
        }

        // Date/Time Utilities
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            });
        }

        function formatTime(timeString) {
            const [hours, minutes] = timeString.split(':');
            const date = new Date();
            date.setHours(hours, minutes);
            return date.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: true
            });
        }

        // Notification Utilities
        function showNotification(title, message, type = 'info') {
            Swal.fire({
                title: title,
                text: message,
                icon: type,
                timer: 3000,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            });
        }

        // Loading State Management
        function showLoading(element) {
            if (typeof element === 'string') {
                element = document.querySelector(element);
            }
            if (element) {
                element.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>';
            }
        }

        function hideLoading(element) {
            if (typeof element === 'string') {
                element = document.querySelector(element);
            }
            if (element) {
                element.innerHTML = '';
            }
        }

        // Auto-refresh functionality
        function setupAutoRefresh(interval = 300000) { // 5 minutes default
            setInterval(() => {
                if (!document.hidden) {
                    location.reload();
                }
            }, interval);
        }



        // Initialize Select2 for all select elements
        $(document).ready(function() {
            console.log('Document ready - starting initialization');
            
            // Add global error handler
            window.addEventListener('error', function(e) {
                console.error('JavaScript error:', e.error);
                console.error('Error details:', e);
            });
            
            // Add unhandled promise rejection handler
            window.addEventListener('unhandledrejection', function(e) {
                console.error('Unhandled promise rejection:', e.reason);
            });
            
            // Check if required libraries are loaded
            console.log('jQuery version:', $.fn.jquery);
            console.log('Select2 available:', typeof $.fn.select2 !== 'undefined');
            console.log('DataTables available:', typeof $.fn.DataTable !== 'undefined');
            console.log('SweetAlert2 available:', typeof Swal !== 'undefined');
            // Desktop sidebar toggle
            $('#sidebarToggleDesktop').on('click', function() {
                $('.sidebar').toggleClass('collapsed');
                $('.main-content').toggleClass('expanded');
                
                // Update button icon
                const icon = $(this).find('i');
                if ($('.sidebar').hasClass('collapsed')) {
                    icon.removeClass('fa-bars').addClass('fa-chevron-right');
                } else {
                    icon.removeClass('fa-chevron-right').addClass('fa-bars');
                }
            });
            
            // Mobile sidebar toggle
            $('#sidebarToggle').on('click', function() {
                $('.sidebar').toggleClass('show');
            });
            
            // Close sidebar when clicking outside on mobile
            $(document).on('click', function(e) {
                if ($(window).width() <= 768) {
                    if (!$(e.target).closest('.sidebar, #sidebarToggle').length) {
                        $('.sidebar').removeClass('show');
                    }
                }
            });
            
            // Initialize Select2
            console.log('Select2 elements found:', $('.select2').length);
            if ($('.select2').length > 0) {
                try {
                    $('.select2').select2({
                        theme: 'bootstrap-5',
                        width: '100%'
                    });
                    console.log('Select2 initialized successfully');
                } catch (e) {
                    console.error('Error initializing Select2:', e);
                }
            }

            // Initialize DataTables
            console.log('DataTable elements found:', $('.datatable').length);
            $('.datatable').each(function() {
                if (typeof initializeDataTable === 'function') {
                    try {
                        initializeDataTable('#' + this.id);
                        console.log('DataTable initialized for:', this.id);
                    } catch (e) {
                        console.error('Error initializing DataTable for:', this.id, e);
                    }
                } else {
                    console.warn('initializeDataTable function not found');
                }
            });

            // Add smooth scrolling
            $('a[href^="#"]').on('click', function(event) {
                const target = $(this.getAttribute('href'));
                if (target.length) {
                    event.preventDefault();
                    $('html, body').stop().animate({
                        scrollTop: target.offset().top - 100
                    }, 1000);
                }
            });

            // Add loading states to buttons
            $('.btn').on('click', function() {
                if (!this.classList.contains('disabled')) {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                }
            });

            // Auto-refresh setup (optional)
            // setupAutoRefresh();



            // Enhanced dashboard stats animation
            $('.stats-card').each(function(index) {
                $(this).css({
                    'opacity': '0',
                    'transform': 'translateY(30px)',
                    'transition': 'all 0.6s ease'
                });
                
                setTimeout(() => {
                    $(this).css({
                        'opacity': '1',
                        'transform': 'translateY(0)'
                    });
                }, index * 200);
            });

            // Add hover effects to schedule items
            $('.list-group-item').on('mouseenter', function() {
                $(this).css({
                    'transform': 'translateX(5px)',
                    'transition': 'all 0.3s ease'
                });
            }).on('mouseleave', function() {
                $(this).css('transform', 'translateX(0)');
            });

            // Real-time clock update
            function updateClock() {
                const now = new Date();
                const timeString = now.toLocaleTimeString('en-US', { 
                    hour12: false,
                    hour: '2-digit',
                    minute: '2-digit'
                });
                
                const currentTimeElement = document.getElementById('current-time');
                if (currentTimeElement) {
                    currentTimeElement.textContent = timeString;
                }
            }
            
            // Update clock every second
            setInterval(updateClock, 1000);
            updateClock(); // Initial call
        });

        // Scroll to top function
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        // Enhanced dashboard stats animation
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver(function(entries) {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, observerOptions);

        // Observe all cards
        document.querySelectorAll('.card').forEach(card => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = 'all 0.6s ease';
            observer.observe(card);
        });

        // Global error handler
        window.addEventListener('error', function(e) {
            console.error('Global error:', e.error);
            showError('An unexpected error occurred. Please try again.');
        });

        // Unload confirmation for forms with changes
        let formChanged = false;
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                const inputs = form.querySelectorAll('input, select, textarea');
                inputs.forEach(input => {
                    input.addEventListener('change', function() {
                        formChanged = true;
                    });
                });
            });
        });

        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = '';
            }
        });

        // Success/Error message display from PHP
        <?php if (isset($success_message)): ?>
            showSuccess("<?php echo addslashes($success_message); ?>");
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            showError("<?php echo addslashes($error_message); ?>");
        <?php endif; ?>
        
        // File type handling for courses page
        <?php if ($active_page === 'courses'): ?>
        // File type icons mapping with more specific icons
        const fileTypeIcons = {
            // Documents
            'pdf': 'file-pdf text-danger',
            'doc': 'file-word text-primary',
            'docx': 'file-word text-primary',
            'txt': 'file-alt text-secondary',
            'rtf': 'file-alt text-secondary',
            // Spreadsheets
            'xls': 'file-excel text-success',
            'xlsx': 'file-excel text-success',
            'csv': 'file-csv text-info',
            // Presentations
            'ppt': 'file-powerpoint text-orange',
            'pptx': 'file-powerpoint text-orange',
            // Images
            'jpg': 'file-image text-info',
            'jpeg': 'file-image text-info',
            'png': 'file-image text-info',
            'gif': 'file-image text-info',
            'svg': 'file-image text-info',
            'webp': 'file-image text-info',
            // Audio
            'mp3': 'file-audio text-purple',
            'wav': 'file-audio text-purple',
            'ogg': 'file-audio text-purple',
            'm4a': 'file-audio text-purple',
            // Video
            'mp4': 'file-video text-danger',
            'mov': 'file-video text-danger',
            'avi': 'file-video text-danger',
            'mkv': 'file-video text-danger',
            'webm': 'file-video text-danger',
            // Archives
            'zip': 'file-archive text-warning',
            'rar': 'file-archive text-warning',
            '7z': 'file-archive text-warning',
            'tar': 'file-archive text-warning',
            'gz': 'file-archive text-warning',
            // Code
            'html': 'file-code text-orange',
            'css': 'file-code text-primary',
            'js': 'file-code text-warning',
            'php': 'file-code text-primary',
            'json': 'file-code text-secondary',
            // Default
            'default': 'file text-secondary'
        };

        // File type display names with more specific names
        const fileTypeNames = {
            // Documents
            'pdf': 'PDF Document',
            'doc': 'Word Document',
            'docx': 'Word Document',
            'txt': 'Text File',
            'rtf': 'Rich Text',
            // Spreadsheets
            'xls': 'Excel Spreadsheet',
            'xlsx': 'Excel Spreadsheet',
            'csv': 'CSV File',
            // Presentations
            'ppt': 'PowerPoint',
            'pptx': 'PowerPoint',
            // Images
            'jpg': 'JPEG Image',
            'jpeg': 'JPEG Image',
            'png': 'PNG Image',
            'gif': 'GIF Image',
            'svg': 'SVG Image',
            'webp': 'WebP Image',
            // Audio
            'mp3': 'MP3 Audio',
            'wav': 'WAV Audio',
            'ogg': 'OGG Audio',
            'm4a': 'M4A Audio',
            // Video
            'mp4': 'MP4 Video',
            'mov': 'QuickTime Video',
            'avi': 'AVI Video',
            'mkv': 'MKV Video',
            'webm': 'WebM Video',
            // Archives
            'zip': 'ZIP Archive',
            'rar': 'RAR Archive',
            '7z': '7-Zip Archive',
            'tar': 'TAR Archive',
            'gz': 'GZIP Archive',
            // Code
            'html': 'HTML File',
            'css': 'CSS File',
            'js': 'JavaScript File',
            'php': 'PHP File',
            'json': 'JSON File',
            // Default
            'default': 'File'
        };

        // Function to get file extension from filename
        function getFileExtension(filename) {
            return filename.split('.').pop().toLowerCase();
        }

        // Function to update file type badge
        function updateFileTypeBadge(filename) {
            const badge = $('#fileTypeBadge');
            
            if (!filename) {
                badge.html('<i class="fas fa-file me-1"></i> No file selected');
                return;
            }
            
            const ext = getFileExtension(filename);
            const iconClass = fileTypeIcons[ext] || fileTypeIcons['default'];
            const typeName = fileTypeNames[ext] || (ext ? ext.toUpperCase() + ' File' : 'File');
            
            // Update badge with file type icon and name
            badge.html(`<i class="fas ${iconClass}"></i> ${typeName}`);
            
            // Log for debugging
            console.log('File selected:', {
                filename: filename,
                extension: ext,
                iconClass: iconClass,
                typeName: typeName
            });
        }

        // Initialize file type handling when document is ready
        $(document).ready(function() {
            // Initialize file type badge when the modal is shown
            $('#addMaterialModal').on('show.bs.modal', function() {
                const fileInput = document.getElementById('material_file');
                updateFileTypeBadge(fileInput.files[0] ? fileInput.files[0].name : '');
                toggleClearButton();
            });
            
            // Handle file input change to update file type badge
            $(document).on('change', '#material_file', function(e) {
                const file = this.files[0];
                updateFileTypeBadge(file ? file.name : '');
                toggleClearButton();
            });
            
            // Handle clear file button click
            $('#clearFileBtn').on('click', function() {
                const fileInput = $('#material_file');
                fileInput.val('');
                updateFileTypeBadge('');
                toggleClearButton();
            });
            
            // Function to toggle clear button visibility
            function toggleClearButton() {
                const fileInput = document.getElementById('material_file');
                const clearBtn = $('#clearFileBtn');
                if (fileInput.files.length > 0) {
                    clearBtn.show();
                } else {
                    clearBtn.hide();
                }
            }
            
            // When subject changes, load its chapters
            $('#subject_id').on('change', function() {
                const subjectId = $(this).val();
                if (typeof loadChaptersForSubject === 'function') {
                    loadChaptersForSubject(subjectId);
                }
            });
            
            // Handle refresh chapters button
            $('#refreshChaptersBtn').on('click', function() {
                const subjectId = $('#subject_id').val();
                if (subjectId && typeof loadChaptersForSubject === 'function') {
                    loadChaptersForSubject(subjectId);
                } else {
                    $('#chapter_id').html('<option value="">Select a subject first</option>').prop('disabled', true);
                }
            });
            
            // Initialize chapters when the modal is shown
            $('#addMaterialModal').on('shown.bs.modal', function() {
                const subjectId = $('#subject_id').val();
                if (subjectId && typeof loadChaptersForSubject === 'function') {
                    loadChaptersForSubject(subjectId);
                } else {
                    $('#chapter_id').html('<option value="">Select a subject first</option>').prop('disabled', true);
                }
            });
        });
        <?php endif; ?>
    </script>

</body>
</html> 