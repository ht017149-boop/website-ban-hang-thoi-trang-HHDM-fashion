<?php

require_once __DIR__ . '/BaseModel.php';
require_once __DIR__ . '/CouponModel.php';

class OrderModel extends BaseModel
{
    public const REFUND_BANKS = [
        'MB Bank',
        'Agribank',
        'BIDV',
        'Vietcombank',
        'VietinBank',
    ];

    public const USER_CANCELLATION_REASONS = [
        'Tôi không còn nhu cầu mua sản phẩm này',
        'Tôi đặt nhầm hoặc đặt trùng đơn hàng',
        'Tôi muốn đổi sản phẩm, màu sắc hoặc kích cỡ',
        'Tôi muốn thay đổi phương thức thanh toán',
        'Tôi tìm được sản phẩm khác phù hợp hơn',
        'Thời gian giao hàng dự kiến quá lâu',
        'Phí vận chuyển cao',
        'Lý do khác',
    ];

    private static bool $workflowSchemaEnsured = false;
    private static bool $reviewSchemaEnsured = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensureWorkflowSchema();
        $this->ensureReviewSchema();
        (new CouponModel())->ensureSchema();
    }

    private function ensureReviewSchema(): void
    {
        if (self::$reviewSchemaEnsured) return;
        $columns = $this->pdo->prepare(
            "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comments'"
        );
        $columns->execute();
        $knownColumns = array_fill_keys($columns->fetchAll(PDO::FETCH_COLUMN), true);
        if (!$knownColumns) {
            throw new RuntimeException('The comments table is missing. Create the comments table before enabling order reviews.');
        }
        if (!isset($knownColumns['order_id'])) {
            try {
                $this->pdo->exec('ALTER TABLE comments ADD COLUMN order_id BIGINT UNSIGNED NULL');
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '42S21' && (int) ($exception->errorInfo[1] ?? 0) !== 1060) {
                    throw new RuntimeException('Order review database columns are missing. Run database/add_order_reviews.sql.', 0, $exception);
                }
            }
        }

        $index = $this->pdo->prepare(
            "SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comments'
               AND INDEX_NAME = 'uq_comments_order_product_user' LIMIT 1"
        );
        $index->execute();
        if (!$index->fetchColumn()) {
            try {
                $this->pdo->exec(
                    'ALTER TABLE comments ADD UNIQUE INDEX uq_comments_order_product_user (order_id, product_id, user_id)'
                );
            } catch (PDOException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) !== 1061) {
                    throw new RuntimeException('Order review database index is missing. Run database/add_order_reviews.sql.', 0, $exception);
                }
            }
        }
        self::$reviewSchemaEnsured = true;
    }

    private function ensureWorkflowSchema(): void
    {
        if (self::$workflowSchemaEnsured) return;
        $columns = [
            'cancel_request_status' => "VARCHAR(20) NOT NULL DEFAULT 'none'",
            'cancel_reason' => 'VARCHAR(500) NULL',
            'cancel_requested_at' => 'DATETIME NULL',
            'cancel_reviewed_at' => 'DATETIME NULL',
            'cancel_admin_note' => 'VARCHAR(500) NULL',
            'refund_status' => "VARCHAR(20) NOT NULL DEFAULT 'none'",
            'refund_note' => 'VARCHAR(500) NULL',
            'cod_collected_at' => 'DATETIME NULL',
            'archived_at' => 'DATETIME NULL',
            'return_request_status' => "VARCHAR(20) NOT NULL DEFAULT 'none'",
            'return_reason' => 'VARCHAR(500) NULL',
            'return_requested_at' => 'DATETIME NULL',
            'return_reviewed_at' => 'DATETIME NULL',
            'return_admin_note' => 'VARCHAR(500) NULL',
            'return_received_at' => 'DATETIME NULL',
            'return_bank_name' => 'VARCHAR(100) NULL',
            'return_account_name' => 'VARCHAR(150) NULL',
            'return_account_number' => 'VARCHAR(30) NULL',
            'return_evidence_media' => 'TEXT NULL',
            'refund_evidence_image' => 'VARCHAR(500) NULL',
        ];
        $existing = $this->pdo->prepare(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
        );
        $existing->execute(['table_name' => 'orders']);
        $known = array_fill_keys($existing->fetchAll(PDO::FETCH_COLUMN), true);
        foreach ($columns as $name => $definition) {
            if (isset($known[$name])) continue;
            try {
                $this->pdo->exec('ALTER TABLE orders ADD COLUMN `' . $name . '` ' . $definition);
            } catch (PDOException $exception) {
                // Another request may have added this column after the metadata check.
                if ($exception->getCode() !== '42S21' && (int) ($exception->errorInfo[1] ?? 0) !== 1060) {
                    throw new RuntimeException(
                        'Order workflow database columns are missing. Run database/add_order_cancellation_workflow.sql.',
                        0,
                        $exception
                    );
                }
            }
        }
        self::$workflowSchemaEnsured = true;
    }

    public function previewCheckoutVoucher(int $userId, array $items, string $voucherCode): array
    {
        if ($userId < 1 || !$items || count($items) > 50) {
            throw new InvalidArgumentException('Giỏ hàng không hợp lệ.');
        }
        $voucherCode = strtoupper(trim($voucherCode));
        $pricing = $this->calculateOrderPricing($userId, $items, $voucherCode, false);

        return [
            'subtotal' => $pricing['subtotal'],
            'discount' => $pricing['discount'],
            'amount' => $pricing['total'],
            'note' => $pricing['note'],
        ];
    }

    private function calculateOrderPricing(int $userId, array $items, string $voucherCode, bool $forUpdate): array
    {
        $combined = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                throw new InvalidArgumentException('Thông tin sản phẩm không hợp lệ.');
            }
            $key = (string) ($item['product_id'] ?? '') . ':' . trim((string) ($item['size'] ?? ''));
            if (!isset($combined[$key])) {
                $combined[$key] = $item;
            } else {
                $combined[$key]['quantity'] = (int) ($combined[$key]['quantity'] ?? 0) + (int) ($item['quantity'] ?? 0);
            }
        }
        $items = array_values($combined);

        $lockClause = $forUpdate ? ' FOR UPDATE' : '';
        $lateVoucher = null;
        $coupon = null;
        if ($voucherCode !== '') {
            $voucherLookup = $this->pdo->prepare(
                "SELECT voucher_id, product_id, discount_percent FROM late_delivery_vouchers
                 WHERE code = :code AND user_id = :user_id AND status = 'available'
                   AND expires_at >= CURRENT_TIMESTAMP" . $lockClause
            );
            $voucherLookup->execute(['code' => $voucherCode, 'user_id' => $userId]);
            $lateVoucher = $voucherLookup->fetch() ?: null;

            if (!$lateVoucher) {
                $couponLookup = $this->pdo->prepare(
                    "SELECT coupon_id, code, discount_type, discount_value, max_discount,
                            min_order_amount, usage_limit, used_count, per_user_limit, status,
                            (starts_at IS NOT NULL AND starts_at > NOW()) AS not_started,
                            (expires_at IS NOT NULL AND expires_at < NOW()) AS is_expired
                     FROM coupons
                     WHERE code = :code
                     LIMIT 1" . $lockClause
                );
                $couponLookup->execute(['code' => $voucherCode]);
                $coupon = $couponLookup->fetch() ?: null;
                if (!$coupon) {
                    throw new DomainException('Mã giảm giá / voucher không tồn tại, đã dùng hoặc đã hết hạn.');
                }
                if ($coupon['status'] !== 'active') {
                    throw new DomainException('Mã giảm giá này hiện đang tạm ngưng.');
                }
                if ((int) $coupon['not_started'] === 1) {
                    throw new DomainException('Mã giảm giá này chưa đến thời gian áp dụng.');
                }
                if ((int) $coupon['is_expired'] === 1) {
                    throw new DomainException('Mã giảm giá này đã hết hạn.');
                }
                if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
                    throw new DomainException('Mã giảm giá này đã hết lượt sử dụng.');
                }
                $userUsage = $this->pdo->prepare(
                    "SELECT COUNT(*) FROM orders
                     WHERE user_id = :user_id AND coupon_id = :coupon_id AND status <> 'cancelled'"
                );
                $userUsage->execute([
                    'user_id' => $userId,
                    'coupon_id' => (int) $coupon['coupon_id'],
                ]);
                if ((int) $userUsage->fetchColumn() >= (int) $coupon['per_user_limit']) {
                    throw new DomainException('Bạn đã dùng hết số lượt cho phép của mã giảm giá này.');
                }
            }
        }

        $lines = [];
        $grossTotal = 0;
        $totalAfterLineDiscount = 0;
        $totalDiscount = 0;
        $voucherMatched = false;

        $lookup = $this->pdo->prepare(
            "SELECT p.product_id, p.product_name, p.price, p.sale_price, pv.variant_id,
                    pv.size, pv.stock_quantity, pv.additional_price
             FROM products p
             INNER JOIN product_variants pv ON pv.product_id = p.product_id AND pv.status = 'active'
             INNER JOIN categories c ON c.category_id = p.category_id AND c.status = 'active'
             WHERE p.product_id = :product_id AND p.status = 'active' AND pv.size = :size" . $lockClause
        );

        foreach ($items as $item) {
            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
            $size = trim((string) ($item['size'] ?? ''));
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            if (!$productId || !$quantity || $quantity < 1 || $quantity > 100 || $size === '') {
                throw new InvalidArgumentException('Thông tin sản phẩm hoặc số lượng không hợp lệ.');
            }
            $lookup->execute(['product_id' => $productId, 'size' => $size]);
            $product = $lookup->fetch();
            if (!$product) {
                throw new DomainException('Một sản phẩm hoặc kích cỡ đã không còn kinh doanh. Vui lòng tải lại giỏ hàng.');
            }
            if ((int) $product['stock_quantity'] < $quantity) {
                throw new DomainException('Size ' . $size . ' của ' . $product['product_name'] . ' không đủ tồn kho.');
            }
            $grossPrice = (float) ($product['sale_price'] ?? $product['price']) + (float) $product['additional_price'];
            $grossUnitInt = (int) round($grossPrice);
            $unitDiscount = $lateVoucher && (int) $lateVoucher['product_id'] === (int) $product['product_id']
                ? (int) round($grossPrice * (int) $lateVoucher['discount_percent'] / 100)
                : 0;
            $price = max(0, $grossUnitInt - $unitDiscount);
            $discount = $unitDiscount * $quantity;
            $voucherMatched = $voucherMatched || $discount > 0;
            $subtotal = $price * $quantity;
            $grossTotal += $grossUnitInt * $quantity;
            $totalDiscount += $discount;
            $totalAfterLineDiscount += $subtotal;
            $lines[] = [
                'product_id' => (int) $product['product_id'],
                'variant_id' => (int) $product['variant_id'],
                'name' => $product['product_name'],
                'size' => $product['size'],
                'quantity' => $quantity,
                'price' => $price,
                'discount' => $discount,
                'subtotal' => $subtotal,
            ];
        }

        if ($lateVoucher && !$voucherMatched) {
            throw new DomainException('Voucher này chỉ dùng được cho sản phẩm tương ứng trong đơn.');
        }

        $note = $lateVoucher ? 'Đã áp dụng voucher ' . $voucherCode . ' (giảm ' . number_format($totalDiscount, 0, ',', '.') . '₫).' : null;
        $finalTotal = $totalAfterLineDiscount;

        if ($coupon) {
            $minOrder = (float) $coupon['min_order_amount'];
            if ($grossTotal < $minOrder) {
                throw new DomainException(
                    'Đơn hàng cần tối thiểu ' . number_format($minOrder, 0, ',', '.') . '₫ để áp dụng mã ' . $coupon['code'] . '.'
                );
            }
            if ($coupon['discount_type'] === 'percent') {
                $couponDiscount = (int) round($grossTotal * (float) $coupon['discount_value'] / 100);
                if ($coupon['max_discount'] !== null && (float) $coupon['max_discount'] > 0) {
                    $couponDiscount = min($couponDiscount, (int) round((float) $coupon['max_discount']));
                }
            } else {
                $couponDiscount = (int) round((float) $coupon['discount_value']);
            }
            $couponDiscount = min($grossTotal, max(0, $couponDiscount));
            $totalDiscount = $couponDiscount;
            $finalTotal = $grossTotal - $couponDiscount;
            $note = 'Đã áp dụng mã giảm giá ' . $coupon['code'] . ' (giảm ' . number_format($totalDiscount, 0, ',', '.') . '₫).';
        }

        if ($finalTotal < 1000) {
            throw new InvalidArgumentException('Tổng thanh toán tối thiểu là 1.000₫.');
        }

        return [
            'lines' => $lines,
            'subtotal' => $grossTotal,
            'discount' => $totalDiscount,
            'total' => $finalTotal,
            'late_voucher' => $lateVoucher,
            'coupon' => $coupon,
            'note' => $note,
        ];
    }

    public function createPendingOrder(int $userId, array $items, array $shipping, string $paymentMethod = 'bank_transfer'): array
    {
        if (!in_array($paymentMethod, ['bank_transfer', 'cod'], true)) {
            throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
        }
        if ($userId < 1 || !$items || count($items) > 50) {
            throw new InvalidArgumentException('Giỏ hàng không hợp lệ.');
        }
        $recipient = trim((string) ($shipping['recipient'] ?? ''));
        $phone = trim((string) ($shipping['phone'] ?? ''));
        $address = trim((string) ($shipping['address'] ?? ''));
        $voucherCode = strtoupper(trim((string) ($shipping['voucher_code'] ?? '')));
        if ($recipient === '' || mb_strlen($recipient) > 150
            || !preg_match('/^[0-9+().\s-]{8,20}$/', $phone)
            || mb_strlen($address) < 10 || mb_strlen($address) > 500) {
            throw new InvalidArgumentException('Vui lòng nhập đầy đủ địa chỉ nhận hàng tại Việt Nam, gồm số nhà/đường và phường/xã, quận/huyện, tỉnh/thành.');
        }

        $this->pdo->beginTransaction();
        try {
            $pricing = $this->calculateOrderPricing($userId, $items, $voucherCode, true);
            $lines = $pricing['lines'];
            $total = $pricing['total'];
            $totalDiscount = $pricing['discount'];
            $lateVoucher = $pricing['late_voucher'];
            $coupon = $pricing['coupon'];

            $order = $this->pdo->prepare(
                "INSERT INTO orders (user_id, recipient_name, recipient_phone, total_amount, status, payment_method,
                        expected_delivery_from, expected_delivery_to, shipping_address, coupon_id, coupon_code, discount_amount, note)
                 VALUES (:user_id, :recipient_name, :recipient_phone, :total_amount, :status, :payment_method,
                        :expected_delivery_from, :expected_delivery_to, :shipping_address, :coupon_id, :coupon_code, :discount_amount, :note)"
            );
            $order->execute([
                'user_id' => $userId,
                'recipient_name' => $recipient,
                'recipient_phone' => $phone,
                'total_amount' => $total,
                'status' => 'pending',
                'payment_method' => $paymentMethod,
                'expected_delivery_from' => null,
                'expected_delivery_to' => null,
                'shipping_address' => $address,
                'coupon_id' => $coupon ? (int) $coupon['coupon_id'] : null,
                'coupon_code' => $coupon ? $coupon['code'] : null,
                'discount_amount' => $totalDiscount,
                'note' => $pricing['note'],
            ]);
            $orderId = (int) $this->pdo->lastInsertId();
            $lineInsert = $this->pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, variant_id, quantity, unit_price, subtotal)
                 VALUES (:order_id, :product_id, :variant_id, :quantity, :unit_price, :subtotal)'
            );
            $stockUpdate = $this->pdo->prepare(
                'UPDATE product_variants SET stock_quantity = stock_quantity - :quantity WHERE variant_id = :variant_id'
            );
            foreach ($lines as $line) {
                $lineInsert->execute([
                    'order_id' => $orderId,
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'],
                    'quantity' => $line['quantity'],
                    'unit_price' => $line['price'],
                    'subtotal' => $line['subtotal'],
                ]);
                $stockUpdate->execute(['quantity' => $line['quantity'], 'variant_id' => $line['variant_id']]);
            }
            $this->pdo->exec(
                'UPDATE products p SET p.stock_quantity = (
                    SELECT COALESCE(SUM(pv.stock_quantity), 0) FROM product_variants pv
                    WHERE pv.product_id = p.product_id AND pv.status = \'active\'
                ) WHERE p.product_id IN (' . implode(',', array_unique(array_column($lines, 'product_id'))) . ')'
            );
            if ($lateVoucher) {
                $reserve = $this->pdo->prepare(
                    "UPDATE late_delivery_vouchers SET status = 'reserved', reserved_order_id = :order_id
                     WHERE voucher_id = :voucher_id AND status = 'available'"
                );
                $reserve->execute(['order_id' => $orderId, 'voucher_id' => $lateVoucher['voucher_id']]);
                if ($reserve->rowCount() !== 1) {
                    throw new DomainException('Voucher vừa được sử dụng ở đơn hàng khác.');
                }
            }
            if ($coupon) {
                $useCoupon = $this->pdo->prepare(
                    "UPDATE coupons SET used_count = used_count + 1
                     WHERE coupon_id = :coupon_id AND status = 'active'
                       AND (usage_limit IS NULL OR used_count < usage_limit)"
                );
                $useCoupon->execute(['coupon_id' => (int) $coupon['coupon_id']]);
                if ($useCoupon->rowCount() !== 1) {
                    throw new DomainException('Mã giảm giá vừa hết lượt sử dụng.');
                }
            }
            $this->pdo->commit();
            return ['order_id' => $orderId, 'reference' => 'HHDM' . str_pad((string) $orderId, 8, '0', STR_PAD_LEFT), 'amount' => $total, 'discount' => $totalDiscount, 'items' => $lines, 'payment_method' => $paymentMethod];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function releaseOrderPromotions(int $orderId, ?int $couponId): void
    {
        $this->pdo->prepare(
            "UPDATE late_delivery_vouchers SET status = 'available', reserved_order_id = NULL
             WHERE reserved_order_id = :order_id AND status = 'reserved'"
        )->execute(['order_id' => $orderId]);
        if ($couponId !== null && $couponId > 0) {
            $this->pdo->prepare(
                'UPDATE coupons SET used_count = GREATEST(0, used_count - 1) WHERE coupon_id = :coupon_id'
            )->execute(['coupon_id' => $couponId]);
        }
    }

    public function cancelAndRestock(int $orderId): void
    {
        $this->pdo->beginTransaction();
        try {
            $orderLock = $this->pdo->prepare('SELECT status, coupon_id FROM orders WHERE order_id = :order_id FOR UPDATE');
            $orderLock->execute(['order_id' => $orderId]);
            $orderRow = $orderLock->fetch();
            if (!$orderRow || $orderRow['status'] !== 'pending') {
                $this->pdo->commit();
                return;
            }
            $items = $this->pdo->prepare('SELECT variant_id, product_id, quantity FROM order_items WHERE order_id = :order_id');
            $items->execute(['order_id' => $orderId]);
            $stock = $this->pdo->prepare('UPDATE product_variants SET stock_quantity = stock_quantity + :quantity WHERE variant_id = :variant_id');
            $productIds = [];
            foreach ($items->fetchAll() as $item) {
                $stock->execute(['quantity' => $item['quantity'], 'variant_id' => $item['variant_id']]);
                $productIds[] = (int) $item['product_id'];
            }
            if ($productIds) {
                $this->pdo->exec('UPDATE products p SET p.stock_quantity = (SELECT COALESCE(SUM(pv.stock_quantity),0) FROM product_variants pv WHERE pv.product_id=p.product_id AND pv.status=\'active\') WHERE p.product_id IN (' . implode(',', array_unique($productIds)) . ')');
            }
            $this->pdo->prepare("UPDATE orders SET status = 'cancelled', archived_at = CURRENT_TIMESTAMP WHERE order_id = :order_id AND status = 'pending'")->execute(['order_id' => $orderId]);
            $this->pdo->prepare("UPDATE order_payments SET status = 'cancelled' WHERE order_id = :order_id AND status = 'pending'")->execute(['order_id' => $orderId]);
            $this->releaseOrderPromotions($orderId, $orderRow['coupon_id'] !== null ? (int) $orderRow['coupon_id'] : null);
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function requestCancellationByUser(int $orderId, int $userId, string $reason): bool
    {
        $reason = trim($reason);
        if (!in_array($reason, self::USER_CANCELLATION_REASONS, true)) {
            throw new InvalidArgumentException('Vui lòng chọn một lý do hủy đơn hợp lệ.');
        }
        $statement = $this->pdo->prepare(
            "UPDATE orders SET cancel_request_status = 'requested', cancel_reason = :reason,
                    cancel_requested_at = CURRENT_TIMESTAMP, cancel_reviewed_at = NULL, cancel_admin_note = NULL
             WHERE order_id = :order_id AND user_id = :user_id AND status = 'pending'
               AND shipped_at IS NULL AND cancel_request_status IN ('none', 'rejected')"
        );
        $statement->execute(['reason' => $reason, 'order_id' => $orderId, 'user_id' => $userId]);
        return $statement->rowCount() === 1;
    }

    public function submitOrderReview(int $orderId, int $userId, int $productId, int $rating, string $content): bool
    {
        $content = trim($content);
        if ($rating < 1 || $rating > 5 || mb_strlen($content) < 5 || mb_strlen($content) > 2000) {
            throw new InvalidArgumentException('Vui lòng chọn số sao từ 1 đến 5 và nhập nhận xét từ 5 đến 2.000 ký tự.');
        }

        $this->pdo->beginTransaction();
        try {
            $orderLock = $this->pdo->prepare(
                "SELECT status, return_request_status FROM orders
                 WHERE order_id = :order_id AND user_id = :user_id FOR UPDATE"
            );
            $orderLock->execute(['order_id' => $orderId, 'user_id' => $userId]);
            $order = $orderLock->fetch();
            if (!$order || $order['status'] !== 'completed'
                || in_array($order['return_request_status'], ['requested', 'approved', 'received', 'completed'], true)) {
                $this->pdo->rollBack();
                return false;
            }

            $item = $this->pdo->prepare(
                'SELECT 1 FROM order_items WHERE order_id = :order_id AND product_id = :product_id LIMIT 1'
            );
            $item->execute(['order_id' => $orderId, 'product_id' => $productId]);
            if (!$item->fetchColumn()) {
                $this->pdo->rollBack();
                return false;
            }

            $existing = $this->pdo->prepare(
                'SELECT 1 FROM comments WHERE order_id = :order_id AND product_id = :product_id AND user_id = :user_id LIMIT 1'
            );
            $existing->execute(['order_id' => $orderId, 'product_id' => $productId, 'user_id' => $userId]);
            if ($existing->fetchColumn()) {
                $this->pdo->rollBack();
                return false;
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO comments (user_id, product_id, order_id, content, rating)
                 VALUES (:user_id, :product_id, :order_id, :content, :rating)'
            );
            $insert->execute([
                'user_id' => $userId,
                'product_id' => $productId,
                'order_id' => $orderId,
                'content' => $content,
                'rating' => $rating,
            ]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function requestReturnByUser(int $orderId, int $userId, string $reason, array $bankDetails = [], string $evidenceMedia = ''): bool
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) {
            throw new InvalidArgumentException('Vui lòng nhập lý do trả hàng (tối đa 500 ký tự).');
        }

        $bankName = trim((string) ($bankDetails['bank_name'] ?? ''));
        $accountName = trim((string) ($bankDetails['account_name'] ?? ''));
        $accountNumber = trim((string) ($bankDetails['account_number'] ?? ''));
        $paymentMethodLookup = $this->pdo->prepare(
            "SELECT payment_method FROM orders
             WHERE order_id = :order_id AND user_id = :user_id AND status = 'completed'"
        );
        $paymentMethodLookup->execute(['order_id' => $orderId, 'user_id' => $userId]);
        $paymentMethod = $paymentMethodLookup->fetchColumn();
        if ($paymentMethod === 'cod'
            && (!in_array($bankName, self::REFUND_BANKS, true)
                || mb_strlen($accountName) < 2 || mb_strlen($accountName) > 150
                || !preg_match('/^[0-9]{6,30}$/', $accountNumber))) {
            throw new InvalidArgumentException('Thông tin ngân hàng chưa hợp lệ. Số tài khoản cần từ 6 đến 30 chữ số.');
        }
        if ($paymentMethod !== 'cod') {
            $bankName = $accountName = $accountNumber = '';
        }

        $statement = $this->pdo->prepare(
            "UPDATE orders SET return_request_status = 'requested', return_reason = :reason,
                    return_requested_at = CURRENT_TIMESTAMP, return_reviewed_at = NULL,
                    return_admin_note = NULL, return_received_at = NULL,
                    return_bank_name = :bank_name, return_account_name = :account_name,
                   return_account_number = :account_number,
                   return_evidence_media = COALESCE(NULLIF(:evidence_media, ''), return_evidence_media),
                   archived_at = NULL
             WHERE order_id = :order_id AND user_id = :user_id AND status = 'completed'
               AND COALESCE(delivered_at, order_date) >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 7 DAY)
               AND return_request_status IN ('none', 'rejected') AND refund_status = 'none'"
        );
        $statement->execute([
            'reason' => $reason,
            'bank_name' => $bankName !== '' ? $bankName : null,
            'account_name' => $accountName !== '' ? $accountName : null,
            'account_number' => $accountNumber !== '' ? $accountNumber : null,
            'evidence_media' => $evidenceMedia,
            'order_id' => $orderId,
            'user_id' => $userId,
        ]);
        return $statement->rowCount() === 1;
    }

    public function reviewReturnRequest(int $orderId, bool $approve, string $adminNote = ''): bool
    {
        $adminNote = trim($adminNote);
        if (mb_strlen($adminNote) > 500) {
            throw new InvalidArgumentException('Ghi chú admin tối đa 500 ký tự.');
        }
        $status = $approve ? 'approved' : 'rejected';
        $statement = $this->pdo->prepare(
            "UPDATE orders SET return_request_status = :status, return_reviewed_at = CURRENT_TIMESTAMP,
                    return_admin_note = :note
             WHERE order_id = :order_id AND status = 'completed' AND return_request_status = 'requested'"
        );
        $statement->execute([
            'status' => $status,
            'note' => $adminNote !== '' ? $adminNote : null,
            'order_id' => $orderId,
        ]);
        return $statement->rowCount() === 1;
    }

    public function markReturnReceived(int $orderId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare(
                'SELECT status, return_request_status, refund_status FROM orders WHERE order_id = :order_id FOR UPDATE'
            );
            $lock->execute(['order_id' => $orderId]);
            $order = $lock->fetch();
            if (!$order || $order['status'] !== 'completed'
                || $order['return_request_status'] !== 'approved' || $order['refund_status'] !== 'none') {
                $this->pdo->rollBack();
                return false;
            }

            $this->restoreOrderStock($orderId);
            $update = $this->pdo->prepare(
                "UPDATE orders SET return_request_status = 'received', return_received_at = CURRENT_TIMESTAMP,
                        refund_status = 'pending'
                 WHERE order_id = :order_id AND return_request_status = 'approved'"
            );
            $update->execute(['order_id' => $orderId]);
            $this->pdo->commit();
            return $update->rowCount() === 1;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function updateDeliveryDetailsByUser(int $orderId, int $userId, array $details): bool
    {
        $recipient = trim((string) ($details['recipient'] ?? ''));
        $phone = trim((string) ($details['phone'] ?? ''));
        $address = trim((string) ($details['address'] ?? ''));
        if ($recipient === '' || mb_strlen($recipient) > 150
            || !preg_match('/^[0-9+().\s-]{8,20}$/', $phone)
            || mb_strlen($address) < 10 || mb_strlen($address) > 500) {
            throw new InvalidArgumentException('Vui lòng nhập đầy đủ địa chỉ nhận hàng, gồm số nhà/đường, phường/xã, quận/huyện và tỉnh/thành.');
        }
        $statement = $this->pdo->prepare(
            "UPDATE orders SET recipient_name = :recipient, recipient_phone = :phone, shipping_address = :address
             WHERE order_id = :order_id AND user_id = :user_id AND status IN ('pending', 'confirmed')
               AND shipped_at IS NULL AND cancel_request_status IN ('none', 'rejected')"
        );
        $statement->execute([
            'recipient' => $recipient,
            'phone' => $phone,
            'address' => $address,
            'order_id' => $orderId,
            'user_id' => $userId,
        ]);
        if ($statement->rowCount() === 1) return true;

        $check = $this->pdo->prepare(
            "SELECT recipient_name, recipient_phone, shipping_address
             FROM orders
             WHERE order_id = :order_id AND user_id = :user_id AND status IN ('pending', 'confirmed')
               AND shipped_at IS NULL AND cancel_request_status IN ('none', 'rejected')"
        );
        $check->execute(['order_id' => $orderId, 'user_id' => $userId]);
        $saved = $check->fetch();
        return (bool) $saved
            && trim((string) $saved['recipient_name']) === $recipient
            && trim((string) $saved['recipient_phone']) === $phone
            && trim((string) $saved['shipping_address']) === $address;
    }

    public function reviewCancellationRequest(int $orderId, bool $approve, string $adminNote = ''): bool
    {
        $adminNote = trim($adminNote);
        if (mb_strlen($adminNote) > 500) throw new InvalidArgumentException('Ghi chú admin tối đa 500 ký tự.');
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT status, shipped_at, cancel_request_status, coupon_id FROM orders WHERE order_id = :order_id FOR UPDATE');
            $lock->execute(['order_id' => $orderId]);
            $order = $lock->fetch();
            if (!$order || $order['cancel_request_status'] !== 'requested') {
                $this->pdo->rollBack();
                return false;
            }
            if ($approve) {
                if (!in_array($order['status'], ['pending', 'confirmed'], true) || $order['shipped_at'] !== null) {
                    $this->pdo->rollBack();
                    return false;
                }
                $payment = $this->pdo->prepare('SELECT status FROM order_payments WHERE order_id = :order_id FOR UPDATE');
                $payment->execute(['order_id' => $orderId]);
                $paymentStatus = $payment->fetchColumn();
                $paid = $paymentStatus === 'paid';
                $this->restoreOrderStock($orderId);
                $update = $this->pdo->prepare(
                    "UPDATE orders SET status = 'cancelled', cancel_request_status = 'approved',
                            cancel_reviewed_at = CURRENT_TIMESTAMP, cancel_admin_note = :note,
                            refund_status = :refund_status, archived_at = CURRENT_TIMESTAMP
                     WHERE order_id = :order_id"
                );
                $update->execute([
                    'note' => $adminNote !== '' ? $adminNote : null,
                    'refund_status' => $paid ? 'pending' : 'none',
                    'order_id' => $orderId,
                ]);
                $this->pdo->prepare("UPDATE order_payments SET status = 'cancelled' WHERE order_id = :order_id AND status = 'pending'")
                    ->execute(['order_id' => $orderId]);
                $this->releaseOrderPromotions($orderId, $order['coupon_id'] !== null ? (int) $order['coupon_id'] : null);
            } else {
                $update = $this->pdo->prepare(
                    "UPDATE orders SET cancel_request_status = 'rejected', cancel_reviewed_at = CURRENT_TIMESTAMP,
                            cancel_admin_note = :note WHERE order_id = :order_id"
                );
                $update->execute([
                    'note' => $adminNote !== '' ? $adminNote : null,
                    'order_id' => $orderId,
                ]);
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function cancelOrderByAdmin(int $orderId, string $reason): bool
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason) > 500) throw new InvalidArgumentException('Nhập lý do hủy đơn (tối đa 500 ký tự).');
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT status, shipped_at, cancel_request_status, coupon_id FROM orders WHERE order_id = :order_id FOR UPDATE');
            $lock->execute(['order_id' => $orderId]);
            $order = $lock->fetch();
            if (!$order || !in_array($order['status'], ['pending', 'confirmed'], true)
                || $order['shipped_at'] !== null || $order['cancel_request_status'] === 'requested') {
                $this->pdo->rollBack();
                return false;
            }
            $payment = $this->pdo->prepare('SELECT status FROM order_payments WHERE order_id = :order_id FOR UPDATE');
            $payment->execute(['order_id' => $orderId]);
            $paid = $payment->fetchColumn() === 'paid';
            $this->restoreOrderStock($orderId);
            $update = $this->pdo->prepare(
                "UPDATE orders SET status = 'cancelled', cancel_request_status = 'admin_cancelled',
                        cancel_reason = :reason, cancel_reviewed_at = CURRENT_TIMESTAMP, cancel_admin_note = :admin_note,
                        refund_status = :refund_status, archived_at = CURRENT_TIMESTAMP
                 WHERE order_id = :order_id"
            );
            $update->execute(['reason' => $reason, 'admin_note' => $reason, 'refund_status' => $paid ? 'pending' : 'none', 'order_id' => $orderId]);
            $this->pdo->prepare("UPDATE order_payments SET status = 'cancelled' WHERE order_id = :order_id AND status = 'pending'")
                ->execute(['order_id' => $orderId]);
            $this->releaseOrderPromotions($orderId, $order['coupon_id'] !== null ? (int) $order['coupon_id'] : null);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function markOrderRefunded(int $orderId, string $refundNote, string $evidenceImage = ''): bool
    {
        $refundNote = trim($refundNote);
        if ($refundNote === '' || mb_strlen($refundNote) > 500) {
            throw new InvalidArgumentException('Nhập mã giao dịch hoặc ghi chú xác nhận hoàn tiền (tối đa 500 ký tự).');
        }
        if ($evidenceImage === '') {
            throw new InvalidArgumentException('Vui lòng tải lên ảnh minh chứng hoàn tiền.');
        }
        $this->pdo->beginTransaction();
        try {
            $update = $this->pdo->prepare(
                "UPDATE orders SET refund_status = 'refunded', refund_note = :note,
                        refund_evidence_image = COALESCE(NULLIF(:evidence_image, ''), refund_evidence_image),
                        return_request_status = CASE WHEN return_request_status = 'received' THEN 'completed' ELSE return_request_status END,
                        archived_at = NULL
                 WHERE order_id = :order_id AND refund_status = 'pending'
                   AND (status = 'cancelled' OR (status = 'completed' AND return_request_status = 'received'))"
            );
            $update->execute(['note' => $refundNote, 'evidence_image' => $evidenceImage, 'order_id' => $orderId]);
            if ($update->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }
            $this->pdo->prepare(
                "UPDATE order_payments SET status = 'refunded' WHERE order_id = :order_id AND status = 'paid'"
            )->execute(['order_id' => $orderId]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function setOrderArchived(int $orderId, bool $archived): bool
    {
        if ($archived) {
            $statement = $this->pdo->prepare(
                "UPDATE orders SET archived_at = CURRENT_TIMESTAMP
                 WHERE order_id = :order_id AND status = 'cancelled' AND archived_at IS NULL"
            );
        } else {
            $statement = $this->pdo->prepare(
                "UPDATE orders SET archived_at = NULL
                 WHERE order_id = :order_id AND status IN ('cancelled', 'completed') AND archived_at IS NOT NULL"
            );
        }
        $statement->execute(['order_id' => $orderId]);
        return $statement->rowCount() === 1;
    }

    private function restoreOrderStock(int $orderId): void
    {
        $items = $this->pdo->prepare('SELECT variant_id, product_id, quantity FROM order_items WHERE order_id = :order_id');
        $items->execute(['order_id' => $orderId]);
        $stock = $this->pdo->prepare('UPDATE product_variants SET stock_quantity = stock_quantity + :quantity WHERE variant_id = :variant_id');
        $productIds = [];
        foreach ($items->fetchAll() as $item) {
            $stock->execute(['quantity' => $item['quantity'], 'variant_id' => $item['variant_id']]);
            $productIds[] = (int) $item['product_id'];
        }
        if ($productIds) {
            $this->pdo->exec('UPDATE products p SET p.stock_quantity = (SELECT COALESCE(SUM(pv.stock_quantity),0) FROM product_variants pv WHERE pv.product_id=p.product_id AND pv.status=\'active\') WHERE p.product_id IN (' . implode(',', array_unique($productIds)) . ')');
        }
    }

    public function getOrdersForUser(int $userId): array
    {
        $this->issueLateDeliveryVouchers();
        $statement = $this->pdo->prepare(
            'SELECT o.order_id, o.order_date, o.total_amount, o.status, o.payment_method, o.shipping_address, o.recipient_name, o.recipient_phone,
                    o.expected_delivery_from, o.expected_delivery_to, o.shipping_company, o.tracking_number,
                    o.shipped_at, o.delivered_at, o.note, o.cancel_request_status, o.cancel_reason, o.cancel_requested_at,
                    o.cancel_reviewed_at, o.cancel_admin_note, o.refund_status, o.refund_note, o.cod_collected_at,
                    o.coupon_code, o.discount_amount,
                    o.return_request_status, o.return_reason, o.return_requested_at, o.return_reviewed_at,
                    o.return_admin_note, o.return_received_at, o.return_bank_name, o.return_account_name, o.return_account_number,
                    o.return_evidence_media,
                    o.refund_evidence_image,
                    op.status AS payment_status, op.paid_at
             FROM orders o LEFT JOIN order_payments op ON op.order_id = o.order_id
             WHERE o.user_id = :user_id ORDER BY o.order_date DESC, o.order_id DESC'
        );
        $statement->execute(['user_id' => $userId]);
        $orders = $statement->fetchAll();
        return $this->attachOrderDetails($orders, true);
    }

    public function getOrderForUser(int $orderId, int $userId): ?array
    {
        if ($orderId < 1 || $userId < 1) return null;
        $this->issueLateDeliveryVouchers();
        $statement = $this->pdo->prepare(
            'SELECT o.order_id, o.order_date, o.total_amount, o.status, o.payment_method, o.shipping_address, o.recipient_name, o.recipient_phone,
                    o.expected_delivery_from, o.expected_delivery_to, o.shipping_company, o.tracking_number,
                    o.shipped_at, o.delivered_at, o.note, o.cancel_request_status, o.cancel_reason, o.cancel_requested_at,
                    o.cancel_reviewed_at, o.cancel_admin_note, o.refund_status, o.refund_note, o.cod_collected_at,
                    o.coupon_code, o.discount_amount,
                    o.return_request_status, o.return_reason, o.return_requested_at, o.return_reviewed_at,
                    o.return_admin_note, o.return_received_at, o.return_bank_name, o.return_account_name, o.return_account_number,
                    o.return_evidence_media,
                    o.refund_evidence_image,
                    op.status AS payment_status, op.paid_at
             FROM orders o LEFT JOIN order_payments op ON op.order_id = o.order_id
             WHERE o.order_id = :order_id AND o.user_id = :user_id'
        );
        $statement->execute(['order_id' => $orderId, 'user_id' => $userId]);
        $orders = $this->attachOrderDetails($statement->fetchAll(), true);
        return $orders[0] ?? null;
    }

    public function getAdminOrders(bool $includeArchived = false): array
    {
        $this->issueLateDeliveryVouchers();
        if (!$includeArchived) {
            $this->pdo->exec(
                "UPDATE orders SET archived_at = NULL
                 WHERE status = 'completed' AND archived_at IS NOT NULL"
            );
            $this->pdo->exec(
                "UPDATE orders SET archived_at = CURRENT_TIMESTAMP
                 WHERE archived_at IS NULL
                   AND (
                     status = 'cancelled'
                   )"
            );
        }
        $archiveCondition = $includeArchived ? 'o.archived_at IS NOT NULL' : 'o.archived_at IS NULL';
        $orders = $this->pdo->query(
            'SELECT o.order_id, o.order_date, o.total_amount, o.status, o.payment_method, o.shipping_address, o.recipient_name,
                    o.recipient_phone, o.expected_delivery_from, o.expected_delivery_to, o.shipping_company,
                    o.tracking_number, o.shipped_at, o.delivered_at, o.note, o.cancel_request_status, o.cancel_reason,
                    o.cancel_requested_at, o.cancel_reviewed_at, o.cancel_admin_note, o.refund_status, o.refund_note, o.cod_collected_at, o.archived_at,
                    o.coupon_code, o.discount_amount,
                    o.return_request_status, o.return_reason, o.return_requested_at, o.return_reviewed_at,
                    o.return_admin_note, o.return_received_at, o.return_bank_name, o.return_account_name, o.return_account_number,
                    o.return_evidence_media,
                    o.refund_evidence_image,
                    op.status AS payment_status, op.paid_at, u.full_name, u.email
             FROM orders o INNER JOIN users u ON u.user_id = o.user_id
             LEFT JOIN order_payments op ON op.order_id = o.order_id
             WHERE ' . $archiveCondition . '
             ORDER BY o.order_date DESC, o.order_id DESC'
        )->fetchAll();
        return $this->attachOrderDetails($orders);
    }

    public function updateDeliveryStatus(int $orderId, string $status, string $carrier = '', string $trackingNumber = ''): bool
    {
        if ($status === 'shipping') {
            $carrier = trim($carrier);
            $trackingNumber = trim($trackingNumber);
            $statement = $this->pdo->prepare(
                "UPDATE orders SET status = 'shipping',
                        shipping_company = COALESCE(NULLIF(:carrier, ''), shipping_company),
                        tracking_number = COALESCE(NULLIF(:tracking, ''), tracking_number),
                        shipped_at = COALESCE(shipped_at, CURRENT_TIMESTAMP)
                 WHERE order_id = :order_id AND status = 'confirmed' AND cancel_request_status <> 'requested'"
            );
            $statement->execute([
                'carrier' => $carrier,
                'tracking' => $trackingNumber,
                'order_id' => $orderId,
            ]);
            return $statement->rowCount() === 1;
        }
        if ($status === 'completed') {
            $statement = $this->pdo->prepare(
                "UPDATE orders SET status = 'completed', delivered_at = CURRENT_TIMESTAMP,
                        cod_collected_at = CASE WHEN payment_method = 'cod' THEN CURRENT_TIMESTAMP ELSE cod_collected_at END,
                         archived_at = NULL
                 WHERE order_id = :order_id AND status = 'shipping'"
            );
            $statement->execute(['order_id' => $orderId]);
            if ($statement->rowCount() === 1) $this->issueLateDeliveryVouchers();
            return $statement->rowCount() === 1;
        }
        return false;
    }

    public function confirmOrderByAdmin(int $orderId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare(
                'SELECT status, payment_method, cancel_request_status FROM orders WHERE order_id = :order_id FOR UPDATE'
            );
            $lock->execute(['order_id' => $orderId]);
            $order = $lock->fetch();
            if (!$order || $order['status'] !== 'pending' || $order['cancel_request_status'] === 'requested') {
                $this->pdo->rollBack();
                return false;
            }

            if ($order['payment_method'] !== 'cod') {
                $payment = $this->pdo->prepare(
                    "SELECT status FROM order_payments WHERE order_id = :order_id FOR UPDATE"
                );
                $payment->execute(['order_id' => $orderId]);
                if ($payment->fetchColumn() !== 'paid') {
                    $this->pdo->rollBack();
                    return false;
                }
            }

            $update = $this->pdo->prepare(
                "UPDATE orders SET status = 'confirmed',
                        expected_delivery_from = DATE_ADD(CURRENT_DATE(), INTERVAL 3 DAY),
                        expected_delivery_to = DATE_ADD(CURRENT_DATE(), INTERVAL 5 DAY)
                 WHERE order_id = :order_id AND status = 'pending'"
            );
            $update->execute(['order_id' => $orderId]);
            $updated = $update->rowCount() === 1;
            $this->pdo->commit();
            return $updated;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $exception;
        }
    }

    private function attachOrderDetails(array $orders, bool $includeReviews = false): array
    {
        if (!$orders) return [];
        $orderIds = array_map('intval', array_column($orders, 'order_id'));
        $idList = implode(',', $orderIds);
        $items = $this->pdo->query(
            'SELECT oi.order_id, oi.product_id, oi.quantity, oi.unit_price, oi.subtotal, pv.size, p.product_name, p.image_url
             FROM order_items oi INNER JOIN products p ON p.product_id = oi.product_id
             INNER JOIN product_variants pv ON pv.variant_id = oi.variant_id
             WHERE oi.order_id IN (' . $idList . ') ORDER BY oi.order_id, oi.order_item_id'
        )->fetchAll();
        $vouchers = $this->pdo->query(
            'SELECT v.origin_order_id AS order_id, v.code, v.discount_percent, v.status, v.expires_at, p.product_name
             FROM late_delivery_vouchers v INNER JOIN products p ON p.product_id = v.product_id
             WHERE v.origin_order_id IN (' . $idList . ') ORDER BY v.issued_at'
        )->fetchAll();
        $reviewsByOrderProduct = [];
        if ($includeReviews) {
            $reviews = $this->pdo->query(
                'SELECT order_id, product_id, content, rating, created_at
                 FROM comments WHERE order_id IN (' . $idList . ')'
            )->fetchAll();
            foreach ($reviews as $review) {
                $reviewsByOrderProduct[(int) $review['order_id'] . ':' . (int) $review['product_id']] = $review;
            }
        }
        $itemsByOrder = $vouchersByOrder = [];
        foreach ($items as $item) $itemsByOrder[(int) $item['order_id']][] = $item;
        foreach ($vouchers as $voucher) $vouchersByOrder[(int) $voucher['order_id']][] = $voucher;
        foreach ($orders as &$order) {
            $id = (int) $order['order_id'];
            $order['items'] = $itemsByOrder[$id] ?? [];
            foreach ($order['items'] as &$item) {
                $item['review'] = $reviewsByOrderProduct[$id . ':' . (int) $item['product_id']] ?? null;
            }
            unset($item);
            $order['vouchers'] = $vouchersByOrder[$id] ?? [];
        }
        unset($order);
        return $orders;
    }

    private function issueLateDeliveryVouchers(): void
    {
        $this->pdo->exec("UPDATE late_delivery_vouchers SET status = 'expired' WHERE status = 'available' AND expires_at < CURRENT_TIMESTAMP");
        $lateItems = $this->pdo->query(
            "SELECT DISTINCT o.order_id, o.user_id, oi.product_id
             FROM orders o INNER JOIN order_items oi ON oi.order_id = o.order_id
             WHERE o.status IN ('confirmed', 'shipping', 'completed')
               AND o.expected_delivery_to IS NOT NULL
               AND ((o.status = 'completed' AND DATE(o.delivered_at) > o.expected_delivery_to)
                    OR (o.status <> 'completed' AND CURRENT_DATE() > o.expected_delivery_to))"
        )->fetchAll();
        if (!$lateItems) return;
        $insert = $this->pdo->prepare(
            "INSERT IGNORE INTO late_delivery_vouchers
                (code, origin_order_id, user_id, product_id, discount_percent, status, expires_at)
             VALUES (:code, :order_id, :user_id, :product_id, 15, 'available', DATE_ADD(CURRENT_TIMESTAMP, INTERVAL 90 DAY))"
        );
        foreach ($lateItems as $item) {
            $insert->execute([
                'code' => 'HHDM15' . strtoupper(bin2hex(random_bytes(4))),
                'order_id' => $item['order_id'],
                'user_id' => $item['user_id'],
                'product_id' => $item['product_id'],
            ]);
        }
    }
}
