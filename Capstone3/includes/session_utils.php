<?php
/**
 * Shared Session Utilities
 * Eliminates duplication of session initialization patterns
 */

/**
 * Initialize session with proper configuration
 * @param string $sessionName Session name
 * @param bool $requireLogin Whether to require login
 * @param string|null $requireRole Required role ('manager' or 'supplier')
 */
function initializeSession($sessionName, $requireLogin = true, $requireRole = null) {
    session_name($sessionName);
    require_once __DIR__ . '/../security.php';
    configureSecureSession();
    session_start();
    require_once __DIR__ . '/../config.php';
    
    if ($requireLogin) {
        requireLogin();
    }
    
    if ($requireRole === 'manager') {
        requireManager();
    } elseif ($requireRole === 'supplier') {
        requireSupplier();
    }
}

/**
 * Get message and message type from URL parameters
 * @return array ['message' => string, 'type' => string]
 */
function getUrlMessage() {
    $message = '';
    $messageType = '';
    
    if (isset($_GET['msg'])) {
        switch ($_GET['msg']) {
            case 'success':
                $message = 'Message sent successfully';
                $messageType = 'success';
                break;
            case 'error':
                $message = 'An error occurred';
                $messageType = 'danger';
                break;
            case 'read':
                $message = 'Message marked as read';
                $messageType = 'success';
                break;
            case 'accepted':
                $message = 'Delivery accepted successfully';
                $messageType = 'success';
                break;
            case 'rejected':
                $message = 'Delivery rejected successfully';
                $messageType = 'success';
                break;
            case 'delivery_success':
                $message = 'Delivery notification sent successfully';
                $messageType = 'success';
                break;
        }
    }
    
    return ['message' => $message, 'type' => $messageType];
}
?>

