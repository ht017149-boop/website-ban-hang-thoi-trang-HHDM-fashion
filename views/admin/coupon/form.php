<?php
$escapeCoupon = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$isEdit = (int) ($couponForm['coupon_id'] ?? 0) > 0;
$pageAction = $isEdit
    ? 'index.php?page=admin-coupon-edit&id=' . (int) $couponForm['coupon_id']
    : 'index.php?page=admin-coupon-create';
?>
<span class="eyebrow">HHDM FASHION · KHUYẾN MÃI</span>
<h1 class="page-title"><?= $isEdit ? 'Chỉnh sửa mã giảm giá' : 'Tạo mã giảm giá' ?></h1>
<p class="page-intro">Thiết lập mã khuyến mãi toàn sàn cho khách hàng nhập tại bước thanh toán.</p>

<section class="panel">
  <div class="panel-head">
    <h2><?= $isEdit ? 'Cập nhật mã: ' . $escapeCoupon($couponForm['code']) : 'Thông tin mã giảm giá mới' ?></h2>
    <a href="index.php?page=admin-coupons">← DANH SÁCH MÃ GIẢM GIÁ</a>
  </div>
  <?php if ($couponErrors): ?>
    <div class="form-errors" role="alert">
      <?php foreach ($couponErrors as $error): ?><div><?= $escapeCoupon($error) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= $pageAction ?>">
    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
    <input type="hidden" name="action" value="save_coupon">
    <input type="hidden" name="coupon_id" value="<?= (int) $couponForm['coupon_id'] ?>">
    <div class="form-grid">
      <div class="field">
        <label for="code">MÃ GIẢM GIÁ (IN HOA, KHÔNG DẤU)</label>
        <input id="code" name="code" maxlength="40" value="<?= $escapeCoupon($couponForm['code']) ?>" placeholder="Ví dụ: HHDM10 hoặc SALE50K" style="text-transform:uppercase;font-family:monospace" required>
      </div>
      <div class="field">
        <label for="status">TRẠNG THÁI</label>
        <select id="status" name="status">
          <option value="active" <?= $couponForm['status'] === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
          <option value="inactive" <?= $couponForm['status'] === 'inactive' ? 'selected' : '' ?>>Tạm ẩn</option>
        </select>
      </div>
      <div class="field full">
        <label for="description">MÔ TẢ NGẮN (KHÔNG BẮT BUỘC)</label>
        <input id="description" name="description" maxlength="255" value="<?= $escapeCoupon($couponForm['description']) ?>" placeholder="Ví dụ: Giảm 15% cho đơn từ 500.000₫ nhân dịp cuối tuần">
      </div>
      <div class="field">
        <label for="discount_type">LOẠI GIẢM GIÁ</label>
        <select id="discount_type" name="discount_type">
          <option value="percent" <?= $couponForm['discount_type'] === 'percent' ? 'selected' : '' ?>>Theo phần trăm (%)</option>
          <option value="fixed" <?= $couponForm['discount_type'] === 'fixed' ? 'selected' : '' ?>>Số tiền cố định (₫)</option>
        </select>
      </div>
      <div class="field">
        <label for="discount_value">GIÁ TRỊ GIẢM (% HOẶC ₫)</label>
        <input id="discount_value" name="discount_value" type="number" step="1" min="1" value="<?= $escapeCoupon($couponForm['discount_value']) ?>" placeholder="Ví dụ: 15 hoặc 50000" required>
      </div>
      <div class="field" id="max-discount-field">
        <label for="max_discount">GIẢM TỐI ĐA (₫ · CHỈ DÙNG CHO %)</label>
        <input id="max_discount" name="max_discount" type="number" step="1000" min="1000" value="<?= $escapeCoupon($couponForm['max_discount']) ?>" placeholder="Để trống nếu không giới hạn">
      </div>
      <div class="field">
        <label for="min_order_amount">ĐƠN HÀNG TỐI THIỂU (₫)</label>
        <input id="min_order_amount" name="min_order_amount" type="number" step="1000" min="0" value="<?= $escapeCoupon($couponForm['min_order_amount']) ?>" required>
      </div>
      <div class="field">
        <label for="usage_limit">TỔNG SỐ LƯỢT SỬ DỤNG TỐI ĐA</label>
        <input id="usage_limit" name="usage_limit" type="number" step="1" min="1" value="<?= $escapeCoupon($couponForm['usage_limit']) ?>" placeholder="Để trống nếu không giới hạn">
      </div>
      <div class="field">
        <label for="per_user_limit">SỐ LƯỢT TỐI ĐA / MỖI KHÁCH HÀNG</label>
        <input id="per_user_limit" name="per_user_limit" type="number" step="1" min="1" value="<?= $escapeCoupon($couponForm['per_user_limit']) ?>" required>
      </div>
      <div class="field">
        <label for="starts_at">BẮT ĐẦU ÁP DỤNG (KHÔNG BẮT BUỘC)</label>
        <input id="starts_at" name="starts_at" type="datetime-local" value="<?= $escapeCoupon($couponForm['starts_at']) ?>">
      </div>
      <div class="field">
        <label for="expires_at">HẾT HẠN ÁP DỤNG (KHÔNG BẮT BUỘC)</label>
        <input id="expires_at" name="expires_at" type="datetime-local" value="<?= $escapeCoupon($couponForm['expires_at']) ?>">
      </div>
      <div class="field full">
        <div class="actions">
          <button class="button" type="submit"><?= $isEdit ? 'LƯU THAY ĐỔI' : 'TẠO MÃ GIẢM GIÁ' ?></button>
          <a class="button button-light" href="index.php?page=admin-coupons" style="text-decoration:none">HỦY</a>
        </div>
      </div>
    </div>
  </form>
</section>
<script>
(() => {
  const typeSelect = document.getElementById('discount_type');
  const maxField = document.getElementById('max-discount-field');
  const maxInput = document.getElementById('max_discount');
  const sync = () => {
    const isPercent = typeSelect.value === 'percent';
    maxField.style.opacity = isPercent ? '1' : '.5';
    maxInput.disabled = !isPercent;
    if (!isPercent) maxInput.value = '';
  };
  typeSelect.addEventListener('change', sync);
  sync();
})();
</script>
