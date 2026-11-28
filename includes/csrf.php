<?php
/**
 * CSRF Protection Utility
 * NILEST Student's Clearance & Result Processing System
 */

if (!function_exists('generateCsrfToken')) {
    /**
     * Generate or return existing CSRF token
     * @return string
     */
    function generateCsrfToken(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /**
     * Output CSRF input tag
     * @return void
     */
    function csrfField(): void {
        $token = generateCsrfToken();
        echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * Validate CSRF token from request
     * @param string|null $token
     * @return bool
     */
    function validateCsrfToken(?string $token = null): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        }

        if (empty($token) || empty($_SESSION['csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Check CSRF or abort with error message
     * @return void
     */
    function requireCsrfToken(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!validateCsrfToken()) {
                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                    header('Content-Type: application/json');
                    http_response_code(403);
                    echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh and try again.']);
                    exit;
                }
                $_SESSION['flash_error'] = 'Invalid or expired security token (CSRF). Please try again.';
                header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? (APP_URL . '/index.php')));
                exit;
            }
        }
    }
}
