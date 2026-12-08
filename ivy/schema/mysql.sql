-- MySQL 5.7+/MariaDB 10.4+. Run once using the hosting database administrator.
CREATE TABLE IF NOT EXISTS community_posts (
  id VARCHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  type ENUM('notice','discussion','photo','interest') NOT NULL,
  status ENUM('pending','approved','reviewed','rejected','hidden') NOT NULL,
  title VARCHAR(100) NOT NULL,
  body TEXT NOT NULL,
  nickname VARCHAR(40) NOT NULL,
  contact VARCHAR(160) NOT NULL DEFAULT '',
  media_key VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL DEFAULT '',
  pinned TINYINT UNSIGNED NOT NULL DEFAULT 0,
  created_at CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (id),
  KEY public_feed (type,status,pinned,created_at,id),
  KEY moderation_queue (status,created_at)
) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS community_limits (
  bucket INT UNSIGNED NOT NULL,
  visitor CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  count INT UNSIGNED NOT NULL,
  PRIMARY KEY (bucket,visitor)
) ENGINE=InnoDB DEFAULT CHARACTER SET ascii;
-- Private intake. No name, address, phone or student number is stored in plaintext.
CREATE TABLE IF NOT EXISTS community_applications (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  status ENUM('pending','reviewed') NOT NULL DEFAULT 'pending',
  payload VARCHAR(2048) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  expires_at CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (id),
  KEY expiry (expires_at,id),
  KEY review_status (status,created_at,id)
) ENGINE=InnoDB DEFAULT CHARACTER SET ascii;
