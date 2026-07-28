<?php
/**
 * ============================================================
 * 文件名: change_password.php
 * 功能描述: 修改密码
 *   提供两种方式：
 *     1. 密保问题重置 - 回答注册时设置的密保问题
 *     2. 管理员直接修改 - 管理员可直接修改任意用户密码
 *   仅管理员可访问
 * ============================================================
 */

require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../includes/auth.php";
requireLogin();

if (!isAdmin()) {
    header("Location: /index.php");
    exit;
}

$conn = getDBConnection();
$message = "";
$msg_type = "";

$tab = $_GET["tab"] ?? "security";
$step = 1;
$security_user = "";
$security_question = "";

// ===== 处理密保问题重置 =====
if ($tab === "security" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    if ($action === "check_user") {
        $username = trim($_POST["username"] ?? "");
        $stmt = mysqli_prepare($conn, "SELECT username, security_question, role FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $r = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($r);
        mysqli_stmt_close($stmt);
        if ($user && !empty($user["security_question"])) {
            // 权限检查：非超级管理员只能重置普通用户的密码
            if (!isSuperAdmin() && !empty($user["role"]) && $user["role"] !== "user") {
                $message = "权限不足：您只能重置普通用户的密码，不能操作其他管理员。";
                $msg_type = "error";
            } else {
                $step = 2;
                $security_user = $user["username"];
                $security_question = $user["security_question"];
            }
        } else {
            $message = $user ? "该用户未设置密保问题。" : "用户不存在。";
            $msg_type = "error";
        }
    } elseif ($action === "verify_answer") {
        $username = trim($_POST["username"] ?? "");
        $answer = trim($_POST["security_answer"] ?? "");
        $new_password = $_POST["new_password"] ?? "";
        $new_password_confirm = $_POST["new_password_confirm"] ?? "";
        $stmt = mysqli_prepare($conn, "SELECT security_question, security_answer, role FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        $r = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($r);
        mysqli_stmt_close($stmt);
        if (!$user) {
            $message = "用户不存在。"; $msg_type = "error";
        } elseif (!isSuperAdmin() && isset($user["role"]) && $user["role"] !== "user") {
            $message = "权限不足：您只能重置普通用户的密码，不能操作其他管理员。";
            $msg_type = "error";
        } elseif (!password_verify($answer, $user["security_answer"])) {
            $message = "密保答案错误。"; $msg_type = "error";
            $step = 2; $security_user = $username; $security_question = $user["security_question"] ?? "";
        } elseif (strlen($new_password) < 6) {
            $message = "新密码长度至少6位。"; $msg_type = "error";
            $step = 2; $security_user = $username; $security_question = $user["security_question"] ?? "";
        } elseif ($new_password !== $new_password_confirm) {
            $message = "两次输入的密码不一致。"; $msg_type = "error";
            $step = 2; $security_user = $username; $security_question = $user["security_question"] ?? "";
        } else {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt2 = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE username = ?");
            mysqli_stmt_bind_param($stmt2, "ss", $hash, $username);
            if (mysqli_stmt_execute($stmt2)) {
                logAdminAction("change_password", "user", null, "密保重置密码: ".$username);
                $message = "用户[".$username."]密码已通过密保问题重置成功！";
                $msg_type = "success"; $step = 3;
            } else {
                $message = "密码更新失败，请稍后重试。"; $msg_type = "error";
            }
            mysqli_stmt_close($stmt2);
        }
    }
}

// ===== 处理管理员直接修改 =====
if ($tab === "direct" && $_SERVER["REQUEST_METHOD"] === "POST") {
    $target_user = trim($_POST["target_user"] ?? "");
    $new_password = $_POST["new_password"] ?? "";
    $new_password_confirm = $_POST["new_password_confirm"] ?? "";
    if (empty($target_user)) {
        $message = "请选择要修改密码的用户。"; $msg_type = "error";
    } elseif (strlen($new_password) < 6) {
        $message = "新密码长度至少6位。"; $msg_type = "error";
    } elseif ($new_password !== $new_password_confirm) {
        $message = "两次输入的密码不一致。"; $msg_type = "error";
    } else {
        // 权限检查：非超级管理员只能修改普通用户的密码
        $perm_stmt = mysqli_prepare($conn, "SELECT role FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($perm_stmt, "s", $target_user);
        mysqli_stmt_execute($perm_stmt);
        $perm_result = mysqli_stmt_get_result($perm_stmt);
        $perm_user = mysqli_fetch_assoc($perm_result);
        mysqli_stmt_close($perm_stmt);

        if ($perm_user && !isSuperAdmin() && $perm_user["role"] !== "user") {
            $message = "权限不足：您只能修改普通用户的密码，不能操作其他管理员。";
            $msg_type = "error";
        } else {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE username = ?");
            mysqli_stmt_bind_param($stmt, "ss", $hash, $target_user);
            if (mysqli_stmt_execute($stmt)) {
                logAdminAction("change_password", "user", null, "管理员直接修改: ".$target_user);
                $message = "用户[".$target_user."]的密码已修改成功！";
                $msg_type = "success";
            } else {
                $message = "密码更新失败，请稍后重试。"; $msg_type = "error";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

$users_list = [];
$r = mysqli_query($conn, "SELECT id, username, role FROM users ORDER BY id");
$users_list = mysqli_fetch_all($r, MYSQLI_ASSOC);
mysqli_close($conn);

$page_title = "修改密码";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="admin-container">
    <div class="card">
        <h2 class="card-title">修改密码</h2>
        <?php if ($message): ?>
            <div class="alert" style="padding:10px 16px;border-radius:6px;margin-bottom:16px;background:<?= $msg_type === "error" ? "#f8d7da" : "#d4edda" ?>;color:<?= $msg_type === "error" ? "#721c24" : "#155724" ?>;">
                <?= h($message) ?>
            </div>
        <?php endif; ?>
        <div class="tab-bar" style="margin-bottom:20px;border-bottom:2px solid #e0e0e0;display:flex;">
            <a href="?tab=security" class="tab-btn" style="display:inline-block;padding:10px 24px;text-decoration:none;color:<?= $tab === "security" ? "#007bff" : "#666" ?>;font-weight:500;border-bottom:2px solid <?= $tab === "security" ? "#007bff" : "transparent" ?>;margin-bottom:-2px;transition:all 0.2s;">密保问题重置</a>
            <a href="?tab=direct" class="tab-btn" style="display:inline-block;padding:10px 24px;text-decoration:none;color:<?= $tab === "direct" ? "#007bff" : "#666" ?>;font-weight:500;border-bottom:2px solid <?= $tab === "direct" ? "#007bff" : "transparent" ?>;margin-bottom:-2px;transition:all 0.2s;">管理员直接修改</a>
        </div>
        <?php if ($tab === "security"): ?>
            <?php if ($step === 1): ?>
                <form method="post" action="?tab=security">
                    <input type="hidden" name="action" value="check_user">
                    <div class="form-group"><label for="username">要重置密码的用户名</label><input type="text" id="username" name="username" class="form-control" required placeholder="请输入用户名"></div>
                    <button type="submit" class="btn btn-primary">下一步</button>
                </form>
            <?php elseif ($step === 2): ?>
                <form method="post" action="?tab=security">
                    <input type="hidden" name="action" value="verify_answer">
                    <input type="hidden" name="username" value="<?= h($security_user) ?>">
                    <div class="form-group"><label>用户名</label><p style="font-size:16px;font-weight:600;"><?= h($security_user) ?></p></div>
                    <div class="form-group"><label>密保问题</label><p style="font-size:15px;background:#f8f9fa;padding:10px 14px;border-radius:6px;"><?= h($security_question) ?></p></div>
                    <div class="form-group"><label for="security_answer">密保答案</label><input type="text" id="security_answer" name="security_answer" class="form-control" required placeholder="请输入您的密保答案"></div>
                    <div class="form-group"><label for="new_password">新密码</label><input type="password" id="new_password" name="new_password" class="form-control" required minlength="6" placeholder="至少6位"></div>
                    <div class="form-group"><label for="new_password_confirm">确认新密码</label><input type="password" id="new_password_confirm" name="new_password_confirm" class="form-control" required placeholder="请再次输入新密码"></div>
                    <button type="submit" class="btn btn-primary">确认重置</button>
                    <a href="?tab=security" class="btn btn-secondary" style="margin-left:8px;">返回</a>
                </form>
            <?php elseif ($step === 3): ?>
                <p style="font-size:16px;">密码已重置成功！</p>
                <a href="?tab=security" class="btn btn-primary" style="margin-top:12px;">继续重置</a>
            <?php endif; ?>
        <?php elseif ($tab === "direct"): ?>
            <form method="post" action="?tab=direct" onsubmit="return confirm('确认修改该用户的密码吗？')">
                <div class="form-group"><label for="target_user">选择用户</label>
                    <select id="target_user" name="target_user" class="form-control" required>
                        <option value="">-- 请选择用户 --</option>
                        <?php foreach ($users_list as $u): ?>
                            <option value="<?= h($u["username"]) ?>"><?= h($u["username"]) ?> (<?= h($u["role"]) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label for="new_password">新密码</label><input type="password" id="new_password" name="new_password" class="form-control" required minlength="6" placeholder="至少6位"></div>
                <div class="form-group"><label for="new_password_confirm">确认新密码</label><input type="password" id="new_password_confirm" name="new_password_confirm" class="form-control" required placeholder="请再次输入新密码"></div>
                <button type="submit" class="btn btn-primary">修改密码</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<style>
.admin-container { max-width: 700px; margin: 0 auto; padding: 20px; }
.form-group { margin-bottom: 16px; }
.form-group label { display: block; font-weight: 600; margin-bottom: 4px; color: #333; }
.form-control { width: 100%; padding: 8px 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; box-sizing: border-box; }
.form-control:focus { border-color: #007bff; outline: none; box-shadow: 0 0 0 2px rgba(0,123,255,0.2); }
.btn { display: inline-block; padding: 8px 20px; border: none; border-radius: 6px; font-size: 14px; cursor: pointer; text-decoration: none; }
.btn-primary { background: #007bff; color: #fff; }
.btn-primary:hover { background: #0056b3; }
.btn-secondary { background: #6c757d; color: #fff; }
.btn-secondary:hover { background: #5a6268; }
</style>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>