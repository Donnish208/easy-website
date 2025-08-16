<?php
/**
 * Font Size Update Script
 * Increases font sizes across all receipt files for better readability
 */

echo "<h1>Font Size Update Script</h1>";

// Files to update
$files = [
    'lib/PDFGenerator.php',
    'financial/pdf_generator.php',
    'financial/generate_pdf_receipt.php',
    'financial/generate_contribution_receipt.php'
];

// Font size mappings (old size => new size)
$fontSizeUpdates = [
    'font-size: 8pt' => 'font-size: 11pt',
    'font-size: 9pt' => 'font-size: 12pt',
    'font-size: 10pt' => 'font-size: 13pt',
    'font-size: 11pt' => 'font-size: 14pt',
    'font-size: 12pt' => 'font-size: 15pt',
    'font-size: 14pt' => 'font-size: 17pt',
    'font-size: 16pt' => 'font-size: 19pt',
    'font-size: 18pt' => 'font-size: 21pt',
    'font-size: 20pt' => 'font-size: 23pt',
    'font-size: 24pt' => 'font-size: 27pt',
    'font-size: 28pt' => 'font-size: 31pt',
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<h3>Updating: $file</h3>";
        
        $content = file_get_contents($file);
        $originalContent = $content;
        
        foreach ($fontSizeUpdates as $oldSize => $newSize) {
            $count = 0;
            $content = str_replace($oldSize, $newSize, $content, $count);
            if ($count > 0) {
                echo "✅ Replaced '$oldSize' with '$newSize' ($count times)<br>";
            }
        }
        
        if ($content !== $originalContent) {
            file_put_contents($file, $content);
            echo "✅ File updated successfully<br>";
        } else {
            echo "ℹ️ No changes needed<br>";
        }
        
        echo "<br>";
    } else {
        echo "<p style='color: red;'>❌ File not found: $file</p>";
    }
}

echo "<h2>✅ Font Size Update Complete!</h2>";
echo "<p>All receipt font sizes have been increased for better readability.</p>";
echo "<p><a href='financial/test_pdf.php'>Test the updated receipts</a></p>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h1, h2, h3 { color: #333; }
</style>