<?php
class Logger {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Funksion për të ruajtur log
    public function save($user_id, $action) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';

        $stmt = $this->conn->prepare("
            INSERT INTO logs (user_id, action, ip_address)
            VALUES (?, ?, ?)
        ");
        $stmt->bind_param("iss", $user_id, $action, $ip);
        $stmt->execute();
    }

    // Opsional: Merr të gjithë logs (për admin)
    public function getAll() {
        $result = $this->conn->query("SELECT * FROM logs ORDER BY created_at DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }
}
?>
