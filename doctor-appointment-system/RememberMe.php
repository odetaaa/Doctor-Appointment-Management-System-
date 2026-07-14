<?php
class RememberMe {
    private mysqli $conn;
    private string $cookieName = "remember_token";
    private int $days = 30;

    public function __construct(mysqli $conn) {
        $this->conn = $conn;
    }

    private function hashToken(string $token): string {
        return hash('sha256', $token);
    }

    private function newToken(): string {
        return bin2hex(random_bytes(32)); // 64 chars
    }

    private function cookieExpireUnix(): int {
        return time() + ($this->days * 24 * 60 * 60);
    }

    /**
     * Krijon token (rotate) dhe e ruan:
     * - cookie: token plain
     * - DB: token hash (sha256) tek remember_tokens.token
     */
    public function setRememberCookie(int $userId): void {
        $tokenPlain = $this->newToken();
        $tokenHash  = $this->hashToken($tokenPlain);
        $expiresUnix = $this->cookieExpireUnix();
        $expiresAt   = date('Y-m-d H:i:s', $expiresUnix);

        // fshi tokenat e vjeter te ketij user-i (mban 1 aktiv)
        $del = $this->conn->prepare("DELETE FROM remember_tokens WHERE user_id=?");
        $del->bind_param("i", $userId);
        $del->execute();

        // RUAN hash tek kolona `token` (SI DB JOTE)
        $ins = $this->conn->prepare("INSERT INTO remember_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
        $ins->bind_param("iss", $userId, $tokenHash, $expiresAt);
        $ins->execute();

        setcookie($this->cookieName, $tokenPlain, [
            "expires"  => $expiresUnix,
            "path"     => "/",
            "httponly" => true,
            "secure"   => false,  // localhost pa https
            "samesite" => "Lax"
        ]);
    }

    public function clearRememberCookie(?int $userId = null): void {
        // fshi cookie
        setcookie($this->cookieName, "", time() - 3600, "/");

        // fshi token ne DB (opsionale)
        if ($userId !== null) {
            $del = $this->conn->prepare("DELETE FROM remember_tokens WHERE user_id=?");
            $del->bind_param("i", $userId);
            $del->execute();
        }
    }

    /**
     * Autologin nga cookie:
     * - verifikon tokenin (hash) ne DB
     * - kontrollon skadimin
     * - kthen userId nese ok, ndryshe null
     */
    public function autoLogin(): ?int {
        if (empty($_COOKIE[$this->cookieName])) return null;

        $tokenPlain = (string)$_COOKIE[$this->cookieName];
        $tokenHash  = $this->hashToken($tokenPlain);

        $stmt = $this->conn->prepare("
            SELECT user_id, expires_at
            FROM remember_tokens
            WHERE token=?
            LIMIT 1
        ");
        $stmt->bind_param("s", $tokenHash);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows !== 1) return null;

        $row = $res->fetch_assoc();
        if (strtotime($row['expires_at']) < time()) {
            return null;
        }

        $userId = (int)$row['user_id'];

        // rotate token per siguri
        $this->setRememberCookie($userId);

        return $userId;
    }
}
