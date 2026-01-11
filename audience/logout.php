<?php
// organizer/logout.php and audience/logout.php (same file for both)
session_start();
session_destroy();
header('Location: ../index.html');
exit;
?>