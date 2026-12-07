<?php

require_once PATH_CONTROLLER_CLIENT . "HomeController.php";
require_once PATH_CONTROLLER_CLIENT . "AuthController.php";
require_once PATH_CONTROLLER_CLIENT . "ProfileController.php";

return static function (): void {
    $page = (string) ($_GET["page"] ?? "home");

    switch ($page) {
        case "available_coupons":
            (new HomeController())->availableCoupons();
            return;
        case "preview_voucher":
            (new HomeController())->previewVoucher();
            return;
        case "create_order":
            (new HomeController())->createOrder();
            return;
        case "payment_webhook":
            (new HomeController())->paymentWebhook();
            return;
        case "payment_return":
            (new HomeController())->paymentReturn();
            return;
        case "payment_status":
            (new HomeController())->paymentStatus();
            return;
        case "payment_success":
            (new HomeController())->paymentSuccess();
            return;
        case "payment_cancel":
            (new HomeController())->paymentCancel();
            return;
        case "my_orders":
            (new HomeController())->myOrders();
            return;
        case "my_order_detail":
            (new HomeController())->myOrderDetail();
            return;
        case "request_order_cancellation":
            (new HomeController())->requestOrderCancellation();
            return;
        case "request_order_return":
            (new HomeController())->requestOrderReturn();
            return;
        case "submit_order_review":
            (new HomeController())->submitOrderReview();
            return;
        case "update_order_details":
            (new HomeController())->updateOrderDetails();
            return;
        case "register":
            (new AuthController())->register();
            return;
        case "login":
            (new AuthController())->login();
            return;
        case "logout":
            (new AuthController())->logout();
            return;
        case "product_detail":
            (new HomeController())->detail();
            return;
        case "profile":
            (new ProfileController())->handle();
            return;
        case "updateprofile":
            (new ProfileController())->updateProfile();
            return;
        case "rpassword":
            (new ProfileController())->changePassword();
            return;
        case "home":
        default:
            (new HomeController())->index();
    }
};
