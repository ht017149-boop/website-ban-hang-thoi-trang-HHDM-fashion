USE website_ban_hang_thoi_trang;

ALTER TABLE orders
  ADD COLUMN return_request_status VARCHAR(20) NOT NULL DEFAULT 'none',
  ADD COLUMN return_reason VARCHAR(500) NULL,
  ADD COLUMN return_requested_at DATETIME NULL,
  ADD COLUMN return_reviewed_at DATETIME NULL,
  ADD COLUMN return_admin_note VARCHAR(500) NULL,
  ADD COLUMN return_received_at DATETIME NULL,
  ADD COLUMN return_bank_name VARCHAR(100) NULL,
  ADD COLUMN return_account_name VARCHAR(150) NULL,
  ADD COLUMN return_account_number VARCHAR(30) NULL,
  ADD COLUMN return_evidence_media TEXT NULL;
