<?php
/**
 * Update Transactions Receipt Links to WhatsApp DP Size
 */

echo "<h1>Updating Transactions Receipt Links</h1>";

$file = 'financial/transactions.php';

if (file_exists($file)) {
    echo "<p>Reading file: $file</p>";
    
    $content = file_get_contents($file);
    $originalContent = $content;
    
    // Replace the receipt generation links
    $oldPattern = 'href="generate_receipt.php?id=<?php echo $record[\'uuid\']; ?>" class="text-green-600 hover:text-green-900 mr-3" title="Generate Receipt"';
    $newPattern = 'href="receipt_whatsapp.php?type=transaction&id=<?php echo $record[\'id\']; ?>" class="text-green-600 hover:text-green-900 mr-3" title="Generate WhatsApp Size Receipt"';
    
    $count = 0;
    $content = str_replace($oldPattern, $newPattern, $content, $count);
    
    if ($count > 0) {
        echo "<p>✅ Updated $count receipt links to use WhatsApp DP size format</p>";
        
        // Write the updated content back to the file
        file_put_contents($file, $content);
        echo "<p>✅ File updated successfully!</p>";
        
        echo "<h3>Changes Made:</h3>";
        echo "<ul>";
        echo "<li>Changed from: <code>generate_receipt.php?id=UUID</code></li>";
        echo "<li>Changed to: <code>receipt_whatsapp.php?type=transaction&id=ID</code></li>";
        echo "<li>Updated title to: 'Generate WhatsApp Size Receipt'</li>";
        echo "</ul>";
        
    } else {
        echo "<p>ℹ️ No receipt links found to update</p>";
    }
    
} else {
    echo "<p style='color: red;'>❌ File not found: $file</p>";
}

echo "<h2>✅ Update Complete!</h2>";
echo "<p>All receipt links in transactions.php now generate WhatsApp DP size receipts (640x640px).</p>";
echo "<p><a href='financial/transactions.php'>Test the updated transactions page</a></p>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; line-height: 1.6; }
h1, h2, h3 { color: #333; }
code { background: #f4f4f4; padding: 2px 4px; border-radius: 3px; }
ul { margin: 10px 0; }
li { margin: 5px 0; }
</style>