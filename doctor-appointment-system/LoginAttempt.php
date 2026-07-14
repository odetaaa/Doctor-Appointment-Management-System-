<?php
class LoginAttempt {
    private $conn;
    private $max_attempts = 7;
    private $lock_time = 30; // minuta

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Shto një tentativë login
    public function addAttempt($email) {
        // Kontrollo nëse email ekziston në login_attempts
        $stmt = $this->conn->prepare("SELECT * FROM login_attempts WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            // Rrit attempts
            $attempts = $row['attempts'] + 1;
            $stmt = $this->conn->prepare("UPDATE login_attempts SET attempts=?, last_attempt=NOW() WHERE email=?");
            $stmt->bind_param("is", $attempts, $email);
            $stmt->execute();
        } else {
            // Shto të ri
            $stmt = $this->conn->prepare("INSERT INTO login_attempts (email, attempts, last_attempt) VALUES (?, 1, NOW())");
            $stmt->bind_param("s", $email);
            $stmt->execute();
        }
    }

    // Kontrollo nëse email-i është i bllokuar
    public function isLocked($email) {
        $stmt = $this->conn->prepare("SELECT * FROM login_attempts WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if ($row['attempts'] >= $this->max_attempts) {
                $last_attempt = strtotime($row['last_attempt']);
                $now = time();
                if (($now - $last_attempt) < ($this->lock_time * 60)) {
                    return true; // i bllokuar
                } else {
                    // Reset pas 30 min
                    $stmt = $this->conn->prepare("UPDATE login_attempts SET attempts=0 WHERE email=?");
                    $stmt->bind_param("s", $email);
                    $stmt->execute();
                    return false;
                }
            }
        }
        return false;
    }

    // Pas login të suksesshëm, reset tentativat
    public function reset($email) {
        $stmt = $this->conn->prepare("DELETE FROM login_attempts WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
    }
}
?>
