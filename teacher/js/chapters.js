// Chapters Management
let chapters = [];
let currentSubjectId = null;

$(document).ready(function() {
    initChaptersModal();
    
    $('#subject_id').on('change', function() {
        loadChaptersForSubject($(this).val());
    });
    
    $('#refreshChaptersBtn').on('click', function() {
        loadChaptersForSubject($('#subject_id').val());
    });
    
    $('#showAllChapters').on('change', function() {
        renderChaptersList();
    });
    
    $('#manageChaptersModal').on('shown.bs.modal', function() {
        loadChapters();
    });
    
    $('#chapter_subject_id').on('change', function() {
        currentSubjectId = $(this).val();
        if (!$('#showAllChapters').is(':checked')) {
            renderChaptersList();
        }
    });
});

function initChaptersModal() {
    $('#addChapterForm').on('submit', function(e) {
        e.preventDefault();
        addChapter();
    });
    
    $('#editChapterForm').on('submit', function(e) {
        e.preventDefault();
        updateChapter();
    });
}

function loadChapters() {
    $('#chaptersList').html('<div class="text-center py-4"><div class="spinner-border"></div><p class="mt-2">Loading...</p></div>');
    
    $.get('api/get_chapters.php', function(response) {
        if (response.success) {
            chapters = response.data;
            renderChaptersList();
        } else {
            showAlert('Error: ' + (response.message || 'Failed to load chapters'));
        }
    }).fail(function() {
        showAlert('Error loading chapters');
    });
}

function loadChaptersForSubject(subjectId) {
    const $chapterSelect = $('#chapter_id');
    
    if (!subjectId) {
        $chapterSelect.html('<option value="">Select a subject first</option>').prop('disabled', true);
        return;
    }
    
    // Show loading state
    $chapterSelect.html('<option value="">Loading chapters...</option>').prop('disabled', true);
    
    $.get('api/get_chapters.php', { subject_id: subjectId }, function(response) {
        if (response.success && response.data && response.data.length > 0) {
            let options = '<option value="">Select a chapter (optional)</option>';
            response.data.forEach(chapter => {
                options += `<option value="${chapter.id}">${chapter.title}</option>`;
            });
            $chapterSelect.html(options).prop('disabled', false);
        } else {
            $chapterSelect.html('<option value="">No chapters found</option>').prop('disabled', false);
        }
    }).fail(function() {
        $chapterSelect.html('<option value="">Error loading chapters</option>').prop('disabled', false);
    });
}

function renderChaptersList() {
    if (!chapters.length) {
        $('#chaptersList').html('<div class="alert alert-info">No chapters found</div>');
        return;
    }
    
    const showAll = $('#showAllChapters').is(':checked');
    const subjectId = showAll ? null : currentSubjectId;
    
    let filteredChapters = showAll 
        ? [...chapters] 
        : chapters.filter(ch => ch.subject_id == subjectId);
    
    if (!filteredChapters.length) {
        $('#chaptersList').html('<div class="alert alert-info">No chapters found' + 
            (showAll ? '' : ' for selected subject') + '</div>');
        return;
    }
    
    let html = '<div class="list-group">';
    filteredChapters.forEach(chapter => {
        html += `
            <div class="list-group-item">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">${chapter.title}</h6>
                        ${chapter.description ? `<small>${chapter.description}</small>` : ''}
                    </div>
                    <div class="btn-group">
                        <button class="btn btn-sm btn-outline-primary edit-chapter" data-id="${chapter.id}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger delete-chapter" data-id="${chapter.id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    $('#chaptersList').html(html);
    
    $('.edit-chapter').on('click', function() {
        const chapterId = $(this).data('id');
        editChapter(chapterId);
    });
    
    $('.delete-chapter').on('click', function() {
        if (confirm('Delete this chapter?')) {
            deleteChapter($(this).data('id'));
        }
    });
}

function addChapter() {
    const form = $('#addChapterForm');
    const button = form.find('button[type="submit"]');
    const buttonText = button.html();
    
    button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Adding...');
    
    $.post('api/add_chapter.php', form.serialize(), function(response) {
        if (response.success) {
            showAlert('success', 'Chapter added!');
            form.trigger('reset');
            loadChapters();
        } else {
            showAlert('danger', 'Error: ' + (response.message || 'Failed to add chapter'));
        }
    }).always(() => {
        button.prop('disabled', false).html(buttonText);
    });
}

function editChapter(chapterId) {
    const chapter = chapters.find(c => c.id == chapterId);
    if (!chapter) return;
    
    $('#edit_chapter_id').val(chapter.id);
    $('#edit_chapter_title').val(chapter.title);
    $('#edit_chapter_description').val(chapter.description || '');
    $('#edit_chapter_order').val(chapter.order || 0);
    
    new bootstrap.Modal('#editChapterModal').show();
}

function updateChapter() {
    const form = $('#editChapterForm');
    const button = form.find('button[type="submit"]');
    const buttonText = button.html();
    
    button.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Saving...');
    
    $.post('api/update_chapter.php', form.serialize(), function(response) {
        if (response.success) {
            showAlert('success', 'Chapter updated!');
            loadChapters();
            bootstrap.Modal.getInstance('#editChapterModal').hide();
        } else {
            showAlert('danger', 'Error: ' + (response.message || 'Failed to update'));
        }
    }).always(() => {
        button.prop('disabled', false).html(buttonText);
    });
}

function deleteChapter(chapterId) {
    $.post('api/delete_chapter.php', { id: chapterId }, function(response) {
        if (response.success) {
            showAlert('success', 'Chapter deleted!');
            chapters = chapters.filter(c => c.id != chapterId);
            renderChaptersList();
        } else {
            showAlert('danger', 'Error: ' + (response.message || 'Failed to delete'));
        }
    });
}

function showAlert(type, message) {
    const alert = `
        <div class="alert alert-${type} alert-dismissible fade show">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    $('#alertsContainer').append(alert);
    setTimeout(() => {
        $('.alert').alert('close');
    }, 5000);
}
