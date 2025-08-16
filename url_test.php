<?php
// URL Structure Diagnostic Page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>URL Structure Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; border-radius: 5px; margin: 10px 0; }
        .warning { background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0; }
        code { background: #f8f9fa; padding: 2px 6px; border-radius: 3px; font-family: monospace; }
        .url-test { margin: 20px 0; }
        .url-test a { display: inline-block; margin: 5px 10px 5px 0; padding: 10px 15px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        .url-test a:hover { background: #0056b3; }
        h1 { color: #333; border-bottom: 2px solid #007bff; padding-bottom: 10px; }
        h2 { color: #555; margin-top: 30px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 URL Structure Diagnostic</h1>
        
        <div class="success">
            <h3>✅ This Page is Working!</h3>
            <p>If you can see this page, your Apache server is working correctly.</p>
            <p><strong>Current URL:</strong> <code><?php echo "http://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?></code></p>
        </div>

        <h2>📁 File Structure Analysis</h2>
        <div class="info">
            <p><strong>Document Root:</strong> <code><?php echo $_SERVER['DOCUMENT_ROOT']; ?></code></p>
            <p><strong>Current Script:</strong> <code><?php echo $_SERVER['SCRIPT_FILENAME']; ?></code></p>
            <p><strong>Request URI:</strong> <code><?php echo $_SERVER['REQUEST_URI']; ?></code></p>
            <p><strong>Server Name:</strong> <code><?php echo $_SERVER['SERVER_NAME']; ?></code></p>
        </div>

        <h2>🎯 Correct URL Structure</h2>
        <div class="warning">
            <h4>Your Project Structure:</h4>
            <pre>
htdocs/
└── welfare/                    ← Main project folder
    ├── index.php              ← Main dashboard
    ├── members/               ← Members module
    ├── financial/             ← Financial module
    └── welfare/               ← Welfare module
        ├── index.php          ← Welfare dashboard
        ├── cases.php          ← Welfare cases
        ├── register.php       ← Register case
        └── test.php           ← Test page
            </pre>
        </div>

        <h2>🔗 Test These URLs</h2>
        <div class="url-test">
            <p><strong>Main Dashboard:</strong></p>
            <a href="index.php" target="_blank">Main Dashboard</a>
            
            <p><strong>Welfare Module (2 levels deep):</strong></p>
            <a href="welfare/test.php" target="_blank">Welfare Test Page</a>
            <a href="welfare/index.php" target="_blank">Welfare Dashboard</a>
            <a href="welfare/register.php" target="_blank">Register Welfare Case</a>
            <a href="welfare/cases.php" target="_blank">Welfare Cases</a>
            
            <p><strong>Members Module:</strong></p>
            <a href="members/register.php" target="_blank">Register Member</a>
            <a href="members/index.php" target="_blank">Members List</a>
        </div>

        <h2>❌ Common URL Mistakes</h2>
        <div class="error">
            <h4>WRONG URLs (Don't use these):</h4>
            <ul>
                <li><code>localhost/welfare/welfare/welfare/register.php</code> ← 3 welfare (WRONG)</li>
                <li><code>localhost/welfare/register.php</code> ← 1 welfare (WRONG)</li>
            </ul>
            
            <h4>✅ CORRECT URLs:</h4>
            <ul>
                <li><code>localhost/welfare/index.php</code> ← Main dashboard</li>
                <li><code>localhost/welfare/welfare/register.php</code> ← Welfare register (2 welfare)</li>
                <li><code>localhost/welfare/members/register.php</code> ← Member register</li>
            </ul>
        </div>

        <h2>🔧 File Existence Check</h2>
        <div class="info">
            <?php
            $files_to_check = [
                'index.php' => 'Main Dashboard',
                'welfare/index.php' => 'Welfare Dashboard', 
                'welfare/register.php' => 'Welfare Register',
                'welfare/cases.php' => 'Welfare Cases',
                'welfare/test.php' => 'Welfare Test',
                'members/register.php' => 'Member Register',
                'members/index.php' => 'Members List'
            ];
            
            foreach ($files_to_check as $file => $description) {
                if (file_exists($file)) {
                    echo "<p>✅ <strong>$description:</strong> <code>$file</code> - EXISTS</p>";
                } else {
                    echo "<p>❌ <strong>$description:</strong> <code>$file</code> - MISSING</p>";
                }
            }
            ?>
        </div>

        <h2>🚀 Quick Navigation Test</h2>
        <div class="success">
            <p>Click these links to test if the files are accessible:</p>
            <div style="margin: 15px 0;">
                <?php
                foreach ($files_to_check as $file => $description) {
                    if (file_exists($file)) {
                        echo "<a href='$file' target='_blank' style='margin: 5px; padding: 8px 12px; background: #28a745; color: white; text-decoration: none; border-radius: 4px; font-size: 12px;'>$description</a>";
                    }
                }
                ?>
            </div>
        </div>

        <h2>📋 Instructions</h2>
        <div class="warning">
            <h4>To access the welfare register page:</h4>
            <ol>
                <li><strong>Copy this exact URL:</strong> <code>http://localhost/welfare/welfare/register.php</code></li>
                <li><strong>Paste it in your browser</strong></li>
                <li><strong>Press Enter</strong></li>
            </ol>
            
            <h4>Or use navigation:</h4>
            <ol>
                <li>Go to: <code>http://localhost/welfare</code></li>
                <li>Login to your system</li>
                <li>Click "Welfare & Social Support" in the sidebar</li>
                <li>Click "Register New Case"</li>
            </ol>
        </div>

        <div style="text-align: center; margin-top: 30px;">
            <a href="welfare/register.php" style="padding: 15px 30px; background: #007bff; color: white; text-decoration: none; border-radius: 8px; font-size: 16px; font-weight: bold;">
                🎯 Test Welfare Register Page
            </a>
        </div>
    </div>
</body>
</html>
