-- Jalankan sekali pada database aplikasi yang sudah ada, sebelum menyalakan versi baru.
CREATE TABLE IF NOT EXISTS request_limits (
    bucket CHAR(64) PRIMARY KEY,
    hits INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at BIGINT NOT NULL,
    INDEX idx_limit_expiry (expires_at)
);
