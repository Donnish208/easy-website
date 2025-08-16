<?php
echo "PHP is working!";
echo "<br>Current directory: " . getcwd();
echo "<br>File exists: " . (file_exists('members/documents.php') ? 'YES' : 'NO');
?>