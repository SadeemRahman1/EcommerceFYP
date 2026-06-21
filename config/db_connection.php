<?php
// ======================================================
// DATABASE CONFIGURATION FILE (WITH GMAIL)
// ======================================================

// Database configuration constants
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecommerce_platform');

// Site configuration
define('SITE_URL', 'http://localhost/test/');
define('SITE_NAME', 'SHA Mart');
define('SITE_EMAIL', 'sadeemrahman70@gmail.com');
define('SITE_PHONE', '+1-234-567-8900');
define('CURRENCY_SYMBOL', '$');
define('CURRENCY_CODE', 'USD');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0);

// Time zone
date_default_timezone_set('Asia/Karachi'); // Pakistan time zone

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ======================================================
// DATABASE CONNECTION CLASS
// ======================================================

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $this->connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            
            if ($this->connection->connect_error) {
                throw new Exception("Connection failed: " . $this->connection->connect_error);
            }
            
            $this->connection->set_charset("utf8mb4");
            
        } catch (Exception $e) {
            die("Database Connection Error: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function query($sql, $params = []) {
        $stmt = $this->connection->prepare($sql);
        if ($stmt === false) {
            die("Prepare failed: " . $this->connection->error);
        }
        
        if (!empty($params)) {
            $types = '';
            $bindParams = [];
            
            foreach ($params as $param) {
                if (is_int($param)) {
                    $types .= 'i';
                } elseif (is_double($param) || is_float($param)) {
                    $types .= 'd';
                } elseif (is_string($param)) {
                    $types .= 's';
                } else {
                    $types .= 'b';
                }
                $bindParams[] = $param;
            }
            
            $bindParamsArray = [];
            $bindParamsArray[] = $types;
            for ($i = 0; $i < count($bindParams); $i++) {
                $bindParamsArray[] = &$bindParams[$i];
            }
            
            call_user_func_array([$stmt, 'bind_param'], $bindParamsArray);
        }
        
        $stmt->execute();
        return $stmt;
    }
    
    public function getRow($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row;
    }
    
    public function getRows($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();
        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }
    
    public function insert($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $lastId = $this->connection->insert_id;
        $stmt->close();
        return $lastId;
    }
    
    public function update($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $affectedRows = $stmt->affected_rows;
        $stmt->close();
        return $affectedRows;
    }
    
    public function delete($sql, $params = []) {
        return $this->update($sql, $params);
    }
    
    public function getCount($sql, $params = []) {
        $stmt = $this->query($sql, $params);
        $result = $stmt->get_result();
        $count = $result->fetch_row()[0];
        $stmt->close();
        return (int)$count;
    }
    
    public function escape($string) {
        return $this->connection->real_escape_string($string);
    }
    
    public function beginTransaction() {
        $this->connection->begin_transaction();
    }
    
    public function commit() {
        $this->connection->commit();
    }
    
    public function rollback() {
        $this->connection->rollback();
    }
    
    public function lastInsertId() {
        return $this->connection->insert_id;
    }
    
    public function close() {
        if ($this->connection) {
            $this->connection->close();
        }
    }
    
    private function __clone() {}
    
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// ======================================================
// HELPER FUNCTIONS
// ======================================================

function getDB() {
    return Database::getInstance();
}

function db_get_row($sql, $params = []) {
    return getDB()->getRow($sql, $params);
}

function db_get_rows($sql, $params = []) {
    return getDB()->getRows($sql, $params);
}

function db_insert($table, $data) {
    $fields = array_keys($data);
    $placeholders = array_fill(0, count($fields), '?');
    
    $sql = "INSERT INTO `$table` (" . implode(', ', $fields) . ") 
            VALUES (" . implode(', ', $placeholders) . ")";
    
    $values = array_values($data);
    return getDB()->insert($sql, $values);
}

function db_update($table, $data, $where, $whereParams = []) {
    $sets = [];
    $values = [];
    
    foreach ($data as $field => $value) {
        $sets[] = "`$field` = ?";
        $values[] = $value;
    }
    
    $sql = "UPDATE `$table` SET " . implode(', ', $sets) . " WHERE $where";
    $values = array_merge($values, $whereParams);
    
    return getDB()->update($sql, $values);
}

function db_delete($table, $where, $params = []) {
    $sql = "DELETE FROM `$table` WHERE $where";
    return getDB()->delete($sql, $params);
}

function db_count($table, $where = '1', $params = []) {
    $sql = "SELECT COUNT(*) FROM `$table` WHERE $where";
    return getDB()->getCount($sql, $params);
}

// ======================================================
// EMAIL FUNCTION WITH GMAIL
// ======================================================

function sendEmail($to, $subject, $body, $altBody = '') {
    // Load Composer's autoloader
    require_once __DIR__ . '/../vendor/autoload.php';
    
    // Create an instance of PHPMailer
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Server settings for Gmail
        $smtpHost = trim((string)getSetting('smtp_host', ''));
        $smtpUser = trim((string)getSetting('smtp_user', ''));
        $smtpPass = trim((string)getSetting('smtp_pass', ''));
        $smtpEncryption = strtolower(trim((string)getSetting('smtp_encryption', '')));
        $smtpPort = (int)getSetting('smtp_port', 0);

        // Fallback to sane defaults if DB settings are empty or placeholder values.
        $isPlaceholderUser = in_array(strtolower($smtpUser), [
            'sadeemrahman70@gmail.com',
            'your-email@gmail.com',
            'your-email@domain.com'
        ], true);
        $isPlaceholderPass = in_array(strtolower($smtpPass), [
            'xjomxlzmmzblinau',
            'password',
            'app-password',
            'your-password'
        ], true);

        if ($smtpHost === '') $smtpHost = 'smtp.gmail.com';
        if ($smtpUser === '' || $isPlaceholderUser) $smtpUser = SITE_EMAIL;
        if ($smtpPass === '' || $isPlaceholderPass) $smtpPass = 'xjomxlzmmzblinau';
        if ($smtpEncryption === '') $smtpEncryption = 'tls';
        if ($smtpPort <= 0) $smtpPort = 587;

        $mail->isSMTP();
        $mail->Host       = $smtpHost;
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtpUser;
        $mail->Password   = $smtpPass;
        $mail->SMTPSecure = $smtpEncryption === 'ssl'
            ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $smtpPort;
        
        // Optional: Disable SSL verification (for development only)
        // $mail->SMTPOptions = array(
        //     'ssl' => array(
        //         'verify_peer' => false,
        //         'verify_peer_name' => false,
        //         'allow_self_signed' => true
        //     )
        // );
        
        // Recipients
        $mail->setFrom($smtpUser, SITE_NAME);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        $mail->AltBody = $altBody ?: strip_tags($body);
        
        $mail->send();
        
        // Log success
        error_log("Email sent successfully to: $to - Subject: $subject");
        return ['success' => true, 'message' => 'Email sent successfully'];
        
    } catch (Exception $e) {
        // Log error for debugging
        error_log("Email sending failed to: $to - Error: " . $mail->ErrorInfo);
        return ['success' => false, 'error' => $mail->ErrorInfo];
    }
}

