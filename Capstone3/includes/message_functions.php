<?php
/**
 * Shared Message Functions
 * Eliminates duplication between supplier_messages.php and supply_chain.php
 */

/**
 * Ensure message deletion tracking columns exist
 */
function ensureMessageDeletionColumns() {
    // Access global $pdo - config.php should already be included via initializeSession()
    if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
        // If $pdo is not available, try to include config.php
        // This should not happen if initializeSession() was called first, but provides a fallback
        $configPath = __DIR__ . '/../config.php';
        if (file_exists($configPath)) {
            require_once $configPath;
        }
        // Check again after potential include
        if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
            error_log("ensureMessageDeletionColumns: Database connection not available. Make sure initializeSession() is called first.");
            return;
        }
    }
    
    $pdo = $GLOBALS['pdo'];
    
    try {
        $pdo->exec("ALTER TABLE messages ADD COLUMN sender_deleted TINYINT(1) DEFAULT 0");
    } catch (PDOException $e) {
        // Column might already exist, ignore error
    }

    try {
        $pdo->exec("ALTER TABLE messages ADD COLUMN receiver_deleted TINYINT(1) DEFAULT 0");
    } catch (PDOException $e) {
        // Column might already exist, ignore error
    }
}

/**
 * Delete selected messages (soft delete)
 * @param array $messageIds Array of message IDs
 * @param int $userId Current user ID
 * @return array ['success' => bool, 'message' => string]
 */
function deleteSelectedMessages($messageIds, $userId) {
    if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
        return ['success' => false, 'message' => 'Database connection not available'];
    }
    $pdo = $GLOBALS['pdo'];
    
    if (empty($messageIds)) {
        return ['success' => false, 'message' => 'Please select at least one message to delete'];
    }
    
    try {
        $messageIds = array_map('intval', $messageIds);
        
        foreach ($messageIds as $msgId) {
            $stmt = $pdo->prepare("SELECT id, sender_id, receiver_id FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
            $stmt->execute([$msgId, $userId, $userId]);
            $messageData = $stmt->fetch();
            
            if ($messageData) {
                if ($messageData['sender_id'] == $userId) {
                    $stmt = $pdo->prepare("UPDATE messages SET sender_deleted = 1 WHERE id = ?");
                    $stmt->execute([$msgId]);
                } elseif ($messageData['receiver_id'] == $userId) {
                    $stmt = $pdo->prepare("UPDATE messages SET receiver_deleted = 1 WHERE id = ?");
                    $stmt->execute([$msgId]);
                }
            }
        }
        
        return ['success' => true, 'message' => 'Selected messages have been removed from your view'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Delete all messages for a user (soft delete)
 * @param int $userId Current user ID
 * @return array ['success' => bool, 'message' => string]
 */
function deleteAllMessages($userId) {
    if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
        return ['success' => false, 'message' => 'Database connection not available'];
    }
    $pdo = $GLOBALS['pdo'];
    
    try {
        $stmt = $pdo->prepare("UPDATE messages SET sender_deleted = 1 WHERE sender_id = ?");
        $stmt->execute([$userId]);
        
        $stmt = $pdo->prepare("UPDATE messages SET receiver_deleted = 1 WHERE receiver_id = ?");
        $stmt->execute([$userId]);
        
        return ['success' => true, 'message' => 'All messages have been removed from your view'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}

/**
 * Get messages for a user (filtered by soft delete)
 * @param int $userId Current user ID
 * @param array $additionalFields Additional fields to select (e.g., ['u_sender.role as sender_role', 's.company_name'])
 * @param array $additionalJoins Additional JOIN clauses (e.g., ['LEFT JOIN suppliers s ON (m.sender_id = s.user_id OR m.receiver_id = s.user_id)'])
 * @return array Messages array
 */
function getUserMessages($userId, $additionalFields = [], $additionalJoins = []) {
    if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
        error_log("getUserMessages: Database connection not available");
        return [];
    }
    $pdo = $GLOBALS['pdo'];
    
    $fields = "m.*, u_sender.username as sender_name, u_receiver.username as receiver_name";
    
    if (!empty($additionalFields)) {
        $fields .= ", " . implode(", ", $additionalFields);
    }
    
    $joins = "JOIN users u_sender ON m.sender_id = u_sender.id
        JOIN users u_receiver ON m.receiver_id = u_receiver.id";
    
    if (!empty($additionalJoins)) {
        $joins .= " " . implode(" ", $additionalJoins);
    }
    
    $query = "
        SELECT $fields
        FROM messages m
        $joins
        WHERE (m.sender_id = ? OR m.receiver_id = ?)
        AND NOT (
            (m.sender_id = ? AND COALESCE(m.sender_deleted, 0) = 1) OR
            (m.receiver_id = ? AND COALESCE(m.receiver_deleted, 0) = 1)
        )
        ORDER BY m.created_at DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$userId, $userId, $userId, $userId]);
    return $stmt->fetchAll();
}

/**
 * Mark message as read
 * @param int $messageId Message ID
 * @param int $userId Current user ID (receiver)
 * @return bool Success
 */
function markMessageAsRead($messageId, $userId) {
    if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
        return false;
    }
    $pdo = $GLOBALS['pdo'];
    
    try {
        $stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?");
        $stmt->execute([$messageId, $userId]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

/**
 * Send a message
 * @param int $senderId Sender user ID
 * @param int $receiverId Receiver user ID
 * @param string $messageText Message text
 * @param string $notificationType Notification type (default: 'message')
 * @return array ['success' => bool, 'message' => string]
 */
function sendMessage($senderId, $receiverId, $messageText, $notificationType = 'message') {
    if (!isset($GLOBALS['pdo']) || $GLOBALS['pdo'] === null) {
        return ['success' => false, 'message' => 'Database connection not available'];
    }
    $pdo = $GLOBALS['pdo'];
    
    if (empty($messageText)) {
        return ['success' => false, 'message' => 'Please enter a message'];
    }
    
    if (strlen($messageText) > 200) {
        return ['success' => false, 'message' => 'Message cannot exceed 200 characters'];
    }
    
    try {
        // Verify receiver exists
        $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
        $stmt->execute([$receiverId]);
        $receiver = $stmt->fetch();
        
        if (!$receiver) {
            return ['success' => false, 'message' => 'Recipient not found'];
        }
        
        // Insert message
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES (?, ?, ?, 0)");
        $stmt->execute([$senderId, $receiverId, trim(sanitizeInput($messageText))]);
        
        // Create notification
        $stmt = $pdo->prepare("INSERT INTO notification_logs (user_id, notification_type, message, is_read) VALUES (?, ?, ?, 0)");
        $senderUsername = $_SESSION['username'] ?? 'User';
        $stmt->execute([$receiverId, $notificationType, "New message from " . $senderUsername]);
        
        return ['success' => true, 'message' => 'Message sent successfully'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
    }
}
?>

