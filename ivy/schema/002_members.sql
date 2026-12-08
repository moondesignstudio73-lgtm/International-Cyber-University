-- Optional members are distinct from the owner account, published posts and the application inbox.
CREATE TABLE IF NOT EXISTS community_members (
  id CHAR(36) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  email_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  private_profile VARCHAR(2048) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  password_hash VARCHAR(255) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  oauth_identity CHAR(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  status ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending',
  session_epoch INT UNSIGNED NOT NULL DEFAULT 0,
  consent_at CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  created_at CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  updated_at CHAR(24) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY(id),
  UNIQUE KEY member_email(email_digest),
  UNIQUE KEY member_oauth(oauth_identity),
  KEY member_state(status,created_at,id)
) ENGINE=InnoDB DEFAULT CHARACTER SET ascii;
