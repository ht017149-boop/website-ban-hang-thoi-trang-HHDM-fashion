<?php

require_once __DIR__ . '/BaseModel.php';

class CouponModel extends BaseModel
{
    private static bool $schemaEnsured = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function ensureSchema(): void
    {
        if (self::$schemaEnsured) {
            return;
        }

        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS coupons (
                coupon_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                code VARCHAR(40) NOT NULL,
                description VARCHAR(255) NULL,
                discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
                discount_value DECIMAL(12,2) NOT NULL,
                max_discount DECIMAL(12,2) NULL,
                min_order_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                usage_limit INT UNSIGNED NULL,
                used_count INT UNSIGNED NOT NULL DEFAULT 0,
                per_user_limit INT UNSIGNED NOT NULL DEFAULT 1,
                starts_at DATETIME NULL,
                expires_at DATETIME NULL,
                status ENUM('active','inactive') NOT NULL DEFAULT 'active',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (coupon_id),
                UNIQUE KEY uk_coupons_code (code),
                KEY idx_coupons_status_dates (status, starts_at, expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $orderColumns = [
            'coupon_id' => 'BIGINT UNSIGNED NULL',
            'coupon_code' => 'VARCHAR(40) NULL',
            'discount_amount' => 'DECIMAL(12,2) NOT NULL DEFAULT 0.00',
        ];
        $existing = $this->pdo->prepare(
            'SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name'
        );
        $existing->execute(['table_name' => 'orders']);
        $known = array_fill_keys($existing->fetchAll(PDO::FETCH_COLUMN), true);

        foreach ($orderColumns as $name => $definition) {
            if (isset($known[$name])) {
                continue;
            }
            try {
                $this->pdo->exec('ALTER TABLE orders ADD COLUMN `' . $name . '` ' . $definition);
            } catch (PDOException $exception) {
                if ($exception->getCode() !== '42S21' && (int) ($exception->errorInfo[1] ?? 0) !== 1060) {
                    throw new RuntimeException(
                        'Coupon order columns are missing. Run database/create_coupons.sql.',
                        0,
                        $exception
                    );
                }
            }
        }

        self::$schemaEnsured = true;
    }

    public function getAdminCoupons(): array
    {
        return $this->pdo->query(
            'SELECT c.*,
                    (c.starts_at IS NOT NULL AND c.starts_at > NOW()) AS is_upcoming,
                    (c.expires_at IS NOT NULL AND c.expires_at < NOW()) AS is_expired,
                    (c.usage_limit IS NOT NULL AND c.used_count >= c.usage_limit) AS is_exhausted
             FROM coupons c
             ORDER BY c.created_at DESC, c.coupon_id DESC'
        )->fetchAll();
    }

    public function findAdminCoupon(int $couponId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT coupon_id, code, description, discount_type, discount_value, max_discount,
                    min_order_amount, usage_limit, used_count, per_user_limit,
                    starts_at, expires_at, status, created_at
             FROM coupons
             WHERE coupon_id = :coupon_id
             LIMIT 1'
        );
        $statement->execute(['coupon_id' => $couponId]);
        $coupon = $statement->fetch();

        return $coupon !== false ? $coupon : null;
    }

    public function codeExists(string $code, int $ignoreCouponId = 0): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM coupons WHERE code = :code AND coupon_id <> :ignore_id LIMIT 1'
        );
        $statement->execute([
            'code' => strtoupper(trim($code)),
            'ignore_id' => $ignoreCouponId,
        ]);

        return (bool) $statement->fetchColumn();
    }

    public function saveAdminCoupon(array $coupon, ?int $couponId = null): int
    {
        if ($couponId === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO coupons
                    (code, description, discount_type, discount_value, max_discount,
                     min_order_amount, usage_limit, per_user_limit, starts_at, expires_at, status)
                 VALUES
                    (:code, :description, :discount_type, :discount_value, :max_discount,
                     :min_order_amount, :usage_limit, :per_user_limit, :starts_at, :expires_at, :status)'
            );
            $statement->execute($coupon);

            return (int) $this->pdo->lastInsertId();
        }

        $statement = $this->pdo->prepare(
            'UPDATE coupons
             SET code = :code,
                 description = :description,
                 discount_type = :discount_type,
                 discount_value = :discount_value,
                 max_discount = :max_discount,
                 min_order_amount = :min_order_amount,
                 usage_limit = :usage_limit,
                 per_user_limit = :per_user_limit,
                 starts_at = :starts_at,
                 expires_at = :expires_at,
                 status = :status
             WHERE coupon_id = :coupon_id'
        );
        $statement->execute($coupon + ['coupon_id' => $couponId]);

        return $couponId;
    }

    public function toggleStatus(int $couponId): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE coupons
             SET status = IF(status = 'active', 'inactive', 'active')
             WHERE coupon_id = :coupon_id"
        );
        $statement->execute(['coupon_id' => $couponId]);

        return $statement->rowCount() === 1;
    }

    public function deleteAdminCoupon(int $couponId): bool
    {
        $inUse = $this->pdo->prepare(
            'SELECT 1 FROM orders WHERE coupon_id = :coupon_id LIMIT 1'
        );
        $inUse->execute(['coupon_id' => $couponId]);
        if ($inUse->fetchColumn() !== false) {
            return false;
        }

        $coupon = $this->findAdminCoupon($couponId);
        if (!$coupon || (int) $coupon['used_count'] > 0) {
            return false;
        }

        $statement = $this->pdo->prepare('DELETE FROM coupons WHERE coupon_id = :coupon_id');
        $statement->execute(['coupon_id' => $couponId]);

        return $statement->rowCount() === 1;
    }

    public function getAvailablePublicCoupons(int $userId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT c.coupon_id, c.code, c.description, c.discount_type, c.discount_value,
                    c.max_discount, c.min_order_amount, c.expires_at, c.per_user_limit
             FROM coupons c
             WHERE c.status = 'active'
               AND (c.starts_at IS NULL OR c.starts_at <= NOW())
               AND (c.expires_at IS NULL OR c.expires_at >= NOW())
               AND (c.usage_limit IS NULL OR c.used_count < c.usage_limit)
               AND (
                   SELECT COUNT(*) FROM orders o
                   INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id
                   WHERE o.user_id = :user_id AND o.coupon_id = c.coupon_id AND ws.status <> 'cancelled'
               ) < c.per_user_limit
             ORDER BY c.min_order_amount ASC, c.coupon_id DESC
             LIMIT 10"
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }
}
