<?php
/**
 * ============================================================
 * 文件名: system_logs.php
 * 功能描述: 系统日志查看页面
 *   展示管理员操作日志和登录日志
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
$tab = $_GET["tab"] ?? "operation";
$page = max(1, (int)($_GET["page"] ?? 1));
$per_page = 20;
$offset = ($page - 1) * $per_page;

$op_total = 0;
$op_rows = [];
if ($tab === "operation") {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM operation_log");
    $op_total = (int)(mysqli_fetch_assoc($r)["cnt"] ?? 0);
    $sql = "SELECT * FROM operation_log ORDER BY created_at DESC LIMIT $per_page OFFSET $offset";
    $r = mysqli_query($conn, $sql);
    $op_rows = mysqli_fetch_all($r, MYSQLI_ASSOC);
}

$login_total = 0;
$login_rows = [];
if ($tab === "login") {
    $r = mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM login_log");
    $login_total = (int)(mysqli_fetch_assoc($r)["cnt"] ?? 0);
    $sql = "SELECT * FROM login_log ORDER BY attempt_time DESC LIMIT $per_page OFFSET $offset";
    $r = mysqli_query($conn, $sql);
    $login_rows = mysqli_fetch_all($r, MYSQLI_ASSOC);
}

mysqli_close($conn);

$action_labels = [
    "update_profile" => "修改简介",
    "add_project" => "新增项目",
    "edit_project" => "编辑项目",
    "delete_project" => "删除项目",
    "upload_resume" => "上传简历",
    "toggle_active" => "切换简历状态",
    "delete_resume" => "删除简历",
    "toggle_role" => "切换用户角色",
    "delete_user" => "删除用户",
    "change_password" => "修改密码",
    "clean_logs" => "清理日志",
    "register" => "用户注册",
    "avatar_upload" => "更换头像",
    "logout" => "退出登录",
];


$page_title = "系统日志";
require_once __DIR__ . "/../includes/header.php";
?>

<div class="admin-container">
    <div class="card">
        <h2 class="card-title">系统日志</h2>

        <div class="tab-bar" style="margin-bottom:20px;border-bottom:2px solid #e0e0e0;display:flex;">
            <a href="?tab=operation" class="tab-btn" style="display:inline-block;padding:10px 24px;text-decoration:none;color:<?= $tab === "operation" ? "#007bff" : "#666" ?>;font-weight:500;border-bottom:2px solid <?= $tab === "operation" ? "#007bff" : "transparent" ?>;margin-bottom:-2px;transition:all 0.2s;">
                操作日志 <?= $op_total > 0 ? "($op_total)" : "" ?>
            </a>
            <a href="?tab=login" class="tab-btn" style="display:inline-block;padding:10px 24px;text-decoration:none;color:<?= $tab === "login" ? "#007bff" : "#666" ?>;font-weight:500;border-bottom:2px solid <?= $tab === "login" ? "#007bff" : "transparent" ?>;margin-bottom:-2px;transition:all 0.2s;">
                登录日志 <?= $login_total > 0 ? "($login_total)" : "" ?>
            </a>
        </div>

        <?php if ($tab === "operation"): ?>
        <div class="table-responsive">
            <table class="admin-table">
                <thead><tr><th>时间</th><th>操作者</th><th>操作类型</th><th>操作对象</th><th>详情</th><th>IP</th></tr></thead>
                <tbody>
                    <?php if (empty($op_rows)): ?>
                        <tr><td colspan="6" style="text-align:center;color:#999;">暂无操作日志</td></tr>
                    <?php else: ?>
                        <?php foreach ($op_rows as $row): ?>
                        <tr>
                            <td data-label="时间"><?= h($row["created_at"]) ?></td>
                            <td data-label="用户名"><?= h($row["username"]) ?></td>
                            <td data-label="操作类型"><?= h($action_labels[$row["action"]] ?? $row["action"]) ?></td>
                            <td data-label="操作对象"><?= h($row["target_type"] ?: "-") ?></td>
                            <td data-label="详情"><?= h(mb_substr($row["details"] ?? "", 0, 50)) ?></td>
                            <td data-label="IP"><?= h($row["ip_address"]) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php elseif ($tab === "login"): ?>
        <div class="table-responsive">
            <table class="admin-table">
                <thead><tr><th>时间</th><th>用户名</th><th>IP</th><th>结果</th><th>User Agent</th></tr></thead>
                <tbody>
                    <?php if (empty($login_rows)): ?>
                        <tr><td colspan="5" style="text-align:center;color:#999;">暂无登录日志</td></tr>
                    <?php else: ?>
                        <?php foreach ($login_rows as $row): ?>
                        <tr>
                            <td data-label="时间"><?= h($row["attempt_time"]) ?></td>
                            <td data-label="用户名"><?= h($row["username"]) ?></td>
                            <td data-label="IP"><?= h($row["ip_address"]) ?></td>
                            <td data-label="结果"><?php if ($row["success"]): ?><span class="badge badge-success" style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;font-weight:600;background:#d4edda;color:#155724;">成功</span><?php else: ?><span class="badge badge-danger" style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px;font-weight:600;background:#f8d7da;color:#721c24;">失败</span><?php endif; ?></td>
                            <td data-label="User Agent" style="font-size:12px;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= h($row["user_agent"]) ?>"><?= h(mb_substr($row["user_agent"] ?? "", 0, 60)) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <?php $total = $tab === "operation" ? $op_total : $login_total; ?>
        <?php if ($total > $per_page): ?>
        <div class="pagination" style="margin-top:20px;text-align:center;">
            <?php $total_pages = ceil($total / $per_page); ?>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?tab=<?= $tab ?>&page=<?= $i ?>" class="page-btn" style="display:inline-block;padding:4px 10px;margin:2px;border:1px solid #ddd;border-radius:4px;text-decoration:none;<?= $i === $page ? "background:#007bff;color:#fff;" : "" ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
.table-responsive { overflow-x: auto; }
.admin-container { max-width: 1200px; margin: 0 auto; padding: 20px; }
.admin-table { width: 100%; border-collapse: collapse; }
.admin-table th, .admin-table td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; }
.admin-table th { background: #f8f9fa; font-weight: 600; color: #555; }
.admin-table tr:hover { background: #f5f5f5; }
</style>

<?php require_once __DIR__ . "/../includes/footer.php"; ?>