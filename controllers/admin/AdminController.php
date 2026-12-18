<?php

require_once PATH_MODEL . 'UserModel.php';
require_once PATH_MODEL . 'ProductModel.php';
require_once PATH_MODEL . 'OrderModel.php';
require_once PATH_MODEL . 'PaymentModel.php';
require_once PATH_MODEL . 'CouponModel.php';

class AdminController
{
    private UserModel $users;
    private ProductModel $products;
    private CouponModel $coupons;

    public function __construct()
    {
        $this->users = new UserModel();
        $this->products = new ProductModel();
        $this->coupons = new CouponModel();
    }

    public function handle(): void
    {
        $this->requireAdmin();
        $csrfToken = $this->csrfToken();
        $page = (string) ($_GET['page'] ?? 'admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (in_array($page, ['admin-products', 'admin-product-create', 'admin-product-edit'], true)) {
                $this->handleProductAction();
            }
            if (in_array($page, ['admin-accounts', 'admin-account-create'], true)) {
                $this->handleAccountAction();
            }
            if (in_array($page, ['admin-categories', 'admin-category-create', 'admin-category-edit'], true)) {
                $this->handleCategoryAction();
            }
            if (in_array($page, ['admin-comments', 'admin-comment-show'], true)) {
                $this->handleCommentAction();
            }
            if ($page === 'admin-orders') {
                $this->handleOrderAction();
            }
            if (in_array($page, ['admin-coupons', 'admin-coupon-create', 'admin-coupon-edit'], true)) {
                $this->handleCouponAction();
            }
        }

        if ($page === 'admin-coupons') {
            $this->showCoupons();
            return;
        }
        if ($page === 'admin-coupon-create') {
            $this->showCouponCreate();
            return;
        }
        if ($page === 'admin-coupon-edit') {
            $this->showCouponEdit();
            return;
        }

        if ($page === 'admin-comment-show') {
            $this->showComment();
            return;
        }
        if ($page === 'admin-comments') {
            $this->showComments();
            return;
        }
        if ($page === 'admin-orders') {
            $this->showOrders();
            return;
        }
        if ($page === 'admin-category-create') {
            $this->showCategoryCreate();
            return;
        }
        if ($page === 'admin-category-edit') {
            $this->showCategoryEdit();
            return;
        }
        if ($page === 'admin-categories') {
            $this->showCategories();
            return;
        }
        if ($page === 'admin-account-create') {
            $this->showAccountCreate();
            return;
        }
        if ($page === 'admin-accounts') {
            $this->showAccounts();
            return;
        }
        if ($page === 'admin-product-create') {
            $this->showProductCreate();
            return;
        }
        if ($page === 'admin-product-edit') {
            $this->showProductEdit();
            return;
        }
        if ($page === 'admin-products') {
            $this->showProducts();
            return;
        }

        $availableYears = $this->users->getDashboardYears();
        $filterYear = null;
        $filterMonth = null;
        $filterError = null;
        $yearInput = $_GET['year'] ?? '';
        $monthInput = $_GET['month'] ?? '';

        if ($yearInput !== '') {
            if (!is_string($yearInput) || !ctype_digit($yearInput) || !in_array((int) $yearInput, $availableYears, true)) {
                $filterError = 'Năm tìm kiếm không hợp lệ.';
            } else {
                $filterYear = (int) $yearInput;
            }
        }
        if ($monthInput !== '') {
            if (!is_string($monthInput) || !ctype_digit($monthInput) || (int) $monthInput < 1 || (int) $monthInput > 12) {
                $filterError = 'Tháng tìm kiếm không hợp lệ.';
            } else {
                $filterMonth = (int) $monthInput;
            }
        }
        if ($filterError !== null) {
            $filterYear = null;
            $filterMonth = null;
        }

        $selectedPeriod = 'Tất cả thời gian';
        if ($filterYear !== null && $filterMonth !== null) {
            $selectedPeriod = 'Tháng ' . $filterMonth . '/' . $filterYear;
        } elseif ($filterYear !== null) {
            $selectedPeriod = 'Năm ' . $filterYear;
        } elseif ($filterMonth !== null) {
            $selectedPeriod = 'Tháng ' . $filterMonth . ' (mọi năm)';
        }
        $hasDashboardFilter = $filterYear !== null || $filterMonth !== null;

