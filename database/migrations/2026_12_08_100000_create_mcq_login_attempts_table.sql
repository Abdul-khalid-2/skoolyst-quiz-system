-- Failed-login log used for brute-force throttling (5 failures per email or 20 per IP in 15 minutes).
-- Only SHA-256 hashes of the email and IP are stored, never the raw values.
CREATE TABLE IF NOT EXISTS mcq_login_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email_hash CHAR(64) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_login_attempts_email_time (email_hash, created_at),
    INDEX idx_login_attempts_ip_time (ip_hash, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