// ======================================================
// SESSION MANAGEMENT
// ======================================================

function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function setSession($key, $value) {
    startSession();
    $_SESSION[$key] = $value;
}

function getSession($key, $default = null) {
    startSession();
    return isset($_SESSION[$key]) ? $_SESSION[$key] : $default;
}

function hasSession($key) {
    startSession();
    return isset($_SESSION[$key]);
}

function removeSession($key) {
    startSession();
    unset($_SESSION[$key]);
}

function destroySession() {
    startSession();
    $_SESSION = [];
    session_destroy();
}

// ======================================================
// AUTHENTICATION FUNCTIONS
// ======================================================

function isLoggedIn() {
    if (!hasSession('user_id')) {
        return false;
    }

    $userId = getSession('user_id');
    if (!$userId) {
        return false;
    }

    // Validate session against actual user record to avoid stale/broken sessions.
    $user = db_get_row("SELECT id FROM users WHERE id = ? LIMIT 1", [(int)$userId]);
    if (!$user) {
        removeSession('user_id');
        removeSession('user_name');
        removeSession('user_email');
        removeSession('user_role');
        return false;
    }

    return true;
}

function isAdmin() {
    return hasSession('user_role') && getSession('user_role') === 'admin';
}

function getCurrentUserId() {
    return getSession('user_id');
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $userId = getCurrentUserId();
    return db_get_row("SELECT * FROM users WHERE id = ?", [$userId]);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . 'login.php');
        exit();
    }
}

