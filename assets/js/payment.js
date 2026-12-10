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
    const addressSearch = document.getElementById("address-search");
    const addressValue = document.getElementById("checkout-address-value");
    const addressVerified = document.getElementById("address-verified");
    const suggestions = document.getElementById("address-suggestions");
    const selectedPlace = document.getElementById("selected-place");
    const checkoutMap = document.getElementById("checkout-map");
    const useAddressManually = document.getElementById("use-address-manually");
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
    let selectedAddress = "";
    let searchTimer;
    let searchController;

    function clearAddressSelection() {
        selectedAddress = "";
        addressValue.value = "";
        addressVerified.value = "";
        selectedPlace.hidden = true;
        selectedPlace.textContent = "";
        checkoutMap.hidden = true;
        checkoutMap.removeAttribute("src");
    }

    function placeAddress(properties) {
        const houseNumber = properties.housenumber || properties.house_number || properties.addr_housenumber;
        const parts = [houseNumber, properties.name, properties.street, properties.district, properties.suburb, properties.city, properties.county, properties.state, properties.postcode, properties.country]
            .map((part) => String(part || "").trim())
            .filter((part, index, all) => part && all.indexOf(part) === index);
        return parts.join(", ");
    }

    function showAddressSuggestions(features) {
        suggestions.replaceChildren();
        const vietnamFeatures = features.filter((feature) => {
            const properties = feature.properties || {};
            const country = String(properties.country || "").toLowerCase();
            const countryCode = String(properties.countrycode || "").toUpperCase();
            return countryCode === "VN" || country.includes("vietnam") || country.includes("việt nam");
        });
        if (!vietnamFeatures.length) {
            const empty = document.createElement("div");
            empty.className = "address-suggestion-empty";
            empty.textContent = "Không tìm thấy địa điểm trên bản đồ. Bạn vẫn có thể đặt hàng bằng địa chỉ tự nhập bên dưới.";
            suggestions.append(empty);
            suggestions.hidden = false;
            return;
        }
        vietnamFeatures.forEach((feature) => {
            const fullAddress = placeAddress(feature.properties || {});
            const coordinates = feature.geometry?.coordinates;
            if (!fullAddress || !Array.isArray(coordinates) || coordinates.length < 2) return;
            const option = document.createElement("button");
            option.type = "button";
            option.className = "address-suggestion";
            option.setAttribute("role", "option");
            option.textContent = fullAddress;
            option.addEventListener("click", () => {
                selectedAddress = fullAddress;
                addressSearch.value = fullAddress;
                addressValue.value = "";
                addressVerified.value = "1";
                selectedPlace.textContent = `Đã chọn trên bản đồ: ${fullAddress}`;
                selectedPlace.hidden = false;
                suggestions.hidden = true;
                const [lon, lat] = coordinates.map(Number);
                const pad = 0.004;
                const bounds = `${lon - pad},${lat - pad},${lon + pad},${lat + pad}`;
                checkoutMap.src = `https://www.openstreetmap.org/export/embed.html?bbox=${encodeURIComponent(bounds)}&layer=mapnik&marker=${encodeURIComponent(`${lat},${lon}`)}`;
                checkoutMap.hidden = false;
                updateAddressValue();
            });
            suggestions.append(option);
        });
        suggestions.hidden = !suggestions.childElementCount;
    }

    async function findAddress(query) {
        searchController?.abort();
        searchController = new AbortController();
        try {
            const endpoint = new URL("https://photon.komoot.io/api/");
            endpoint.searchParams.set("q", query);
            endpoint.searchParams.set("limit", "6");
            endpoint.searchParams.set("lang", "default");
            endpoint.searchParams.set("lat", "16.0");
            endpoint.searchParams.set("lon", "106.0");
            const response = await fetch(endpoint, { signal: searchController.signal, headers: { Accept: "application/json" } });
            if (!response.ok) throw new Error("Không thể tải gợi ý địa chỉ.");
            const result = await response.json();
            showAddressSuggestions(Array.isArray(result.features) ? result.features : []);
        } catch (error) {
            if (error.name === "AbortError") return;
            suggestions.replaceChildren();
            const message = document.createElement("div");
            message.className = "address-suggestion-empty";
            message.textContent = "Không tải được gợi ý. Kiểm tra kết nối rồi thử lại.";
            suggestions.append(message);
            suggestions.hidden = false;
        }
    }

    function updateAddressValue() {
        addressValue.value = selectedAddress || addressSearch.value.trim();
    }

    addressSearch.addEventListener("input", () => {
        addressSearch.setCustomValidity("");
        clearAddressSelection();
        window.clearTimeout(searchTimer);
        const query = addressSearch.value.trim();
        if (query.length < 3) {
            suggestions.hidden = true;
            return;
        }
        searchTimer = window.setTimeout(() => findAddress(query), 300);
    });
    useAddressManually.addEventListener("click", () => {
        const manualAddress = addressSearch.value.trim();
        if (manualAddress.length < 10) {
            addressSearch.setCustomValidity("Vui lòng nhập đầy đủ địa chỉ nhận hàng, gồm số nhà/đường và xã/phường, quận/huyện, tỉnh/thành.");
            addressSearch.reportValidity();
            return;
        }
        addressSearch.setCustomValidity("");
        selectedAddress = manualAddress;
        addressValue.value = manualAddress;
        addressVerified.value = "0";
        selectedPlace.textContent = "Địa chỉ tự nhập: " + manualAddress;
        selectedPlace.hidden = false;
        suggestions.hidden = true;
        checkoutMap.hidden = true;
        checkoutMap.removeAttribute("src");
    });
    document.addEventListener("click", (event) => {
        if (!event.target.closest("#checkout-location")) suggestions.hidden = true;
    });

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
        if (document.body.dataset.userRole === "admin") {
            alert("Tài khoản quản trị viên không được phép đặt hàng.");
            return;
        }
        pendingItems = items.filter((item) => item && Number(item.productId) > 0 && item.size && Number(item.quantity) > 0);
        if (!pendingItems.length) return;
        onCreated = afterCreate;
        checkoutForm.reset();
        clearAddressSelection();
        suggestions.hidden = true;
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
        updateAddressValue();
        if (addressValue.value.length < 10) {
            addressSearch.setCustomValidity("Vui lòng nhập đầy đủ địa chỉ nhận hàng, gồm số nhà/đường và xã/phường, quận/huyện, tỉnh/thành.");
            addressSearch.reportValidity();
            return;
        }
        addressSearch.setCustomValidity("");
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
                        address_verified: form.get("address_verified"),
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
