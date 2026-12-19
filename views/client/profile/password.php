<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f5f0">
  <title>Đổi mật khẩu | HHDM Fashion</title>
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
    .page { width: min(680px, calc(100% - 40px)); margin: 64px auto; }
    .eyebrow { margin: 0 0 12px; color: #7a806f; font-size: 10px; font-weight: 700; letter-spacing: .2em; text-transform: uppercase; }
    h1 { margin: 0; font: 500 clamp(34px, 6vw, 48px)/1.12 'Playfair Display', Georgia, serif; }
    .intro { margin: 13px 0 30px; color: #777a72; font-size: 13px; line-height: 1.8; }
    .form-card { padding: clamp(22px, 5vw, 38px); background: #fff; border: 1px solid #e6e3dc; box-shadow: 0 14px 42px rgba(36, 39, 32, .045); }
    .field { margin: 0 0 20px; }
    .field label { display: block; margin-bottom: 8px; color: #474a42; font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
    .field input { width: 100%; height: 49px; padding: 0 13px; border: 1px solid #dcd9d1; border-radius: 0; background: #fff; color: #242720; font: 13px 'DM Sans', Arial, sans-serif; outline: none; }
    .field input:focus { border-color: #58644b; box-shadow: 0 0 0 2px rgba(88, 100, 75, .1); }
    .hint { margin: -8px 0 20px; color: #85877f; font-size: 11px; line-height: 1.6; }
    .submit { width: 100%; min-height: 49px; margin-top: 3px; border: 0; background: #58644b; color: #fff; font: 700 10px 'DM Sans', Arial, sans-serif; letter-spacing: .14em; text-transform: uppercase; cursor: pointer; transition: background .2s ease; }
    .submit:hover { background: #414c38; }
    .notice { margin: 0 0 20px; padding: 13px 15px; font-size: 12px; line-height: 1.7; }
    .notice-error { border: 1px solid #efd0ca; background: #fbefed; color: #8c352d; }
    .notice-success { border: 1px solid #cad9bf; background: #eff5eb; color: #355328; }
    .actions { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-top: 24px; }
    @media (max-width: 580px) { .topbar { min-height: 66px; padding: 0 18px; } .top-link { font-size: 11px; } .page { margin: 42px auto; } .actions { align-items: flex-start; flex-direction: column; } }
  </style>
</head>
<body>
  <header class="topbar">
    <a class="brand" href="index.php" aria-label="HHDM Fashion trang chủ">HHDM<small>FASHION</small></a>
    <a class="top-link" href="index.php">←&nbsp; Quay về cửa hàng</a>
  </header>
  <main class="page">
    <p class="eyebrow">HHDM ACCOUNT</p>
    <h1>Đổi mật khẩu</h1>
    <p class="intro">Nhập mật khẩu hiện tại để xác nhận, sau đó tạo mật khẩu mới cho tài khoản của bạn.</p>
    <section class="form-card" aria-label="Biểu mẫu đổi mật khẩu">
      <?php if ($errors): ?>
        <div class="notice notice-error" role="alert"><?php foreach ($errors as $error): ?><div><?= $e($error) ?></div><?php endforeach; ?></div>
      <?php elseif ($success): ?>
        <div class="notice notice-success" role="status"><?= $e($success) ?></div>
      <?php endif; ?>
      <form method="post" action="index.php?page=rpassword" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <div class="field">
          <label for="current-password">Mật khẩu hiện tại</label>
          <input id="current-password" name="current_password" type="password" autocomplete="current-password" required autofocus>
        </div>
        <div class="field">
          <label for="new-password">Mật khẩu mới</label>
          <input id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="4" required>
        </div>
        <p class="hint">Mật khẩu mới cần có ít nhất 4 ký tự.</p>
        <div class="field">
          <label for="confirm-password">Xác nhận mật khẩu mới</label>
          <input id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="4" required>
        </div>
        <button class="submit" type="submit">Cập nhật mật khẩu&nbsp; →</button>
      </form>
    </section>
    <div class="actions">
      <a class="text-link" href="index.php?page=profile">←&nbsp; Quay lại thông tin cá nhân</a>
      <a class="text-link" href="index.php">Tiếp tục mua sắm</a>
    </div>
  </main>
</body>
</html>
