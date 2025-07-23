// Live filter for student dropdown in Add New Grade form
function filterStudents() {
    var input = document.getElementById('student_filter');
    var filter = input.value.toUpperCase();
    var select = document.getElementById('student_id');
    var options = select.getElementsByTagName('option');
    for (var i = 0; i < options.length; i++) {
        var txt = options[i].textContent || options[i].innerText;
        if (i === 0) { // Always show 'Select Student'
            options[i].style.display = '';
            continue;
        }
        if (txt.toUpperCase().indexOf(filter) > -1) {
            options[i].style.display = '';
        } else {
            options[i].style.display = 'none';
        }
    }
}