        $stats = $this->users->getDashboardStats($filterYear, $filterMonth);
        $latestAccounts = $this->users->getLatestAccounts();
        $dashboard = $this->users->getDashboardAnalytics($filterYear, $filterMonth);
        $currentPage = 'dashboard';
        $flash = $this->takeFlash();
        $contentView = PATH_VIEW_ADMIN . 'dashboard.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function showOrders(): void
    {
        $showArchivedOrders = (string) ($_GET['archived'] ?? '') === '1';
        if (!$showArchivedOrders) {
            try {
                (new PaymentModel())->refreshPendingPayments();
            } catch (Throwable $exception) {
                error_log('HHDM admin payment sync failed: ' . $exception->getMessage());
            }
        }
        $orders = (new OrderModel())->getAdminOrders($showArchivedOrders);
        $currentPage = 'orders';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'orders/index.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function handleOrderAction(): void
    {
        if (!$this->validCsrfToken()) {
            $_SESSION['admin_flash'] = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
            header('Location: index.php?page=admin-orders');
            exit;
        }
        $orderId = (int) ($_POST['order_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? 'delivery_status');
        $orders = new OrderModel();
        if ($action === 'archive_order' || $action === 'restore_order') {
            $updated = $orders->setOrderArchived($orderId, $action === 'archive_order');
            $_SESSION['admin_flash'] = $updated
                ? ($action === 'archive_order' ? 'Đã lưu trữ đơn. Lịch sử vẫn được giữ trong mục đơn lưu trữ.' : 'Đã khôi phục đơn về danh sách chính.')
                : 'Chỉ có thể lưu trữ hoặc khôi phục đơn đã giao/đã hủy và không có yêu cầu trả hàng đang xử lý.';
            $redirectArchived = $action === 'restore_order' ? '1' : '0';
            header('Location: index.php?page=admin-orders&archived=' . $redirectArchived);
            exit;
        }
        if ($action === 'confirm_order') {
            $updated = $orders->confirmOrderByAdmin($orderId);
            $_SESSION['admin_flash'] = $updated
                ? 'Đã xác nhận đơn hàng.'
                : 'Không thể xác nhận đơn. Hãy kiểm tra trạng thái đơn và tình trạng thanh toán.';
            header('Location: index.php?page=admin-orders');
            exit;
        }
        if ($action === 'cancel_order') {
            $reason = (string) ($_POST['cancel_reason'] ?? '');
            try {
                if (trim($reason) === '') {
                    $updated = false;
                } else {
                    $paymentCheck = (new PaymentModel())->cancelPendingPaymentLink($orderId, $reason);
                    $updated = $paymentCheck !== 'failed' && $orders->cancelOrderByAdmin($orderId, $reason);
                }
            } catch (Throwable $exception) {
                error_log('HHDM admin order cancellation failed: ' . $exception->getMessage());
                $updated = false;
            }
            $_SESSION['admin_flash'] = $updated
                ? 'Đã hủy đơn, hoàn tồn kho và ghi nhận hoàn tiền nếu cần.'
                : 'Không thể hủy đơn. Hãy kiểm tra thanh toán, trạng thái đơn và lý do hủy.';
            header('Location: index.php?page=admin-orders');
            exit;
        }
        if ($action === 'review_cancellation') {
            $decision = (string) ($_POST['decision'] ?? '');
            if (!in_array($decision, ['approve', 'reject'], true)) {
                $_SESSION['admin_flash'] = 'Thao tác duyệt hủy không hợp lệ.';
                header('Location: index.php?page=admin-orders');
                exit;
            }
            if ($decision === 'approve') {
                try {
                    $paymentCheck = (new PaymentModel())->cancelPendingPaymentLink(
                        $orderId,
                        (string) ($_POST['admin_note'] ?? 'Customer cancellation request')
                    );
                } catch (Throwable $exception) {
                    error_log('HHDM cancellation payment check failed: ' . $exception->getMessage());
                    $paymentCheck = 'failed';
                }
                if ($paymentCheck === 'failed') {
                    $_SESSION['admin_flash'] = 'Không thể kiểm tra/hủy link payOS. Đơn vẫn được giữ nguyên; hãy kiểm tra cổng thanh toán rồi thử lại.';
                    header('Location: index.php?page=admin-orders');
                    exit;
                }
            }
            try {
                $updated = $orders->reviewCancellationRequest(
                    $orderId,
                    $decision === 'approve',
                    (string) ($_POST['admin_note'] ?? '')
                );
            } catch (InvalidArgumentException $exception) {
                $updated = false;
            }
            $_SESSION['admin_flash'] = $updated
                ? ($decision === 'approve' ? 'Đã hủy đơn, cập nhật tồn kho và ghi nhận hoàn tiền nếu cần.' : 'Đã từ chối yêu cầu hủy đơn.')
                : 'Không thể xử lý yêu cầu hủy. Hãy kiểm tra trạng thái đơn và ghi chú.';
            header('Location: index.php?page=admin-orders');
            exit;
        }
        if ($action === 'review_return_request') {
            $decision = (string) ($_POST['decision'] ?? '');
            if (!in_array($decision, ['approve', 'reject'], true)) {
                $_SESSION['admin_flash'] = 'Thao tác duyệt trả hàng không hợp lệ.';
                header('Location: index.php?page=admin-orders');
                exit;
            }
            try {
                $updated = $orders->reviewReturnRequest(
                    $orderId,
                    $decision === 'approve',
                    (string) ($_POST['admin_note'] ?? '')
                );
            } catch (InvalidArgumentException $exception) {
                $updated = false;
            }
            $_SESSION['admin_flash'] = $updated
                ? ($decision === 'approve'
                    ? 'Đã duyệt yêu cầu trả hàng. Chờ nhận lại hàng trước khi hoàn tiền.'
                    : 'Đã từ chối yêu cầu trả hàng.')
                : 'Không thể xử lý yêu cầu trả hàng. Hãy kiểm tra trạng thái đơn và ghi chú.';
            header('Location: index.php?page=admin-orders');
            exit;
        }
        if ($action === 'receive_return') {
            $updated = $orders->markReturnReceived($orderId);
            $_SESSION['admin_flash'] = $updated
                ? 'Đã xác nhận nhận hàng trả lại, cập nhật tồn kho và chuyển sang chờ hoàn tiền.'
                : 'Không thể xác nhận hàng trả lại. Chỉ xác nhận khi yêu cầu đã được duyệt.';
            header('Location: index.php?page=admin-orders');
            exit;
        }
        if ($action === 'mark_refunded') {
            try {
                $evidenceImage = '';
                if (!empty($_FILES['refund_evidence']['tmp_name'])) {
                    $evidenceImage = $this->storeRefundEvidence($_FILES['refund_evidence']);
                }
                $updated = $orders->markOrderRefunded(
                    $orderId,
                    (string) ($_POST['refund_note'] ?? ''),
                    $evidenceImage
                );
            } catch (InvalidArgumentException $exception) {
                $updated = false;
                $_SESSION['admin_flash'] = $exception->getMessage();
            } catch (RuntimeException $exception) {
                $updated = false;
                $_SESSION['admin_flash'] = $exception->getMessage();
            }
            if ($updated) {
                $_SESSION['admin_flash'] = 'Đã ghi nhận hoàn tiền và lưu ảnh minh chứng.';
            } elseif (empty($_SESSION['admin_flash'])) {
                $_SESSION['admin_flash'] = 'Chưa ghi nhận hoàn tiền. Hãy nhập mã giao dịch và kiểm tra trạng thái đơn.';
            }
            header('Location: index.php?page=admin-orders');
            exit;
        }
        $status = (string) ($_POST['status'] ?? '');
        $updated = $orders->updateDeliveryStatus(
            $orderId,
            $status,
            (string) ($_POST['shipping_company'] ?? ''),
            (string) ($_POST['tracking_number'] ?? '')
        );
        $_SESSION['admin_flash'] = $updated
            ? ($status === 'shipping' ? 'Đã cập nhật trạng thái đơn hàng thành đang giao.' : 'Đã xác nhận đơn giao thành công.')
            : ($status === 'shipping'
                ? 'Không thể chuyển đơn sang đang giao. Hãy kiểm tra trạng thái hiện tại của đơn.'
                : 'Không thể cập nhật trạng thái đơn hàng. Hãy kiểm tra trạng thái hiện tại.');
        header('Location: index.php?page=admin-orders');
        exit;
    }

    private function showProducts(): void
    {
        $productList = $this->products->getAdminProducts();
        $currentPage = 'products';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'product/index.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function showProductCreate(): void
    {
        $this->renderProductForm(null);
    }

    private function showProductEdit(): void
    {
        $productId = (int) ($_GET['id'] ?? 0);
        $productToEdit = $productId > 0 ? $this->products->findAdminProduct($productId) : null;
        if ($productId < 1 || !$productToEdit) {
            $_SESSION['admin_flash'] = 'Không tìm thấy sản phẩm cần chỉnh sửa.';
            header('Location: index.php?page=admin-products');
            exit;
        }
        $this->renderProductForm($productToEdit);
    }

    private function renderProductForm(?array $productToEdit): void
    {
        $hasSubmittedProductForm = isset($_SESSION['product_form']);
        $productForm = $_SESSION['product_form'] ?? $productToEdit ?? [
            'product_id' => 0,
            'category_id' => '',
            'product_name' => '',
            'description' => '',
            'price' => '',
            'sale_price' => '',
            'image_url' => '',
            'status' => 'active',
            'variants' => [
                ['size' => 'S', 'stock_quantity' => '0', 'additional_price' => '0.00'],
                ['size' => 'M', 'stock_quantity' => '0', 'additional_price' => '0.00'],
                ['size' => 'L', 'stock_quantity' => '0', 'additional_price' => '0.00'],
                ['size' => 'XL', 'stock_quantity' => '0', 'additional_price' => '0.00'],
            ],
        ];
        if (!$hasSubmittedProductForm && $productToEdit !== null) {
            $baseVariantPrice = (float) ($productToEdit['sale_price'] ?? $productToEdit['price']);
            foreach ($productForm['variants'] as &$variant) {
                $variant['additional_price'] = number_format(
                    $baseVariantPrice + (float) $variant['additional_price'],
                    2,
                    '.',
                    ''
                );
            }
            unset($variant);
        }
        unset($_SESSION['product_form']);
        $productForm['product_id'] = (int) ($productForm['product_id'] ?? ($productToEdit['product_id'] ?? 0));
        if (empty($productForm['variants']) || !is_array($productForm['variants'])) {
            $productForm['variants'] = [['size' => '', 'stock_quantity' => '0', 'additional_price' => '0.00']];
        }
        $productErrors = $_SESSION['product_errors'] ?? [];
        unset($_SESSION['product_errors']);
        $categories = $this->products->getAdminCategories();
        $currentPage = 'products';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'product/' . ((int) $productForm['product_id'] > 0 ? 'edit.php' : 'create.php');
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function showAccounts(): void
    {
        $accounts = $this->users->getAccounts();

        $currentPage = 'accounts';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'accounts/index.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function showAccountCreate(): void
    {
        $accountErrors = $_SESSION['account_errors'] ?? [];
        $accountOld = $_SESSION['account_old'] ?? ['full_name' => '', 'email' => '', 'phone' => '', 'role' => 'customer'];
        unset($_SESSION['account_errors'], $_SESSION['account_old']);

        $currentPage = 'accounts';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'accounts/create.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function showCategories(): void
    {
        $categoryList = $this->products->getAdminCategoriesWithCounts();
        $currentPage = 'categories';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'category/index.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function showComments(): void
    {
        $commentList = $this->products->getAdminComments();
        $currentPage = 'comments';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'comment/index.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function showComment(): void
    {
        $commentId = (int) ($_GET['id'] ?? 0);
        $comment = $commentId > 0 ? $this->products->findAdminComment($commentId) : null;
        if ($commentId < 1 || !$comment) {
            $_SESSION['admin_flash'] = 'Không tìm thấy đánh giá cần xem.';
            header('Location: index.php?page=admin-comments');
            exit;
        }
        $currentPage = 'comments';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'comment/show.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function handleCommentAction(): void
    {
        if (!$this->validCsrfToken()) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'delete_comment') {
            $this->deleteComment();
        } else {
            http_response_code(400);
            exit('Thao tác đánh giá không hợp lệ.');
        }
    }

    private function deleteComment(): void
    {
        $commentId = (int) ($_POST['comment_id'] ?? 0);
        if ($commentId < 1 || !$this->products->findAdminComment($commentId)) {
            $_SESSION['admin_flash'] = 'Không tìm thấy đánh giá cần gỡ.';
            $this->redirectToComments();
        }

        $this->products->deleteAdminComment($commentId);
        $_SESSION['admin_flash'] = 'Đã gỡ đánh giá khỏi database.';
        $this->redirectToComments();
    }

    private function showCategoryCreate(): void
    {
        $this->renderCategoryForm(null);
    }

    private function showCategoryEdit(): void
    {
        $categoryId = (int) ($_GET['id'] ?? 0);
        $categoryToEdit = $categoryId > 0 ? $this->products->findAdminCategory($categoryId) : null;
        if ($categoryId < 1 || !$categoryToEdit) {
            $_SESSION['admin_flash'] = 'Không tìm thấy danh mục cần chỉnh sửa.';
            header('Location: index.php?page=admin-categories');
            exit;
        }
        $this->renderCategoryForm($categoryToEdit);
    }

    private function renderCategoryForm(?array $categoryToEdit): void
    {
        $categoryForm = $_SESSION['category_form'] ?? $categoryToEdit ?? [
            'category_id' => 0,
            'category_name' => '',
            'slug' => '',
            'image_url' => '',
            'description' => '',
            'status' => 'active',
        ];
        unset($_SESSION['category_form']);
        $categoryForm['category_id'] = (int) ($categoryForm['category_id'] ?? ($categoryToEdit['category_id'] ?? 0));
        $categoryErrors = $_SESSION['category_errors'] ?? [];
        unset($_SESSION['category_errors']);
        $currentPage = 'categories';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'category/' . ((int) $categoryForm['category_id'] > 0 ? 'edit.php' : 'create.php');
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function handleCategoryAction(): void
    {
        if (!$this->validCsrfToken()) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_category') {
            $this->saveCategory();
        } elseif ($action === 'delete_category') {
            $this->deleteCategory();
        } else {
            http_response_code(400);
            exit('Thao tác danh mục không hợp lệ.');
        }
    }

    private function saveCategory(): void
    {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $existingCategory = $categoryId > 0 ? $this->products->findAdminCategory($categoryId) : null;
        $form = [
            'category_name' => trim((string) ($_POST['category_name'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'image_url' => trim((string) ($_POST['image_url'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'status' => (string) ($_POST['status'] ?? ''),
        ];
        $errors = [];

        if ($categoryId > 0 && !$existingCategory) {
            $errors[] = 'Không tìm thấy danh mục cần chỉnh sửa.';
        }
        if ($form['category_name'] === '' || mb_strlen($form['category_name']) > 150) {
            $errors[] = 'Tên danh mục không được để trống và tối đa 150 ký tự.';
        }
        if ($form['slug'] === '') {
            $form['slug'] = $this->slugify($form['category_name']);
        } else {
            $form['slug'] = $this->slugify($form['slug']);
        }
        if ($form['slug'] === '' || strlen($form['slug']) > 180) {
            $errors[] = 'Đường dẫn (slug) không hợp lệ hoặc quá 180 ký tự.';
        } elseif ($this->products->categorySlugExists($form['slug'], $categoryId)) {
            $errors[] = 'Đường dẫn (slug) này đã được dùng bởi danh mục khác.';
        }
        if (!in_array($form['status'], ['active', 'inactive'], true)) {
            $errors[] = 'Trạng thái danh mục không hợp lệ.';
        }
        if (mb_strlen($form['description']) > 60000) {
            $errors[] = 'Mô tả danh mục quá dài.';
        }
        if (mb_strlen($form['image_url']) > 500) {
            $errors[] = 'URL ảnh danh mục quá dài.';
        }

        if ($errors) {
            $_SESSION['category_errors'] = $errors;
            $_SESSION['category_form'] = $form + ['category_id' => $categoryId];
            $this->redirectToCategoryForm($categoryId);
        }

        $category = [
            'category_name' => $form['category_name'],
            'slug' => $form['slug'],
            'image_url' => $form['image_url'] !== '' ? $form['image_url'] : null,
            'description' => $form['description'] !== '' ? $form['description'] : null,
            'status' => $form['status'],
        ];
        $this->products->saveAdminCategory($category, $categoryId > 0 ? $categoryId : null);

        $_SESSION['admin_flash'] = $categoryId > 0 ? 'Đã cập nhật danh mục trong database.' : 'Đã thêm danh mục vào database.';
        $this->redirectToCategories();
    }

    private function deleteCategory(): void
    {
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        if ($categoryId < 1 || !$this->products->findAdminCategory($categoryId)) {
            $_SESSION['admin_flash'] = 'Không tìm thấy danh mục cần xóa.';
            $this->redirectToCategories();
        }

        try {
            $this->products->deleteAdminCategory($categoryId);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $_SESSION['admin_flash'] = 'Không thể xóa danh mục đang có sản phẩm.';
            $this->redirectToCategories();
        }

        $_SESSION['admin_flash'] = 'Đã xóa danh mục khỏi database.';
        $this->redirectToCategories();
    }

    private function slugify(string $value): string
    {
        $translit = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $ascii = $translit !== false && $translit !== '' ? $translit : preg_replace('/[^\x20-\x7E]/', '', $value);
        $slug = strtolower((string) $ascii);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);

        return trim((string) $slug, '-');
    }

    private function handleAccountAction(): void
    {
        if (!$this->validCsrfToken()) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'create_account') {
            $this->createAccount();
        } elseif ($action === 'update_role') {
            $this->updateRole();
        } elseif ($action === 'delete_account') {
            $this->deleteAccount();
        } else {
            http_response_code(400);
            exit('Thao tác không hợp lệ.');
        }
    }

    private function handleProductAction(): void
    {
        if (!$this->validCsrfToken()) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
        }

        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_product') {
            $this->saveProduct();
        } elseif ($action === 'delete_product') {
            $this->deleteProduct();
        } else {
            http_response_code(400);
            exit('Thao tác sản phẩm không hợp lệ.');
        }
    }

    private function saveProduct(): void
    {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $existingProduct = $productId > 0 ? $this->products->findAdminProduct($productId) : null;
        $form = [
            'product_id' => $productId,
            'category_id' => trim((string) ($_POST['category_id'] ?? '')),
            'product_name' => trim((string) ($_POST['product_name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'price' => trim((string) ($_POST['price'] ?? '')),
            'sale_price' => trim((string) ($_POST['sale_price'] ?? '')),
            'image_url' => trim((string) ($_POST['image_url'] ?? '')),
            'status' => (string) ($_POST['status'] ?? ''),
        ];
        $submittedVariants = $_POST['variants'] ?? [];
        $form['variants'] = [];
        $errors = [];
        $pricePattern = '/^\d{1,10}(?:\.\d{1,2})?$/';
        $baseVariantPrice = (float) (
            $form['sale_price'] !== '' && preg_match($pricePattern, $form['sale_price'])
                ? $form['sale_price']
                : $form['price']
        );

        if ($productId > 0 && !$existingProduct) {
            $errors[] = 'Không tìm thấy sản phẩm cần chỉnh sửa.';
        }
        if ($form['product_name'] === '' || mb_strlen($form['product_name']) > 200) {
            $errors[] = 'Tên sản phẩm không được để trống và tối đa 200 ký tự.';
        }
        if (!ctype_digit($form['category_id']) || !$this->products->categoryExists((int) $form['category_id'])) {
            $errors[] = 'Vui lòng chọn danh mục hợp lệ.';
        }
        if (!preg_match($pricePattern, $form['price']) || (float) $form['price'] <= 0) {
            $errors[] = 'Giá bán phải lớn hơn 0 và có tối đa 2 chữ số thập phân.';
        }
        if ($form['sale_price'] !== '' && (
            !preg_match($pricePattern, $form['sale_price'])
            || (float) $form['sale_price'] <= 0
            || (float) $form['sale_price'] >= (float) $form['price']
        )) {
            $errors[] = 'Giá khuyến mãi phải lớn hơn 0 và thấp hơn giá gốc.';
        }
        if (!in_array($form['status'], ['active', 'inactive', 'out_of_stock'], true)) {
            $errors[] = 'Trạng thái sản phẩm không hợp lệ.';
        }
        if (mb_strlen($form['description']) > 60000) {
            $errors[] = 'Mô tả sản phẩm quá dài.';
        }
        if (mb_strlen($form['image_url']) > 500 || !$this->isValidProductImage($form['image_url'])) {
            $errors[] = 'Ảnh cần là URL http/https, mã ảnh Unsplash hoặc ảnh đã tải lên.';
        }

        $uploadedFile = $_FILES['product_image'] ?? null;
        if ($uploadedFile !== null && !is_array($uploadedFile)) {
            $errors[] = 'Tệp ảnh tải lên không hợp lệ.';
            $uploadError = UPLOAD_ERR_NO_FILE;
        } else {
            $uploadError = (int) ($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE);
        }
        if ($uploadError !== UPLOAD_ERR_NO_FILE && $uploadError !== UPLOAD_ERR_OK) {
            $errors[] = $this->productUploadErrorMessage($uploadError);
        }

        if (!is_array($submittedVariants) || !$submittedVariants || count($submittedVariants) > 20) {
            $errors[] = 'Sản phẩm cần ít nhất một kích cỡ và tối đa 20 kích cỡ.';
            $submittedVariants = [];
        }

        $variants = [];
        $seenSizes = [];
        $totalStock = 0;
        foreach ($submittedVariants as $submittedVariant) {
            if (!is_array($submittedVariant)) {
                $errors[] = 'Thông tin kích cỡ không hợp lệ.';
                continue;
            }

            $variant = [
                'size' => trim((string) ($submittedVariant['size'] ?? '')),
                'stock_quantity' => trim((string) ($submittedVariant['stock_quantity'] ?? '')),
                'additional_price' => trim((string) ($submittedVariant['additional_price'] ?? '0')),
            ];
            $form['variants'][] = $variant;
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 -]{0,29}$/', $variant['size'])) {
                $errors[] = 'Tên kích cỡ chỉ được chứa chữ cái không dấu, chữ số, dấu cách hoặc dấu gạch ngang.';
            } elseif (isset($seenSizes[mb_strtolower($variant['size'])])) {
                $errors[] = 'Không được nhập trùng tên kích cỡ.';
            } else {
                $seenSizes[mb_strtolower($variant['size'])] = true;
            }

            if (!ctype_digit($variant['stock_quantity']) || (float) $variant['stock_quantity'] > 4294967295) {
                $errors[] = 'Tồn kho mỗi kích cỡ phải là số nguyên từ 0 đến 4.294.967.295.';
            } else {
                $totalStock += (int) $variant['stock_quantity'];
            }

            if (!preg_match($pricePattern, $variant['additional_price'])) {
                $errors[] = 'Giá theo kích cỡ phải là số không âm, có tối đa 2 chữ số thập phân; nhập 0 để dùng giá sản phẩm.';
                $sizePrice = 0.0;
            } else {
                $sizePrice = (float) $variant['additional_price'];
                if ($sizePrice === 0.0) {
                    $sizePrice = $baseVariantPrice;
                }
                if ($sizePrice <= 0 || $sizePrice > 9999999999.99) {
                    $errors[] = 'Giá theo kích cỡ phải lớn hơn 0 và nằm trong giới hạn DECIMAL(12,2).';
                }
            }
            $variants[] = [
                'size' => $variant['size'],
                'stock_quantity' => $variant['stock_quantity'],
                'additional_price' => number_format($sizePrice - $baseVariantPrice, 2, '.', ''),
            ];
        }
        if ($totalStock > 4294967295) {
            $errors[] = 'Tổng tồn kho vượt giới hạn của database.';
        }

        if ($errors) {
            $_SESSION['product_errors'] = $errors;
            $_SESSION['product_form'] = $form;
            $this->redirectToProductForm($productId);
        }

        $uploadedImagePath = null;
        if ($uploadError === UPLOAD_ERR_OK) {
            try {
                $uploadedImagePath = $this->storeProductImage($uploadedFile);
            } catch (InvalidArgumentException $exception) {
                $_SESSION['product_errors'] = [$exception->getMessage()];
                $_SESSION['product_form'] = $form;
                $this->redirectToProductForm($productId);
            }
        }

        $product = [
            'category_id' => (int) $form['category_id'],
            'product_name' => $form['product_name'],
            'description' => $form['description'] !== '' ? $form['description'] : null,
            'price' => $form['price'],
            'sale_price' => $form['sale_price'] !== '' ? $form['sale_price'] : null,
            'stock_quantity' => $totalStock,
            'image_url' => $uploadedImagePath ?? ($form['image_url'] !== '' ? $form['image_url'] : null),
            'status' => $form['status'],
        ];
        try {
            $this->products->saveAdminProduct($product, $variants, $productId > 0 ? $productId : null);
        } catch (Throwable $exception) {
            if ($uploadedImagePath !== null) {
                $this->removeUploadedProductImage($uploadedImagePath);
            }
            throw $exception;
        }
        if ($uploadedImagePath !== null && $existingProduct) {
            $this->removeUploadedProductImage((string) $existingProduct['image_url']);
        }
        $_SESSION['admin_flash'] = $productId > 0 ? 'Đã cập nhật sản phẩm trong database.' : 'Đã thêm sản phẩm vào database.';
        $this->redirectToProducts();
    }

    private function deleteProduct(): void
    {
        $productId = (int) ($_POST['product_id'] ?? 0);
        if ($productId < 1 || !$this->products->findAdminProduct($productId)) {
            $_SESSION['admin_flash'] = 'Không tìm thấy sản phẩm cần xóa.';
            $this->redirectToProducts();
        }

        $product = $this->products->findAdminProduct($productId);
        try {
            $this->products->deleteAdminProduct($productId);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $_SESSION['admin_flash'] = 'Không thể xóa sản phẩm đã có trong đơn hàng.';
            $this->redirectToProducts();
        }

        $this->removeUploadedProductImage((string) $product['image_url']);
        $_SESSION['admin_flash'] = 'Đã xóa sản phẩm khỏi database.';
        $this->redirectToProducts();
    }

    private function isValidProductImage(string $image): bool
    {
        if ($image === '') {
            return true;
        }
        if (filter_var($image, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true);
        }

        return preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,150}$/', $image) === 1
            || preg_match('/^assets\/uploads\/products\/[a-f0-9]{32}\.(?:jpg|png|gif|webp)$/', $image) === 1;
    }

    private function productUploadErrorMessage(int $error): string
    {
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return 'Ảnh vượt quá giới hạn tải lên của máy chủ (tối đa 5 MB).';
        }
        if ($error === UPLOAD_ERR_PARTIAL) {
            return 'Ảnh tải lên chưa hoàn tất. Vui lòng thử lại.';
        }
        if ($error === UPLOAD_ERR_NO_TMP_DIR || $error === UPLOAD_ERR_CANT_WRITE) {
            return 'Máy chủ chưa thể lưu ảnh tải lên. Vui lòng kiểm tra cấu hình thư mục tạm.';
        }

        return 'Không thể nhận ảnh tải lên. Vui lòng chọn ảnh khác.';
    }

    private function storeRefundEvidence(array $file): string
    {
        $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException($this->productUploadErrorMessage($uploadError));
        }

        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($temporaryPath)) {
            throw new InvalidArgumentException('Tệp ảnh minh chứng không hợp lệ.');
        }

        $fileSize = filesize($temporaryPath);
        if ($fileSize === false || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Ảnh minh chứng phải có dung lượng tối đa 5 MB.');
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        $imageInfo = @getimagesize($temporaryPath);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($extensions[$mimeType]) || $imageInfo === false || $imageInfo['mime'] !== $mimeType) {
            throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPEG, PNG hoặc WebP hợp lệ.');
        }

        $directory = PATH_ASSETS_UPLOADS . 'refunds' . DIRECTORY_SEPARATOR;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh minh chứng.');
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('Thư mục lưu ảnh minh chứng không có quyền ghi.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
        if (!move_uploaded_file($temporaryPath, $directory . $filename)) {
            throw new RuntimeException('Không thể lưu ảnh minh chứng hoàn tiền.');
        }

        return 'assets/uploads/refunds/' . $filename;
    }

    private function storeProductImage(array $file): string
    {
        $temporaryPath = (string) ($file['tmp_name'] ?? '');
        if (!is_uploaded_file($temporaryPath)) {
            throw new InvalidArgumentException('Tệp ảnh tải lên không hợp lệ.');
        }

        $fileSize = filesize($temporaryPath);
        if ($fileSize === false || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
            throw new InvalidArgumentException('Ảnh phải có dung lượng tối đa 5 MB.');
        }

        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryPath);
        $imageInfo = @getimagesize($temporaryPath);
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/webp' => 'webp',
        ];
        if (!isset($extensions[$mimeType]) || $imageInfo === false || $imageInfo['mime'] !== $mimeType) {
            throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPEG, PNG, GIF hoặc WebP hợp lệ.');
        }
        if (
            $imageInfo[0] < 1
            || $imageInfo[1] < 1
            || $imageInfo[0] > intdiv(25000000, $imageInfo[1])
        ) {
            throw new InvalidArgumentException('Kích thước ảnh quá lớn.');
        }

        $directory = PATH_ASSETS_UPLOADS . 'products' . DIRECTORY_SEPARATOR;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu ảnh sản phẩm: ' . $directory);
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('Thư mục ảnh sản phẩm không có quyền ghi: ' . $directory);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
        if (!move_uploaded_file($temporaryPath, $directory . $filename)) {
            throw new RuntimeException('Không thể lưu ảnh sản phẩm vào thư mục tải lên.');
        }

        return 'assets/uploads/products/' . $filename;
    }

    private function removeUploadedProductImage(string $imagePath): void
    {
        if (!preg_match('/^assets\/uploads\/products\/[a-f0-9]{32}\.(?:jpg|png|gif|webp)$/', $imagePath)) {
            return;
        }

        $filename = basename($imagePath);
        $path = PATH_ASSETS_UPLOADS . 'products' . DIRECTORY_SEPARATOR . $filename;
        if (is_file($path) && !unlink($path)) {
            error_log('Unable to remove replaced product image: ' . $path);
        }
    }

    private function createAccount(): void
    {
        $old = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'role' => (string) ($_POST['role'] ?? 'customer'),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        $errors = [];

        if ($old['full_name'] === '' || mb_strlen($old['full_name']) > 150) {
            $errors[] = 'Vui lòng nhập họ tên (tối đa 150 ký tự).';
        }
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 191) {
            $errors[] = 'Địa chỉ email chưa hợp lệ.';
        }
        if ($old['phone'] !== '' && !preg_match('/^[0-9+().\s-]{8,20}$/', $old['phone'])) {
            $errors[] = 'Số điện thoại chưa hợp lệ.';
        }
        if (!in_array($old['role'], ['admin', 'customer'], true)) {
            $errors[] = 'Vai trò tài khoản không hợp lệ.';
        }
        if (strlen($password) < 4) {
            $errors[] = 'Mật khẩu cần có ít nhất 4 ký tự.';
        }
        if ($password !== $confirmation) {
            $errors[] = 'Mật khẩu xác nhận không khớp.';
        }
        if (!$errors && $this->users->findByEmail($old['email'])) {
            $errors[] = 'Email này đã được sử dụng.';
        }

        if ($errors) {
            $_SESSION['account_errors'] = $errors;
            $_SESSION['account_old'] = $old;
            $this->redirectToAccountCreate();
        }

        try {
            $this->users->createAccount(
                $old['full_name'],
                $old['email'],
                $password,
                $old['phone'],
                $old['role']
            );
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $_SESSION['account_errors'] = ['Email này đã được sử dụng.'];
            $_SESSION['account_old'] = $old;
            $this->redirectToAccountCreate();
        }

        $_SESSION['admin_flash'] = 'Đã tạo tài khoản ' . ($old['role'] === 'admin' ? 'quản trị viên.' : 'khách hàng.');
        $this->redirectToAccounts();
    }

    private function updateRole(): void
    {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = (string) ($_POST['role'] ?? '');
        $account = $userId > 0 ? $this->users->findById($userId) : null;

        if (!$account || !in_array($role, ['admin', 'customer'], true)) {
            $_SESSION['admin_flash'] = 'Tài khoản hoặc vai trò không hợp lệ.';
            $this->redirectToAccounts();
        }
        if ($userId === (int) $_SESSION['user']['user_id']) {
            $_SESSION['admin_flash'] = 'Bạn không thể tự thay đổi vai trò của mình.';
            $this->redirectToAccounts();
        }
        if ($account['role'] === 'admin' && $role === 'customer' && $this->users->countAdmins() <= 1) {
            $_SESSION['admin_flash'] = 'Không thể hạ quyền quản trị viên cuối cùng.';
            $this->redirectToAccounts();
        }

        $this->users->updateRole($userId, $role);
        $_SESSION['admin_flash'] = 'Đã cập nhật vai trò tài khoản.';
        $this->redirectToAccounts();
    }

    private function deleteAccount(): void
    {
        $userId = (int) ($_POST['user_id'] ?? 0);
        $account = $userId > 0 ? $this->users->findById($userId) : null;

        if (!$account) {
            $_SESSION['admin_flash'] = 'Không tìm thấy tài khoản cần xóa.';
            $this->redirectToAccounts();
        }
        if ($userId === (int) $_SESSION['user']['user_id']) {
            $_SESSION['admin_flash'] = 'Bạn không thể xóa tài khoản đang đăng nhập.';
            $this->redirectToAccounts();
        }
        if ($account['role'] === 'admin' && $this->users->countAdmins() <= 1) {
            $_SESSION['admin_flash'] = 'Không thể xóa quản trị viên cuối cùng.';
            $this->redirectToAccounts();
        }

        try {
            $this->users->deleteAccount($userId);
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
            $_SESSION['admin_flash'] = 'Không thể xóa tài khoản đã phát sinh đơn hàng.';
            $this->redirectToAccounts();
        }

        $_SESSION['admin_flash'] = 'Đã xóa tài khoản.';
        $this->redirectToAccounts();
    }

    private function requireAdmin(): void
    {
        if (empty($_SESSION['user']['user_id'])) {
            header('Location: index.php?page=login');
            exit;
        }

        $user = $this->users->findById((int) $_SESSION['user']['user_id']);
        if (!$user) {
            unset($_SESSION['user']);
            header('Location: index.php?page=login');
            exit;
        }
        if ($user['role'] !== 'admin') {
            $_SESSION['user'] = $user;
            http_response_code(403);
            exit('Bạn không có quyền truy cập trang quản trị.');
        }
        $_SESSION['user'] = $user;
    }

    private function csrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function validCsrfToken(): bool
    {
        return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], (string) $_POST['csrf_token']);
    }

    private function takeFlash(): ?string
    {
        $flash = $_SESSION['admin_flash'] ?? null;
        unset($_SESSION['admin_flash']);

        return $flash;
    }

    private function redirectToAccounts(): void
    {
        header('Location: index.php?page=admin-accounts');
        exit;
    }

    private function redirectToAccountCreate(): void
    {
        header('Location: index.php?page=admin-account-create');
        exit;
    }

    private function redirectToCategories(): void
    {
        header('Location: index.php?page=admin-categories');
        exit;
    }

    private function redirectToCategoryForm(int $categoryId = 0): void
    {
        if ($categoryId > 0) {
            header('Location: index.php?page=admin-category-edit&id=' . $categoryId);
            exit;
        }
        header('Location: index.php?page=admin-category-create');
        exit;
    }

    private function redirectToComments(): void
    {
        header('Location: index.php?page=admin-comments');
        exit;
    }

    private function redirectToProducts(): void
    {
        header('Location: index.php?page=admin-products');
        exit;
    }

    private function redirectToProductForm(int $productId = 0): void
    {
        if ($productId > 0) {
            header('Location: index.php?page=admin-product-edit&id=' . $productId);
            exit;
        }
        header('Location: index.php?page=admin-product-create');
        exit;
    }

    private function showCoupons(): void
    {
        $couponList = $this->coupons->getAdminCoupons();
        $currentPage = 'coupons';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'coupon/index.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function showCouponCreate(): void
    {
        $this->renderCouponForm(null);
    }

    private function showCouponEdit(): void
    {
        $couponId = (int) ($_GET['id'] ?? 0);
        $couponToEdit = $couponId > 0 ? $this->coupons->findAdminCoupon($couponId) : null;
        if ($couponId < 1 || !$couponToEdit) {
            $_SESSION['admin_flash'] = 'Không tìm thấy mã giảm giá cần chỉnh sửa.';
            $this->redirectToCoupons();
        }
        $this->renderCouponForm($couponToEdit);
    }

    private function renderCouponForm(?array $couponToEdit): void
    {
        $formatDatetimeLocal = static function (?string $value): string {
            if ($value === null || trim($value) === '') {
                return '';
            }
            $ts = strtotime($value);
            return $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
        };

        $couponForm = $_SESSION['coupon_form'] ?? ($couponToEdit ? [
            'coupon_id' => (int) $couponToEdit['coupon_id'],
            'code' => $couponToEdit['code'],
            'description' => (string) ($couponToEdit['description'] ?? ''),
            'discount_type' => $couponToEdit['discount_type'],
            'discount_value' => (string) ((float) $couponToEdit['discount_value']),
            'max_discount' => $couponToEdit['max_discount'] !== null ? (string) ((float) $couponToEdit['max_discount']) : '',
            'min_order_amount' => (string) ((float) $couponToEdit['min_order_amount']),
            'usage_limit' => $couponToEdit['usage_limit'] !== null ? (string) ((int) $couponToEdit['usage_limit']) : '',
            'per_user_limit' => (string) ((int) $couponToEdit['per_user_limit']),
            'starts_at' => $formatDatetimeLocal($couponToEdit['starts_at']),
            'expires_at' => $formatDatetimeLocal($couponToEdit['expires_at']),
            'status' => $couponToEdit['status'],
        ] : [
            'coupon_id' => 0,
            'code' => '',
            'description' => '',
            'discount_type' => 'percent',
            'discount_value' => '',
            'max_discount' => '',
            'min_order_amount' => '0',
            'usage_limit' => '',
            'per_user_limit' => '1',
            'starts_at' => '',
            'expires_at' => '',
            'status' => 'active',
        ]);
        unset($_SESSION['coupon_form']);
        $couponForm['coupon_id'] = (int) ($couponForm['coupon_id'] ?? ($couponToEdit['coupon_id'] ?? 0));
        $couponErrors = $_SESSION['coupon_errors'] ?? [];
        unset($_SESSION['coupon_errors']);
        $currentPage = 'coupons';
        $flash = $this->takeFlash();
        $csrfToken = $this->csrfToken();
        $contentView = PATH_VIEW_ADMIN . 'coupon/form.php';
        require PATH_VIEW_MAIN_ADMIN;
    }

    private function handleCouponAction(): void
    {
        if (!$this->validCsrfToken()) {
            $_SESSION['admin_flash'] = 'Phiên làm việc đã hết hạn. Vui lòng thử lại.';
            $this->redirectToCoupons();
        }
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'save_coupon') {
            $this->saveCoupon();
        } elseif ($action === 'toggle_coupon') {
            $this->toggleCoupon();
        } elseif ($action === 'delete_coupon') {
            $this->deleteCoupon();
        } else {
            http_response_code(400);
            exit('Thao tác mã giảm giá không hợp lệ.');
        }
    }

    private function saveCoupon(): void
    {
        $couponId = (int) ($_POST['coupon_id'] ?? 0);
        $existing = $couponId > 0 ? $this->coupons->findAdminCoupon($couponId) : null;
        $form = [
            'code' => strtoupper(trim((string) ($_POST['code'] ?? ''))),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'discount_type' => (string) ($_POST['discount_type'] ?? 'percent'),
            'discount_value' => trim((string) ($_POST['discount_value'] ?? '')),
            'max_discount' => trim((string) ($_POST['max_discount'] ?? '')),
            'min_order_amount' => trim((string) ($_POST['min_order_amount'] ?? '0')),
            'usage_limit' => trim((string) ($_POST['usage_limit'] ?? '')),
            'per_user_limit' => trim((string) ($_POST['per_user_limit'] ?? '1')),
            'starts_at' => trim((string) ($_POST['starts_at'] ?? '')),
            'expires_at' => trim((string) ($_POST['expires_at'] ?? '')),
            'status' => (string) ($_POST['status'] ?? 'active'),
        ];
        $errors = [];

        if ($couponId > 0 && !$existing) {
            $errors[] = 'Không tìm thấy mã giảm giá cần chỉnh sửa.';
        }
        if (!preg_match('/^[A-Z0-9_-]{3,40}$/', $form['code'])) {
            $errors[] = 'Mã giảm giá chỉ gồm chữ hoa, số, dấu gạch ngang hoặc gạch dưới (3–40 ký tự).';
        } elseif ($this->coupons->codeExists($form['code'], $couponId)) {
            $errors[] = 'Mã giảm giá này đã tồn tại.';
        }
        if (mb_strlen($form['description']) > 255) {
            $errors[] = 'Mô tả tối đa 255 ký tự.';
        }
        if (!in_array($form['discount_type'], ['percent', 'fixed'], true)) {
            $errors[] = 'Loại giảm giá không hợp lệ.';
        }
        $discountValue = is_numeric($form['discount_value']) ? (float) $form['discount_value'] : -1;
        if ($form['discount_type'] === 'percent') {
            if ($discountValue < 1 || $discountValue > 100) {
                $errors[] = 'Mức giảm theo % phải nằm trong khoảng 1 đến 100.';
            }
        } elseif ($discountValue < 1000 || $discountValue > 100000000) {
            $errors[] = 'Số tiền giảm cố định phải từ 1.000₫ trở lên.';
        }

        $maxDiscount = null;
        if ($form['discount_type'] === 'percent' && $form['max_discount'] !== '') {
            if (!is_numeric($form['max_discount']) || (float) $form['max_discount'] < 1000) {
                $errors[] = 'Giảm tối đa (nếu nhập) phải từ 1.000₫ trở lên.';
            } else {
                $maxDiscount = round((float) $form['max_discount'], 2);
            }
        }

        $minOrderAmount = $form['min_order_amount'] === '' ? 0.0 : (is_numeric($form['min_order_amount']) ? (float) $form['min_order_amount'] : -1);
        if ($minOrderAmount < 0) {
            $errors[] = 'Giá trị đơn hàng tối thiểu phải >= 0.';
        }

        $usageLimit = null;
        if ($form['usage_limit'] !== '') {
            $parsedLimit = filter_var($form['usage_limit'], FILTER_VALIDATE_INT);
            if ($parsedLimit === false || $parsedLimit < 1) {
                $errors[] = 'Tổng lượt sử dụng tối đa phải là số nguyên >= 1 (hoặc để trống nếu không giới hạn).';
            } elseif ($existing && $parsedLimit < (int) $existing['used_count']) {
                $errors[] = 'Tổng lượt sử dụng không được nhỏ hơn số lượt đã dùng (' . (int) $existing['used_count'] . ').';
            } else {
                $usageLimit = $parsedLimit;
            }
        }

        $perUserLimit = filter_var($form['per_user_limit'], FILTER_VALIDATE_INT);
        if ($perUserLimit === false || $perUserLimit < 1) {
            $errors[] = 'Số lượt tối đa mỗi khách hàng phải là số nguyên >= 1.';
        }

        $parseDatetime = static function (string $value): ?string {
            if ($value === '') {
                return null;
            }
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $value) ?: DateTime::createFromFormat('Y-m-d H:i:s', $value);
            return $dt ? $dt->format('Y-m-d H:i:s') : '';
        };
        $startsAt = $parseDatetime($form['starts_at']);
        $expiresAt = $parseDatetime($form['expires_at']);
        if ($startsAt === '') {
            $errors[] = 'Thời gian bắt đầu không hợp lệ.';
        }
        if ($expiresAt === '') {
            $errors[] = 'Thời gian hết hạn không hợp lệ.';
        }
        if ($startsAt && $expiresAt && strtotime($expiresAt) < strtotime($startsAt)) {
            $errors[] = 'Thời gian hết hạn phải sau thời gian bắt đầu.';
        }
        if (!in_array($form['status'], ['active', 'inactive'], true)) {
            $errors[] = 'Trạng thái mã giảm giá không hợp lệ.';
        }

        if ($errors) {
            $_SESSION['coupon_errors'] = $errors;
            $_SESSION['coupon_form'] = $form + ['coupon_id' => $couponId];
            $this->redirectToCouponForm($couponId);
        }

        $this->coupons->saveAdminCoupon([
            'code' => $form['code'],
            'description' => $form['description'] !== '' ? $form['description'] : null,
            'discount_type' => $form['discount_type'],
            'discount_value' => round($discountValue, 2),
            'max_discount' => $maxDiscount,
            'min_order_amount' => round($minOrderAmount, 2),
            'usage_limit' => $usageLimit,
            'per_user_limit' => $perUserLimit,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'status' => $form['status'],
        ], $couponId > 0 ? $couponId : null);

        $_SESSION['admin_flash'] = $couponId > 0 ? 'Đã cập nhật mã giảm giá.' : 'Đã tạo mã giảm giá mới.';
        $this->redirectToCoupons();
    }

    private function toggleCoupon(): void
    {
        $couponId = (int) ($_POST['coupon_id'] ?? 0);
        if ($couponId < 1 || !$this->coupons->toggleStatus($couponId)) {
            $_SESSION['admin_flash'] = 'Không tìm thấy mã giảm giá cần đổi trạng thái.';
        } else {
            $_SESSION['admin_flash'] = 'Đã cập nhật trạng thái mã giảm giá.';
        }
        $this->redirectToCoupons();
    }

    private function deleteCoupon(): void
    {
        $couponId = (int) ($_POST['coupon_id'] ?? 0);
        if ($couponId < 1 || !$this->coupons->findAdminCoupon($couponId)) {
            $_SESSION['admin_flash'] = 'Không tìm thấy mã giảm giá cần xóa.';
        } elseif (!$this->coupons->deleteAdminCoupon($couponId)) {
            $_SESSION['admin_flash'] = 'Mã giảm giá đã được sử dụng trong đơn hàng nên không thể xóa. Hãy tạm ngưng (Tạm ẩn) thay thế.';
        } else {
            $_SESSION['admin_flash'] = 'Đã xóa mã giảm giá khỏi hệ thống.';
        }
        $this->redirectToCoupons();
    }

    private function redirectToCoupons(): void
    {
        header('Location: index.php?page=admin-coupons');
        exit;
    }

    private function redirectToCouponForm(int $couponId = 0): void
    {
        if ($couponId > 0) {
            header('Location: index.php?page=admin-coupon-edit&id=' . $couponId);
            exit;
        }
        header('Location: index.php?page=admin-coupon-create');
        exit;
    }
}
