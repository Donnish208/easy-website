<?php
echo "<h2>PHP Configuration Test</h2>";

// Test basic PHP functionality
echo "PHP Version: " . phpversion() . "<br>";
echo "Server Software: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Current Script: " . $_SERVER['SCRIPT_NAME'] . "<br>";

// Test if files exist
echo "<h3>File Existence Check:</h3>";
$files = ['auth/login.php', 'config/database.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✓ $file exists<br>";
        // Try to include the file to check for syntax errors
        ob_start();
        $error = false;
        try {
            include_once $file;
        } catch (ParseError $e) {
            $error = "Parse Error: " . $e->getMessage();
        } catch (Error $e) {
            $error = "Error: " . $e->getMessage();
        } catch (Exception $e) {
            $error = "Exception: " . $e->getMessage();
        }
        ob_end_clean();
        
        if ($error) {
            echo "✗ $file has syntax error: $error<br>";
        } else {
            echo "✓ $file syntax OK<br>";
        }
    } else {
        echo "✗ $file not found<br>";
    }
}

// Test PHP extensions
echo "<h3>Required Extensions:</h3>";
$extensions = ['pdo', 'pdo_mysql', 'mysqli', 'session'];
foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✓ $ext loaded<br>";
    } else {
        echo "✗ $ext NOT loaded<br>";
    }
}
?>