<?php
$escapeCoupon = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$moneyCoupon = static fn($value): string => number_format((float) $value, 0, ',', '.') . '₫';
$formatDate = static fn(?string $value): string => $value ? date('d/m/Y H:i', strtotime($value)) : 'Không giới hạn';
?>
<span class="eyebrow">HHDM FASHION · KHUYẾN MÃI</span>
<h1 class="page-title">Mã giảm giá</h1>
<p class="page-intro">Tạo và quản lý mã giảm giá toàn sàn theo phần trăm hoặc số tiền cố định, điều kiện đơn tối thiểu, giới hạn lượt dùng và thời gian áp dụng.</p>

<section class="panel">
  <div class="panel-head"><h2>Danh sách mã giảm giá <span class="muted">(<?= count($couponList) ?>)</span></h2></div>
  <div class="actions" style="margin-bottom:15px">
    <a class="button" href="index.php?page=admin-coupon-create" style="text-decoration:none">＋ TẠO MÃ GIẢM GIÁ</a>
  </div>
  <?php if (!$couponList): ?>
    <div class="empty">Chưa có mã giảm giá nào. Bấm "Tạo mã giảm giá" để bắt đầu chiến dịch khuyến mãi.</div>
  <?php else: ?>
    <div class="table-wrap"><table>
      <thead>
        <tr>
          <th>MÃ CODE</th>
          <th>MỨC GIẢM</th>
          <th>ĐIỀU KIỆN</th>
          <th>LƯỢT DÙNG</th>
          <th>THỜI GIAN ÁP DỤNG</th>
          <th>TRẠNG THÁI</th>
          <th>THAO TÁC</th>
        </tr>
      </thead>
      <tbody><?php foreach ($couponList as $coupon):
        $stateLabel = 'Đang hoạt động';
        $stateClass = 'badge-admin';
        if ($coupon['status'] !== 'active') {
            $stateLabel = 'Tạm ẩn';
            $stateClass = 'badge-customer';
        } elseif ((int) $coupon['is_expired'] === 1) {
            $stateLabel = 'Đã hết hạn';
            $stateClass = 'badge-customer';
        } elseif ((int) $coupon['is_exhausted'] === 1) {
            $stateLabel = 'Hết lượt';
            $stateClass = 'badge-customer';
        } elseif ((int) $coupon['is_upcoming'] === 1) {
            $stateLabel = 'Sắp diễn ra';
            $stateClass = 'badge-customer';
        }
      ?>
        <tr>
          <td>
            <div class="person" style="font-family:monospace;font-size:13px;letter-spacing:.04em"><?= $escapeCoupon($coupon['code']) ?></div>
            <?php if (!empty($coupon['description'])): ?><div class="muted"><?= $escapeCoupon($coupon['description']) ?></div><?php endif; ?>
          </td>
          <td>
            <?php if ($coupon['discount_type'] === 'percent'): ?>
              <strong>Giảm <?= (int) $coupon['discount_value'] ?>%</strong>
              <?php if ($coupon['max_discount'] !== null): ?>
                <div class="muted">Tối đa <?= $moneyCoupon($coupon['max_discount']) ?></div>
              <?php endif; ?>
            <?php else: ?>
              <strong>Giảm <?= $moneyCoupon($coupon['discount_value']) ?></strong>
            <?php endif; ?>
          </td>
          <td>
            <div>Đơn từ <?= $moneyCoupon($coupon['min_order_amount']) ?></div>
            <div class="muted">Tối đa <?= (int) $coupon['per_user_limit'] ?> lượt/khách</div>
          </td>
          <td>
            <strong><?= (int) $coupon['used_count'] ?></strong><?= $coupon['usage_limit'] !== null ? ' / ' . (int) $coupon['usage_limit'] : ' / ∞' ?>
          </td>
          <td class="muted">
            <div>Từ: <?= $escapeCoupon($formatDate($coupon['starts_at'])) ?></div>
            <div>Đến: <?= $escapeCoupon($formatDate($coupon['expires_at'])) ?></div>
          </td>
          <td><span class="badge <?= $stateClass ?>"><?= $escapeCoupon($stateLabel) ?></span></td>
          <td>
            <div class="actions">
              <a class="button button-light" href="index.php?page=admin-coupon-edit&amp;id=<?= (int) $coupon['coupon_id'] ?>" style="text-decoration:none">Sửa</a>
              <form method="post" action="index.php?page=admin-coupons">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <input type="hidden" name="action" value="toggle_coupon">
                <input type="hidden" name="coupon_id" value="<?= (int) $coupon['coupon_id'] ?>">
                <button class="button button-light" type="submit"><?= $coupon['status'] === 'active' ? 'Tạm ẩn' : 'Kích hoạt' ?></button>
              </form>
              <form method="post" action="index.php?page=admin-coupons" data-confirm="Bạn có chắc muốn xóa mã giảm giá này?">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <input type="hidden" name="action" value="delete_coupon">
                <input type="hidden" name="coupon_id" value="<?= (int) $coupon['coupon_id'] ?>">
                <button class="button button-danger" type="submit">Xóa</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</section>
