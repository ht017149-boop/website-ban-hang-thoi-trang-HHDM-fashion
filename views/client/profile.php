<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f5f0">
  <title>Thông tin cá nhân | HHDM Fashion</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; background: #f7f5f0; color: #242720; font-family: 'DM Sans', Arial, sans-serif; }
    a { color: inherit; text-decoration: none; }
    .topbar { min-height: 76px; display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 0 max(24px, calc((100% - 1120px) / 2)); background: #fff; border-bottom: 1px solid #e9e7e0; }
    .brand { color: #252820; font: 700 23px 'Playfair Display', Georgia, serif; letter-spacing: .06em; }
    .brand small { display: block; margin-top: 2px; text-align: center; font: 500 8px 'DM Sans', Arial, sans-serif; letter-spacing: .35em; }
    .top-link, .text-link { color: #58644b; font-size: 12px; font-weight: 600; }
    .top-link:hover, .text-link:hover { color: #34402d; }
    .page { width: min(860px, calc(100% - 40px)); margin: 64px auto; }
    .eyebrow { margin: 0 0 12px; color: #7a806f; font-size: 10px; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; }
    h1 { margin: 0; font: 500 clamp(34px, 6vw, 48px)/1.12 'Playfair Display', Georgia, serif; }
    .intro { max-width: 580px; margin: 13px 0 30px; color: #777a72; font-size: 13px; line-height: 1.8; }
    .profile-card { padding: clamp(22px, 5vw, 38px); background: #fff; border: 1px solid #e6e3dc; box-shadow: 0 14px 42px rgba(36, 39, 32, .045); }
    .identity { display: flex; align-items: center; gap: 16px; padding-bottom: 26px; border-bottom: 1px solid #eceae4; }
    .avatar { width: 54px; height: 54px; display: grid; place-items: center; flex: 0 0 auto; border-radius: 50%; background: #e9ece4; color: #58644b; font: 600 23px 'Playfair Display', Georgia, serif; }
    .identity strong { display: block; font-size: 15px; }
    .identity span { display: block; margin-top: 5px; color: #85877f; font-size: 11px; }
    .details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 28px; }
    .detail { min-width: 0; padding: 21px 0 18px; border-bottom: 1px solid #f0eee9; }
    .detail-wide { grid-column: 1 / -1; }
    .detail-label { display: block; margin-bottom: 8px; color: #85877f; font-size: 10px; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; }
    .detail-value { overflow-wrap: anywhere; font-size: 13px; font-weight: 600; }
    .actions { display: flex; align-items: center; flex-wrap: wrap; gap: 18px; margin-top: 27px; }
    .button { min-height: 46px; display: inline-flex; align-items: center; justify-content: center; padding: 0 22px; background: #58644b; color: #fff; font-size: 10px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; transition: background .2s ease; }
    .button:hover { background: #414c38; }
    @media (max-width: 580px) { .topbar { min-height: 66px; padding: 0 18px; } .top-link { font-size: 11px; } .page { margin: 42px auto; } .details { grid-template-columns: 1fr; } .actions { align-items: stretch; flex-direction: column; } .button { width: 100%; } }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="index.php" aria-label="HHDM Fashion trang chủ">HHDM<small>FASHION</small></a>
    <a class="top-link" href="index.php">←&nbsp; Quay về cửa hàng</a>
  </header>
  <main class="page">
    <p class="eyebrow">HHDM ACCOUNT</p>
    <h1>Thông tin cá nhân</h1>
    <p class="intro">Thông tin tài khoản đang được sử dụng tại HHDM Fashion.</p>
    <section class="profile-card" aria-label="Thông tin tài khoản">
      <div class="identity">
        <div class="avatar" aria-hidden="true"><?= $e(mb_strtoupper(mb_substr((string) $profile['full_name'], 0, 1, 'UTF-8'), 'UTF-8')) ?></div>
        <div><strong><?= $e($profile['full_name'] ?? '') ?></strong><span>Tài khoản HHDM Fashion</span></div>
      </div>
      <div class="details">
        <div class="detail"><span class="detail-label">Họ và tên</span><span class="detail-value"><?= $e($profile['full_name'] ?? '') ?></span></div>
        <div class="detail"><span class="detail-label">Email</span><span class="detail-value"><?= $e($profile['email'] ?? '') ?></span></div>
        <div class="detail"><span class="detail-label">Số điện thoại</span><span class="detail-value"><?= $e(($profile['phone'] ?? '') !== '' ? $profile['phone'] : 'Chưa cập nhật') ?></span></div>
        <div class="detail"><span class="detail-label">Mã tài khoản</span><span class="detail-value">#<?= (int) ($profile['user_id'] ?? 0) ?></span></div>
        <div class="detail detail-wide"><span class="detail-label">Địa chỉ</span><span class="detail-value"><?= $e(($profile['address'] ?? '') !== '' ? $profile['address'] : 'Chưa cập nhật') ?></span></div>
      </div>
    </section>
    <div class="actions">
      <a class="button" href="index.php?page=updateprofile">Cập nhật thông tin&nbsp; →</a>
      <a class="text-link" href="index.php">Tiếp tục mua sắm</a>
    </div>
  </main>
</body>
</html>
