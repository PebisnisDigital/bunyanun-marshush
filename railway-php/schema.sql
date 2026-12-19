CREATE TABLE IF NOT EXISTS bun_donations (
 id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 amount INT UNSIGNED NOT NULL CHECK (amount BETWEEN 1000 AND 100000000),
 method ENUM('transfer','qris') NOT NULL,
 payer VARCHAR(90) NOT NULL,
 email VARCHAR(254) NOT NULL,
 whatsapp VARCHAR(16) NOT NULL,
 status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
 settlement_ref VARCHAR(100) CHARACTER SET ascii COLLATE ascii_bin UNIQUE,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 reviewed_at DATETIME NULL,
 INDEX bun_donations_newest_idx (created_at,id),
 CHECK ((status='verified') = (settlement_ref IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
