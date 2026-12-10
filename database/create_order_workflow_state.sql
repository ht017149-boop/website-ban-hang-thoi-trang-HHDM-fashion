USE website_ban_hang_thoi_trang;

CREATE TABLE IF NOT EXISTS order_workflow_state (
  order_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  cancel_request_status VARCHAR(20) NOT NULL DEFAULT 'none',
  cancel_reason VARCHAR(500) NULL,
  cancel_requested_at DATETIME NULL,
  cancel_reviewed_at DATETIME NULL,
  cancel_admin_note VARCHAR(500) NULL,
  refund_status VARCHAR(20) NOT NULL DEFAULT 'none',
  refund_note VARCHAR(500) NULL,
  archived_at DATETIME NULL,
  return_request_status VARCHAR(20) NOT NULL DEFAULT 'none',
  return_reason VARCHAR(500) NULL,
  return_requested_at DATETIME NULL,
  return_reviewed_at DATETIME NULL,
  return_admin_note VARCHAR(500) NULL,
  return_received_at DATETIME NULL,
  return_bank_name VARCHAR(100) NULL,
  return_account_name VARCHAR(150) NULL,
  return_account_number VARCHAR(30) NULL,
  refund_evidence_image VARCHAR(500) NULL,
  return_evidence_media TEXT NULL,
  PRIMARY KEY (order_id),
  KEY idx_order_workflow_status (status),
  KEY idx_order_workflow_archived (archived_at),
  CONSTRAINT fk_order_workflow_state_order
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO order_workflow_state
  (order_id, status, cancel_request_status, cancel_reason, cancel_requested_at,
   cancel_reviewed_at, cancel_admin_note, refund_status, refund_note, archived_at,
   return_request_status, return_reason, return_requested_at, return_reviewed_at,
   return_admin_note, return_received_at, return_bank_name, return_account_name,
   return_account_number, refund_evidence_image, return_evidence_media)
SELECT order_id, status, cancel_request_status, cancel_reason, cancel_requested_at,
       cancel_reviewed_at, cancel_admin_note, refund_status, refund_note, archived_at,
       return_request_status, return_reason, return_requested_at, return_reviewed_at,
       return_admin_note, return_received_at, return_bank_name, return_account_name,
       return_account_number, refund_evidence_image, return_evidence_media
FROM orders;

ALTER TABLE orders
  DROP INDEX idx_orders_status,
  DROP COLUMN status,
  DROP COLUMN cancel_request_status,
  DROP COLUMN cancel_reason,
  DROP COLUMN cancel_requested_at,
  DROP COLUMN cancel_reviewed_at,
  DROP COLUMN cancel_admin_note,
  DROP COLUMN refund_status,
  DROP COLUMN refund_note,
  DROP COLUMN archived_at,
  DROP COLUMN return_request_status,
  DROP COLUMN return_reason,
  DROP COLUMN return_requested_at,
  DROP COLUMN return_reviewed_at,
  DROP COLUMN return_admin_note,
  DROP COLUMN return_received_at,
  DROP COLUMN return_bank_name,
  DROP COLUMN return_account_name,
  DROP COLUMN return_account_number,
  DROP COLUMN refund_evidence_image,
  DROP COLUMN return_evidence_media;
