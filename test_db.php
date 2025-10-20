<?php
// Simple database connection test
echo "<h2>E-Barangay Database Connection Test</h2>";

try {
    // Test database connection
    $host = 'localhost';
    $dbname = 'ebarangay';
    $username = 'root';
    $password = '';
    
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Check if users table exists and has data
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p>📊 Users in database: " . $result['count'] . "</p>";
    
    // Check if admin user exists
    $stmt = $pdo->prepare("SELECT username, email, user_type, status FROM users WHERE user_type = 'admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($admins)) {
        echo "<p style='color: green;'>✅ Admin users found:</p>";
        echo "<ul>";
        foreach ($admins as $admin) {
            echo "<li>Username: <strong>" . htmlspecialchars($admin['username']) . "</strong> | ";
            echo "Email: " . htmlspecialchars($admin['email']) . " | ";
            echo "Status: " . htmlspecialchars($admin['status']) . "</li>";
        }
        echo "</ul>";
        
        echo "<h3>Next Steps:</h3>";
        echo "<ol>";
        echo "<li><a href='login.php'>Go to Login Page</a></li>";
        echo "<li>Use credentials: <strong>admin</strong> / <strong>admin123</strong></li>";
        echo "<li>After login, go to <a href='admin_register.php'>Admin Registration</a></li>";
        echo "</ol>";

        echo "<h3>Alternative Options:</h3>";
        echo "<ul>";
        echo "<li><a href='setup.php'>Use Setup Page</a> (creates new admin if none exists)</li>";
        echo "<li><a href='#' onclick='showBypass()'>Show Temporary Bypass Instructions</a> (not recommended)</li>";
        echo "</ul>";

        echo "<div id='bypass-instructions' style='display:none; background:#fff3cd; padding:15px; border:1px solid #ffeaa7; margin:10px 0;'>";
        echo "<h4>⚠️ Temporary Bypass (Use with Caution)</h4>";
        echo "<p>If you want to temporarily bypass login for testing:</p>";
        echo "<ol>";
        echo "<li>Edit <code>admin_register.php</code></li>";
        echo "<li>Comment out line 6: <code>// requireAdmin();</code></li>";
        echo "<li>Test your page</li>";
        echo "<li><strong>IMPORTANT:</strong> Uncomment it back when done!</li>";
        echo "</ol>";
        echo "<p style='color:red;'><strong>Warning:</strong> This removes security protection!</p>";
        echo "</div>";
    } else {
        echo "<p style='color: red;'>❌ No admin users found! Please import the database.</p>";
        echo "<p><strong>To fix this:</strong></p>";
        echo "<ol>";
        echo "<li>Open phpMyAdmin (http://localhost/phpmyadmin)</li>";
        echo "<li>Create database 'ebarangay' if it doesn't exist</li>";
        echo "<li>Import the file: database/ebarangay.sql</li>";
        echo "</ol>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p><strong>Common solutions:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure XAMPP MySQL is running</li>";
    echo "<li>Check if database 'ebarangay' exists</li>";
    echo "<li>Import database/ebarangay.sql in phpMyAdmin</li>";
    echo "</ul>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2 { color: #333; }
p { margin: 10px 0; }
ul, ol { margin: 10px 0 10px 20px; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
code { background: #f8f9fa; padding: 2px 4px; border-radius: 3px; }
</style>

<script>
function showBypass() {
    document.getElementById('bypass-instructions').style.display = 'block';
}
</script>
