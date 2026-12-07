USE website_ban_hang_thoi_trang;

ALTER TABLE comments
  ADD COLUMN order_id BIGINT UNSIGNED NULL,
  ADD UNIQUE KEY uq_comments_order_product_user (order_id, product_id, user_id);
