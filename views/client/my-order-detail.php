<?php
$money = static fn($value): string => number_format((float) $value, 0, ',', '.') . '₫';
$date = static fn($value): string => $value ? date('d/m/Y', strtotime((string) $value)) : '';
$steps = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành'];
$statusLabels = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Xác nhận', 'shipping' => 'Đang giao', 'completed' => 'Hoàn thành', 'cancelled' => 'Hủy đơn'];
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Chi tiết đơn hàng · HHDM</title>
  <style>
    *{box-sizing:border-box}
    body{margin:0;background:#f6f7f8;color:#202124;font:14px Arial,sans-serif}
    .top{height:62px;background:#fff;border-bottom:1px solid #eee;display:flex;align-items:center;justify-content:space-between;padding:0 max(20px,calc((100vw - 1080px)/2));position:sticky;top:0}
    .brand{color:#222;text-decoration:none;font:700 22px Georgia,serif}
    .top a:last-child,.back-link{color:#58644b;text-decoration:none;font-size:13px;font-weight:700}
    .wrap{max-width:920px;margin:34px auto;padding:0 18px}
    .title{font:500 30px Georgia,serif;margin:0 0 6px}
    .muted{font-size:11px;color:#777}
    .card{margin-top:20px;padding:22px;background:#fff;border:1px solid #eceef0;border-radius:12px;box-shadow:0 2px 10px #25282008}
    .order-head{display:flex;align-items:center;justify-content:space-between;gap:14px;border-bottom:1px solid #eee;padding-bottom:16px}
    .order-head-tags{display:flex;align-items:center;justify-content:flex-end;gap:7px;flex-wrap:wrap}
    .status{font-size:12px;color:#59654d;background:#f0f4ed;padding:7px 10px;border-radius:20px;white-space:nowrap}
    .status.pending{color:#8c6b2e;background:#fbf4e5}
    .status.cancelled{color:#985050;background:#fbebeb}
    .payment-status-tag,.payment-method-tag{display:inline-block;padding:7px 10px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap}
    .payment-status-tag.paid,.payment-status-tag.refunded{color:#40866c;background:#edf6f1}
    .payment-status-tag.pending{color:#a78344;background:#fbf4e8}
    .payment-status-tag.unpaid{color:#985050;background:#fbebeb}
    .payment-method-tag{color:#6674a4;background:#eef0fa}
    .timeline{display:grid;grid-template-columns:repeat(4,1fr);margin:24px 0 20px;position:relative}
    .timeline:before{content:"";height:2px;background:#e7e9e5;position:absolute;top:9px;left:8%;right:8%}
    .step{position:relative;text-align:center;color:#969a92;font-size:11px}
    .dot{width:19px;height:19px;border:2px solid #ddd;background:#fff;border-radius:50%;display:block;margin:0 auto 8px;position:relative;z-index:1}
    .step.done{color:#46553c;font-weight:700}
    .step.done .dot{background:#58644b;border-color:#58644b;box-shadow:inset 0 0 0 4px #fff}
    .notice{background:#f4f7f1;color:#485641;border-radius:7px;padding:12px 14px;margin:14px 0;font-size:13px}
    .details{display:grid;grid-template-columns:1fr 1fr;gap:14px 22px;color:#555;font-size:12px;line-height:1.6}
    .details strong{display:block;color:#282a27;font-size:11px;margin-bottom:3px}
    .items{border-top:1px solid #eee;margin-top:20px;padding-top:16px}
    .item{display:flex;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid #f1f1f1}
    .item-image,.item-placeholder{width:58px;height:58px;flex:0 0 58px;border-radius:7px;object-fit:cover;background:#f1f1ee}
    .item-info{min-width:0;flex:1}
    .item-name{font-weight:600}
    .item-meta{margin-top:5px;color:#777;font-size:12px}
    .item-total{font-weight:700;white-space:nowrap}
    .total{display:flex;justify-content:flex-end;gap:12px;margin-top:16px;font-size:15px}
    .form{background:#f8f8f6;border-radius:8px;padding:16px;margin-top:16px}
    .form label{display:block;margin:10px 0;font-size:12px}
    .form input,.form textarea,.form select{display:block;width:100%;margin-top:5px;padding:9px;border:1px solid #ddd;border-radius:5px;font:13px Arial,sans-serif}
    .form textarea{min-height:70px;resize:vertical}
    .review-form{margin:12px 0 8px;padding:13px;border:1px solid #eceee8;background:#fbfcfa}
    .review-stars{color:#b8860b;font-size:15px;letter-spacing:2px}
    .saved-review{margin-top:10px;padding:11px;border-radius:6px;background:#f8f8f6}
    .saved-review p{margin:6px 0 0;color:#555;font-size:12px;line-height:1.6;white-space:pre-line}
    .action-panel{margin-top:14px;border:1px solid #e5e8df;border-radius:8px;background:#fbfcfa;overflow:hidden}
    .action-panel summary{list-style:none;display:flex;align-items:center;justify-content:space-between;padding:14px 16px;color:#3f4a36;font-weight:700;cursor:pointer}
    .action-panel summary::-webkit-details-marker{display:none}
    .action-panel summary:after{content:"+";font-size:18px;line-height:1}
    .action-panel[open] summary{border-bottom:1px solid #e5e8df;background:#f5f7f1}
    .action-panel[open] summary:after{content:"−"}
    .action-panel-body{padding:0 16px 16px}
    .action-panel-body>.notice:first-child{margin-top:16px}
    .action-panel .form{margin-top:12px}
    .review-product-name{margin:14px 0 0;padding-top:12px;border-top:1px solid #eceee8;font-size:12px}
    .review-product-name:first-child{margin-top:0;padding-top:0;border-top:0}
    .return-progress{display:grid;grid-template-columns:repeat(4,1fr);margin:16px 0 14px;position:relative}
    .return-progress:before{content:"";position:absolute;top:10px;left:12.5%;right:12.5%;height:2px;background:#dde1d7}
    .return-progress-fill{position:absolute;top:10px;left:12.5%;height:2px;background:#69775b;transition:width .2s ease}
    .return-step{position:relative;text-align:center;color:#9a9e94;font-size:10px;line-height:1.35}
    .return-step-dot{display:block;width:20px;height:20px;margin:0 auto 7px;border:2px solid #d8dcd2;border-radius:50%;background:#fff;position:relative;z-index:1}
    .return-step.done{color:#4e5b43;font-weight:700}
    .return-step.done .return-step-dot{border-color:#69775b;background:#69775b;box-shadow:inset 0 0 0 4px #fff}
    .return-step.current{color:#69775b;font-weight:700}
    .return-step.current .return-step-dot{border-color:#69775b;box-shadow:0 0 0 3px #edf1e8}
    .return-rejected{margin:16px 0 12px;border:1px solid #edcaca;border-radius:7px;background:#fdf3f2;padding:11px 12px;color:#955454;font-size:12px}
    .refund-evidence{margin-top:12px}
    .refund-evidence strong{display:block;margin-bottom:8px;color:#4e5b43;font-size:12px}
    .refund-evidence img{display:block;width:min(100%,420px);max-height:360px;border:1px solid #dde1d7;border-radius:8px;object-fit:contain;background:#fff;cursor:zoom-in}
    .return-evidence{margin-top:12px}
    .return-evidence strong{display:block;margin-bottom:8px;color:#4e5b43;font-size:12px}
    .return-evidence-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
    .return-evidence-grid img,.return-evidence-grid video{display:block;width:100%;height:180px;border:1px solid #dde1d7;border-radius:8px;object-fit:cover;background:#111}
    .address-edit-wrap{position:relative}
    .address-edit-suggestions{display:grid;max-height:210px;overflow-y:auto;margin-top:5px;border:1px solid #dfe3d9;border-radius:5px;background:#fff;box-shadow:0 8px 18px #25282012}
    .address-edit-suggestions[hidden]{display:none}
    .address-edit-option,.address-edit-empty{display:block;width:100%;border:0;border-bottom:1px solid #eef0eb;background:#fff;padding:9px 10px;text-align:left;font:12px Arial,sans-serif;line-height:1.45}
    .address-edit-option{cursor:pointer;color:#333}
    .address-edit-option:hover,.address-edit-option:focus{background:#f2f5ee;outline:0}
    .address-edit-empty{color:#777}
    .address-edit-map{width:100%;height:220px;margin-top:8px;border:1px solid #dfe3d9;border-radius:5px}
    .address-edit-map[hidden]{display:none}
    .button{padding:9px 12px;border:0;border-radius:5px;background:#58644b;color:#fff;font-weight:700;cursor:pointer}
    .voucher{margin-top:16px;padding:14px;background:#fff8e8;border:1px dashed #e4a727;border-radius:8px}
    .voucher-code{display:inline-block;margin:8px 0 4px;padding:8px 12px;background:#fff;border:1px dashed #dba326;font:bold 15px monospace;letter-spacing:.05em}
    .empty{padding:36px;text-align:center;background:#fff;border-radius:10px;color:#777}
    @media(max-width:600px){.wrap{margin:22px auto}.card{padding:16px}.details{grid-template-columns:1fr}.order-head{align-items:flex-start;flex-wrap:wrap}.order-head-tags{justify-content:flex-start}.step{font-size:10px}.item-image,.item-placeholder{width:48px;height:48px;flex-basis:48px}.return-step{font-size:9px}}
  </style>
</head>
<body>
  <header class="top">
    <a class="brand" href="index.php?page=home">HHDM FASHION</a>
    <a href="index.php?page=my_orders">← Danh sách đơn hàng</a>
  </header>
  <main class="wrap">
    <?php if (!empty($flash)): ?><div class="notice"><?= $escape($flash) ?></div><?php endif; ?>
    <?php if (!$order): ?>
      <section class="empty">
        <h1 class="title">Không tìm thấy đơn hàng</h1>
        <p>Đơn hàng không tồn tại hoặc bạn không có quyền xem đơn này.</p>
        <a class="back-link" href="index.php?page=my_orders">Quay lại danh sách đơn</a>
      </section>
    <?php else:
      $progress = array_search($order['status'], array_keys($steps), true);
      $statusLabel = $order['status'] === 'completed'
        && (string) ($order['return_request_status'] ?? 'none') === 'completed'
        ? 'Hoàn đơn'
        : ($statusLabels[$order['status']] ?? $order['status']);
    ?>
      <a class="back-link" href="index.php?page=my_orders">← Danh sách đơn hàng</a>
      <article class="card">
        <header class="order-head">
          <div>
            <h1 class="title">Đơn hàng #<?= (int) $order['order_id'] ?></h1>
            <span class="muted">Đặt ngày <?= $escape(date('d/m/Y H:i', strtotime($order['order_date']))) ?></span>
          </div>
          <?php
            $paymentRefunded = ($order['refund_status'] ?? '') === 'refunded' || ($order['payment_status'] ?? '') === 'refunded';
            $paymentPaid = ($order['payment_status'] ?? '') === 'paid'
              || (($order['payment_method'] ?? '') === 'cod' && !empty($order['cod_collected_at']));
            $paymentStatusLabel = $paymentRefunded ? 'Đã hoàn tiền' : ($paymentPaid ? 'Đã thanh toán' : (($order['payment_method'] ?? '') === 'cod' ? 'Chưa thanh toán' : 'Chờ thanh toán'));
            $paymentStatusClass = $paymentRefunded ? 'refunded' : ($paymentPaid ? 'paid' : (($order['payment_method'] ?? '') === 'cod' ? 'unpaid' : 'pending'));
            $paymentMethodLabel = ($order['payment_method'] ?? '') === 'cod' ? 'Thanh toán khi nhận hàng (COD)' : 'Chuyển khoản';
          ?>
          <div class="order-head-tags">
            <span class="payment-status-tag <?= $escape($paymentStatusClass) ?>"><?= $escape($paymentStatusLabel) ?></span>
            <span class="payment-method-tag"><?= $escape($paymentMethodLabel) ?></span>
            <span class="status <?= $escape($order['status']) ?>"><?= $escape($statusLabel) ?></span>
          </div>
        </header>
        <?php if ($order['status'] === 'cancelled'): ?>
          <p class="muted">Đơn hàng đã được hủy.</p>
        <?php else: ?>
          <div class="timeline"><?php foreach ($steps as $stepKey => $stepLabel): $stepIndex = array_search($stepKey, array_keys($steps), true); ?><div class="step <?= $progress !== false && $stepIndex <= $progress ? 'done' : '' ?>"><span class="dot"></span><?= $escape($stepLabel) ?></div><?php endforeach; ?></div>
          <?php if ($order['status'] === 'pending'): ?>
            <div class="notice"><?php if (($order['payment_method'] ?? '') === 'cod' || ($order['payment_status'] ?? '') === 'paid'): ?>Đơn hàng đang chờ cửa hàng xác nhận. Thời gian giao sẽ được tính sau khi đơn được xác nhận.<?php else: ?>Đơn hàng đang chờ thanh toán. Sau khi thanh toán thành công, cửa hàng sẽ xác nhận đơn hàng.<?php endif; ?></div>
          <?php elseif ($order['expected_delivery_to']): ?><div class="notice"><?php if ($order['status'] === 'completed'): ?><?= (string) ($order['return_request_status'] ?? 'none') === 'completed' ? 'Hoàn đơn' : 'Hoàn thành' ?> ngày <strong><?= $escape($date($order['delivered_at'])) ?></strong>.<?php else: ?>Dự kiến nhận hàng từ <strong><?= $escape($date($order['expected_delivery_from'])) ?> đến <?= $escape($date($order['expected_delivery_to'])) ?></strong>.<?php endif; ?></div><?php endif; ?>
        <?php endif; ?>
        <?php if ($order['shipping_company'] || $order['tracking_number'] || !empty($order['shipped_at'])): ?>
          <div class="notice"><strong><?= $escape($order['shipping_company'] ?: 'Đơn vị vận chuyển') ?></strong><?php if ($order['tracking_number']): ?> · Mã vận đơn <?= $escape($order['tracking_number']) ?><?php endif; ?><?php if (!empty($order['shipped_at'])): ?><br>Đã bàn giao lúc <?= $escape(date('d/m/Y H:i', strtotime((string) $order['shipped_at']))) ?><?php endif; ?></div>
        <?php endif; ?>
        <section class="details">
          <div><strong>NGƯỜI NHẬN</strong><?= $escape($order['recipient_name']) ?> · <?= $escape($order['recipient_phone']) ?></div>
          <div><strong>ĐỊA CHỈ GIAO HÀNG</strong><?= nl2br($escape($order['shipping_address'])) ?></div>
          <div><strong>THANH TOÁN</strong><?= ($order['refund_status'] ?? '') === 'refunded' ? 'Đã hoàn tiền' : (($order['payment_method'] ?? '') === 'cod' ? (!empty($order['cod_collected_at']) ? 'COD đã thu lúc ' . $escape(date('d/m/Y H:i', strtotime($order['cod_collected_at']))) : 'Thanh toán khi nhận hàng (COD)') : (($order['payment_status'] ?? '') === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán')) ?></div>
        </section>
        <section class="items">
          <strong>SẢN PHẨM</strong>
          <?php
            $canReviewOrder = $order['status'] === 'completed'
              && !in_array(($order['return_request_status'] ?? 'none'), ['requested', 'approved', 'received', 'completed'], true);
            $reviewPanelItems = [];
          ?>
          <?php $discountItemIndex = 0; ?>
          <?php foreach ($order['items'] as $item):
            $imageValue = (string) ($item['image_url'] ?? '');
            $imageUrl = preg_match('/^https?:\/\//i', $imageValue)
              ? $imageValue
              : (strpos($imageValue, 'assets/uploads/') === 0
                ? BASE_URL . $imageValue
                : ($imageValue !== '' ? 'https://images.unsplash.com/' . $imageValue . '?auto=format&fit=crop&w=180&q=75' : ''));
            $productId = (int) $item['product_id'];
            if (!isset($reviewPanelItems[$productId])) {
              $reviewPanelItems[$productId] = $item;
            }
          ?>
            <div class="item">
              <?php if ($imageUrl !== ''): ?><img class="item-image" src="<?= $escape($imageUrl) ?>" alt="<?= $escape($item['product_name']) ?>" loading="lazy"><?php else: ?><span class="item-placeholder" role="img" aria-label="Sản phẩm chưa có ảnh"></span><?php endif; ?>
              <div class="item-info">
                <div class="item-name"><?= $escape($item['product_name']) ?></div>
                <div class="item-meta">Size <?= $escape($item['size']) ?> · Số lượng <?= (int) $item['quantity'] ?></div>
                <?php if ($discountItemIndex === 0 && !empty($order['discount_amount']) && (float) $order['discount_amount'] > 0): ?>
                  <?php $itemCouponCode = trim((string) ($order['coupon_code'] ?? '')); ?>
                  <?php if ($itemCouponCode === '' && preg_match('/voucher\s+([A-Z0-9_-]+)/i', (string) ($order['note'] ?? ''), $itemCodeMatch)): ?>
                    <?php $itemCouponCode = strtoupper($itemCodeMatch[1]); ?>
                  <?php endif; ?>
                  <div class="item-meta" style="color:#8a6a24">
                    <?= $itemCouponCode !== '' ? 'Đã áp dụng mã ' . $escape($itemCouponCode) : 'Đã áp dụng ưu đãi' ?>
                  </div>
                <?php endif; ?>
              </div>
              <div class="item-total" style="display:flex;flex-direction:column;align-items:flex-end;gap:4px">
                <span><?= $money($item['subtotal']) ?></span>
                <?php if ($discountItemIndex === 0 && !empty($order['discount_amount']) && (float) $order['discount_amount'] > 0): ?>
                  <strong style="color:#8a6a24;font-size:12px">-<?= $money((float) $order['discount_amount']) ?></strong>
                <?php endif; ?>
              </div>
            </div>
          <?php $discountItemIndex++; ?>
          <?php endforeach; ?>
          <div class="total"><span>Tổng thanh toán</span><strong><?= $money($order['total_amount']) ?></strong></div>
        </section>
        <?php
          $hasSavedReviews = false;
          foreach ($reviewPanelItems as $reviewItem) {
            if (!empty($reviewItem['review'])) $hasSavedReviews = true;
          }
        ?>
        <?php if ($canReviewOrder || $hasSavedReviews): ?>
          <details class="action-panel">
            <summary>Đánh giá sản phẩm</summary>
            <div class="action-panel-body">
              <?php foreach ($reviewPanelItems as $reviewProductId => $reviewItem): ?>
                <div class="review-product-name"><strong><?= $escape($reviewItem['product_name']) ?></strong></div>
                <?php if (!empty($reviewItem['review'])): ?>
                  <?php $reviewRating = max(1, min(5, (int) $reviewItem['review']['rating'])); ?>
                  <div class="saved-review">
                    <strong>Đánh giá của bạn · <?= $escape(date('d/m/Y', strtotime((string) $reviewItem['review']['created_at']))) ?></strong>
                    <div class="review-stars" aria-label="<?= $reviewRating ?> trên 5 sao"><?= str_repeat('★', $reviewRating) . str_repeat('☆', 5 - $reviewRating) ?></div>
                    <p><?= $escape($reviewItem['review']['content']) ?></p>
                  </div>
                <?php elseif ($canReviewOrder): ?>
                  <form method="post" action="index.php?page=submit_order_review" class="form review-form">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                    <input type="hidden" name="product_id" value="<?= (int) $reviewProductId ?>">
                    <label>Số sao
                      <select name="rating" required>
                        <option value="5">★★★★★ · Rất hài lòng</option>
                        <option value="4">★★★★☆ · Hài lòng</option>
                        <option value="3">★★★☆☆ · Bình thường</option>
                        <option value="2">★★☆☆☆ · Chưa hài lòng</option>
                        <option value="1">★☆☆☆☆ · Không hài lòng</option>
                      </select>
                    </label>
                    <label>Nhận xét<textarea name="content" minlength="5" maxlength="2000" required placeholder="Chia sẻ cảm nhận về sản phẩm..."></textarea></label>
                    <button class="button" type="submit">Gửi đánh giá</button>
                  </form>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          </details>
        <?php endif; ?>
        <?php if ($order['status'] === 'pending' && empty($order['shipped_at']) && in_array(($order['cancel_request_status'] ?? 'none'), ['none', 'rejected'], true)): ?>
          <form method="post" action="index.php?page=update_order_details" class="form">
            <strong>Sửa thông tin nhận hàng</strong>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
            <label>Người nhận<input name="recipient" maxlength="150" value="<?= $escape($order['recipient_name']) ?>" required></label>
            <label>Số điện thoại<input name="phone" maxlength="20" value="<?= $escape($order['recipient_phone']) ?>" required></label>
            <label>Địa chỉ (nhập tay)
              <div class="address-edit-wrap">
                <textarea id="edit-address-input" name="address" maxlength="500" minlength="10" autocomplete="street-address" aria-autocomplete="list" aria-controls="edit-address-suggestions" placeholder="Ví dụ: 12 ngõ 45 Nguyễn Trãi, Phường Nguyễn Trãi, Quận Thanh Xuân, Hà Nội" required><?= $escape($order['shipping_address']) ?></textarea>
                <div class="address-edit-suggestions" id="edit-address-suggestions" role="listbox" hidden></div>
                <iframe class="address-edit-map" id="edit-address-map" title="Vị trí địa chỉ nhận hàng" loading="lazy" hidden></iframe>
              </div>
            </label>
            <button class="button" type="submit">Lưu thông tin nhận hàng</button>
          </form>
        <?php endif; ?>
        <?php if ($order['status'] === 'confirmed' && empty($order['shipped_at'])): ?>
          <div class="notice">Đơn hàng đã được admin xác nhận. Thông tin nhận hàng không thể thay đổi nữa.</div>
        <?php endif; ?>
        <?php if (($order['cancel_request_status'] ?? 'none') === 'requested'): ?>
          <div class="notice">Yêu cầu hủy đang chờ cửa hàng xem xét. Lý do: <?= $escape($order['cancel_reason'] ?? '') ?></div>
        <?php elseif (($order['cancel_request_status'] ?? '') === 'rejected'): ?>
          <div class="notice">Cửa hàng chưa chấp thuận hủy đơn. <?= $escape($order['cancel_admin_note'] ?? '') ?></div>
        <?php elseif ($order['status'] === 'cancelled'): ?>
          <div class="notice">Đơn đã hủy. <?= $escape($order['cancel_reason'] ?? '') ?> <?= ($order['refund_status'] ?? 'none') === 'pending' ? 'Khoản thanh toán đang chờ cửa hàng hoàn.' : (($order['refund_status'] ?? '') === 'refunded' ? 'Cửa hàng đã ghi nhận hoàn tiền.' : '') ?> <?= $escape($order['refund_note'] ?? '') ?></div>
        <?php elseif ($order['status'] === 'pending' && empty($order['shipped_at']) && in_array(($order['cancel_request_status'] ?? 'none'), ['none', 'rejected'], true)): ?>
          <form method="post" action="index.php?page=request_order_cancellation" class="form">
            <strong>Yêu cầu hủy đơn</strong>
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
            <label>Lý do hủy
              <select name="reason" required>
                <option value="">-- Chọn lý do hủy --</option>
                <?php foreach ($cancellationReasons as $reason): ?>
                  <option value="<?= $escape($reason) ?>"><?= $escape($reason) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <button class="button" type="submit">Gửi yêu cầu hủy</button>
            <p class="muted">Đơn chỉ được hủy sau khi cửa hàng duyệt.</p>
          </form>
        <?php endif; ?>
        <?php
          $returnStatus = (string) ($order['return_request_status'] ?? 'none');
          $canRequestReturn = $order['status'] === 'completed'
            && in_array($returnStatus, ['none', 'rejected'], true)
            && ($order['refund_status'] ?? 'none') === 'none';
        ?>
        <?php if ($returnStatus !== 'none' || $canRequestReturn): ?>
          <details class="action-panel">
            <summary>Trả hàng / hoàn tiền</summary>
            <div class="action-panel-body">
              <?php if ($returnStatus !== 'none'): ?>
                <?php if ($returnStatus === 'rejected'): ?>
                  <div class="return-rejected"><strong>Yêu cầu bị từ chối</strong><br>Lý do của cửa hàng: <?= $escape($order['return_admin_note'] ?: 'Chưa có ghi chú.') ?></div>
                <?php else: ?>
                  <?php
                    $returnSteps = [
                      'requested' => 'Đã gửi yêu cầu',
                      'approved' => 'Cửa hàng duyệt',
                      'received' => 'Đã nhận hàng',
                      'completed' => 'Đã hoàn tiền',
                    ];
                    $returnStepKeys = array_keys($returnSteps);
                    $returnStepIndex = array_search($returnStatus, $returnStepKeys, true);
                    if ($returnStepIndex === false) $returnStepIndex = 0;
                  ?>
                  <div class="return-progress" aria-label="Tiến trình trả hàng và hoàn tiền">
                    <?php if ($returnStepIndex > 0): ?>
                      <span class="return-progress-fill" style="width:<?= $returnStatus === 'completed' ? 100 : $returnStepIndex * 25 ?>%"></span>
                    <?php endif; ?>
                    <?php foreach ($returnSteps as $stepIndex => $stepLabel): ?>
                      <?php $stepNumber = array_search($stepIndex, $returnStepKeys, true); ?>
                      <div class="return-step <?= $returnStatus === 'completed' || $stepNumber < $returnStepIndex ? 'done' : ($stepNumber === $returnStepIndex ? 'current' : '') ?>">
                        <span class="return-step-dot"></span>
                        <?= $escape($stepLabel) ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              <?php endif; ?>
              <?php
                $returnEvidenceMedia = json_decode((string) ($order['return_evidence_media'] ?? ''), true);
                if (is_array($returnEvidenceMedia) && $returnEvidenceMedia):
              ?>
                <div class="return-evidence">
                  <strong>Ảnh/video minh chứng của bạn</strong>
                  <div class="return-evidence-grid">
                    <?php foreach ($returnEvidenceMedia as $media):
                      $mediaUrl = (string) ($media['url'] ?? '');
                      if ($mediaUrl === '') continue;
                      $mediaUrl = preg_match('/^https?:\/\//i', $mediaUrl) ? $mediaUrl : BASE_URL . ltrim($mediaUrl, '/');
                    ?>
                      <?php if (($media['type'] ?? '') === 'video'): ?>
                        <video src="<?= $escape($mediaUrl) ?>" controls preload="metadata"></video>
                      <?php else: ?>
                        <a href="<?= $escape($mediaUrl) ?>" target="_blank" rel="noopener">
                          <img src="<?= $escape($mediaUrl) ?>" alt="Ảnh minh chứng trả hàng" loading="lazy">
                        </a>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </div>
                </div>
              <?php endif; ?>
              <?php if ($returnStatus === 'requested'): ?>
                <div class="notice">Yêu cầu trả hàng đang chờ cửa hàng xem xét. Lý do: <?= $escape($order['return_reason'] ?? '') ?></div>
              <?php elseif ($returnStatus === 'approved'): ?>
                <div class="notice">Cửa hàng đã duyệt yêu cầu trả hàng. Vui lòng liên hệ cửa hàng để nhận hướng dẫn gửi hàng. Tiền sẽ được hoàn sau khi cửa hàng nhận và kiểm tra hàng.</div>
              <?php elseif ($returnStatus === 'received'): ?>
                <div class="notice">Cửa hàng đã nhận hàng trả lại. Yêu cầu hoàn tiền đang được xử lý.</div>
              <?php elseif ($returnStatus === 'completed'): ?>
                <div class="notice">Đã hoàn tiền cho yêu cầu trả hàng. <?= $escape($order['refund_note'] ?? '') ?></div>
                <?php if (!empty($order['refund_evidence_image'])):
                  $refundEvidence = (string) $order['refund_evidence_image'];
                  $refundEvidenceUrl = preg_match('/^https?:\/\//i', $refundEvidence)
                    ? $refundEvidence
                    : BASE_URL . ltrim($refundEvidence, '/');
                ?>
                  <div class="refund-evidence">
                    <strong>Ảnh minh chứng hoàn tiền</strong>
                    <a href="<?= $escape($refundEvidenceUrl) ?>" target="_blank" rel="noopener">
                      <img src="<?= $escape($refundEvidenceUrl) ?>" alt="Ảnh minh chứng hoàn tiền" loading="lazy">
                    </a>
                  </div>
                <?php endif; ?>
              <?php elseif ($returnStatus === 'rejected'): ?>
                <div class="notice">Yêu cầu trả hàng chưa được chấp thuận. <?= $escape($order['return_admin_note'] ?? '') ?></div>
              <?php endif; ?>
              <?php if ($canRequestReturn): ?>
                <form method="post" action="index.php?page=request_order_return" class="form" enctype="multipart/form-data">
                  <strong>Yêu cầu trả hàng</strong>
                  <p class="muted">Hỗ trợ trong vòng 7 ngày kể từ ngày giao. Cửa hàng sẽ duyệt trước; tiền hoàn sau khi nhận và kiểm tra hàng trả lại.</p>
                  <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                  <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>">
                  <label>Lý do trả hàng
                    <textarea name="reason" maxlength="500" required placeholder="Vui lòng mô tả lý do bạn muốn trả hàng."></textarea>
                  </label>
                  <label>Ảnh hoặc video minh chứng
                    <input type="file" name="return_evidence[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" multiple required>
                  </label>
                  <p class="muted">Tối đa 5 tệp, mỗi tệp tối đa 50 MB. Chọn ảnh rõ tình trạng sản phẩm hoặc video đóng gói/chứng từ.</p>
                  <?php if (($order['payment_method'] ?? '') === 'cod'): ?>
                    <p class="muted">Đơn COD sẽ được hoàn qua chuyển khoản sau khi cửa hàng nhận hàng.</p>
                    <label>Ngân hàng
                      <select name="bank_name" required>
                        <option value="">-- Chọn ngân hàng --</option>
                        <?php foreach (OrderModel::REFUND_BANKS as $refundBank): ?>
                          <option value="<?= $escape($refundBank) ?>"><?= $escape($refundBank) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                    <label>Chủ tài khoản<input name="account_name" maxlength="150" required></label>
                    <label>Số tài khoản<input name="account_number" inputmode="numeric" pattern="[0-9]{6,30}" maxlength="30" required></label>
                  <?php else: ?>
                    <p class="muted">Đơn thanh toán trực tuyến sẽ được hoàn về phương thức thanh toán ban đầu sau khi cửa hàng nhận hàng.</p>
                  <?php endif; ?>
                  <button class="button" type="submit">Gửi yêu cầu trả hàng</button>
                  <p class="muted">Yêu cầu áp dụng cho toàn bộ sản phẩm trong đơn.</p>
                </form>
              <?php endif; ?>
            </div>
          </details>
        <?php endif; ?>
        <?php foreach ($order['vouchers'] as $voucher): ?>
          <div class="voucher">
            <strong>Voucher giao trễ · Giảm <?= (int) $voucher['discount_percent'] ?>% cho <?= $escape($voucher['product_name']) ?></strong><br>
            <code class="voucher-code"><?= $escape($voucher['code']) ?></code><br>
            <span class="muted">Nhập mã này khi mua lại đúng sản phẩm trước <?= $escape($date($voucher['expires_at'])) ?>. Trạng thái: <?= $voucher['status'] === 'available' ? 'Chưa sử dụng' : ($voucher['status'] === 'redeemed' ? 'Đã sử dụng' : ($voucher['status'] === 'expired' ? 'Đã hết hạn' : 'Đang áp dụng')) ?>.</span>
          </div>
        <?php endforeach; ?>
      </article>
    <?php endif; ?>
  </main>
  <script>
    (() => {
      const input = document.getElementById("edit-address-input");
      const suggestions = document.getElementById("edit-address-suggestions");
      const map = document.getElementById("edit-address-map");
      if (!input || !suggestions || !map) return;

      let timer;
      let controller;

      const placeAddress = (properties) => {
        const houseNumber = properties.housenumber || properties.house_number || properties.addr_housenumber;
        return [houseNumber, properties.name, properties.street, properties.district, properties.suburb, properties.city, properties.county, properties.state, properties.postcode, properties.country]
          .map((part) => String(part || "").trim())
          .filter((part, index, all) => part && all.indexOf(part) === index)
          .join(", ");
      };

      const showSuggestions = (features) => {
        suggestions.replaceChildren();
        const vietnamFeatures = features.filter((feature) => {
          const properties = feature.properties || {};
          const country = String(properties.country || "").toLowerCase();
          const countryCode = String(properties.countrycode || "").toUpperCase();
          return countryCode === "VN" || country.includes("vietnam") || country.includes("việt nam");
        });

        if (!vietnamFeatures.length) {
          const empty = document.createElement("div");
          empty.className = "address-edit-empty";
          empty.textContent = "Không tìm thấy gợi ý trên bản đồ. Bạn vẫn có thể nhập địa chỉ thủ công rồi lưu.";
          suggestions.append(empty);
          suggestions.hidden = false;
          return;
        }

        vietnamFeatures.forEach((feature) => {
          const address = placeAddress(feature.properties || {});
          if (!address) return;
          const option = document.createElement("button");
          option.type = "button";
          option.className = "address-edit-option";
          option.setAttribute("role", "option");
          option.textContent = address;
          option.addEventListener("click", () => {
            input.value = address;
            suggestions.hidden = true;
            const coordinates = feature.geometry?.coordinates;
            if (Array.isArray(coordinates) && coordinates.length >= 2) {
              const [lon, lat] = coordinates.map(Number);
              if (Number.isFinite(lat) && Number.isFinite(lon)) {
                const pad = 0.004;
                const bounds = `${lon - pad},${lat - pad},${lon + pad},${lat + pad}`;
                map.src = `https://www.openstreetmap.org/export/embed.html?bbox=${encodeURIComponent(bounds)}&layer=mapnik&marker=${encodeURIComponent(`${lat},${lon}`)}`;
                map.hidden = false;
                return;
              }
            }
            map.hidden = true;
            map.removeAttribute("src");
            input.focus();
          });
          suggestions.append(option);
        });
        suggestions.hidden = !suggestions.childElementCount;
      };

      input.addEventListener("input", () => {
        window.clearTimeout(timer);
        controller?.abort();
        map.hidden = true;
        map.removeAttribute("src");
        const query = input.value.trim();
        if (query.length < 3) {
          suggestions.hidden = true;
          return;
        }
        timer = window.setTimeout(async () => {
          controller = new AbortController();
          try {
            const endpoint = new URL("https://photon.komoot.io/api/");
            endpoint.searchParams.set("q", query);
            endpoint.searchParams.set("limit", "6");
            endpoint.searchParams.set("lang", "default");
            endpoint.searchParams.set("lat", "16.0");
            endpoint.searchParams.set("lon", "106.0");
            const response = await fetch(endpoint, {
              signal: controller.signal,
              headers: { Accept: "application/json" }
            });
            if (!response.ok) throw new Error("Không thể tải gợi ý địa chỉ.");
            const result = await response.json();
            showSuggestions(Array.isArray(result.features) ? result.features : []);
          } catch (error) {
            if (error.name === "AbortError") return;
            suggestions.replaceChildren();
            const empty = document.createElement("div");
            empty.className = "address-edit-empty";
            empty.textContent = "Không tải được gợi ý. Bạn vẫn có thể nhập địa chỉ thủ công.";
            suggestions.append(empty);
            suggestions.hidden = false;
          }
        }, 300);
      });

      document.addEventListener("click", (event) => {
        if (!event.target.closest(".address-edit-wrap")) suggestions.hidden = true;
      });
    })();
  </script>
</body>
</html>
