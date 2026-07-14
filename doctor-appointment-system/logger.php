<?php
class Logger {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Merr të gjitha log-et
    public function getAll() {
        $sql = "SELECT * FROM logs ORDER BY created_at DESC";
        $result = $this->conn->query($sql);
        $logs = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $logs[] = $row;
            }
        }
        return $logs;
    }

    // Shto një log
    public function add($user_id, $action) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        $stmt = $this->conn->prepare("INSERT INTO logs (user_id, action, ip_address) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $action, $ip);
        $stmt->execute();
    }
}
?>