function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . 'index.php');
        exit();
    }
}

// ======================================================
// GENERAL HELPER FUNCTIONS
// ======================================================

function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize($input) {
    if ($input === null) return '';
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function escapeJs($string) {
    return json_encode($string, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

function formatPrice($price) {
    if ($price === null) $price = 0;
    return CURRENCY_SYMBOL . number_format((float)$price, 2);
}

function resolveImageUrl($path, $fallback = null) {
    $fallback = $fallback ?: SITE_URL . 'assets/images/placeholder.jpg';
    $path = trim((string)$path);

    if ($path === '') {
        return $fallback;
    }

    // Keep full external URLs untouched.
    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    // Convert "/assets/..." and "assets/..." to absolute app URL.
    if (strpos($path, '/') === 0) {
        return rtrim(SITE_URL, '/') . $path;
    }

    return rtrim(SITE_URL, '/') . '/' . ltrim($path, '/');
}

function createSlug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

function randomString($length = 10) {
    return substr(str_shuffle(str_repeat($x = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length / strlen($x)))), 1, $length);
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . strtoupper(randomString(6));
}

function getSetting($key, $default = null) {
    static $settings = null;
    
    if ($settings === null) {
        $rows = db_get_rows("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    
    return isset($settings[$key]) ? $settings[$key] : $default;
}

function updateSetting($key, $value) {
    return db_update('settings', ['setting_value' => $value], "setting_key = ?", [$key]);
}

function getCartCount() {
    if (isLoggedIn()) {
        $userId = getCurrentUserId();
        $result = db_get_row("SELECT COALESCE(SUM(quantity), 0) as total FROM cart WHERE user_id = ?", [$userId]);
        return $result['total'] ? (int)$result['total'] : 0;
    } else {
        startSession();
        if (isset($_SESSION['cart'])) {
            $count = 0;
            foreach ($_SESSION['cart'] as $item) {
                $count += $item['quantity'];
            }
            return $count;
        }
        return 0;
    }
}

function getNotificationCount() {
    if (!isLoggedIn()) return 0;
    
    $userId = getCurrentUserId();
    $result = db_get_row("SELECT COUNT(*) as total FROM notifications WHERE user_id = ? AND is_read = 0", [$userId]);
    return $result['total'];
}

function getWishlistCount() {
    if (!isLoggedIn()) {
        return 0;
    }
    $userId = getCurrentUserId();
    $result = db_get_row("SELECT COUNT(*) as total FROM wishlists WHERE user_id = ?", [$userId]);
    return $result['total'] ? (int)$result['total'] : 0;
}

/**
 * Check if user received this product (delivered order).
 */
function userHasDeliveredProduct($userId, $productId) {
    $result = db_get_row("
        SELECT oi.id
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.id
        WHERE o.user_id = ?
          AND oi.product_id = ?
          AND o.order_status = 'delivered'
          AND o.payment_status = 'paid'
        LIMIT 1
    ", [$userId, $productId]);
    return (bool)$result;
}

function userHasReviewedProduct($userId, $productId) {
    $result = db_get_row("SELECT id FROM reviews WHERE user_id = ? AND product_id = ?", [$userId, $productId]);
    return (bool)$result;
}

function userCanReviewProduct($userId, $productId) {
    return userHasDeliveredProduct($userId, $productId) && !userHasReviewedProduct($userId, $productId);
}

function maskReviewerName($name) {
    $parts = preg_split('/\s+/', trim($name));
    if (count($parts) <= 1) {
        $first = $parts[0] ?? 'Customer';
        return strlen($first) > 1 ? substr($first, 0, 1) . '***' : $first;
    }
    return $parts[0] . ' ' . strtoupper(substr($parts[count($parts) - 1], 0, 1)) . '.';
}

// Create logs directory if not exists
if (!file_exists(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0777, true);
}

// ======================================================
// INITIALIZE DATABASE CONNECTION
// ======================================================

$db = Database::getInstance();
$conn = $db->getConnection();
startSession();
date_default_timezone_set('Asia/Karachi');