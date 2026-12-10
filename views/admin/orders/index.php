<?php
$escapeOrder = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$orderMoney = static fn($value): string => number_format((float) $value, 0, ',', '.') . ' ₫';
$orderDateTime = static fn($value): string => $value ? date('d/m/Y H:i', strtotime((string) $value)) : '—';
$orderStatusLabels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Hủy đơn'];
$orderCounts = array_count_values(array_column($orders, 'status'));
$activeReturnStatuses = ['requested', 'approved', 'received'];
$returnCount = count(array_filter(
  $orders,
  static fn(array $order): bool => in_array($order['return_request_status'] ?? 'none', $activeReturnStatuses, true)
));
$pendingCancellationCount = count(array_filter(
  $orders,
  static fn(array $order): bool => ($order['cancel_request_status'] ?? 'none') === 'requested'
));
$returnStatusLabels = ['requested' => 'Chờ duyệt trả hàng', 'approved' => 'Đã duyệt · chờ nhận hàng', 'received' => 'Chờ hoàn tiền', 'completed' => 'Đã hoàn tiền', 'rejected' => 'Từ chối trả hàng'];
?>
<style>
.orders-intro{margin:-10px 0 20px;color:#73776f;font-size:12px}
.order-tools{display:flex;gap:10px;flex-wrap:wrap;margin:14px 0}
.order-detail-overlay[hidden]{display:none}
.order-detail-overlay{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:20px;background:#20231f66}
.order-detail-dialog{width:min(630px,100%);max-height:90vh;overflow-y:auto;border-radius:8px;background:#fff;padding:22px 18px;color:#2d3445;box-shadow:0 18px 55px #15151530}
.order-detail-header{display:flex;align-items:flex-start;gap:13px;padding-bottom:18px;border-bottom:1px solid #eceef2}
.order-detail-icon{display:grid;width:46px;height:46px;flex:none;place-items:center;border-radius:12px;background:#fff0e8;color:#fa7139}
.order-detail-heading{min-width:0;flex:1}
.order-detail-heading h2{margin:0;font-size:18px;font-weight:700}
.order-detail-heading p{margin:6px 0 0;color:#9298a6;font-size:11px}
.order-detail-close{border:0;background:transparent;padding:4px;color:#9298a6;font-size:23px;line-height:1;cursor:pointer}
.order-detail-section{padding:18px 0;border-bottom:1px solid #eceef2}
.order-detail-section-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}
.order-detail-section-heading h3{margin:0;font-size:13px}
.order-detail-section-heading span{color:#a1a7b3;font-size:9px;font-weight:700;letter-spacing:.08em}
.order-customer-info{display:flex;align-items:flex-start;gap:13px}
.order-detail-avatar{display:grid;width:46px;height:46px;flex:none;place-items:center;border-radius:50%;background:#fbf0e9;color:#b57756;font-size:12px;font-weight:700}
.order-customer-info strong,.order-detail-product strong{display:block;color:#434b5d;font-size:12px}
.order-customer-info p,.order-detail-product p{margin:5px 0 0;color:#8991a1;font-size:10px;line-height:1.7}
.order-detail-product-row{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:8px 0}
.order-detail-product-row>strong{flex:none;color:#41495a;font-size:11px}
.order-detail-total{display:flex;align-items:center;justify-content:space-between;padding-top:16px;color:#8b92a1;font-size:12px}
.order-detail-total strong{color:#ed713d;font-size:16px}
.order-discount-summary{margin-top:-2px;padding:10px 12px;border:1px dashed #d7c491;border-radius:7px;background:#fffaf0;color:#6f6041;font-size:11px;line-height:1.7}
.order-discount-summary strong{color:#4e5b43}
.order-discount-code{display:inline-block;margin-left:4px;padding:2px 7px;border-radius:4px;background:#fff;border:1px solid #e4d6ae;font-family:monospace;font-size:11px}
body.order-detail-open{overflow:hidden}
.orders-panel{background:#fff;border:1px solid #e8e9e3;border-radius:5px;overflow:hidden}
.orders-heading{padding:22px 22px 12px}
.orders-heading h2{display:flex;align-items:center;gap:9px;margin:0;font-size:16px}
.orders-total{padding:4px 8px;border-radius:5px;background:#f2f1f5;color:#777;font:11px 'DM Sans',Arial,sans-serif}
.orders-tabs{display:flex;gap:24px;padding:0 22px;border-bottom:1px solid #ececf0;overflow-x:auto}
.orders-tabs button{position:relative;flex:none;border:0;background:none;padding:14px 0;color:#777;font:12px 'DM Sans',Arial,sans-serif;cursor:pointer}
.orders-tabs button.active{color:#bc825b;font-weight:700}
.orders-tabs button.active:after{position:absolute;right:0;bottom:-1px;left:0;height:2px;background:#bc825b;content:''}
.orders-tabs em{margin-left:5px;border-radius:4px;background:#f1f0f3;padding:3px 6px;color:#777;font-size:10px;font-style:normal}
.orders-toolbar{display:flex;align-items:center;justify-content:space-between;gap:15px;padding:14px 22px}
.orders-search{width:min(490px,100%);height:40px;border:1px solid #e2e2e7;border-radius:6px;padding:0 13px 0 38px;font:12px 'DM Sans',Arial,sans-serif}
.orders-filter-label{color:#777;font-size:11px}
.orders-table-wrap{overflow-x:auto}
table.orders-table{width:100%;min-width:850px;border-collapse:collapse;text-align:left}
table.orders-table th{background:#f8f8fa;color:#85858d;font-size:9px;letter-spacing:.07em;padding:13px 14px}
table.orders-table td{height:72px;padding:10px 14px;border-bottom:1px solid #f0f0f2;font-size:11px;vertical-align:middle}
table.orders-table tbody tr:last-child td{border-bottom:0}
.order-code{color:#b77d56;font-weight:700}
.order-sub{display:block;margin-top:5px;color:#96969d;font-size:10px;font-weight:400}
.return-tag{display:inline-block;margin-top:6px;border-radius:4px;background:#fff0e8;padding:5px 7px;color:#a45c37;font-size:9px;font-weight:700}
.return-tag.approved,.return-tag.received{background:#fff6dd;color:#98752a}
.return-tag.completed{background:#edf6f1;color:#40866c}
.return-tag.rejected{background:#f6eeee;color:#966e6e}
.order-customer{font-weight:700}
.order-avatar{display:inline-flex;width:34px;height:34px;align-items:center;justify-content:center;float:left;margin-right:10px;border-radius:50%;background:#f6eee7;color:#9e785c;font-size:10px}
.order-product{max-width:185px;font-weight:600;line-height:1.5}
.payment-tag,.status-tag{display:inline-block;border:0;border-radius:4px;padding:5px 8px;background:#f2f2f4;color:#666;font-size:10px;font-weight:700;white-space:nowrap}
.order-meta{color:#777;font-size:11px;line-height:1.7}
.order-status-form{margin:0}
.order-status-select{max-width:145px;border:0;border-radius:4px;padding:7px 8px;background:#f2f2f4;color:#555;font:700 10px 'DM Sans',Arial,sans-serif;cursor:pointer}
.order-status-select:focus{outline:2px solid #dce5d5}
.payment-paid,.status-completed{background:#edf6f1;color:#40866c}
.payment-pending,.status-pending{background:#fbf4e8;color:#a78344}
.payment-refunded,.status-cancelled{background:#f6eeee;color:#966e6e}
.payment-method-tag{display:inline-block;margin-top:6px;border-radius:4px;padding:5px 8px;background:#eef0fa;color:#6674a4;font-size:9px;font-weight:700;white-space:nowrap}
.status-shipping{background:#edf5f9;color:#51809a}
.status-confirmed{background:#eef0fa;color:#6674a4}
.order-detail-btn{border:1px solid #e5e5e8;border-radius:5px;background:#fff;padding:8px 11px;color:#62626a;font:11px 'DM Sans',Arial,sans-serif;cursor:pointer}
.order-detail-btn:hover{border-color:#b8b8bf}
.orders-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px 22px;border-top:1px solid #f0f0f2;color:#888;font-size:10px}
.orders-pagination{display:flex;align-items:center;gap:7px}
.orders-pagination button,.orders-pagination span{display:inline-flex;min-width:30px;height:30px;align-items:center;justify-content:center;border:1px solid transparent;border-radius:5px;background:#fff;color:#666;font:11px 'DM Sans',Arial,sans-serif}
.orders-pagination button{cursor:pointer}
.orders-pagination button:disabled{opacity:.4;cursor:default}
.orders-pagination .current{border-color:#eadfd5;background:#fbf6f1;color:#9d7151}
.orders-page-list{display:flex;gap:6px}
.order-row[hidden]{display:none}
.order-tools .button{height:40px;display:inline-flex;align-items:center;text-decoration:none}
.order-detail-actions{display:flex;justify-content:flex-end;padding-top:16px}
.order-detail-actions .button{border:1px solid #e5e5e8;border-radius:5px;background:#fff;padding:9px 12px;color:#62626a;font:11px 'DM Sans',Arial,sans-serif;cursor:pointer}
@media(max-width:700px){.order-fields{grid-template-columns:1fr}.orders-toolbar,.orders-footer{align-items:flex-start;flex-direction:column}.orders-heading{padding:18px}.orders-tabs{gap:18px;padding:0 18px}.orders-toolbar,.orders-footer{padding:13px 18px}}
</style>
<span class="eyebrow">VẬN HÀNH CỬA HÀNG</span>
<h1 class="page-title"><?= $showArchivedOrders ? 'Đơn hàng đã lưu trữ' : 'Đơn hàng' ?></h1>
<p class="orders-intro">Theo dõi trạng thái đơn hàng và giao dịch của khách hàng.</p>
<div class="order-tools"><a class="button" href="index.php?page=admin-orders">ĐƠN ĐANG HIỂN THỊ</a><a class="button" href="index.php?page=admin-orders&amp;archived=1">ĐƠN ĐÃ LƯU TRỮ</a></div>
<?php if (!$orders): ?><section class="panel"><div class="empty"><?= $showArchivedOrders ? 'Chưa có đơn nào được lưu trữ.' : 'Chưa có đơn hàng.' ?></div></section><?php endif; ?>
<?php if ($orders): ?>
<section class="orders-panel">
  <div class="orders-heading"><h2>Danh sách đơn hàng <span class="orders-total"><?= count($orders) ?></span></h2><div class="order-meta">Quản lý trạng thái đơn và giao dịch của khách hàng.</div></div>
  <nav class="orders-tabs" id="order-tabs" aria-label="Lọc đơn hàng">
    <button class="active" type="button" data-status="all">Tất cả đơn <em><?= count($orders) ?></em></button>
    <?php foreach ($orderStatusLabels as $statusKey => $statusLabel): ?>
      <?php if ($statusKey === 'cancelled' && !$showArchivedOrders) continue; ?>
      <button type="button" data-status="<?= $escapeOrder($statusKey) ?>"><?= $escapeOrder($statusLabel) ?> <em><?= (int) ($orderCounts[$statusKey] ?? 0) ?></em></button>
    <?php endforeach; ?>
    <?php if (!$showArchivedOrders): ?><button type="button" data-status="cancellations">Yêu cầu hủy <em><?= $pendingCancellationCount ?></em></button><?php endif; ?>
    <button type="button" data-status="returns">Trả hàng / hoàn tiền <em><?= $returnCount ?></em></button>
  </nav>
  <div class="orders-toolbar"><input class="orders-search" id="order-search" type="search" placeholder="Tìm mã đơn, khách hàng, số điện thoại..."><span class="orders-filter-label">Trạng thái đơn</span></div>
  <div class="orders-table-wrap"><table class="orders-table">
    <thead><tr><th>MÃ ĐƠN HÀNG</th><th>KHÁCH HÀNG</th><th>SẢN PHẨM</th><th>TỔNG TIỀN</th><th>THANH TOÁN</th><th>TRẠNG THÁI</th><th></th></tr></thead>
    <tbody id="orders-table-body">
    <?php foreach ($orders as $order): ?>
      <?php
        $paymentPaid = ($order['payment_status'] ?? '') === 'paid' || (($order['payment_method'] ?? '') === 'cod' && !empty($order['cod_collected_at']));
        $paymentRefunded = ($order['refund_status'] ?? '') === 'refunded' || ($order['payment_status'] ?? '') === 'refunded';
        $paymentLabel = $paymentRefunded ? 'Đã hoàn tiền' : ($paymentPaid ? 'Đã thanh toán' : (($order['payment_method'] ?? '') === 'cod' ? 'Chưa thanh toán' : 'Chờ thanh toán'));
        $paymentMethodLabel = ($order['payment_method'] ?? '') === 'cod' ? 'COD' : 'Chuyển khoản';
        $orderStatusLabel = $order['status'] === 'completed'
          && ($order['return_request_status'] ?? 'none') === 'completed'
          ? 'Hoàn đơn'
          : ($orderStatusLabels[$order['status']] ?? $order['status']);
        $productNames = array_column($order['items'], 'product_name');
        $productSummary = $productNames ? $productNames[0] : 'Không có sản phẩm';
        if (count($productNames) > 1) $productSummary .= ' (+' . (count($productNames) - 1) . ')';
        $initials = implode('', array_map(static fn($part): string => mb_substr($part, 0, 1, 'UTF-8'), array_slice(preg_split('/\s+/u', trim((string) $order['full_name'])) ?: [], -2)));
      ?>
      <tr class="order-row" data-order-id="<?= (int) $order['order_id'] ?>" data-status="<?= $escapeOrder($order['status']) ?>" data-cancel-request="<?= ($order['cancel_request_status'] ?? 'none') === 'requested' ? '1' : '0' ?>" data-return-active="<?= in_array(($order['return_request_status'] ?? 'none'), $activeReturnStatuses, true) ? '1' : '0' ?>" data-search="<?= $escapeOrder(implode(' ', [$order['order_id'], $order['full_name'], $order['email'], $order['recipient_name'], $order['recipient_phone'], $order['tracking_number'] ?? '', implode(' ', $productNames)])) ?>">
        <td><span class="order-code">HT-<?= date('Ymd', strtotime((string) $order['order_date'])) ?>-<?= str_pad((string) $order['order_id'], 3, '0', STR_PAD_LEFT) ?></span><span class="order-sub"><?= $escapeOrder($orderDateTime($order['order_date'])) ?></span><?php if (($order['cancel_request_status'] ?? 'none') === 'requested'): ?><span class="return-tag">Chờ xác nhận hủy</span><?php endif; ?><?php if (($order['return_request_status'] ?? 'none') !== 'none'): ?><span class="return-tag <?= $escapeOrder($order['return_request_status']) ?>"><?= $escapeOrder($returnStatusLabels[$order['return_request_status']] ?? $order['return_request_status']) ?></span><?php endif; ?></td>
        <td><span class="order-avatar"><?= $escapeOrder($initials ?: 'KH') ?></span><span class="order-customer"><?= $escapeOrder($order['full_name']) ?></span><span class="order-sub"><?= $escapeOrder($order['recipient_phone']) ?></span></td>
        <td><div class="order-product"><?= $escapeOrder($productSummary) ?></div><span class="order-sub"><?= count($order['items']) ?> sản phẩm</span></td>
        <td><strong><?= $orderMoney($order['total_amount']) ?></strong></td>
        <td><span class="payment-tag <?= $paymentRefunded ? 'payment-refunded' : ($paymentPaid ? 'payment-paid' : 'payment-pending') ?>"><?= $escapeOrder($paymentLabel) ?></span><span class="payment-method-tag"><?= $escapeOrder($paymentMethodLabel) ?></span></td>
        <td><form class="order-status-form" method="post" action="index.php?page=admin-orders" data-cancel-request="<?= ($order['cancel_request_status'] ?? '') === 'requested' ? '1' : '0' ?>">
          <input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>">
          <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
          <input type="hidden" name="action" value="delivery_status">
          <input type="hidden" name="cancel_reason" value="Hủy đơn theo thao tác cập nhật trạng thái của quản trị viên.">
          <input type="hidden" name="decision" value="approve">
          <input type="hidden" name="admin_note" value="Duyệt yêu cầu hủy qua cập nhật trạng thái đơn hàng.">
          <select class="order-status-select status-<?= $escapeOrder($order['status']) ?>" name="status" data-current-status="<?= $escapeOrder($order['status']) ?>" aria-label="Trạng thái đơn hàng #<?= (int) $order['order_id'] ?>">
            <option value="<?= $escapeOrder($order['status']) ?>" selected><?= $escapeOrder($orderStatusLabel) ?></option>
            <?php if ($order['status'] === 'pending' && (($order['payment_method'] ?? '') === 'cod' || ($order['payment_status'] ?? '') === 'paid')): ?><option value="confirmed">Xác nhận</option><?php endif; ?>
            <?php if ($order['status'] === 'confirmed'): ?><option value="shipping">Đang giao</option><?php endif; ?>
            <?php if ($order['status'] === 'shipping'): ?><option value="completed">Hoàn thành</option><?php endif; ?>
            <?php if (in_array($order['status'], ['pending', 'confirmed'], true)): ?><option value="cancelled">Hủy đơn</option><?php endif; ?>
          </select>
        </form></td>
        <td><button class="order-detail-btn" type="button" data-detail-order="<?= (int) $order['order_id'] ?>"><?= ($order['cancel_request_status'] ?? 'none') === 'requested' ? 'Chi tiết yêu cầu hủy' : (in_array(($order['return_request_status'] ?? 'none'), $activeReturnStatuses, true) ? '↗ Xử lý trả hàng' : '◉ &nbsp;Chi tiết') ?></button></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="orders-footer"><span id="order-visible-count"></span><div class="orders-pagination"><button id="orders-prev" type="button" aria-label="Trang trước">‹</button><div id="orders-page-list" class="orders-page-list"></div><button id="orders-next" type="button" aria-label="Trang sau">›</button></div></div>
</section>
<?php endif; ?>
<?php foreach ($orders as $order): ?>
<?php
  $orderCode = 'HT-' . date('Ymd', strtotime((string) $order['order_date'])) . '-' . str_pad((string) $order['order_id'], 3, '0', STR_PAD_LEFT);
  $detailInitials = implode('', array_map(static fn($part): string => mb_substr($part, 0, 1, 'UTF-8'), array_slice(preg_split('/\s+/u', trim((string) $order['full_name'])) ?: [], -2)));
  $itemCount = array_sum(array_map(static fn($item): int => (int) $item['quantity'], $order['items']));
?>
<div class="order-detail-overlay" id="order-detail-<?= (int) $order['order_id'] ?>" data-order-detail-overlay hidden>
  <section class="order-detail-dialog" role="dialog" aria-modal="true" aria-labelledby="order-detail-title-<?= (int) $order['order_id'] ?>">
    <header class="order-detail-header">
      <span class="order-detail-icon" aria-hidden="true">
        <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8h14l-1 12H6L5 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
      </span>
      <div class="order-detail-heading">
        <h2 id="order-detail-title-<?= (int) $order['order_id'] ?>">Đơn hàng <?= $escapeOrder($orderCode) ?></h2>
        <p>Đặt ngày <?= $escapeOrder($orderDateTime($order['order_date'])) ?></p>
        <?php if (!empty($order['archived_at'])): ?><p>Đã lưu trữ lúc <?= $escapeOrder($orderDateTime($order['archived_at'])) ?></p><?php endif; ?>
      </div>
      <button class="order-detail-close" type="button" data-close-order-detail aria-label="Đóng chi tiết đơn hàng">×</button>
    </header>
    <section class="order-detail-section">
      <div class="order-detail-section-heading"><h3>Thông tin khách hàng</h3><span>KHÁCH HÀNG</span></div>
      <div class="order-customer-info">
        <span class="order-detail-avatar"><?= $escapeOrder($detailInitials ?: 'KH') ?></span>
        <div>
          <strong><?= $escapeOrder($order['full_name']) ?></strong>
          <p><?= $escapeOrder($order['email']) ?><br><?= $escapeOrder($order['recipient_phone']) ?><br><?= nl2br($escapeOrder($order['shipping_address'])) ?></p>
        </div>
      </div>
    </section>
    <section class="order-detail-section">
      <div class="order-detail-section-heading"><h3>Sản phẩm đã đặt</h3><span><?= (int) $itemCount ?> SẢN PHẨM</span></div>
      <?php
        $detailDiscountAmount = (float) ($order['discount_amount'] ?? 0);
        $detailCouponCode = trim((string) ($order['coupon_code'] ?? ''));
        if ($detailCouponCode === '' && preg_match('/voucher\s+([A-Z0-9_-]+)/i', (string) ($order['note'] ?? ''), $detailCodeMatch)) {
          $detailCouponCode = strtoupper($detailCodeMatch[1]);
        }
      ?>
      <?php $detailDiscountItemIndex = 0; ?>
      <?php foreach ($order['items'] as $item): ?>
        <div class="order-detail-product-row">
          <div class="order-detail-product">
            <strong><?= $escapeOrder($item['product_name']) ?></strong>
            <p><?= $escapeOrder($item['size'] ? 'Size ' . $item['size'] . ' · ' : '') ?><?= $orderMoney($item['unit_price']) ?> × <?= (int) $item['quantity'] ?></p>
            <?php if ($detailDiscountItemIndex === 0 && $detailDiscountAmount > 0): ?>
              <p style="color:#8a6a24">
                <?= $detailCouponCode !== '' ? 'Đã áp dụng mã ' . $escapeOrder($detailCouponCode) : 'Đã áp dụng ưu đãi' ?>
              </p>
            <?php endif; ?>
          </div>
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px;text-align:right">
            <strong><?= $orderMoney($item['subtotal']) ?></strong>
            <?php if ($detailDiscountItemIndex === 0 && $detailDiscountAmount > 0): ?>
              <strong style="color:#8a6a24;font-size:11px">-<?= $orderMoney($detailDiscountAmount) ?></strong>
            <?php endif; ?>
          </div>
        </div>
        <?php $detailDiscountItemIndex++; ?>
      <?php endforeach; ?>
      <div class="order-detail-total">
        <span>Tổng thanh toán</span>
        <div style="text-align:right">
          <strong><?= $orderMoney($order['total_amount']) ?></strong>
        </div>
      </div>
    </section>
    <?php if (($order['return_request_status'] ?? 'none') !== 'none'): ?>
      <section class="order-detail-section">
        <div class="order-detail-section-heading"><h3>Yêu cầu trả hàng</h3><span><?= $escapeOrder($returnStatusLabels[$order['return_request_status']] ?? $order['return_request_status']) ?></span></div>
        <p class="order-meta"><strong>Lý do:</strong> <?= nl2br($escapeOrder($order['return_reason'] ?? '')) ?></p>
        <?php
          $returnEvidenceMedia = json_decode((string) ($order['return_evidence_media'] ?? ''), true);
          if (is_array($returnEvidenceMedia) && $returnEvidenceMedia):
        ?>
          <div class="order-meta"><strong>Ảnh/video minh chứng của khách:</strong></div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:8px;margin:8px 0 12px">
            <?php foreach ($returnEvidenceMedia as $media):
              $mediaUrl = (string) ($media['url'] ?? '');
              if ($mediaUrl === '') continue;
              $mediaUrl = preg_match('/^https?:\/\//i', $mediaUrl) ? $mediaUrl : BASE_URL . ltrim($mediaUrl, '/');
            ?>
              <?php if (($media['type'] ?? '') === 'video'): ?>
                <video src="<?= $escapeOrder($mediaUrl) ?>" controls style="width:100%;height:180px;border:1px solid #ddd;border-radius:6px;background:#111"></video>
              <?php else: ?>
                <a href="<?= $escapeOrder($mediaUrl) ?>" target="_blank" rel="noopener">
                  <img src="<?= $escapeOrder($mediaUrl) ?>" alt="Ảnh minh chứng trả hàng" style="width:100%;height:180px;border:1px solid #ddd;border-radius:6px;object-fit:cover">
                </a>
              <?php endif; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if (($order['payment_method'] ?? '') === 'cod' && !empty($order['return_bank_name'])): ?>
          <p class="order-meta"><strong>Thông tin hoàn COD:</strong> <?= $escapeOrder($order['return_bank_name']) ?> · <?= $escapeOrder($order['return_account_name']) ?> · <?= $escapeOrder($order['return_account_number']) ?></p>
        <?php endif; ?>
        <?php if (!empty($order['return_admin_note'])): ?><p class="order-meta"><strong>Ghi chú xử lý:</strong> <?= $escapeOrder($order['return_admin_note']) ?></p><?php endif; ?>
        <?php if ($order['return_request_status'] === 'requested'): ?>
          <form method="post" action="index.php?page=admin-orders" class="order-detail-actions" style="display:block">
            <input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>">
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
            <input type="hidden" name="action" value="review_return_request">
            <label class="order-meta">Ghi chú cho khách<textarea name="admin_note" maxlength="500" style="display:block;width:100%;margin:7px 0 10px;padding:9px;border:1px solid #ddd;border-radius:5px;font:12px 'DM Sans',Arial,sans-serif"></textarea></label>
            <button class="button" type="submit" name="decision" value="approve" style="background:#58644b;color:#fff">DUYỆT YÊU CẦU</button>
            <button class="button" type="submit" name="decision" value="reject" style="background:#985050;color:#fff">TỪ CHỐI</button>
          </form>
        <?php elseif ($order['return_request_status'] === 'approved'): ?>
          <p class="order-meta">Chỉ xác nhận sau khi cửa hàng thực tế nhận lại hàng. Hành động này sẽ cộng lại tồn kho và chuyển yêu cầu sang chờ hoàn tiền.</p>
          <form method="post" action="index.php?page=admin-orders" class="order-detail-actions">
            <input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>">
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
            <input type="hidden" name="action" value="receive_return">
            <button class="button" type="submit" style="background:#58644b;color:#fff">XÁC NHẬN ĐÃ NHẬN HÀNG TRẢ</button>
          </form>
        <?php elseif ($order['return_request_status'] === 'received' && $order['refund_status'] === 'pending'): ?>
          <p class="order-meta">Thực hiện hoàn <?= $orderMoney($order['total_amount']) ?> qua <?= ($order['payment_method'] ?? '') === 'cod' ? 'chuyển khoản theo thông tin khách cung cấp' : 'phương thức thanh toán ban đầu trên cổng thanh toán' ?> trước khi xác nhận bên dưới.</p>
          <form method="post" action="index.php?page=admin-orders" class="order-detail-actions" enctype="multipart/form-data" style="display:block">
            <input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>">
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
            <input type="hidden" name="action" value="mark_refunded">
            <label class="order-meta">Mã giao dịch / ghi chú hoàn tiền<textarea name="refund_note" maxlength="500" required style="display:block;width:100%;margin:7px 0 10px;padding:9px;border:1px solid #ddd;border-radius:5px;font:12px 'DM Sans',Arial,sans-serif"></textarea></label>
            <label class="order-meta">Ảnh minh chứng hoàn tiền<input type="file" name="refund_evidence" accept="image/jpeg,image/png,image/webp" required style="display:block;width:100%;margin:7px 0 10px"></label>
            <button class="button" type="submit" style="background:#58644b;color:#fff">XÁC NHẬN ĐÃ HOÀN TIỀN</button>
          </form>
        <?php endif; ?>
      </section>
    <?php endif; ?>
    <?php if (($order['cancel_request_status'] ?? 'none') === 'requested'): ?>
      <section class="order-detail-section">
        <div class="order-detail-section-heading"><h3>Khách yêu cầu hủy đơn</h3><span>CHỜ XÁC NHẬN</span></div>
        <p class="order-meta"><strong>Lý do:</strong> <?= $escapeOrder($order['cancel_reason'] ?? '') ?></p>
        <p class="order-meta">Để duyệt hủy, đổi trạng thái đơn sang <strong>Hủy đơn</strong> ở cột trạng thái. Có thể ghi chú lý do từ chối bên dưới.</p>
        <form method="post" action="index.php?page=admin-orders" class="order-detail-actions" style="display:block">
          <input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>">
          <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
          <input type="hidden" name="action" value="review_cancellation">
          <label class="order-meta">Ghi chú<textarea name="admin_note" maxlength="500" style="display:block;width:100%;margin:7px 0 10px;padding:9px;border:1px solid #ddd;border-radius:5px;font:12px 'DM Sans',Arial,sans-serif"></textarea></label>
          <button class="button" type="submit" name="decision" value="reject" style="background:#985050;color:#fff">TỪ CHỐI</button>
        </form>
      </section>
    <?php endif; ?>
    <?php if ($order['status'] === 'cancelled'): ?>
      <form class="order-detail-actions" method="post" action="index.php?page=admin-orders">
        <input type="hidden" name="csrf_token" value="<?= $escapeOrder($csrfToken) ?>">
        <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
        <input type="hidden" name="action" value="<?= !empty($order['archived_at']) ? 'restore_order' : 'archive_order' ?>">
        <button class="button" type="submit"><?= !empty($order['archived_at']) ? 'KHÔI PHỤC ĐƠN' : 'LƯU TRỮ ĐƠN' ?></button>
      </form>
    <?php endif; ?>
  </section>
</div>
<?php endforeach; ?>
<script>
(() => {
  const rows = [...document.querySelectorAll('.order-row')];
  if (!rows.length) return;
  const search = document.getElementById('order-search');
  const tabs = [...document.querySelectorAll('#order-tabs button')];
  const count = document.getElementById('order-visible-count');
  const pageList = document.getElementById('orders-page-list');
  const previous = document.getElementById('orders-prev');
  const next = document.getElementById('orders-next');
  const pageSize = 6;
  let activeStatus = 'all';
  let page = 1;
  let filteredRows = rows;
  const update = () => {
    const query = search.value.trim().toLocaleLowerCase('vi');
    filteredRows = rows.filter(row =>
      (activeStatus === 'all' ||
        (activeStatus === 'returns'
          ? row.dataset.returnActive === '1'
          : (activeStatus === 'cancellations'
            ? row.dataset.cancelRequest === '1'
            : row.dataset.status === activeStatus))) &&
      row.dataset.search.toLocaleLowerCase('vi').includes(query)
    );
    const pages = Math.max(1, Math.ceil(filteredRows.length / pageSize));
    page = Math.min(page, pages);
    const start = (page - 1) * pageSize;
    rows.forEach(row => { row.hidden = true; });
    filteredRows.slice(start, start + pageSize).forEach(row => { row.hidden = false; });
    count.textContent = filteredRows.length
      ? `Hiển thị ${start + 1}–${Math.min(start + pageSize, filteredRows.length)} trong ${filteredRows.length} đơn hàng`
      : 'Không tìm thấy đơn hàng';
    pageList.replaceChildren();
    const firstPage = Math.max(1, Math.min(page - 2, pages - 4));
    const lastPage = Math.min(pages, firstPage + 4);
    for (let pageNumber = firstPage; pageNumber <= lastPage; pageNumber++) {
      const pageButton = document.createElement('button');
      pageButton.type = 'button';
      pageButton.textContent = String(pageNumber);
      if (pageNumber === page) pageButton.className = 'current';
      pageButton.setAttribute('aria-label', `Trang ${pageNumber}`);
      pageButton.addEventListener('click', () => { page = pageNumber; update(); });
      pageList.appendChild(pageButton);
    }
    previous.disabled = page <= 1;
    next.disabled = page >= pages;
  };
  tabs.forEach(tab => tab.addEventListener('click', () => {
    activeStatus = tab.dataset.status;
    page = 1;
    tabs.forEach(item => item.classList.toggle('active', item === tab));
    update();
  }));
  search.addEventListener('input', () => { page = 1; update(); });
  previous.addEventListener('click', () => { if (page > 1) { page--; update(); } });
  next.addEventListener('click', () => { page++; update(); });
  let activeDetail = null;
  let detailTrigger = null;
  const closeOrderDetail = () => {
    if (!activeDetail) return;
    activeDetail.hidden = true;
    activeDetail = null;
    document.body.classList.remove('order-detail-open');
    if (detailTrigger) detailTrigger.focus();
    detailTrigger = null;
  };
  document.querySelectorAll('[data-detail-order]').forEach(button => button.addEventListener('click', () => {
    closeOrderDetail();
    activeDetail = document.getElementById(`order-detail-${button.dataset.detailOrder}`);
    detailTrigger = button;
    activeDetail.hidden = false;
    document.body.classList.add('order-detail-open');
    activeDetail.querySelector('[data-close-order-detail]').focus();
  }));
  document.querySelectorAll('[data-order-detail-overlay]').forEach(overlay => {
    overlay.querySelector('[data-close-order-detail]').addEventListener('click', closeOrderDetail);
    overlay.addEventListener('click', event => {
      if (event.target === overlay) closeOrderDetail();
    });
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeOrderDetail();
  });
  document.querySelectorAll('.order-status-select').forEach(select => select.addEventListener('change', () => {
    const form = select.form;
    if (select.value === 'cancelled' && !window.confirm('Bạn có chắc muốn hủy đơn hàng này? Tồn kho sẽ được hoàn lại.')) {
      select.value = select.dataset.currentStatus;
      return;
    }
    if (select.value === 'confirmed') {
      form.elements.action.value = 'confirm_order';
    } else if (select.value === 'cancelled') {
      form.elements.action.value = form.dataset.cancelRequest === '1' ? 'review_cancellation' : 'cancel_order';
    } else {
      form.elements.action.value = 'delivery_status';
    }
    form.submit();
  }));
  update();
})();
</script>
