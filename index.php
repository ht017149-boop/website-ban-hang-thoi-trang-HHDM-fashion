<?php

require_once __DIR__ . '/configs/env.php';
require_once __DIR__ . '/configs/helper.php';

session_start();

$page = (string) ($_GET['page'] ?? 'home');
$routeFile = in_array($page, ['admin', 'admin-accounts', 'admin-account-create', 'admin-products', 'admin-product-create', 'admin-product-edit', 'admin-categories', 'admin-category-create', 'admin-category-edit', 'admin-comments', 'admin-comment-show', 'admin-orders', 'admin-coupons', 'admin-coupon-create', 'admin-coupon-edit'], true)
    ? __DIR__ . '/routes/admin.php'
    : __DIR__ . '/routes/client.php';
$dispatch = require $routeFile;
$dispatch();
