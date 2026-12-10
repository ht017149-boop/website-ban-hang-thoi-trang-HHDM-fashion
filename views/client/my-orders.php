<?php
$money = static fn($value): string => number_format((float) $value, 0, ',', '.') . '₫';
$statusLabels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Hủy đơn'];
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Đơn hàng của tôi · HHDM</title>
  <style>
    *{box-sizing:border-box}
    body{margin:0;background:#f6f7f8;color:#202124;font:14px Arial,sans-serif}
    .top{height:62px;background:#fff;border-bottom:1px solid #eee;display:flex;align-items:center;justify-content:space-between;padding:0 max(20px,calc((100vw - 1080px)/2));position:sticky;top:0}
    .brand{color:#222;text-decoration:none;font:700 22px Georgia,serif}
    .top a:last-child{color:#555;text-decoration:none;font-size:13px}
    .wrap{max-width:920px;margin:34px auto;padding:0 18px}
    .title{font:500 32px Georgia,serif;margin:0 0 6px}
    .intro{color:#747780;margin:0 0 24px}
    .order-list{display:grid;gap:14px}
    .order-card{overflow:hidden;background:#fff;border:1px solid #eceef0;border-radius:12px;box-shadow:0 2px 10px #25282008}
    .order-card:hover{border-color:#879176;box-shadow:0 3px 14px #25282012}
    .order-summary{display:block;padding:18px 20px;color:inherit;text-decoration:none}
    .summary-head,.summary-total{display:flex;align-items:center;justify-content:space-between;gap:12px}
    .summary-id{font-weight:700}
    .summary-date{margin-left:10px;color:#777;font-size:11px}
    .status{font-size:12px;color:#59654d;background:#f0f4ed;padding:7px 10px;border-radius:20px;white-space:nowrap}
    .status.pending{color:#8c6b2e;background:#fbf4e5}
    .status.cancelled{color:#985050;background:#fbebeb}
    .summary-order-tags{display:flex;align-items:center;justify-content:flex-end;gap:7px;flex-wrap:wrap}
    .payment-status-tag,.payment-method-tag{display:inline-block;padding:7px 10px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap}
    .payment-status-tag.paid,.payment-status-tag.refunded{color:#40866c;background:#edf6f1}
    .payment-status-tag.pending{color:#a78344;background:#fbf4e8}
    .payment-status-tag.unpaid{color:#985050;background:#fbebeb}
    .payment-method-tag{color:#6674a4;background:#eef0fa}
    .summary-product{display:flex;align-items:center;gap:15px;margin-top:16px}
    .summary-image,.summary-placeholder{width:82px;height:82px;flex:0 0 82px;border-radius:8px;object-fit:cover;background:#f1f1ee}
    .summary-product-info{min-width:0;flex:1}
    .summary-product-name{overflow:hidden;color:#555;font-size:14px;text-overflow:ellipsis;white-space:nowrap}
    .summary-variant{display:block;margin-top:7px;color:#858585;font-size:12px}
    .summary-price{text-align:right;font-size:13px;white-space:nowrap}
    .summary-quantity{display:block;margin-top:8px;color:#777}
    .summary-total{justify-content:flex-end;margin-top:18px;color:#666;font-size:13px}
    .summary-total strong{color:#222;font-size:16px}
    .summary-action{margin-left:14px;color:#58644b;font-size:12px;font-weight:700}
    .order-summary:hover .summary-action{text-decoration:underline}
    .notice,.empty{padding:18px;background:#fff;border-radius:10px;color:#58644b}
    .empty{text-align:center;color:#777}
    .back{color:#58644b;text-decoration:none;font-weight:700}
    @media(max-width:600px){.wrap{margin:22px auto}.order-summary{padding:15px}.summary-image,.summary-placeholder{width:68px;height:68px;flex-basis:68px}.summary-head{align-items:flex-start;flex-wrap:wrap}.summary-order-tags{justify-content:flex-start}.summary-date{display:block;margin:5px 0 0}.status{font-size:11px;padding:6px 8px}.summary-product{gap:10px}.summary-price{font-size:12px}.summary-total strong{font-size:15px}}
  </style>
</head>
<body>
  <header class="top">
    <a class="brand" href="index.php?page=home">HHDM FASHION</a>
    <a href="index.php?page=home">← Tiếp tục mua sắm</a>
  </header>
  <main class="wrap">
    <h1 class="title">Đơn hàng của tôi</h1>
    <p class="intro">Xem trạng thái và thông tin từng đơn hàng.</p>
    <?php if (!empty($flash)): ?><div class="notice"><?= $escape($flash) ?></div><?php endif; ?>
    <?php if (!$orders): ?>
      <div class="empty">Bạn chưa có đơn hàng nào. <a class="back" href="index.php?page=home">Khám phá sản phẩm</a></div>
    <?php else: ?>
      <div class="order-list">
        <?php foreach ($orders as $order):
          $firstItem = $order['items'][0] ?? null;
          $imageValue = (string) ($firstItem['image_url'] ?? '');
          $imageUrl = preg_match('/^https?:\/\//i', $imageValue)
            ? $imageValue
            : (strpos($imageValue, 'assets/uploads/') === 0
              ? BASE_URL . $imageValue
              : ($imageValue !== '' ? 'https://images.unsplash.com/' . $imageValue . '?auto=format&fit=crop&w=240&q=80' : ''));
          $returnStatus = (string) ($order['return_request_status'] ?? 'none');
          $canRequestReturn = $order['status'] === 'completed'
            && in_array($returnStatus, ['none', 'rejected'], true)
            && ($order['refund_status'] ?? 'none') === 'none';
          $statusLabel = $order['status'] === 'completed' && $returnStatus === 'completed'
            ? 'Hoàn đơn'
            : ($statusLabels[$order['status']] ?? $order['status']);
          $paymentRefunded = ($order['refund_status'] ?? '') === 'refunded' || ($order['payment_status'] ?? '') === 'refunded';
          $paymentPaid = ($order['payment_status'] ?? '') === 'paid'
            || (($order['payment_method'] ?? '') === 'cod' && !empty($order['cod_collected_at']));
          $paymentStatusLabel = $paymentRefunded ? 'Đã hoàn tiền' : ($paymentPaid ? 'Đã thanh toán' : (($order['payment_method'] ?? '') === 'cod' ? 'Chưa thanh toán' : 'Chờ thanh toán'));
          $paymentStatusClass = $paymentRefunded ? 'refunded' : ($paymentPaid ? 'paid' : (($order['payment_method'] ?? '') === 'cod' ? 'unpaid' : 'pending'));
          $paymentMethodLabel = ($order['payment_method'] ?? '') === 'cod' ? 'COD' : 'Chuyển khoản';
        ?>
          <article class="order-card">
            <a class="order-summary" href="index.php?page=my_order_detail&amp;order_id=<?= (int) $order['order_id'] ?>">
              <span class="summary-head">
                <span><span class="summary-id">Đơn #<?= (int) $order['order_id'] ?></span><span class="summary-date">Đặt ngày <?= $escape(date('d/m/Y H:i', strtotime($order['order_date']))) ?></span></span>
                <span class="summary-order-tags">
                  <span class="payment-status-tag <?= $escape($paymentStatusClass) ?>"><?= $escape($paymentStatusLabel) ?></span>
                  <span class="payment-method-tag"><?= $escape($paymentMethodLabel) ?></span>
                  <span class="status <?= $escape($order['status']) ?>"><?= $escape($statusLabel) ?></span>
                </span>
              </span>
              <span class="summary-product">
                <?php if ($imageUrl !== ''): ?><img class="summary-image" src="<?= $escape($imageUrl) ?>" alt="<?= $escape($firstItem['product_name']) ?>" loading="lazy"><?php else: ?><span class="summary-placeholder" role="img" aria-label="Sản phẩm chưa có ảnh"></span><?php endif; ?>
                <span class="summary-product-info">
                  <span class="summary-product-name"><?= $firstItem ? $escape($firstItem['product_name']) : 'Đơn hàng chưa có sản phẩm' ?></span>
                  <?php if ($firstItem): ?><span class="summary-variant">Size <?= $escape($firstItem['size']) ?><?= count($order['items']) > 1 ? ' · +' . (count($order['items']) - 1) . ' sản phẩm khác' : '' ?></span><?php endif; ?>
                </span>
                <?php if ($firstItem): ?><span class="summary-price"><?= $money($firstItem['unit_price']) ?><span class="summary-quantity">×<?= (int) $firstItem['quantity'] ?></span></span><?php endif; ?>
              </span>
              <span class="summary-total">Tổng: <strong><?= $money($order['total_amount']) ?></strong><span class="summary-action"><?= $canRequestReturn ? 'Yêu cầu trả hàng →' : 'Xem chi tiết →' ?></span></span>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
