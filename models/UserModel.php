<?php

require_once __DIR__ . "/BaseModel.php";

class UserModel extends BaseModel
{
    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT user_id, full_name, email, password, role FROM users WHERE email = :email LIMIT 1",
        );
        $statement->execute(["email" => mb_strtolower(trim($email))]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function createCustomer(string $fullName, string $email, string $password, string $phone = ""): int
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO users (full_name, email, password, phone, role) " .
                'VALUES (:full_name, :email, :password, :phone, \'customer\')',
        );
        $statement->execute([
            "full_name" => trim($fullName),
            "email" => mb_strtolower(trim($email)),
            "password" => password_hash($password, PASSWORD_DEFAULT),
            "phone" => trim($phone) !== "" ? trim($phone) : null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function createAccount(string $fullName, string $email, string $password, string $phone, string $role): int
    {
        $statement = $this->pdo->prepare(
            "INSERT INTO users (full_name, email, password, phone, role) " .
                "VALUES (:full_name, :email, :password, :phone, :role)",
        );
        $statement->execute([
            "full_name" => trim($fullName),
            "email" => mb_strtolower(trim($email)),
            "password" => password_hash($password, PASSWORD_DEFAULT),
            "phone" => trim($phone) !== "" ? trim($phone) : null,
            "role" => $role,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function findById(int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT user_id, full_name, email, phone, address, role FROM users WHERE user_id = :user_id LIMIT 1",
        );
        $statement->execute(["user_id" => $userId]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function getAccounts(): array
    {
        return $this->pdo
            ->query(
                "SELECT user_id, full_name, email, phone, role, created_at FROM users ORDER BY created_at DESC, user_id DESC",
            )
            ->fetchAll();
    }

    public function getLatestAccounts(int $limit = 6): array
    {
        $statement = $this->pdo->prepare(
            "SELECT user_id, full_name, email, role, created_at FROM users ORDER BY created_at DESC, user_id DESC LIMIT :limit",
        );
        $statement->bindValue("limit", $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function getDashboardStats(): array
    {
        return $this->pdo
            ->query(
                "SELECT
                (SELECT COUNT(*) FROM users) AS total_users,
                (SELECT COUNT(*) FROM users WHERE role = 'admin') AS total_admins,
                (SELECT COUNT(*) FROM users WHERE role = 'customer') AS total_customers,
                (SELECT COUNT(*) FROM products) AS total_products,
                (SELECT COUNT(*) FROM categories) AS total_categories,
                (SELECT COUNT(*) FROM orders) AS total_orders,
                (SELECT COUNT(*) FROM orders o INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id WHERE ws.status = 'completed') AS completed_orders,
                (SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id WHERE ws.status = 'completed') AS completed_revenue,
                (SELECT COALESCE(SUM(total_amount), 0)
                 FROM orders o INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id
                 WHERE ws.status = 'completed'
                   AND YEAR(o.order_date) = YEAR(CURRENT_DATE())
                   AND MONTH(o.order_date) = MONTH(CURRENT_DATE())) AS monthly_revenue",
            )
            ->fetch();
    }

    public function getDashboardAnalytics(): array
    {
        $latestOrders = $this->pdo->query(
            "SELECT o.order_id, o.recipient_name, o.total_amount, ws.status, o.order_date,
                    u.full_name AS customer_name
             FROM orders o
             INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id
             LEFT JOIN users u ON u.user_id = o.user_id
             ORDER BY o.order_date DESC, o.order_id DESC
             LIMIT 6"
        )->fetchAll();

        $bestSellingProducts = $this->pdo->query(
            "SELECT p.product_id, p.product_name, COALESCE(SUM(oi.quantity), 0) AS units_sold,
                    COALESCE(SUM(oi.subtotal), 0) AS revenue
             FROM order_items oi
             INNER JOIN orders o ON o.order_id = oi.order_id
             INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id AND ws.status = 'completed'
             INNER JOIN products p ON p.product_id = oi.product_id
             GROUP BY p.product_id, p.product_name
             ORDER BY units_sold DESC, revenue DESC, p.product_name ASC
             LIMIT 5"
        )->fetchAll();

        $revenue = [];
        foreach ([
            'day' => "SELECT DATE(o.order_date) AS period, SUM(o.total_amount) AS amount FROM orders o INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id WHERE ws.status = 'completed' AND o.order_date >= CURRENT_DATE - INTERVAL 6 DAY GROUP BY DATE(o.order_date) ORDER BY period ASC",
            'month' => "SELECT DATE_FORMAT(o.order_date, '%Y-%m') AS period, SUM(o.total_amount) AS amount FROM orders o INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id WHERE ws.status = 'completed' AND o.order_date >= DATE_FORMAT(CURRENT_DATE - INTERVAL 5 MONTH, '%Y-%m-01') GROUP BY DATE_FORMAT(o.order_date, '%Y-%m') ORDER BY period ASC",
            'year' => "SELECT YEAR(o.order_date) AS period, SUM(o.total_amount) AS amount FROM orders o INNER JOIN order_workflow_state ws ON ws.order_id = o.order_id WHERE ws.status = 'completed' AND o.order_date >= MAKEDATE(YEAR(CURRENT_DATE) - 4, 1) GROUP BY YEAR(o.order_date) ORDER BY period ASC",
        ] as $range => $sql) {
            $revenue[$range] = $this->pdo->query($sql)->fetchAll();
        }

        $lowStock = $this->pdo->query(
            "SELECT p.product_id, p.product_name, pv.size, pv.stock_quantity
             FROM product_variants pv
             INNER JOIN products p ON p.product_id = pv.product_id
             WHERE pv.status = 'active' AND p.status = 'active' AND pv.stock_quantity <= 5
             ORDER BY pv.stock_quantity ASC, p.product_name ASC, pv.size ASC
             LIMIT 10"
        )->fetchAll();

        return [
            'latest_orders' => $latestOrders,
            'best_selling_products' => $bestSellingProducts,
            'revenue' => $revenue,
            'low_stock' => $lowStock,
        ];
    }

    public function countAdmins(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    public function updateRole(int $userId, string $role): void
    {
        $statement = $this->pdo->prepare("UPDATE users SET role = :role WHERE user_id = :user_id");
        $statement->execute(["role" => $role, "user_id" => $userId]);
    }

    public function deleteAccount(int $userId): void
    {
        $statement = $this->pdo->prepare("DELETE FROM users WHERE user_id = :user_id");
        $statement->execute(["user_id" => $userId]);
    }

    public function updateProfile(int $userId, string $fullName, string $email, string $phone, string $address): void
    {
        $statement = $this->pdo->prepare(
            "UPDATE users SET full_name = :full_name, email = :email, phone = :phone, address = :address " .
                "WHERE user_id = :user_id",
        );
        $statement->execute([
            "full_name" => trim($fullName),
            "email" => mb_strtolower(trim($email)),
            "phone" => trim($phone) !== "" ? trim($phone) : null,
            "address" => trim($address) !== "" ? trim($address) : null,
            "user_id" => $userId,
        ]);
    }

    public function updatePasswordHash(int $userId, string $password): void
    {
        $statement = $this->pdo->prepare("UPDATE users SET password = :password WHERE user_id = :user_id");
        $statement->execute([
            "password" => password_hash($password, PASSWORD_DEFAULT),
            "user_id" => $userId,
        ]);
    }
}
