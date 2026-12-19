<?php

require_once PATH_MODEL . "ProductModel.php";
require_once PATH_MODEL . "OrderModel.php";
require_once PATH_MODEL . "PaymentModel.php";
require_once PATH_MODEL . "CouponModel.php";

class HomeController
{
    public function availableCoupons(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        if ($userId < 1) {
            http_response_code(401);
            echo json_encode(['coupons' => []]);
            return;
        }
        try {
            $coupons = (new CouponModel())->getAvailablePublicCoupons($userId);
            echo json_encode(['coupons' => $coupons], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $exception) {
            http_response_code(500);
            echo json_encode(['coupons' => []]);
        }
    }

    public function previewVoucher(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user']['user_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Vui lòng đăng nhập để kiểm tra mã giảm giá.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (($_SESSION['user']['role'] ?? '') === 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Tài khoản quản trị viên không được phép đặt hàng.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
            http_response_code(419);
            echo json_encode(['error' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $payload = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($payload) || !is_array($payload['items'] ?? null)) {
            http_response_code(400);
            echo json_encode(['error' => 'Dữ liệu đơn hàng không hợp lệ.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $preview = (new OrderModel())->previewCheckoutVoucher(
                (int) $_SESSION['user']['user_id'],
                $payload['items'],
                (string) ($payload['voucher_code'] ?? '')
            );
            echo json_encode(['success' => true] + $preview, JSON_UNESCAPED_UNICODE);
        } catch (InvalidArgumentException | DomainException $exception) {
            http_response_code(422);
            echo json_encode(['error' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $exception) {
            http_response_code(500);
            echo json_encode(['error' => 'Không thể kiểm tra mã giảm giá lúc này.'], JSON_UNESCAPED_UNICODE);
        }
    }

    public function createOrder(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['user']['user_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Vui lòng đăng nhập để tạo đơn hàng.']);
            return;
        }
        if (($_SESSION['user']['role'] ?? '') === 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Tài khoản quản trị viên không được phép đặt hàng.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (empty($_SESSION['csrf_token']) || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
            http_response_code(419);
            echo json_encode(['error' => 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.']);
            return;
        }
        $payload = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($payload) || !is_array($payload['items'] ?? null)) {
            http_response_code(400);
            echo json_encode(['error' => 'Dữ liệu đơn hàng không hợp lệ.']);
            return;
        }
        $paymentMethod = (string) ($payload['checkout']['payment_method'] ?? 'bank_transfer');
        if (!in_array($paymentMethod, ['bank_transfer', 'cod'], true)) {
            http_response_code(422);
            echo json_encode(['error' => 'Phương thức thanh toán không hợp lệ.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $orders = new OrderModel();
            $order = $orders->createPendingOrder((int) $_SESSION['user']['user_id'], $payload['items'], is_array($payload['checkout'] ?? null) ? $payload['checkout'] : [], $paymentMethod);
            if ($paymentMethod === 'cod') {
                echo json_encode(['success' => true, 'order' => $order], JSON_UNESCAPED_UNICODE);
                return;
            }
            if (function_exists('curl_init') && PAYOS_CLIENT_ID !== '' && PAYOS_API_KEY !== '' && PAYOS_CHECKSUM_KEY !== '') {
              try {
                $payments = new PaymentModel();
                $base = APP_PUBLIC_URL . 'index.php?page=';
                $payment = $payments->createPaymentLink(
                    $order,
                    $base . 'payment_return',
                    $base . 'payment_cancel&orderCode=' . $order['order_id']
                );
                $order['payment'] = $payment;
              } catch (Throwable $exception) {
                error_log('HHDM payment link creation failed for order ' . $order['order_id'] . ': ' . $exception->getMessage());
                $order['payment_error'] = 'Đơn hàng đã được lưu và đang chờ thanh toán, nhưng chưa tạo được mã QR. Vui lòng vào mục đơn hàng hoặc liên hệ cửa hàng để được hỗ trợ.';
              }
            } else {
                $order['payment_error'] = 'Đơn hàng đã được lưu và đang chờ thanh toán. Cửa hàng chưa cấu hình payOS để tạo mã QR.';
            }
            echo json_encode(['success' => true, 'order' => $order], JSON_UNESCAPED_UNICODE);
        } catch (InvalidArgumentException | DomainException $exception) {
            http_response_code(422);
            echo json_encode(['error' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $exception) {
            error_log('HHDM checkout failed: ' . $exception->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Không thể khởi tạo thanh toán. Vui lòng kiểm tra cấu hình payOS và thử lại.'], JSON_UNESCAPED_UNICODE);
        }
    }

    public function paymentWebhook(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            return;
        }
        $payload = json_decode((string) file_get_contents('php://input'), true);
        try {
            if (!is_array($payload) || !(new PaymentModel())->handleWebhook($payload)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid webhook']);
                return;
            }
            echo json_encode(['success' => true]);
        } catch (Throwable $exception) {
            http_response_code(500);
            echo json_encode(['error' => 'Webhook processing failed']);
        }
    }

    public function paymentReturn(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        $orderId = (int) ($_GET['orderCode'] ?? 0);
        if ($userId < 1 || $orderId < 1) {
            header('Location: index.php?page=login');
            exit;
        }
        $payments = new PaymentModel();
        $status = $payments->getOrderStatusForUser($orderId, $userId);
        if ($status === null) {
            http_response_code(404);
            exit('Không tìm thấy đơn hàng.');
        }
        if ($status === 'pending') {
            try { $payments->refreshStatus($orderId); } catch (Throwable $exception) { /* webhook can still confirm it */ }
        }
        if ($payments->isPaidForUser($orderId, $userId)) {
            header('Location: index.php?page=payment_success&order=' . $orderId);
            exit;
        }
        $orderIdForView = $orderId;
        require PATH_VIEW_CLIENT . 'payment/wait.php';
    }

    public function paymentStatus(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        $orderId = (int) ($_GET['order'] ?? 0);
        if ($userId < 1 || $orderId < 1) {
            http_response_code(401);
            echo json_encode(['paid' => false]);
            return;
        }
        $payments = new PaymentModel();
        try { $payments->refreshStatus($orderId); } catch (Throwable $exception) { /* webhook remains the payment authority */ }
        echo json_encode(['paid' => $payments->isPaidForUser($orderId, $userId)]);
    }

    public function paymentSuccess(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        $orderId = (int) ($_GET['order'] ?? 0);
        if ($userId < 1 || $orderId < 1 || !(new PaymentModel())->isPaidForUser($orderId, $userId)) {
            header('Location: index.php?page=home');
            exit;
        }
        $orderIdForView = $orderId;
        require PATH_VIEW_CLIENT . 'payment/success.php';
    }

    public function myOrders(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: index.php?page=login');
            exit;
        }
        if (($_SESSION['user']['role'] ?? '') === 'admin') {
            header('Location: index.php?page=admin');
            exit;
        }
        $orders = (new OrderModel())->getOrdersForUser($userId);
        $flash = $_SESSION['client_order_flash'] ?? null;
        unset($_SESSION['client_order_flash']);
        $escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        require PATH_VIEW_CLIENT . 'orders/index.php';
    }

    public function myOrderDetail(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: index.php?page=login');
            exit;
        }
        if (($_SESSION['user']['role'] ?? '') === 'admin') {
            header('Location: index.php?page=admin');
            exit;
        }
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $orderId = filter_var($_GET['order_id'] ?? null, FILTER_VALIDATE_INT);
        $order = $orderId ? (new OrderModel())->getOrderForUser((int) $orderId, $userId) : null;
        if (!$order) http_response_code(404);
        $cancellationReasons = OrderModel::USER_CANCELLATION_REASONS;
        $csrfToken = (string) $_SESSION['csrf_token'];
        $flash = $_SESSION['client_order_flash'] ?? null;
        unset($_SESSION['client_order_flash']);
        $escape = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        require PATH_VIEW_CLIENT . 'orders/detail.php';
    }

    public function requestOrderCancellation(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: index.php?page=login');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || empty($_SESSION['csrf_token'])
            || !hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
        }
        try {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $requested = (new OrderModel())->requestCancellationByUser(
                $orderId,
                $userId,
                (string) ($_POST['reason'] ?? '')
            );
            $_SESSION['client_order_flash'] = $requested
                ? 'Đã gửi yêu cầu hủy. Đơn chỉ được hủy sau khi cửa hàng xem xét.'
                : 'Không thể gửi yêu cầu. Chỉ có thể yêu cầu hủy khi đơn đang chờ xác nhận và chưa có yêu cầu hủy khác.';
        } catch (InvalidArgumentException $exception) {
            $_SESSION['client_order_flash'] = $exception->getMessage();
        }
        header('Location: index.php?page=my_order_detail&order_id=' . (int) ($_POST['order_id'] ?? 0));
        exit;
    }

    public function requestOrderReturn(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: index.php?page=login');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || empty($_SESSION['csrf_token'])
            || !hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
        }

        try {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $evidenceMedia = $this->storeReturnEvidenceMedia($_FILES['return_evidence'] ?? null);
            $requested = (new OrderModel())->requestReturnByUser(
                $orderId,
                $userId,
                (string) ($_POST['reason'] ?? ''),
                [
                    'bank_name' => $_POST['bank_name'] ?? '',
                    'account_name' => $_POST['account_name'] ?? '',
                    'account_number' => $_POST['account_number'] ?? '',
                ],
                $evidenceMedia
            );
            $_SESSION['client_order_flash'] = $requested
                ? 'Đã gửi yêu cầu trả hàng. Cửa hàng sẽ xem xét và phản hồi trong chi tiết đơn hàng.'
                : 'Không thể gửi yêu cầu. Chỉ hỗ trợ yêu cầu trong 7 ngày từ ngày giao và đơn chưa được hoàn tiền.';
        } catch (InvalidArgumentException $exception) {
            $_SESSION['client_order_flash'] = $exception->getMessage();
        } catch (RuntimeException $exception) {
            $_SESSION['client_order_flash'] = $exception->getMessage();
        }
        header('Location: index.php?page=my_order_detail&order_id=' . (int) ($_POST['order_id'] ?? 0));
        exit;
    }

    public function submitOrderReview(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: index.php?page=login');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || empty($_SESSION['csrf_token'])
            || !hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
        }

        $orderId = (int) ($_POST['order_id'] ?? 0);
        try {
            $submitted = (new OrderModel())->submitOrderReview(
                $orderId,
                $userId,
                (int) ($_POST['product_id'] ?? 0),
                (int) ($_POST['rating'] ?? 0),
                (string) ($_POST['content'] ?? '')
            );
            $_SESSION['client_order_flash'] = $submitted
                ? 'Cảm ơn bạn đã gửi đánh giá sản phẩm.'
                : 'Chưa thể gửi đánh giá. Chỉ có thể đánh giá sản phẩm trong đơn đã hoàn thành và chưa trả hàng.';
        } catch (InvalidArgumentException $exception) {
            $_SESSION['client_order_flash'] = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $_SESSION['client_order_flash'] = 'Bạn đã đánh giá sản phẩm này trong đơn hàng.';
            } else {
                error_log('HHDM order review submission failed: ' . $exception->getMessage());
                $_SESSION['client_order_flash'] = 'Chưa thể gửi đánh giá lúc này. Vui lòng thử lại.';
            }
        }
        header('Location: index.php?page=my_order_detail&order_id=' . $orderId);
        exit;
    }

    public function updateOrderDetails(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        if ($userId < 1) {
            header('Location: index.php?page=login');
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || empty($_SESSION['csrf_token'])
            || !hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
            http_response_code(400);
            exit('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
        }
        try {
            $orderId = (int) ($_POST['order_id'] ?? 0);
            $updated = (new OrderModel())->updateDeliveryDetailsByUser(
                $orderId,
                $userId,
                [
                    'recipient' => $_POST['recipient'] ?? '',
                    'phone' => $_POST['phone'] ?? '',
                    'address' => $_POST['address'] ?? '',
                ]
            );
            $_SESSION['client_order_flash'] = $updated
                ? 'Đã cập nhật thông tin nhận hàng.'
                : 'Không thể sửa thông tin. Chỉ có thể cập nhật khi đơn đang chờ xác nhận và chưa được admin xác nhận hoặc có yêu cầu hủy.';
        } catch (InvalidArgumentException $exception) {
            $_SESSION['client_order_flash'] = $exception->getMessage();
        }
        header('Location: index.php?page=my_order_detail&order_id=' . (int) ($_POST['order_id'] ?? 0));
        exit;
    }

    public function paymentCancel(): void
    {
        $userId = (int) ($_SESSION['user']['user_id'] ?? 0);
        $orderId = (int) ($_GET['orderCode'] ?? 0);
        if ($userId > 0 && $orderId > 0) {
            $payments = new PaymentModel();
            if ($payments->getOrderStatusForUser($orderId, $userId) === 'pending') {
                try {
                    if ($payments->isCancelledAtProvider($orderId)) (new OrderModel())->cancelAndRestock($orderId);
                } catch (Throwable $exception) { /* preserve the pending order when provider status is unknown */ }
            }
        }
        header('Location: index.php?page=home');
        exit;
    }

    private function storeReturnEvidenceMedia($uploadedFiles): string
    {
        if (!is_array($uploadedFiles) || !isset($uploadedFiles['name'])) {
            throw new InvalidArgumentException('Vui lòng đính kèm ít nhất một ảnh hoặc video làm minh chứng.');
        }

        $names = is_array($uploadedFiles['name']) ? $uploadedFiles['name'] : [$uploadedFiles['name']];
        $temporaryPaths = is_array($uploadedFiles['tmp_name']) ? $uploadedFiles['tmp_name'] : [$uploadedFiles['tmp_name']];
        $errors = is_array($uploadedFiles['error']) ? $uploadedFiles['error'] : [$uploadedFiles['error']];
        $sizes = is_array($uploadedFiles['size']) ? $uploadedFiles['size'] : [$uploadedFiles['size']];
        if (count($names) < 1 || count($names) > 5) {
            throw new InvalidArgumentException('Chỉ được đính kèm từ 1 đến 5 ảnh hoặc video.');
        }

        $directory = PATH_ASSETS_UPLOADS . 'refunds' . DIRECTORY_SEPARATOR;
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Không thể tạo thư mục lưu minh chứng trả hàng.');
        }
        if (!is_writable($directory)) {
            throw new RuntimeException('Thư mục lưu minh chứng trả hàng không có quyền ghi.');
        }

        $stored = [];
        $imageExtensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $videoExtensions = [
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
        ];

        foreach ($names as $index => $name) {
            $uploadError = (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE);
            if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
                throw new InvalidArgumentException('Tệp minh chứng vượt quá giới hạn tải lên của máy chủ.');
            }
            if ($uploadError !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('Không thể tải tệp minh chứng. Vui lòng thử lại.');
            }

            $temporaryPath = (string) ($temporaryPaths[$index] ?? '');
            if (!is_uploaded_file($temporaryPath)) {
                throw new InvalidArgumentException('Tệp minh chứng không hợp lệ.');
            }
            $fileSize = (int) ($sizes[$index] ?? filesize($temporaryPath));
            if ($fileSize < 1 || $fileSize > 50 * 1024 * 1024) {
                throw new InvalidArgumentException('Mỗi tệp minh chứng phải có dung lượng tối đa 50 MB.');
            }

            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($temporaryPath);
            $extensions = array_merge($imageExtensions, $videoExtensions);
            if (!isset($extensions[$mimeType])) {
                throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPEG, PNG, WebP hoặc video MP4, WebM, MOV.');
            }
            if (isset($imageExtensions[$mimeType])) {
                $imageInfo = @getimagesize($temporaryPath);
                if ($imageInfo === false || $imageInfo['mime'] !== $mimeType) {
                    throw new InvalidArgumentException('Tệp ảnh minh chứng không hợp lệ.');
                }
            }

            $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
            if (!move_uploaded_file($temporaryPath, $directory . $filename)) {
                throw new RuntimeException('Không thể lưu tệp minh chứng trả hàng.');
            }
            $stored[] = [
                'url' => 'assets/uploads/refunds/' . $filename,
                'type' => isset($imageExtensions[$mimeType]) ? 'image' : 'video',
                'mime' => $mimeType,
            ];
        }

        return json_encode($stored, JSON_UNESCAPED_UNICODE);
    }

    public function index(): void
    {
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $homepageData = (new ProductModel())->getHomepageData();
        require PATH_VIEW_CLIENT . "home/index.php";
    }

    public function detail(): void
    {
        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $productId = (int) ($_GET["id"] ?? 0);
        $model = new ProductModel();
        $product = $productId > 0 ? $model->getClientProduct($productId) : null;
        if (!$product) {
            header("Location: index.php?page=home");
            exit();
        }
        $comments = $model->getProductComments($productId);
        require PATH_VIEW_CLIENT . "product/detail.php";
    }
}
