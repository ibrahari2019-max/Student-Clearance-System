<?php
/**
 * Database Configuration & Connection Handler
 * NILEST Student's Clearance & Result Processing System
 */

// Prevent multiple declarations
if (!defined('NILEST_INIT')) {
    define('NILEST_INIT', true);

    // Database Credentials
    define('DB_HOST', '127.0.0.1');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'nilest_clearance_results');
    define('DB_CHARSET', 'utf8mb4');

    // System Paths & Dynamic URL Resolution
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https://" : "http://";
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // Auto-detect base directory for web paths
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    // If we're inside admin/, student/, lecturer/, officer/, or actions/, walk back to root
    $subDirs = ['/admin', '/student', '/lecturer', '/officer', '/actions'];
    $basePath = $scriptDir;
    foreach ($subDirs as $sub) {
        if (substr($basePath, -strlen($sub)) === $sub) {
            $basePath = substr($basePath, 0, -strlen($sub));
            break;
        }
    }
    $basePath = rtrim($basePath, '/');
    define('APP_URL', $protocol . $host . $basePath);
    define('ROOT_PATH', realpath(__DIR__ . '/..'));

    // Start session if not started
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_samesite', 'Lax');
        session_start();
    }
}

/**
 * Get PDO Database Connection
 * @return PDO
 */
function getDBConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_PERSISTENT         => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Log error or display user-friendly message
            error_log("Database connection failure: " . $e->getMessage());
            die("<div style='font-family:sans-serif;padding:30px;text-align:center;color:#b91c1c;background:#fef2f2;border:1px solid #f87171;border-radius:8px;max-width:600px;margin:50px auto;'>" .
                "<h2>Database Connection Error</h2>" .
                "<p>Unable to connect to the NILEST Clearance database. Please ensure XAMPP MySQL service is active and <code>nilest_clearance_results</code> is imported.</p>" .
                "<small style='color:#6b7280;'>" . htmlspecialchars($e->getMessage()) . "</small>" .
                "</div>");
        }
    }

    return $pdo;
}
