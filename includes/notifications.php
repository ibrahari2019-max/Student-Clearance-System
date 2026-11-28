<?php
/**
 * iziToast Flash Notifications Bridge
 * NILEST Student's Clearance & Result Processing System
 */

function renderFlashNotifications(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $types = [
        'success' => 'Success',
        'error'   => 'Error',
        'warning' => 'Notice',
        'info'    => 'Information'
    ];

    $scripts = [];

    foreach ($types as $key => $title) {
        $sessionKey = 'flash_' . $key;
        if (!empty($_SESSION[$sessionKey])) {
            $msg = htmlspecialchars($_SESSION[$sessionKey], ENT_QUOTES, 'UTF-8');
            $scripts[] = "iziToast.{$key}({
                title: '{$title}',
                message: '{$msg}',
                position: 'topRight',
                timeout: 5000,
                transitionIn: 'fadeInDown',
                transitionOut: 'fadeOutUp',
                progressBar: true
            });";
            unset($_SESSION[$sessionKey]);
        }
    }

    if (!empty($scripts)) {
        echo "<script>\n" .
             "document.addEventListener('DOMContentLoaded', function() {\n" .
             implode("\n", $scripts) . "\n" .
             "});\n" .
             "</script>\n";
    }
}
