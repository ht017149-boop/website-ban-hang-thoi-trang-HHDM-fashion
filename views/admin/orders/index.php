<?php
$escapeOrder = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$orderMoney = static fn($value): string => number_format((float) $value, 0, ',', '.') . ' ₫';
$orderDateTime = static fn($value): string => $value ? date('d/m/Y H:i', strtotime((string) $value)) : '—';
$orderStatus = ['pending' => 'Chờ thanh toán', 'confirmed' => 'Đã xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Đã giao', 'cancelled' => 'Đã hủy'];
$orderCounts = array_count_values(array_column($orders, 'status'));
?>
<style>
.orders-intro{margin:0 0 22px;color:#73776f;font-size:13px;line-height:1.65}.order-tools{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:16px 0}.order-tools input,.order-tools select{height:42px;min-width:200px;border:1px solid #dedfd8;border-radius:4px;background:#fff;padding:0 12px;font:12px 'DM Sans',Arial,sans-serif}.order-tools input{flex:1}.order-tools input:focus,.order-tools select:focus{outline:2px solid #dce5d5;border-color:#78866c}.order-counts{display:flex;gap:9px;flex-wrap:wrap;margin:18px 0}.order-counts span{background:#f0f2ed;border-radius:20px;padding:8px 12px;font-size:11px;color:#4f5948}.order-card{background:#fff;border:1px solid #e8e9e3;border-radius:7px;padding:22px;margin:14px 0;box-shadow:0 2px 8px rgba(35,40,30,.035)}.order-card-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start;border-bottom:1px solid #eee;padding-bottom:16px}.order-card h2{font:600 17px 'DM Sans',Arial,sans-serif;margin:0 0 7px;color:#292d26}.order-meta{color:#70746b;font-size:12px;line-height:1.75}.order-fields{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin:18px 0}.order-fields strong{display:inline-block;margin:7px 0 3px;color:#555a50;font-size:10px;letter-spacing:.06em}.order-items{font-size:12px;line-height:1.9;padding:14px 16px;background:#f8f8f5;border-radius:5px}.order-items>strong{display:inline-block;margin-bottom:5px;color:#555a50;font-size:10px;letter-spacing:.06em}.order-action{display:flex;gap:10px;align-items:end;flex-wrap:wrap;padding-top:15px;margin-top:15px;border-top:1px solid #eee}.order-action label{display:grid;gap:6px;font-size:11px;color:#555a50}.order-action input{height:39px;min-width:220px;border:1px solid #dedfd8;border-radius:4px;padding:0 10px;font:12px 'DM Sans',Arial,sans-serif}.order-action input:focus{outline:2px solid #dce5d5;border-color:#78866c}.order-badge{white-space:nowrap;padding:7px 11px;border-radius:20px;background:#f0f2ed;color:#59654d;font-size:11px;font-weight:700}.order-voucher{margin-top:12px;padding:12px 14px;background:#fff8e7;border-radius:5px;color:#72570d;font-size:12px;line-height:1.7}.order-cancel{padding:12px 14px;background:#fff8f7;border-radius:5px;margin-top:14px}.order-tools .button{height:40px;display:inline-flex;align-items:center;text-decoration:none}.order-visible-count{font-size:11px;color:#777}@media(max-width:600px){.order-fields{grid-template-columns:1fr;gap:8px}.order-card{padding:16px}.order-card-head{align-items:flex-start}.order-action label,.order-action input{width:100%;min-width:0}.order-tools input,.order-tools select{width:100%;min-width:0}}
</style>
<span class="eyebrow">QUẢN LÝ CỬA HÀNG</span>
<h1 class="page-title"><?= $showArchivedOrders ? 'Đơn hàng đã lưu trữ' : 'Đơn hàng' ?></h1>
<p class="orders-intro">Theo dõi trạng thái đơn, thông tin khách hàng và thanh toán; xử lý yêu cầu hủy hoặc lưu trữ đơn đã hoàn tất.</p>
<div class="order-tools"><a class="button" href="index.php?page=admin-orders">ĐƠN ĐANG HIỂN THỊ</a><a class="button" href="index.php?page=admin-orders&amp;archived=1">ĐƠN ĐÃ LƯU TRỮ</a></div>
<div class="order-counts"><span>Chờ thanh toán: <?= (int) ($orderCounts['pending'] ?? 0) ?></span><span>Chờ xử lý: <?= (int) ($orderCounts['confirmed'] ?? 0) ?></span><span>Đang giao: <?= (int) ($orderCounts['shipping'] ?? 0) ?></span><span>Đã giao: <?= (int) ($orderCounts['completed'] ?? 0) ?></span><span>Đã hủy: <?= (int) ($orderCounts['cancelled'] ?? 0) ?></span></div>
<div class="order-tools"><input id="order-search" type="search" placeholder="Tìm theo mã đơn, tên khách hoặc email"><select id="order-filter"><option value="all">Tất cả trạng thái</option><?php foreach ($orderStatus as $statusKey => $statusLabel): ?><option value="<?= $escapeOrder($statusKey) ?>"><?= $escapeOrder($statusLabel) ?></option><?php endforeach; ?></select><span id="order-visible-count" class="order-visible-count"></span></div>
<?php if (!$orders): ?><section class="panel"><div class="empty"><?= $showArchivedOrders ? 'Chưa có đơn nào được lưu trữ.' : 'Chưa có đơn hàng.' ?></div></section><?php endif; ?>
<?php foreach ($orders as $order): ?>
<?php $searchText = implode(' ', [$order['order_id'], $order['full_name'], $order['email'], $order['recipient_name'], $order['recipient_phone'], implode(' ', array_column($order['items'], 'product_name'))]); ?>
<article class="order-card" data-status="<?= $escapeOrder($order['status']) ?>" data-search="<?= $escapeOrder($searchText) ?>">
  <div class="order-card-head">
    <div>
      <h2>Đơn #<?= (int) $order['order_id'] ?> · <?= $orderMoney($order['total_amount']) ?></h2>
      <div class="order-meta">
        <strong>Người đặt:</strong> <?= $escapeOrder($order['full_name']) ?> · <?= $escapeOrder($order['email']) ?><br>
      </div>
    </div>
    <span class="order-badge"><?= $escapeOrder($orderStatus[$order['status']] ?? $order['status']) ?></span>
  </div>
  <?php if (!empty($order['archived_at'])): ?><div class="order-meta">Đã lưu trữ lúc <?= $escapeOrder($orderDateTime($order['archived_at'])) ?></div><?php endif; ?>
  <div class="order-fields">
    <div class="order-meta">
      <strong>NGƯỜI MUA / NHẬN HÀNG</strong><br>
      <?= $escapeOrder($order['recipient_name']) ?> · <?= $escapeOrder($order['recipient_phone']) ?><br>
      <strong>ĐỊA CHỈ NHẬN HÀNG</strong><br><?= nl2br($escapeOrder($order['shipping_address'])) ?>
    </div>
    <div class="order-meta">
      <strong>NGÀY ĐẶT</strong><br><?= $escapeOrder($orderDateTime($order['order_date'])) ?><br>
      <strong>THANH TOÁN</strong><br><?= ($order['payment_method'] ?? '') === 'cod' ? (!empty($order['cod_collected_at']) ? 'COD · đã thu lúc ' . $escapeOrder($orderDateTime($order['cod_collected_at'])) : 'COD · thu khi nhận hàng') : (($order['payment_status'] ?? '') === 'paid' ? 'Chuyển khoản · đã thanh toán' : (($order['payment_status'] ?? '') === 'cancelled' ? 'Chuyển khoản · đã hủy' : 'Chuyển khoản · chờ thanh toán')) ?>
    </div>
  </div>
  <?php if (($order['cancel_request_status'] ?? '') === 'requested'): ?>
    <section class="order-voucher"><strong>KHÁCH YÊU CẦU HỦY</strong><br>
      Lý do: <?= $escapeOrder($order['cancel_reason'] ?? '') ?> · Gửi lúc <?= $escapeOrder($orderDateTime($order['cancel_requested_at'] ?? null)) ?>
      <form class="order-action" method="post" action="index.php?page=admin-orders">
        <input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>"><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>"><input type="hidden" name="action" value="review_cancellation">
        <label>Ghi chú xử lý<input name="admin_note" maxlength="500" placeholder="Lý do từ chối hoặc ghi chú hoàn tiền"></label>
        <button class="button" type="submit" name="decision" value="approve">DUYỆT HỦY &amp; HOÀN TỒN</button>
        <button class="button" type="submit" name="decision" value="reject">TỪ CHỐI YÊU CẦU</button>
      </form>
    </section>
  <?php elseif (($order['cancel_request_status'] ?? '') === 'rejected'): ?>
    <div class="order-meta">Yêu cầu hủy bị từ chối: <?= $escapeOrder($order['cancel_admin_note'] ?? '') ?></div>
  <?php elseif (($order['cancel_request_status'] ?? '') === 'admin_cancelled'): ?>
    <div class="order-meta">Đơn đã được admin hủy. Lý do: <?= $escapeOrder($order['cancel_reason'] ?? '') ?></div>
  <?php endif; ?>
  <?php if (in_array($order['status'], ['pending', 'confirmed'], true) && ($order['cancel_request_status'] ?? 'none') !== 'requested'): ?>
    <form class="order-action" method="post" action="index.php?page=admin-orders"><input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>"><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>"><input type="hidden" name="action" value="cancel_order"><label>Lý do admin hủy<input name="cancel_reason" maxlength="500" placeholder="Nhập lý do hủy đơn" required></label><button class="button" type="submit">HỦY ĐƠN &amp; HOÀN TỒN</button></form>
  <?php endif; ?>
  <?php if (($order['refund_status'] ?? '') === 'pending'): ?>
    <form class="order-action" method="post" action="index.php?page=admin-orders"><input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>"><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>"><input type="hidden" name="action" value="mark_refunded"><label>Mã giao dịch / ghi chú hoàn tiền<input name="refund_note" maxlength="500" placeholder="Nhập mã giao dịch hoàn tiền" required></label><button class="button" type="submit">GHI NHẬN ĐÃ HOÀN TIỀN</button></form>
  <?php elseif (($order['refund_status'] ?? '') === 'refunded'): ?>
    <div class="order-meta">Đã ghi nhận hoàn tiền: <?= $escapeOrder($order['refund_note'] ?? '') ?></div>
  <?php endif; ?>
  <div class="order-items"><strong>SẢN PHẨM ĐÃ ĐẶT</strong><br>
    <?php foreach ($order['items'] as $item): ?>
      • <?= $escapeOrder($item['product_name']) ?> / Size <?= $escapeOrder($item['size']) ?> × <?= (int) $item['quantity'] ?> — <?= $orderMoney($item['subtotal']) ?><br>
    <?php endforeach; ?>
  </div>
  <?php if (!empty($order['note'])): ?><div class="order-voucher"><?= $escapeOrder($order['note']) ?></div><?php endif; ?>
  <?php if ($order['vouchers']): ?><div class="order-voucher">Voucher giao trễ đã phát: <?php foreach ($order['vouchers'] as $voucher): ?><?= $escapeOrder($voucher['code']) ?> cho <?= $escapeOrder($voucher['product_name']) ?> · <?= (int) $voucher['discount_percent'] ?>% &nbsp;<?php endforeach; ?></div><?php endif; ?>
  <?php if (in_array($order['status'], ['cancelled', 'completed'], true)): ?><form class="order-action" method="post" action="index.php?page=admin-orders"><input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>"><input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>"><input type="hidden" name="action" value="<?= !empty($order['archived_at']) ? 'restore_order' : 'archive_order' ?>"><button class="button" type="submit"><?= !empty($order['archived_at']) ? 'KHÔI PHỤC ĐƠN' : 'LƯU TRỮ ĐƠN' ?></button></form><?php endif; ?>
</article>
<?php endforeach; ?>
<script>
(() => { const cards = [...document.querySelectorAll('.order-card')]; const search = document.getElementById('order-search'); const filter = document.getElementById('order-filter'); const count = document.getElementById('order-visible-count'); const update = () => { const q = search.value.trim().toLocaleLowerCase('vi'); let visible = 0; cards.forEach(card => { const show = (filter.value === 'all' || card.dataset.status === filter.value) && card.dataset.search.toLocaleLowerCase('vi').includes(q); card.hidden = !show; if (show) visible++; }); count.textContent = `${visible} / ${cards.length} đơn`; }; search.addEventListener('input', update); filter.addEventListener('change', update); update(); })();
</script>
