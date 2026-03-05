                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Initialize DataTables
        $(document).ready(function() {
            $('.datatable').DataTable({
                responsive: true,
                "pagingType": "full_numbers",
                "language": {
                    "search": "<i class=\"fas fa-search\"></i> Search:",
                    "lengthMenu": "Show _MENU_ entries",
                    "info": "Showing _START_ to _END_ of _TOTAL_ entries",
                    "infoEmpty": "Showing 0 to 0 of 0 entries",
                    "infoFiltered": "(filtered from _MAX_ total entries)",
                    "paginate": {
                        "first": "<i class=\"fas fa-angle-double-left\"></i>",
                        "last": "<i class=\"fas fa-angle-double-right\"></i>",
                        "next": "<i class=\"fas fa-angle-right\"></i>",
                        "previous": "<i class=\"fas fa-angle-left\"></i>"
                    }
                },
                "dom": '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>><"row"<"col-sm-12"tr>><"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>'
            });

            // Apply dynamic styles to DataTables search input and length select
            $('.dataTables_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Search...');
            $('.dataTables_length select').addClass('form-select form-select-sm');
        });

        // Confirm delete function
        function confirmDelete(url, message = 'Are you sure you want to delete this item?') {
            Swal.fire({
                title: 'Confirm Delete',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: 'var(--primary-color)',
                cancelButtonColor: 'var(--secondary-color)',
                confirmButtonText: 'Yes, delete it!',
                customClass: {
                    popup: 'swal2-modern',
                    confirmButton: 'swal2-confirm-button',
                    cancelButton: 'swal2-cancel-button'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = url;
                }
            });
        }

        // Show success message
        function showSuccess(message) {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: message,
                timer: 3000,
                showConfirmButton: false,
                customClass: {
                    popup: 'swal2-modern'
                }
            });
        }

        // Show error message
        function showError(message) {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: message,
                customClass: {
                    popup: 'swal2-modern'
                }
            });
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
    </script>
    
    <!-- Mobile Navigation JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Enhanced Sidebar Toggle for Mobile
            const navbarToggler = document.querySelector('.navbar-toggler');
            const sidebar = document.querySelector('.sidebar');
            const sidebarOverlay = document.querySelector('.sidebar-overlay');
            const sidebarCloseBtn = document.querySelector('.sidebar-close-btn');

            if (navbarToggler && sidebar && sidebarOverlay && sidebarCloseBtn) {
                // Function to open sidebar
                function openSidebar() {
                    sidebar.classList.add('show');
                    sidebarOverlay.classList.add('show');
                    document.body.classList.add('sidebar-open');
                }

                // Function to close sidebar
                function closeSidebar() {
                    sidebar.classList.remove('show');
                    sidebarOverlay.classList.remove('show');
                    document.body.classList.remove('sidebar-open');
                }

                // Open sidebar when navbar toggler is clicked
                navbarToggler.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    openSidebar();
                });

                // Close sidebar when close button is clicked
                sidebarCloseBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    closeSidebar();
                });

                // Close sidebar when overlay is clicked
                sidebarOverlay.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    closeSidebar();
                });

                // Close sidebar when clicking outside on small screens
                document.addEventListener('click', (event) => {
                    if (!sidebar.contains(event.target) && !navbarToggler.contains(event.target) && sidebar.classList.contains('show')) {
                        closeSidebar();
                    }
                });

                // Close sidebar on window resize if screen becomes larger
                window.addEventListener('resize', () => {
                    if (window.innerWidth >= 768 && sidebar.classList.contains('show')) {
                        closeSidebar();
                    }
                });

                // Close sidebar when pressing Escape key
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && sidebar.classList.contains('show')) {
                        closeSidebar();
                    }
                });

                // Close sidebar when a navigation link is clicked (mobile only)
                const sidebarLinks = sidebar.querySelectorAll('.nav-link');
                sidebarLinks.forEach(link => {
                    link.addEventListener('click', () => {
                        if (window.innerWidth < 768) {
                            closeSidebar();
                        }
                    });
                });
            }
        });
    </script>
    
    <style>
        .swal2-modern {
            border-radius: var(--border-radius-card); /* Use card radius for modals */
            box-shadow: var(--shadow-medium); /* Stronger shadow for modals */
            border: none; /* No border for modals */
            background-color: var(--background-card); /* Use card background */
            color: var(--text-dark);
        }
        .swal2-title {
            color: var(--text-dark);
        }
        .swal2-html-container {
            color: var(--text-muted);
        }
        .swal2-confirm-button {
            background-image: linear-gradient(45deg, var(--primary-color) 0%, var(--accent-color) 100%) !important;
            border: none !important;
            box-shadow: var(--shadow-light) !important;
            border-radius: var(--border-radius-sm) !important;
            font-weight: 500 !important;
            transition: all 0.2s ease-in-out !important;
        }
        .swal2-confirm-button:hover {
            background-image: linear-gradient(45deg, var(--accent-color) 0%, var(--primary-color) 100%) !important;
            box-shadow: var(--shadow-medium) !important;
            transform: translateY(-2px) !important;
        }
        .swal2-cancel-button {
            background-color: var(--secondary-color) !important;
            border-color: var(--secondary-color) !important;
            border-radius: var(--border-radius-sm) !important;
            font-weight: 500 !important;
            transition: all 0.2s ease-in-out !important;
        }
        .swal2-cancel-button:hover {
            background-color: color-mix(in srgb, var(--secondary-color) 85%, black) !important;
            border-color: color-mix(in srgb, var(--secondary-color) 85%, black) !important;
            transform: translateY(-2px) !important;
        }
    </style>
</body>
</html> 