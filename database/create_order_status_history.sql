USE website_ban_hang_thoi_trang;

CREATE TABLE IF NOT EXISTS order_status_history (
  history_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id BIGINT UNSIGNED NOT NULL,
  previous_status VARCHAR(30) NULL,
  status VARCHAR(30) NOT NULL,
  workflow_type VARCHAR(30) NOT NULL DEFAULT 'order',
  workflow_status VARCHAR(30) NOT NULL,
  note VARCHAR(500) NULL,
  actor_type VARCHAR(20) NOT NULL DEFAULT 'system',
  actor_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (history_id),
  KEY idx_order_status_history_order (order_id, created_at),
  KEY idx_order_status_history_status (status),
  CONSTRAINT fk_order_status_history_order
    FOREIGN KEY (order_id) REFERENCES orders(order_id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO order_status_history
  (order_id, previous_status, status, workflow_type, workflow_status, note, actor_type)
SELECT ws.order_id, NULL, ws.status,
       CASE
         WHEN ws.return_request_status <> 'none' THEN 'return'
         WHEN ws.cancel_request_status <> 'none' THEN 'cancel'
         WHEN ws.refund_status <> 'none' THEN 'refund'
         ELSE 'order'
       END,
       CASE
         WHEN ws.return_request_status <> 'none' THEN ws.return_request_status
         WHEN ws.cancel_request_status <> 'none' THEN ws.cancel_request_status
         WHEN ws.refund_status <> 'none' THEN ws.refund_status
         ELSE ws.status
       END,
       'Khoi tao lich su tu du lieu don hang hien co',
       'system'
FROM order_workflow_state ws
WHERE NOT EXISTS (
  SELECT 1 FROM order_status_history h WHERE h.order_id = ws.order_id
);
