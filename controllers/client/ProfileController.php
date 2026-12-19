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
        require PATH_VIEW_CLIENT . "profile/index.php";
    }

    public function updateProfile(): void
    {
        $sessionUser = $_SESSION["user"] ?? null;
        if (!$sessionUser || empty($sessionUser["user_id"])) {
            header("Location: index.php?page=login");
            exit;
        }

        $userId = (int) $sessionUser["user_id"];
        $profile = $this->users->findById($userId);
        if (!$profile) {
            header("Location: index.php?page=login");
            exit;
        }

        $errors = [];
        $success = "";
        $old = [
            "full_name" => (string) ($profile["full_name"] ?? ""),
            "email" => (string) ($profile["email"] ?? ""),
            "phone" => (string) ($profile["phone"] ?? ""),
            "address" => (string) ($profile["address"] ?? ""),
        ];
        $csrfToken = $_SESSION["csrf_token"] ?? bin2hex(random_bytes(32));
        $_SESSION["csrf_token"] = $csrfToken;

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $submittedToken = (string) ($_POST["csrf_token"] ?? "");
            $old = [
                "full_name" => trim((string) ($_POST["full_name"] ?? "")),
                "email" => trim((string) ($_POST["email"] ?? "")),
                "phone" => trim((string) ($_POST["phone"] ?? "")),
                "address" => trim((string) ($_POST["address"] ?? "")),
            ];

            if (!hash_equals($csrfToken, $submittedToken)) {
                $errors[] = "Phiên đã hết hạn. Vui lòng thử lại.";
            } else {
                if ($old["full_name"] === "" || mb_strlen($old["full_name"]) > 150) {
                    $errors[] = "Vui lòng nhập họ tên (tối đa 150 ký tự).";
                }
                if (!filter_var($old["email"], FILTER_VALIDATE_EMAIL) || mb_strlen($old["email"]) > 191) {
                    $errors[] = "Địa chỉ email chưa hợp lệ.";
                }
                if ($old["phone"] !== "" && !preg_match('/^[0-9+().\s-]{8,20}$/', $old["phone"])) {
                    $errors[] = "Số điện thoại chưa hợp lệ.";
                }
                if (mb_strlen($old["address"]) > 255) {
                    $errors[] = "Địa chỉ tối đa 255 ký tự.";
                }

                if (!$errors) {
                    $existing = $this->users->findByEmail($old["email"]);
                    if ($existing && (int) $existing["user_id"] !== $userId) {
                        $errors[] = "Email này đã được sử dụng bởi tài khoản khác.";
                    }
                }

                if (!$errors) {
                    try {
                        $this->users->updateProfile(
                            $userId,
                            $old["full_name"],
                            $old["email"],
                            $old["phone"],
                            $old["address"],
                        );
                        $_SESSION["user"]["full_name"] = $old["full_name"];
                        $_SESSION["user"]["email"] = mb_strtolower($old["email"]);
                        $profile = $this->users->findById($userId);
                        $success = "Thông tin cá nhân của bạn đã được cập nhật.";
                        $csrfToken = bin2hex(random_bytes(32));
                        $_SESSION["csrf_token"] = $csrfToken;
                    } catch (PDOException $exception) {
                        if ($exception->getCode() === "23000") {
                            $errors[] = "Email này đã được sử dụng bởi tài khoản khác.";
                        } else {
                            $errors[] = "Chưa thể cập nhật thông tin lúc này. Vui lòng thử lại.";
                        }
                    }
                }
            }
        }

        $e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
        require PATH_VIEW_CLIENT . "profile/update.php";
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
                    } elseif (strlen($newPassword) < 4) {
                        $errors[] = "Mật khẩu mới cần có ít nhất 4 ký tự.";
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
        require PATH_VIEW_CLIENT . "profile/password.php";
    }
}
