-- Donation and exchange requests for REKINDLE item listings.
-- Safe to run repeatedly; this migration preserves existing users and items.

USE rekindle;

CREATE TABLE IF NOT EXISTS item_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_id INT UNSIGNED NOT NULL,
  requester_id INT UNSIGNED NOT NULL,
  request_type ENUM('Donation', 'Exchange') NOT NULL,
  message VARCHAR(1000) NULL,
  status ENUM('Pending', 'Accepted', 'Rejected', 'Completed') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_item_requests_requester_created (requester_id, created_at),
  KEY idx_item_requests_item_status (item_id, status),
  KEY idx_item_requests_requester_item_status (requester_id, item_id, status),
  CONSTRAINT fk_item_requests_item FOREIGN KEY (item_id) REFERENCES items (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_item_requests_requester FOREIGN KEY (requester_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
