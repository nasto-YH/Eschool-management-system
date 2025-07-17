// Student Portal JavaScript

$(document).ready(function() {
    // Initialize DataTables
    $('.datatable').DataTable({
        responsive: true,
        language: {
            search: "Rechercher:",
            lengthMenu: "Afficher _MENU_ éléments par page",
            info: "Affichage de _START_ à _END_ sur _TOTAL_ éléments",
            infoEmpty: "Aucun élément à afficher",
            infoFiltered: "(filtré de _MAX_ éléments au total)",
            paginate: {
                first: "Premier",
                previous: "Précédent",
                next: "Suivant",
                last: "Dernier"
            }
        }
    });

    // Mobile sidebar toggle
    $('.navbar-toggler').on('click', function() {
        $('.sidebar').toggleClass('show');
    });

    // Close sidebar when clicking outside on mobile
    $(document).on('click', function(e) {
        if ($(window).width() <= 768) {
            if (!$(e.target).closest('.sidebar, .navbar-toggler').length) {
                $('.sidebar').removeClass('show');
            }
        }
    });

    // Smooth scrolling for anchor links
    $('a[href^="#"]').on('click', function(e) {
        e.preventDefault();
        var target = $(this.getAttribute('href'));
        if (target.length) {
            $('html, body').stop().animate({
                scrollTop: target.offset().top - 100
            }, 1000);
        }
    });

    // Tooltip initialization
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Popover initialization
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);

    // Print functionality
    $('.btn-print').on('click', function() {
        window.print();
    });

    // Export functionality
    $('.btn-export').on('click', function() {
        var table = $(this).closest('.card').find('.datatable').DataTable();
        table.button('.buttons-excel').trigger();
    });

    // Real-time clock
    function updateClock() {
        var now = new Date();
        var timeString = now.toLocaleTimeString('fr-FR');
        $('.current-time').text(timeString);
    }
    
    if ($('.current-time').length) {
        updateClock();
        setInterval(updateClock, 1000);
    }

    // Grade calculation helper
    function calculateGrade(marks, totalMarks) {
        var percentage = (marks / totalMarks) * 100;
        if (percentage >= 90) return 'A+';
        if (percentage >= 80) return 'A';
        if (percentage >= 70) return 'B+';
        if (percentage >= 60) return 'B';
        if (percentage >= 50) return 'C+';
        if (percentage >= 40) return 'C';
        return 'F';
    }

    // Attendance status colors
    function getAttendanceClass(status) {
        switch(status.toLowerCase()) {
            case 'present': return 'attendance-present';
            case 'absent': return 'attendance-absent';
            case 'late': return 'attendance-late';
            case 'excused': return 'attendance-excused';
            default: return '';
        }
    }

    // Payment status colors
    function getPaymentClass(status) {
        switch(status.toLowerCase()) {
            case 'paid': return 'payment-paid';
            case 'pending': return 'payment-pending';
            case 'overdue': return 'payment-overdue';
            default: return '';
        }
    }

    // Subject badge colors
    function getSubjectClass(subject) {
        var subjectLower = subject.toLowerCase();
        if (subjectLower.includes('math')) return 'subject-math';
        if (subjectLower.includes('physics')) return 'subject-physics';
        if (subjectLower.includes('chemistry')) return 'subject-chemistry';
        if (subjectLower.includes('biology')) return 'subject-biology';
        if (subjectLower.includes('english')) return 'subject-english';
        if (subjectLower.includes('history')) return 'subject-history';
        return 'subject-math'; // default
    }

    // Event type colors
    function getEventClass(type) {
        switch(type.toLowerCase()) {
            case 'academic': return 'event-academic';
            case 'sports': return 'event-sports';
            case 'cultural': return 'event-cultural';
            case 'meeting': return 'event-meeting';
            default: return 'event-academic';
        }
    }

    // Apply dynamic styling
    $('.attendance-status').each(function() {
        var status = $(this).text().trim();
        $(this).addClass(getAttendanceClass(status));
    });

    $('.payment-status').each(function() {
        var status = $(this).text().trim();
        $(this).addClass(getPaymentClass(status));
    });

    $('.subject-badge').each(function() {
        var subject = $(this).text().trim();
        $(this).addClass(getSubjectClass(subject));
    });

    $('.event-type').each(function() {
        var type = $(this).text().trim();
        $(this).addClass(getEventClass(type));
    });

    // Schedule highlight current day
    function highlightCurrentDay() {
        var today = new Date().toLocaleDateString('en-US', { weekday: 'lowercase' });
        $('.schedule-table th').each(function() {
            if ($(this).text().toLowerCase().includes(today)) {
                $(this).addClass('table-primary');
            }
        });
    }
    
    if ($('.schedule-table').length) {
        highlightCurrentDay();
    }

    // Course download functionality
    $('.btn-download').on('click', function(e) {
        e.preventDefault();
        var url = $(this).attr('href');
        var filename = $(this).data('filename');
        
        // Show loading
        $(this).html('<span class="loading"></span> Téléchargement...');
        
        // Simulate download
        setTimeout(function() {
            window.open(url, '_blank');
            $('.btn-download').html('<i class="fas fa-download"></i> Télécharger');
        }, 1000);
    });

    // Profile image upload preview
    $('#profile-image').on('change', function() {
        var file = this.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                $('.profile-avatar').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        }
    });

    // Form validation
    $('.needs-validation').on('submit', function(e) {
        if (!this.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        $(this).addClass('was-validated');
    });

    // Auto-save form data
    $('input, textarea, select').on('change', function() {
        var form = $(this).closest('form');
        if (form.length) {
            var formData = form.serialize();
            localStorage.setItem('form_' + form.attr('id'), formData);
        }
    });

    // Restore form data
    $('form').each(function() {
        var formId = $(this).attr('id');
        if (formId) {
            var savedData = localStorage.getItem('form_' + formId);
            if (savedData) {
                // Parse and restore form data
                var params = new URLSearchParams(savedData);
                params.forEach(function(value, key) {
                    $('#' + key).val(value);
                });
            }
        }
    });

    // Clear saved form data on successful submission
    $('form').on('submit', function() {
        var formId = $(this).attr('id');
        if (formId) {
            localStorage.removeItem('form_' + formId);
        }
    });

    // Notification system
    function showNotification(message, type = 'info') {
        Swal.fire({
            title: type.charAt(0).toUpperCase() + type.slice(1),
            text: message,
            icon: type,
            timer: 3000,
            showConfirmButton: false,
            position: 'top-end',
            toast: true
        });
    }

    // Global notification function
    window.showNotification = showNotification;

    // AJAX error handler
    $(document).ajaxError(function(event, xhr, settings, error) {
        showNotification('Une erreur est survenue. Veuillez réessayer.', 'error');
    });

    // Loading states
    $('.btn-loading').on('click', function() {
        var $btn = $(this);
        var originalText = $btn.html();
        
        $btn.prop('disabled', true);
        $btn.html('<span class="loading"></span> Chargement...');
        
        // Re-enable after 2 seconds (for demo)
        setTimeout(function() {
            $btn.prop('disabled', false);
            $btn.html(originalText);
        }, 2000);
    });

    // Responsive table wrapper
    $('.table-responsive').each(function() {
        if ($(this).find('table').width() > $(this).width()) {
            $(this).addClass('table-scroll');
        }
    });

    // Keyboard shortcuts
    $(document).keydown(function(e) {
        // Ctrl/Cmd + P for print
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 80) {
            e.preventDefault();
            window.print();
        }
        
        // Ctrl/Cmd + S for save (if on a form)
        if ((e.ctrlKey || e.metaKey) && e.keyCode === 83) {
            e.preventDefault();
            $('form:focus').submit();
        }
    });

    // Theme switcher (if implemented)
    $('.theme-switcher').on('click', function() {
        $('body').toggleClass('dark-theme');
        var isDark = $('body').hasClass('dark-theme');
        localStorage.setItem('darkTheme', isDark);
    });

    // Load saved theme
    if (localStorage.getItem('darkTheme') === 'true') {
        $('body').addClass('dark-theme');
    }

    // Initialize charts if Chart.js is loaded
    if (typeof Chart !== 'undefined') {
        // Grade distribution chart
        var gradeCtx = document.getElementById('gradeChart');
        if (gradeCtx) {
            new Chart(gradeCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Excellent', 'Bon', 'Moyen', 'Faible'],
                    datasets: [{
                        data: [30, 40, 20, 10],
                        backgroundColor: ['#28a745', '#17a2b8', '#ffc107', '#dc3545']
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

        // Attendance chart
        var attendanceCtx = document.getElementById('attendanceChart');
        if (attendanceCtx) {
            new Chart(attendanceCtx, {
                type: 'line',
                data: {
                    labels: ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam'],
                    datasets: [{
                        label: 'Présence',
                        data: [95, 88, 92, 85, 90, 87],
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100
                        }
                    }
                }
            });
        }
    }
}); 