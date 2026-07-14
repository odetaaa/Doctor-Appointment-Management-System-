<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "RememberMe.php";

class Auth {
    private mysqli $conn;
    private int $timeout = 900; // 15 minuta

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    // ===== LOGIN =====
    public function login(string $email, string $password) {
        $sql = "SELECT users.id, users.email, users.password, users.role_id, users.user_type, users.is_email_verified, roles.role_name
                FROM users
                JOIN roles ON users.role_id = roles.id
                WHERE users.email = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        if ($result->num_rows !== 1) return false;

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {
            // ok
        } else {
            $stored = (string)$user['password'];
            $looks_hashed = (substr($stored, 0, 4) === '$2y$') || (substr($stored, 0, 7) === '$argon2');

            if (!$looks_hashed && hash_equals($stored, (string)$password)) {
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $this->conn->prepare("UPDATE users SET password=? WHERE id=?");
                $upd->bind_param("si", $new_hash, $user['id']);
                $upd->execute();
                $user['password'] = $new_hash;
            } else {
                return false;
            }
        }

        $_SESSION['last_activity'] = time();
        return $user;
    }

    // ===== CHECK SESSION =====
    public function checkSession(): void {
        // 1) nese s'ka session, provo remember me
        if (!isset($_SESSION['user_id'])) {
            $rm = new RememberMe($this->conn);
            $uid = $rm->autoLogin();

            if ($uid !== null) {
                // ngarko user data dhe krijo session minimal
                $stmt = $this->conn->prepare("
                    SELECT users.id, users.email, users.user_type, users.is_email_verified, roles.role_name
                    FROM users
                    JOIN roles ON users.role_id = roles.id
                    WHERE users.id=?
                    LIMIT 1
                ");
                $stmt->bind_param("i", $uid);
                $stmt->execute();
                $u = $stmt->get_result()->fetch_assoc();

                if ($u && (int)$u['is_email_verified'] === 1) {
                    $_SESSION['user_id']   = (int)$u['id'];
                    $_SESSION['email']     = $u['email'];
                    $_SESSION['role_name'] = $u['role_name'];
                    $_SESSION['user_type'] = $u['user_type'];
                    $_SESSION['last_activity'] = time();
                }
            }
        }

        // 2) nese prap s'ka session, ktheje te login
        if (!isset($_SESSION['user_id'])) {
            header("Location: login.php");
            exit;
        }

        // 3) timeout logjika jote
        if (isset($_SESSION['last_activity'])) {
            if ((time() - $_SESSION['last_activity']) > $this->timeout) {
                $this->logout();
            } else {
                $_SESSION['last_activity'] = time();
            }
        } else {
            $_SESSION['last_activity'] = time();
        }
    }

    // ===== LOGOUT =====
    public function logout(): void {
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit;
    }
}
