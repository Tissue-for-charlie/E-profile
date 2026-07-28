<?php
/**
 * ============================================================
 * 文件名: clean_logs.php
 * 功能描述: 日志清理与恢复
 *   一键清理 30 天前的操作日志和登录日志
 *   超级管理员（用户ID=1）可清理并支持恢复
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

$is_super_admin = ($_SESSION["user_id"] ?? 0) == 1;

$conn = getDBConnection();
$message = "";
$msg_type = "";

// ===== 处理恢复操作 =====
$restore_result = "";
if ($is_super_admin && isset($_GET["restore"])) {
    $backup_file = basename($_GET["restore"]);
    $backup_path = __DIR__ . "/backups/" . $backup_file;
    if (file_exists($backup_path) && str_ends_with($backup_file, ".json")) {
        $json = file_get_contents($backup_path);
        $data = json_decode($json, true);
        if ($data && isset($data["type"]) && isset($data["rows"])) {
            $restored = 0;
            $table = $data["type"] === "login" ? "login_log" : "operation_log";
            foreach ($data["rows"] as $row) {
                $columns = implode(", ", array_keys($row));
                $placeholders = implode(", ", array_fill(0, count($row), "?"));
                $values = array_values($row);
                $types = str_repeat("s", count($values));
                $stmt = mysqli_prepare($conn, "INSERT INTO $table ($columns) VALUES ($placeholders)");
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, $types, ...$values);
                    if (mysqli_stmt_execute($stmt)) $restored++;
                    mysqli_stmt_close($stmt);
                }
            }
            $restore_result = "已恢复 ".$restored." 条记录到 ".($data["type"] === "login" ? "登录日志" : "操作日志");
            logAdminAction("restore_logs", "system", null, "恢复备份: ".$backup_file." (".$restored."条)");
        } else {
            $restore_result = "备份文件格式错误。";
        }
    } else {
        $restore_result = "备份文件不存在或无效。";
    }
}

// ===== 获取统计 =====
$login_count = 0; $op_count = 0;
$login_old_count = 0; $op_old_count = 0;

$r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM login_log");
if ($r) $login_count = (int)(mysqli_fetch_assoc($r)["cnt"]);
$r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM operation_log");
if ($r) $op_count = (int)(mysqli_fetch_assoc($r)["cnt"]);

$r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM login_log WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY)");
if ($r) $login_old_count = (int)(mysqli_fetch_assoc($r)["cnt"]);
$r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM operation_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
if ($r) $op_old_count = (int)(mysqli_fetch_assoc($r)["cnt"]);

// ===== 处理清理 =====
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["clean"])) {
    $target = $_POST["clean"];
    $deleted_login = 0; $deleted_op = 0;

    // 备份（仅超级管理员）
    if ($is_super_admin) {
        $backup_dir = __DIR__ . "/backups";
        if (!is_dir($backup_dir)) mkdir($backup_dir, 0755, true);

        if ($target === "login" || $target === "all") {
            $r = mysqli_query($conn, "SELECT * FROM login_log WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $rows = mysqli_fetch_all($r, MYSQLI_ASSOC);
            if (!empty($rows)) {
                $backup_data = json_encode(["type" => "login", "rows" => $rows, "time" => date("Y-m-d H:i:s")], JSON_UNESCAPED_UNICODE);
                file_put_contents($backup_dir . "/login_backup_" . date("Ymd_His") . ".json", $backup_data);
            }
        }
        if ($target === "operation" || $target === "all") {
            $r = mysqli_query($conn, "SELECT * FROM operation_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
            $rows = mysqli_fetch_all($r, MYSQLI_ASSOC);
            if (!empty($rows)) {
                $backup_data = json_encode(["type" => "operation", "rows" => $rows, "time" => date("Y-m-d H:i:s")], JSON_UNESCAPED_UNICODE);
                file_put_contents($backup_dir . "/operation_backup_" . date("Ymd_His") . ".json", $backup_data);
            }
        }
    }

    if ($target === "login" || $target === "all") {
        $stmt = mysqli_prepare($conn, "DELETE FROM login_log WHERE attempt_time < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        mysqli_stmt_execute($stmt);
        $deleted_login = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
    }
    if ($target === "operation" || $target === "all") {
        $stmt = mysqli_prepare($conn, "DELETE FROM operation_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        mysqli_stmt_execute($stmt);
        $deleted_op = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
    }

    if ($target === "all") {
        logAdminAction("clean_logs", "system", null, "清理30天前日志: 登录 ".$deleted_login." 条, 操作 ".$deleted_op." 条");
    }

    $message = "清理完成！";
    $pieces = [];
    if ($deleted_login > 0) $pieces[] = "登录日志 ".$deleted_login." 条";
    if ($deleted_op > 0) $pieces[] = "操作日志 ".$deleted_op." 条";
    if ($pieces) $message .= " 删除了 ".implode("、", $pieces);
    else $message .= " 没有需要清理的日志。";
    $msg_type = "success";

    $r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM login_log");
    if ($r) $login_count = (int)(mysqli_fetch_assoc($r)["cnt"]);
    $r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM operation_log");
    if ($r) $op_count = (int)(mysqli_fetch_assoc($r)["cnt"]);
}


// Auto-clean backups older than 30 days
if ($is_super_admin) {
    $backup_dir = __DIR__ . "/backups";
    if (is_dir($backup_dir)) {
        $all_files = scandir($backup_dir);
        foreach ($all_files as $f) {
            $fpath = $backup_dir . "/" . $f;
            if (is_file($fpath) && time() - filemtime($fpath) > 30 * 24 * 3600) {
                @unlink($fpath);
            }
        }
    }
}

// Get backup list
// （仅超级管理员）
$backups = [];
if ($is_super_admin) {
    $backup_dir = __DIR__ . "/backups";
    if (is_dir($backup_dir)) {
        $files = scandir($backup_dir, SCANDIR_SORT_DESCENDING);
        foreach ($files as $f) {
            if (str_ends_with($f, ".json")) {
                $fpath = $backup_dir . "/" . $f;
                $backups[] = ["file" => $f, "size" => filesize($fpath), "time" => date("Y-m-d H:i:s", filemtime($fpath))];
            }
        }
    }
}

mysqli_close($conn);

$page_title = "日志清理";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="admin-container">
    <div class="card">
        <h2 class="card-title">日志清理</h2>

        <p style="color:#666;margin-bottom:20px;">清理 30 天前的旧日志，释放数据库空间。已自动备份并记录到操作日志。</p>

        <?php if ($message): ?>
            <div class="alert" style="padding:10px 16px;border-radius:6px;margin-bottom:16px;background:<?= $msg_type === "error" ? "#f8d7da" : "#d4edda" ?>;color:<?= $msg_type === "error" ? "#721c24" : "#155724" ?>;">
                <?= h($message) ?>
            </div>
        <?php endif; ?>

        <?php if ($restore_result): ?>
            <div class="alert" style="padding:10px 16px;border-radius:6px;margin-bottom:16px;background:#cce5ff;color:#004085;">
                <?= h($restore_result) ?>
            </div>
        <?php endif; ?>

        <div style="display:flex;gap:16px;margin-bottom:24px;">
            <div style="flex:1;padding:16px;border:1px solid #e0e0e0;border-radius:8px;text-align:center;">
                <div style="font-size:28px;font-weight:700;color:#007bff;"><?= $login_count ?></div>
                <div style="font-size:13px;color:#999;">当前登录日志总数</div>
                <?php if ($login_old_count > 0): ?>
                    <div style="font-size:12px;color:#dc3545;margin-top:4px;">可清理 <?= $login_old_count ?> 条</div>
                <?php else: ?>
                    <div style="font-size:12px;color:#28a745;margin-top:4px;">无需清理</div>
                <?php endif; ?>
            </div>
            <div style="flex:1;padding:16px;border:1px solid #e0e0e0;border-radius:8px;text-align:center;">
                <div style="font-size:28px;font-weight:700;color:#007bff;"><?= $op_count ?></div>
                <div style="font-size:13px;color:#999;">当前操作日志总数</div>
                <?php if ($op_old_count > 0): ?>
                    <div style="font-size:12px;color:#dc3545;margin-top:4px;">可清理 <?= $op_old_count ?> 条</div>
                <?php else: ?>
                    <div style="font-size:12px;color:#28a745;margin-top:4px;">无需清理</div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($is_super_admin): ?>
        <form method="post" onsubmit="return confirm('确认清理 30 天前的日志吗？清理前将自动备份。')">
            <?php if ($login_old_count > 0 || $op_old_count > 0): ?>
                <?php if ($login_old_count > 0): ?>
                    <button type="submit" name="clean" value="login" class="btn btn-secondary" style="margin-right:8px;">清理登录日志</button>
                <?php endif; ?>
                <?php if ($op_old_count > 0): ?>
                    <button type="submit" name="clean" value="operation" class="btn btn-secondary" style="margin-right:8px;">清理操作日志</button>
                <?php endif; ?>
                <button type="submit" name="clean" value="all" class="btn btn-danger" style="background:#dc3545;color:#fff;border:none;padding:8px 20px;border-radius:6px;cursor:pointer;">清理全部旧日志</button>
            <?php else: ?>
                <p style="color:#28a745;font-weight:600;">暂无需要清理的日志</p>
            <?php endif; ?>
        </form>
        <?php else: ?>
            <p style="color:#6c757d;">仅超级管理员可执行日志清理操作。</p>
        <?php endif; ?>
    </div>

    <?php if ($is_super_admin && !empty($backups)): ?>
    <div class="card" style="margin-top:20px;">
        <h2 class="card-title">备份记录</h2>
        <p style="color:#666;margin-bottom:16px;">以下是清理前自动生成的备份文件，点击恢复可将数据重新导入。</p>
        <table class="admin-table" style="width:100%;border-collapse:collapse;">
            <thead><tr><th style="text-align:left;padding:8px 12px;background:#f8f9fa;">文件名</th><th style="text-align:left;padding:8px 12px;background:#f8f9fa;">时间</th><th style="text-align:right;padding:8px 12px;background:#f8f9fa;">大小</th><th style="text-align:center;padding:8px 12px;background:#f8f9fa;">操作</th></tr></thead>
            <tbody>
                <?php foreach ($backups as $b): ?>
                <tr>
                    <td style="padding:8px 12px;font-size:13px;"><?= h($b["file"]) ?></td>
                    <td style="padding:8px 12px;font-size:13px;"><?= h($b["time"]) ?></td>
                    <td style="padding:8px 12px;font-size:13px;text-align:right;"><?= round($b["size"] / 1024, 1) ?> KB</td>
                    <td style="padding:8px 12px;text-align:center;">
                        <a href="?restore=<?= urlencode($b["file"]) ?>" class="btn btn-sm" style="display:inline-block;padding:4px 12px;background:#28a745;color:#fff;border-radius:4px;text-decoration:none;font-size:13px;" onclick="return confirm('确认恢复此备份？')">恢复</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<style>
.admin-container { max-width: 800px; margin: 0 auto; padding: 20px; }
.btn { display:inline-block; padding:8px 20px; border:none; border-radius:6px; font-size:14px; cursor:pointer; }
.btn-secondary { background:#6c757d; color:#fff; }
.btn-secondary:hover { background:#5a6268; }
.btn-danger:hover { background:#c82333; }
</style>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>