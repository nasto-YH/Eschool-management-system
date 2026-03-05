$(document).ready(function() {
    let currentChatUser = null;
    let currentChatRoom = null;
    let selectedFile = null;
    let selectedFileType = null;
    
    // Initialize chat interface
    initializeChat();
    
    // Handle student selection
    $(document).on('click', '.student-item', function() {
        const userId = $(this).data('user-id');
        const studentName = $(this).data('student-name');
        
        // Update active state
        $('.student-item').removeClass('active');
        $(this).addClass('active');
        
        // Update chat header
        $('.chat-user-name').text(studentName);
        $('.chat-user-status').text('Student');
        
        // Enable input
        $('#messageInput').prop('disabled', false);
        $('#sendMessageBtn').prop('disabled', false);
        $('#uploadFileBtn').prop('disabled', false);
        
        // Load chat history
        loadChatHistory(userId, studentName);
        
        currentChatUser = userId;
    });
    
    // Handle send message
    $('#sendMessageBtn').on('click', function() {
        sendMessage();
    });
    
    // Handle enter key in message input
    $('#messageInput').on('keypress', function(e) {
        if (e.which === 13) {
            sendMessage();
        }
    });
    
    // Handle modal send message
    $('#modalSendMessageBtn').on('click', function() {
        sendModalMessage();
    });
    
    // Handle enter key in modal message input
    $('#modalMessageInput').on('keypress', function(e) {
        if (e.which === 13) {
            sendModalMessage();
        }
    });
    
    // File upload button triggers file input
    $('#uploadFileBtn').on('click', function() {
        $('#fileInput').click();
    });

    // File input change handler
    $('#fileInput').on('change', function(e) {
        const file = e.target.files[0];
        selectedFile = file;
        if (!file) {
            $('#filePreview').hide().empty();
            return;
        }
        const fileType = file.type;
        selectedFileType = fileType;
        if (fileType.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#filePreview').html('<img src="' + e.target.result + '" style="max-width: 120px; max-height: 80px; border-radius: 6px; box-shadow: 0 2px 8px rgba(0,0,0,0.08);">').show();
            };
            reader.readAsDataURL(file);
        } else {
            $('#filePreview').html('<div><i class="fas fa-file"></i> ' + file.name + '</div>').show();
        }
    });
    
    function initializeChat() {
        // Auto-refresh chat every 5 seconds
        setInterval(function() {
            if (currentChatUser) {
                loadChatHistory(currentChatUser, $('.chat-user-name').text());
            }
        }, 5000);
    }
    
    function loadChatHistory(userId, studentName) {
        $.ajax({
            url: 'api/chat_actions.php',
            type: 'POST',
            data: {
                action: 'get_chat_history',
                user_id: userId
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    displayMessages(response.data.messages);
                    currentChatRoom = response.data.room_id;
                } else {
                    console.error('Error loading chat history:', response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('AJAX Error:', error);
            }
        });
    }
    
    function displayMessages(messages) {
        const $chatMessages = $('#chatMessages');
        let html = '';
        
        if (messages.length === 0) {
            html = `
                <div class="welcome-message">
                    <div class="welcome-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h5>Start a conversation</h5>
                    <p>No messages yet. Send the first message to start chatting!</p>
                </div>
            `;
        } else {
            messages.forEach(function(message) {
                const isSent = message.sender_id == window.teacherUserId;
                const messageClass = isSent ? 'sent' : 'received';
                const time = new Date(message.created_at).toLocaleTimeString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
                let contentHtml = '';
                if (message.file_url) {
                    if (message.file_type && message.file_type.startsWith('image/')) {
                        contentHtml += `<a href="${message.file_url}" target="_blank"><img src="${message.file_url}" style="max-width: 180px; max-height: 120px; border-radius: 6px; margin-bottom: 4px;"></a><br>`;
                    } else {
                        const fileIcon = getFileIcon(message.file_type);
                        const fileName = getFileNameFromUrl(message.file_url);
                        contentHtml += `<a href="${message.file_url}" download="${fileName}" class="file-download-btn"><i class="${fileIcon}"></i> ${fileName}</a><br>`;
                    }
                }
                contentHtml += `<div class="message-text">${escapeHtml(message.message || '')}</div>`;
                html += `
                    <div class="message ${messageClass}">
                        <div class="message-content">
                            ${contentHtml}
                            <div class="message-time">${time}</div>
                        </div>
                    </div>
                `;
            });
        }
        
        $chatMessages.html(html);
        scrollToBottom($chatMessages);
    }
    
    function sendMessage() {
        const message = $('#messageInput').val().trim();
        if (!message && !selectedFile) return;
        if (!currentChatUser) return;

        let formData = new FormData();
        formData.append('action', 'send_message');
        formData.append('receiver_id', currentChatUser);
        formData.append('message', message);
        if (selectedFile) {
            formData.append('file', selectedFile);
        }

        $.ajax({
            url: 'api/chat_actions.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#messageInput').val('');
                    $('#fileInput').val('');
                    $('#filePreview').hide().empty();
                    selectedFile = null;
                    selectedFileType = null;
                    loadChatHistory(currentChatUser, $('.chat-user-name').text());
                } else {
                    showError('Failed to send message: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error sending message:', error);
                showError('Failed to send message. Please try again.');
            }
        });
    }
    
    function sendModalMessage() {
        const message = $('#modalMessageInput').val().trim();
        if (!message || !currentChatUser) return;
        
        $.ajax({
            url: 'api/chat_actions.php',
            type: 'POST',
            data: {
                action: 'send_message',
                receiver_id: currentChatUser,
                message: message
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#modalMessageInput').val('');
                    loadChatHistory(currentChatUser, $('.chat-user-name').text());
                } else {
                    showError('Failed to send message: ' + response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error('Error sending message:', error);
                showError('Failed to send message. Please try again.');
            }
        });
    }
    
    function scrollToBottom(element) {
        element.scrollTop(element[0].scrollHeight);
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function getFileIcon(fileType) {
        if (!fileType) return 'fas fa-file';
        
        if (fileType.includes('pdf')) return 'fas fa-file-pdf file-icon-pdf';
        if (fileType.includes('word') || fileType.includes('document')) return 'fas fa-file-word file-icon-doc';
        if (fileType.includes('excel') || fileType.includes('spreadsheet')) return 'fas fa-file-excel file-icon-xls';
        if (fileType.includes('powerpoint') || fileType.includes('presentation')) return 'fas fa-file-powerpoint file-icon-ppt';
        if (fileType.includes('text')) return 'fas fa-file-alt file-icon-txt';
        if (fileType.includes('zip') || fileType.includes('rar') || fileType.includes('archive')) return 'fas fa-file-archive file-icon-zip';
        
        return 'fas fa-file';
    }
    
    function getFileNameFromUrl(url) {
        if (!url) return 'Download file';
        
        // Extract filename from URL
        const fileName = url.split('/').pop();
        if (fileName && fileName.includes('.')) {
            return fileName;
        }
        
        return 'Download file';
    }
    
    // Utility functions for notifications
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
    
    // Handle unread message updates
    function updateUnreadCounts() {
        $.ajax({
            url: 'api/chat_actions.php',
            type: 'POST',
            data: {
                action: 'get_unread_counts'
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    response.data.forEach(function(item) {
                        const $studentItem = $(`.student-item[data-user-id="${item.user_id}"]`);
                        const $badge = $studentItem.find('.unread-badge');
                        
                        if (item.unread_count > 0) {
                            if ($badge.length === 0) {
                                $studentItem.find('.student-avatar').append(`
                                    <span class="unread-badge">${item.unread_count}</span>
                                `);
                            } else {
                                $badge.text(item.unread_count);
                            }
                        } else {
                            $badge.remove();
                        }
                    });
                }
            },
            error: function(xhr, status, error) {
                console.error('Error updating unread counts:', error);
            }
        });
    }
    
    // Update unread counts every 10 seconds
    setInterval(updateUnreadCounts, 10000);
    
    // Handle student search
    $('#studentSearch').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('.student-item').each(function() {
            const studentName = $(this).data('student-name').toLowerCase();
            if (studentName.includes(searchTerm)) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // Clear search when input is cleared
    $('#studentSearch').on('keyup', function() {
        if ($(this).val() === '') {
            $('.student-item').show();
        }
    });
    
    // Initial unread count update
    updateUnreadCounts();
}); 