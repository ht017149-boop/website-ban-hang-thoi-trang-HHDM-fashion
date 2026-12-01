(function () {
    const modal = document.getElementById("payment-modal");
    if (!modal) return;

    const dialog = modal.querySelector(".payment-dialog");
    const qr = document.getElementById("payment-qr");
    const qrWrap = document.getElementById("payment-qr-wrap");
    const amountLabel = document.getElementById("payment-amount");
    const itemsList = document.getElementById("payment-order-items");
    const referenceLabel = document.getElementById("payment-reference");
    const feedback = document.getElementById("payment-feedback");
    const checkoutForm = document.getElementById("checkout-details");
    const paymentDetails = document.getElementById("payment-details");
    const paymentNote = document.getElementById("payment-note");
    const orderCreatedNotice = document.getElementById("order-created-notice");
    const orderCreatedNumber = document.getElementById("order-created-number");
    const voucherInput = document.getElementById("checkout-voucher-input");
    const voucherApplyBtn = document.getElementById("voucher-apply-btn");
    const voucherStatus = document.getElementById("voucher-status");
    const availableCouponsWrap = document.getElementById("available-coupons");
    const paymentBreakdown = document.getElementById("payment-breakdown");
    const paymentSubtotal = document.getElementById("payment-subtotal");
    const paymentDiscount = document.getElementById("payment-discount");
    const money = (value) => new Intl.NumberFormat("vi-VN").format(value) + "₫";
    let pendingItems = [];
    let baseSubtotal = 0;
    let onCreated;
    let creatingOrder = false;

    function resetDiscountPreview() {
        if (paymentBreakdown) paymentBreakdown.hidden = true;
        if (voucherStatus) {
            voucherStatus.hidden = true;
            voucherStatus.textContent = "";
            voucherStatus.classList.remove("is-success", "is-error");
        }
        amountLabel.textContent = money(baseSubtotal);
    }

    async function loadAvailableCoupons() {
        if (!availableCouponsWrap) return;
        availableCouponsWrap.hidden = true;
        availableCouponsWrap.replaceChildren();
        try {
            const response = await fetch("index.php?page=available_coupons", { cache: "no-store" });
            if (!response.ok) return;
            const data = await response.json();
            const coupons = Array.isArray(data.coupons) ? data.coupons : [];
            if (!coupons.length) return;
            const buttons = coupons.map((coupon) => {
                const chip = document.createElement("button");
                chip.type = "button";
                chip.className = "coupon-chip";
                chip.dataset.couponCode = coupon.code;
                const codeStrong = document.createElement("strong");
                codeStrong.textContent = coupon.code;
                const label = document.createElement("span");
                const discountText = coupon.discount_type === "percent"
                    ? `-${Number(coupon.discount_value)}%`
                    : `-${money(Number(coupon.discount_value))}`;
                const minText = Number(coupon.min_order_amount) > 0
                    ? ` (đơn từ ${money(Number(coupon.min_order_amount))})`
                    : "";
                label.textContent = discountText + minText;
                chip.append(codeStrong, label);
                return chip;
            });
            availableCouponsWrap.replaceChildren(...buttons);
            availableCouponsWrap.hidden = false;
        } catch (_) {}
    }

    async function applyVoucherPreview() {
        if (!voucherInput || !voucherStatus || !pendingItems.length) return;
        const code = voucherInput.value.trim().toUpperCase();
        voucherInput.value = code;
        if (!code) {
            resetDiscountPreview();
            return;
        }
        voucherApplyBtn.disabled = true;
        voucherStatus.hidden = false;
        voucherStatus.classList.remove("is-success", "is-error");
        voucherStatus.textContent = "Đang kiểm tra mã giảm giá…";
        try {
            const response = await fetch("index.php?page=preview_voucher", {
                method: "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-Token": document.body.dataset.csrfToken || "" },
                body: JSON.stringify({
                    items: pendingItems.map((item) => ({ product_id: item.productId, size: item.size, quantity: item.quantity })),
                    voucher_code: code,
                }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) {
                throw new Error(result.error || "Mã giảm giá không hợp lệ.");
            }
            if (paymentBreakdown && paymentSubtotal && paymentDiscount) {
                paymentSubtotal.textContent = money(result.subtotal);
                paymentDiscount.textContent = "-" + money(result.discount);
                paymentBreakdown.hidden = Number(result.discount) <= 0;
            }
            amountLabel.textContent = money(result.amount);
            voucherStatus.classList.add("is-success");
            voucherStatus.textContent = result.note || ("Đã áp dụng mã " + code + ".");
        } catch (error) {
            if (paymentBreakdown) paymentBreakdown.hidden = true;
            amountLabel.textContent = money(baseSubtotal);
            voucherStatus.classList.add("is-error");
            voucherStatus.textContent = error.message || "Không thể áp dụng mã này.";
        } finally {
            voucherApplyBtn.disabled = false;
        }
    }

    function closePayment() {
        modal.classList.remove("is-open");
        modal.setAttribute("aria-hidden", "true");
        document.body.classList.remove("payment-open");
        window.setTimeout(() => { modal.hidden = true; }, 220);
    }

    async function watchOrder(orderId) {
        if (modal.hidden || !modal.classList.contains("is-open")) return;
        try {
            const response = await fetch(`index.php?page=payment_status&order=${encodeURIComponent(orderId)}`, { cache: "no-store" });
            const result = await response.json();
            if (result.paid) {
                window.location.assign(`index.php?page=payment_success&order=${encodeURIComponent(orderId)}`);
                return;
            }
        } catch (_) {}
        window.setTimeout(() => watchOrder(orderId), 5000);
    }

    function openPayment({ items = [], onCreated: afterCreate } = {}) {
        pendingItems = items.filter((item) => item && Number(item.productId) > 0 && item.size && Number(item.quantity) > 0);
        if (!pendingItems.length) return;
        onCreated = afterCreate;
        checkoutForm.reset();
        checkoutForm.elements.recipient.value = document.body.dataset.userName || "";
        checkoutForm.hidden = false;
        checkoutForm.querySelector("button[type=submit]").disabled = false;
        qrWrap.hidden = true;
        paymentDetails.hidden = true;
        paymentNote.hidden = true;
        orderCreatedNotice.hidden = true;
        itemsList.replaceChildren(...pendingItems.map((item) => {
            const row = document.createElement("p");
            row.textContent = `${item.name} · Size ${item.size} × ${item.quantity}`;
            return row;
        }));
        baseSubtotal = pendingItems.reduce((sum, item) => sum + Number(item.price) * Number(item.quantity), 0);
        resetDiscountPreview();
        loadAvailableCoupons();
        referenceLabel.textContent = "Sẽ hiển thị sau khi tạo đơn";
        feedback.textContent = "Nhập thông tin giao hàng để tạo đơn và mã QR thanh toán.";
        modal.hidden = false;
        requestAnimationFrame(() => {
            modal.classList.add("is-open");
            modal.setAttribute("aria-hidden", "false");
            document.body.classList.add("payment-open");
            checkoutForm.elements.recipient.focus();
        });
    }

    checkoutForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (creatingOrder || !checkoutForm.reportValidity()) return;
        creatingOrder = true;
        const submitButton = checkoutForm.querySelector("button[type=submit]");
        submitButton.disabled = true;
        feedback.textContent = "Đang kiểm tra tồn kho và tạo đơn hàng…";
        try {
            const form = new FormData(checkoutForm);
            const response = await fetch("index.php?page=create_order", {
                method: "POST",
                headers: { "Content-Type": "application/json", "X-CSRF-Token": document.body.dataset.csrfToken || "" },
                body: JSON.stringify({
                    items: pendingItems.map((item) => ({ product_id: item.productId, size: item.size, quantity: item.quantity })),
                    checkout: {
                        recipient: form.get("recipient"),
                        phone: form.get("phone"),
                        address: form.get("address"),
                        voucher_code: form.get("voucher_code"),
                        payment_method: form.get("payment_method"),
                    },
                }),
            });
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.error || "Không thể khởi tạo thanh toán.");
            const order = result.order;
            if (typeof onCreated === "function") onCreated();
            orderCreatedNumber.textContent = "Mã đơn hàng: #" + order.order_id + (order.discount > 0 ? " · Đã giảm " + money(order.discount) : "");
            orderCreatedNotice.hidden = false;
            if (paymentBreakdown && paymentSubtotal && paymentDiscount) {
                if (order.discount > 0) {
                    paymentSubtotal.textContent = money(order.amount + order.discount);
                    paymentDiscount.textContent = "-" + money(order.discount);
                    paymentBreakdown.hidden = false;
                } else {
                    paymentBreakdown.hidden = true;
                }
            }
            amountLabel.textContent = money(order.amount);
            itemsList.replaceChildren(...order.items.map((item) => {
                const row = document.createElement("p");
                row.textContent = `${item.name} · Size ${item.size} × ${item.quantity}`;
                return row;
            }));
            checkoutForm.hidden = true;
            if (order.payment_method === "cod") {
                referenceLabel.textContent = "Thanh toán khi nhận hàng (COD)";
                feedback.textContent = "Đặt hàng thành công. Bạn sẽ thanh toán khi nhận hàng.";
                paymentNote.hidden = true;
                paymentDetails.hidden = true;
                qrWrap.hidden = true;
                return;
            }
            if (!order.payment) {
                referenceLabel.textContent = order.reference;
                feedback.textContent = order.payment_error || "Đơn hàng đã được lưu và đang chờ thanh toán.";
                paymentNote.hidden = true;
                paymentDetails.hidden = true;
                qrWrap.hidden = true;
                return;
            }
            referenceLabel.textContent = order.reference;
            document.getElementById("payment-bank").textContent = [order.payment.bank_bin, order.payment.account_name].filter(Boolean).join(" · ") || "payOS";
            document.getElementById("payment-account").textContent = order.payment.account_number || "Xem trên trang payOS";
            qr.src = `https://api.qrserver.com/v1/create-qr-code/?size=320x320&format=svg&data=${encodeURIComponent(order.payment.qr_code)}`;
            qr.alt = `Mã QR thanh toán đơn hàng ${order.order_id}, số tiền ${money(order.amount)}`;
            qrWrap.hidden = false;
            paymentDetails.hidden = false;
            paymentNote.hidden = false;
            feedback.textContent = "Đơn hàng đã tạo. Quét mã bằng ứng dụng ngân hàng; trang sẽ tự chuyển khi payOS xác nhận đã nhận đủ tiền.";
            watchOrder(order.order_id);
        } catch (error) {
            feedback.textContent = error.message || "Không thể khởi tạo thanh toán.";
            submitButton.disabled = false;
        } finally {
            creatingOrder = false;
        }
    });

    if (voucherApplyBtn) {
        voucherApplyBtn.addEventListener("click", applyVoucherPreview);
    }
    if (voucherInput) {
        voucherInput.addEventListener("input", () => {
            if (!voucherInput.value.trim()) resetDiscountPreview();
        });
    }
    if (availableCouponsWrap) {
        availableCouponsWrap.addEventListener("click", (event) => {
            const chip = event.target.closest("[data-coupon-code]");
            if (!chip || !voucherInput) return;
            voucherInput.value = chip.dataset.couponCode || "";
            applyVoucherPreview();
        });
    }

    modal.addEventListener("click", (event) => {
        if (event.target.closest("[data-payment-close]")) closePayment();
        const copyButton = event.target.closest("[data-copy]");
        if (!copyButton) return;
        const value = copyButton.dataset.copy === "account"
            ? document.getElementById("payment-account").textContent
            : referenceLabel.textContent;
        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(value).then(() => { feedback.textContent = "Đã sao chép."; }).catch(() => { feedback.textContent = value; });
        } else feedback.textContent = value;
    });
    qr.addEventListener("error", () => { feedback.textContent = "Không tải được hình QR. Vui lòng thử lại sau ít phút."; });
    document.addEventListener("keydown", (event) => { if (event.key === "Escape" && !modal.hidden) closePayment(); });
    window.HHDMPayment = { open: openPayment, close: closePayment };
})();
