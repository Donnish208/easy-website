<?php
// Test syntax of members/view.php
$file = 'members/view.php';

// Check if file exists
if (!file_exists($file)) {
    echo "❌ File not found: $file\n";
    exit(1);
}

// Check PHP syntax
$output = [];
$return_var = 0;
exec("php -l $file 2>&1", $output, $return_var);

if ($return_var === 0) {
    echo "✅ PHP syntax is valid for $file\n";
    echo implode("\n", $output) . "\n";
} else {
    echo "❌ PHP syntax errors found in $file:\n";
    echo implode("\n", $output) . "\n";
}

// Additional checks
$content = file_get_contents($file);

// Check for common issues
$issues = [];

// Check for unclosed PHP tags
if (preg_match('/\<\?php(?!.*\?\>)/', $content)) {
    $issues[] = "Potential unclosed PHP tag found";
}

// Check for unmatched brackets
$open_braces = substr_count($content, '{');
$close_braces = substr_count($content, '}');
if ($open_braces !== $close_braces) {
    $issues[] = "Unmatched braces: $open_braces open, $close_braces close";
}

$open_parens = substr_count($content, '(');
$close_parens = substr_count($content, ')');
if ($open_parens !== $close_parens) {
    $issues[] = "Unmatched parentheses: $open_parens open, $close_parens close";
}

if (empty($issues)) {
    echo "✅ No additional syntax issues found\n";
} else {
    echo "⚠️ Additional issues found:\n";
    foreach ($issues as $issue) {
        echo "  - $issue\n";
    }
}

echo "\n🔗 Test the page at: http://localhost/welfare/members/view.php?id=869cd41f-2a7b-4fbf-a32c-90e7979d5f60\n";
?>