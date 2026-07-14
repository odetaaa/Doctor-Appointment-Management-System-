<?php
/**
 * Simple notifications helper.
 *
 * Create table in phpMyAdmin (run once):
 *
 * CREATE TABLE notifications (
 *   id INT AUTO_INCREMENT PRIMARY KEY,
 *   user_id INT NOT NULL,
 *   message VARCHAR(255) NOT NULL,
 *   is_read TINYINT(1) NOT NULL DEFAULT 0,
 *   created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 *   INDEX (user_id),
 *   INDEX (is_read),
 *   CONSTRAINT fk_notifications_user
 *     FOREIGN KEY (user_id) REFERENCES users(id)
 *     ON DELETE CASCADE
 * );
 */

function notify_user(mysqli $conn, int $user_id, string $message): bool {
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");
    $stmt->bind_param("is", $user_id, $message);
    return $stmt->execute();
}

function fetch_notifications(mysqli $conn, int $user_id, int $limit = 10, bool $only_unread = false) {
    if ($only_unread) {
        $stmt = $conn->prepare("SELECT id, message, is_read, created_at FROM notifications WHERE user_id=? AND is_read=0 ORDER BY created_at DESC LIMIT ?");
    } else {
        $stmt = $conn->prepare("SELECT id, message, is_read, created_at FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT ?");
    }
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    return $stmt->get_result();
}

function mark_notifications_read(mysqli $conn, int $user_id): bool {
    $stmt = $conn->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0");
    $stmt->bind_param("i", $user_id);
    return $stmt->execute();
}
