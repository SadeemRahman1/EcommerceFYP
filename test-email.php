<?php
require_once 'config/db_connection.php';

// Test email to yourself
$to = 'sadeemrahman70@gmail.com';  // Your email
$subject = 'Test Email from Ecommerce Platform';
$body = '
<html>
<head>
    <title>Test Email</title>
</head>
<body>
    <h1>Hello!</h1>
    <p>This is a test email from your ecommerce platform.</p>
    <p>If you received this, your email configuration is working correctly!</p>
    <p><strong>Time:</strong> ' . date('Y-m-d H:i:s') . '</p>
</body>
</html>
';

$result = sendEmail($to, $subject, $body);

if ($result['success']) {
    echo "✅ Email sent successfully to $to!<br>";
    echo "Check your inbox (and spam folder).";
} else {
    echo "❌ Email failed: " . $result['error'] . "<br>";
    echo "Check the error log for details.";
}

// Display current settings
echo "<hr>";
echo "<h3>Current Email Settings:</h3>";
echo "SMTP Host: " . getSetting('smtp_host') . "<br>";
echo "SMTP User: " . getSetting('smtp_user') . "<br>";
echo "SMTP Port: " . getSetting('smtp_port') . "<br>";
echo "Encryption: " . getSetting('smtp_encryption') . "<br>";
?>