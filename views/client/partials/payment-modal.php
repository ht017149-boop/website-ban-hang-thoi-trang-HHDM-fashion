<div class="payment-modal" id="payment-modal" aria-hidden="true" hidden>
  <div class="payment-backdrop" data-payment-close></div>
  <section class="payment-dialog" role="dialog" aria-modal="true" aria-labelledby="payment-title">
    <button class="payment-close" type="button" aria-label="Đóng thanh toán" data-payment-close>×</button>
    <div class="payment-copy">
      <span class="section-kicker">HHDM · THANH TOÁN AN TOÀN</span>
      <h2 id="payment-title">Thanh toán đơn hàng</h2>
      <p class="payment-lead">Nhập thông tin giao hàng. Mã QR sẽ được tạo riêng cho đơn hàng sau khi xác nhận.</p>
      <form class="checkout-details" id="checkout-details">
        <label>Người nhận<input name="recipient" maxlength="150" autocomplete="name" required></label>
        <label>Số điện thoại<input name="phone" type="tel" maxlength="20" autocomplete="tel" pattern="[0-9+(). -]{8,20}" required></label>
        <fieldset class="checkout-address checkout-location" id="checkout-location">
          <legend>ĐỊA CHỈ NHẬN HÀNG</legend>
          <p class="location-hint">Nhập đầy đủ số nhà, đường/ngõ, phường/xã, quận/huyện và tỉnh/thành. Gợi ý bản đồ chỉ hỗ trợ tham khảo; địa chỉ không tìm thấy vẫn có thể đặt hàng.</p>
          <label class="location-search-label">Tìm địa chỉ chi tiết
            <input id="address-search" type="search" autocomplete="street-address" placeholder="Ví dụ: 12 ngõ 45 Nguyễn Trãi, Thanh Xuân, Hà Nội" aria-autocomplete="list" aria-controls="address-suggestions" required>
          </label>
          <div class="address-suggestions" id="address-suggestions" role="listbox" hidden></div>
          <button type="button" class="use-address-manually" id="use-address-manually">Sử dụng địa chỉ tôi đã nhập</button>
          <div class="selected-place" id="selected-place" hidden></div>
          <iframe class="checkout-map" id="checkout-map" title="Bản đồ địa chỉ nhận hàng" loading="lazy" hidden></iframe>
          <input type="hidden" name="address" id="checkout-address-value">
          <input type="hidden" name="address_verified" id="address-verified" value="">
        </fieldset>
        <div class="checkout-address checkout-voucher-field">
          <label for="checkout-voucher-input">Mã giảm giá / Voucher (nếu có)</label>
          <div class="checkout-voucher-row">
            <input id="checkout-voucher-input" name="voucher_code" maxlength="40" autocomplete="off" placeholder="Nhập mã giảm giá hoặc voucher">
            <button type="button" class="voucher-apply-btn" id="voucher-apply-btn">ÁP DỤNG</button>
          </div>
          <div class="available-coupons" id="available-coupons" hidden></div>
          <small class="voucher-status" id="voucher-status" aria-live="polite" hidden></small>
        </div>
        <label class="checkout-address">Phương thức thanh toán<select name="payment_method" required><option value="cod">Thanh toán khi nhận hàng (COD)</option><option value="bank_transfer">Chuyển khoản qua mã QR payOS</option></select></label>
        <button class="checkout-confirm" type="submit">ĐẶT HÀNG</button>
      </form>
      <div class="order-created-notice" id="order-created-notice" role="status" aria-live="polite" hidden>
        <span aria-hidden="true">✓</span><div><strong>Tạo đơn thành công</strong><small id="order-created-number"></small></div>
      </div>
      <div class="payment-order-items" id="payment-order-items"></div>
      <div class="payment-breakdown" id="payment-breakdown" hidden>
        <div><span>Tạm tính</span><span id="payment-subtotal">0₫</span></div>
        <div class="payment-discount-row"><span>Giảm giá</span><strong id="payment-discount">-0₫</strong></div>
      </div>
      <div class="payment-total"><span>Tổng thanh toán</span><strong id="payment-amount">0₫</strong></div>
      <dl class="payment-details" id="payment-details" hidden>
        <div><dt>Ngân hàng</dt><dd><span id="payment-bank">—</span></dd></div>
        <div><dt>Số tài khoản</dt><dd><span id="payment-account">—</span><button type="button" class="copy-payment-value" data-copy="account">Sao chép</button></dd></div>
        <div><dt>Nội dung chuyển khoản</dt><dd><span id="payment-reference"></span><button type="button" class="copy-payment-value" data-copy="reference">Sao chép</button></dd></div>
      </dl>
      <p class="payment-note" id="payment-note" hidden>Đơn hàng sẽ được xác nhận tự động sau khi payOS ghi nhận giao dịch thành công.</p>
      <p class="payment-feedback" id="payment-feedback" aria-live="polite"></p>
    </div>
    <div class="payment-qr-wrap" id="payment-qr-wrap" hidden><img class="payment-qr" id="payment-qr" alt="Mã QR thanh toán payOS" loading="eager"><span>Quét mã bằng ứng dụng ngân hàng để thanh toán trực tiếp</span></div>
  </section>
</div>
<script src="assets/js/payment.js?v=20261201-payment-updates" defer></script>
