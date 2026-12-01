<?php

require_once PATH_MODEL . "UserModel.php";

class ProfileController
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function handle(): void
    {
        $sessionUser = $_SESSION["user"] ?? null;
        if (!$sessionUser || empty($sessionUser["user_id"])) {
            header("Location: index.php?page=login");
            exit;
        }

        $profile = $this->users->findById((int) $sessionUser["user_id"]);
        if (!$profile) {
            header("Location: index.php?page=login");
            exit;
        }

        $e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
        require PATH_VIEW_CLIENT . "profile.php";
    }

    public function changePassword(): void
    {
        $sessionUser = $_SESSION["user"] ?? null;
        if (!$sessionUser || empty($sessionUser["user_id"])) {
            header("Location: index.php?page=login");
            exit;
        }

        $profile = $this->users->findById((int) $sessionUser["user_id"]);
        if (!$profile) {
            header("Location: index.php?page=login");
            exit;
        }

        $errors = [];
        $success = "";
        $csrfToken = $_SESSION["csrf_token"] ?? bin2hex(random_bytes(32));
        $_SESSION["csrf_token"] = $csrfToken;

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $submittedToken = (string) ($_POST["csrf_token"] ?? "");
            if (!hash_equals($csrfToken, $submittedToken)) {
                $errors[] = "Phiên đã hết hạn. Vui lòng thử lại.";
            } else {
                $currentPassword = (string) ($_POST["current_password"] ?? "");
                $newPassword = (string) ($_POST["new_password"] ?? "");
                $confirmPassword = (string) ($_POST["confirm_password"] ?? "");

                if ($currentPassword === "" || $newPassword === "" || $confirmPassword === "") {
                    $errors[] = "Vui lòng điền đầy đủ các trường.";
                } else {
                    $account = $this->users->findByEmail((string) ($sessionUser["email"] ?? ""));
                    if (
                        !$account ||
                        (int) $account["user_id"] !== (int) $sessionUser["user_id"] ||
                        !password_verify($currentPassword, (string) ($account["password"] ?? ""))
                    ) {
                        $errors[] = "Mật khẩu hiện tại không đúng.";
                    } elseif (strlen($newPassword) < 8) {
                        $errors[] = "Mật khẩu mới cần có ít nhất 8 ký tự.";
                    } elseif ($newPassword === $currentPassword) {
                        $errors[] = "Mật khẩu mới cần khác mật khẩu hiện tại.";
                    } elseif ($newPassword !== $confirmPassword) {
                        $errors[] = "Mật khẩu mới và xác nhận không khớp.";
                    } else {
                        try {
                            $this->users->updatePasswordHash((int) $sessionUser["user_id"], $newPassword);
                            $success = "Mật khẩu của bạn đã được thay đổi thành công.";
                            $csrfToken = bin2hex(random_bytes(32));
                            $_SESSION["csrf_token"] = $csrfToken;
                        } catch (PDOException $exception) {
                            $errors[] = "Chưa thể cập nhật mật khẩu lúc này. Vui lòng thử lại.";
                        }
                    }
                }
            }
        }

        $e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
        require PATH_VIEW_CLIENT . "rpassword.php";
    }
}
