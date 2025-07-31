<?php
// Redirect to the view_material.php in the pages directory
if (isset($_GET['id'])) {
    header('Location: pages/view_material.php?id=' . intval($_GET['id']));
} else {
    header('Location: index.php?page=courses');
}
exit();
?> 