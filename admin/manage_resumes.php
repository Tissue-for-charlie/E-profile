<?php
/**
 * ============================================================
 * 文件名: manage_resumes.php
 * 功能描述: 简历PDF文件管理页面
 *   支持上传多版本简历、切换当前使用的版本、删除旧版本。
 *   求职者可以针对不同岗位准备不同版本的简历。
 *
 * 权限要求: 必须登录
 *
 * 安全措施:
 *   - requireLogin() 确保已登录
 *   - CSRF Token 保护所有操作链接
 *   - Prepared Statement 防止 SQL 注入
 *   - htmlspecialchars 输出转义防 XSS
 *
 * 依赖文件:
 *   - ../config/database.php
 *   - ../includes/auth.php
 *   - ../includes/header.php / footer.php
 * ============================================================
 */

// 引入依赖
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// 必须登录
requireLogin();

// ===== 处理用户操作（设为当前版本 / 删除） =====
// 操作通过 GET 参数传递: ?action=set_active&id=123 或 ?action=delete&id=123
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $target_id = (int)$_GET['id'];
    $user_id = getEffectiveUserId();

    // 验证 CSRF token
    if (!isset($_GET['csrf_token']) || !validateCSRFToken($_GET['csrf_token'])) {
        setFlashMessage('error', '安全验证失败，请重试。');
        header('Location: /admin/manage_resumes.php');
        exit;
    }

    $conn = getDBConnection();

    if ($action === 'set_active') {
        // ===== 设为当前使用的版本 =====
        // 先将该用户所有简历的 is_active 设为 0
        $deact_stmt = mysqli_prepare($conn, "UPDATE resumes SET is_active = 0 WHERE user_id = ?");
        mysqli_stmt_bind_param($deact_stmt, 'i', $user_id);
        mysqli_stmt_execute($deact_stmt);
        mysqli_stmt_close($deact_stmt);

        // 再激活目标简历
        $act_stmt = mysqli_prepare($conn, "UPDATE resumes SET is_active = 1 WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($act_stmt, 'ii', $target_id, $user_id);
        if (mysqli_stmt_execute($act_stmt) && mysqli_stmt_affected_rows($act_stmt) > 0) {
            logAdminAction('toggle_active', 'resume', $target_id, '切换简历');
            setFlashMessage('success', '已切换当前使用的简历版本。');
        }
        mysqli_stmt_close($act_stmt);

    } elseif ($action === 'delete') {
        // ===== 删除简历 =====
        // 先查询文件路径（用于删除磁盘上的文件）
        $stmt = mysqli_prepare($conn, "SELECT file_name, file_path, is_active FROM resumes WHERE id = ? AND user_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, 'ii', $target_id, $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $resume = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if ($resume) {
            // 删除磁盘上的 PDF 文件
            $file_path = __DIR__ . '/../' . ltrim($resume['file_path'], '/');
            if (strpos($resume['file_path'], '/uploads/resumes/') === 0 && file_exists($file_path)) {
                @unlink($file_path);
            }

            // 删除数据库记录
            $delete_stmt = mysqli_prepare($conn, "DELETE FROM resumes WHERE id = ? AND user_id = ?");
            mysqli_stmt_bind_param($delete_stmt, 'ii', $target_id, $user_id);
            mysqli_stmt_execute($delete_stmt);
            mysqli_stmt_close($delete_stmt);

            // 如果删除的是当前激活版本，自动激活最新上传的版本
            if ($resume['is_active']) {
                $auto_stmt = mysqli_prepare($conn,
                    "UPDATE resumes SET is_active = 1 WHERE user_id = ? ORDER BY created_at DESC LIMIT 1"
                );
                mysqli_stmt_bind_param($auto_stmt, 'i', $user_id);
                mysqli_stmt_execute($auto_stmt);
                mysqli_stmt_close($auto_stmt);
            }

            logAdminAction('delete_resume', 'resume', $target_id, h($resume['file_name']));
            setFlashMessage('success', '简历"' . h($resume['file_name']) . '"已删除。');
        }
    }

    mysqli_close($conn);

    // 操作完成后重定向（PRG 模式，防止刷新时重复操作）
    header('Location: /admin/manage_resumes.php');
    exit;
}

// ===== 查询当前用户的所有简历 =====
$conn = getDBConnection();
$user_id = getEffectiveUserId();

$stmt = mysqli_prepare($conn,
    "SELECT id, file_name, file_path, is_active, created_at
     FROM resumes
     WHERE user_id = ?
     ORDER BY created_at DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$resumes = [];
while ($row = mysqli_fetch_assoc($result)) {
    $resumes[] = $row;
}
mysqli_stmt_close($stmt);
mysqli_close($conn);

// 为整个页面生成一个 CSRF Token，上传表单和操作链接共用
// 不能多处调用 generateCSRFToken()，因为每次调用都会覆盖 $_SESSION['csrf_token']
$csrf_token = generateCSRFToken();

// 引入页面头部
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== 页面标题 ===== -->
<h1 style="margin-bottom: var(--spacing-lg);">📄 简历管理</h1>

<!-- ===== 返回按钮 ===== -->
<div class="mb-3">
    <a href="/admin/dashboard.php" class="btn btn-secondary btn-sm">
        ← 返回管理面板
    </a>
</div>

<!-- ===== 上传新简历表单 ===== -->
<div class="card">
    <h2 class="card-title">📤 上传新简历</h2>

    <form action="/admin/save_resume.php" method="post" enctype="multipart/form-data">
        <!-- CSRF 防护：使用页面顶部生成的统一 token -->
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

        <div class="form-group">
            <label for="resume-file">选择 PDF 简历文件</label>
            <div style="display: flex; align-items: center; gap: var(--spacing-sm); flex-wrap: wrap;">
                <input
                    type="file"
                    id="resume-file"
                    name="resume"
                    accept=".pdf"
                    class="form-control"
                    style="flex: 1; min-width: 250px;"
                    required
                >
                <button type="submit" class="btn btn-primary">
                    📤 上传简历
                </button>
            </div>
            <div class="form-help">仅支持 PDF 格式文件，大小不超过 10MB。上传第一个简历时自动设为"当前版本"。</div>
        </div>
    </form>
</div>

<!-- ===== 已有简历列表 ===== -->
<div class="card mt-3">
    <h2 class="card-title">已有简历 (<?php echo count($resumes); ?>)</h2>

    <?php if (empty($resumes)): ?>
        <!-- 没有简历时的空状态 -->
        <div class="empty-state">
            <div class="icon">📄</div>
            <p>暂无简历文件。</p>
            <p style="color: var(--color-text-light);">上传第一份简历后，它将自动显示在公开页面的"简历下载"区域。</p>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>序号</th>
                        <th>文件名</th>
                        <th>状态</th>
                        <th>上传时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // 使用页面顶部生成的统一 CSRF Token（不能在此重新生成，会覆盖 session 中的值）
                    $row_num = 0;
                    ?>
                    <?php foreach ($resumes as $r): ?>
                        <tr>
                            <!-- 顺序编号 -->
                            <td data-label="序号"><?php echo ++$row_num; ?></td>

                            <!-- 文件名 -->
                            <td data-label="文件名">
                                <a href="<?php echo h($r['file_path']); ?>" target="_blank" rel="noopener noreferrer">
                                    📄 <?php echo h($r['file_name']); ?>
                                </a>
                            </td>

                            <!-- 激活状态徽章 -->
                            <td data-label="状态">
                                <?php if ($r['is_active']): ?>
                                    <span style="display: inline-block; padding: 2px 10px; background: #27ae60; color: white; border-radius: 12px; font-size: 12px; font-weight: 600;">
                                        ✅ 当前版本
                                    </span>
                                <?php else: ?>
                                    <span style="display: inline-block; padding: 2px 10px; background: #95a5a6; color: white; border-radius: 12px; font-size: 12px;">
                                        备选版本
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- 上传时间 -->
                            <td data-label="上传时间"><?php echo h($r['created_at']); ?></td>

                            <!-- 操作按钮 -->
                            <td data-label="操作" style="white-space: nowrap;">
                                <?php if (!$r['is_active']): ?>
                                    <!-- 设为当前版本的按钮（仅非激活版本显示） -->
                                    <a
                                        href="?action=set_active&id=<?php echo (int)$r['id']; ?>&csrf_token=<?php echo $csrf_token; ?>"
                                        class="btn btn-primary btn-sm"
                                        onclick="return confirm('确定要将此简历设为当前使用的版本吗？公开页面将展示此版本。')"
                                    >
                                        ⭐ 设为当前版本
                                    </a>
                                <?php endif; ?>

                                <!-- 删除按钮 -->
                                <a
                                    href="?action=delete&id=<?php echo (int)$r['id']; ?>&csrf_token=<?php echo $csrf_token; ?>"
                                    class="btn btn-danger btn-sm"
                                    onclick="return confirm('确定要删除此简历吗？\n\n此操作不可撤销！对应的 PDF 文件也将被永久删除。')"
                                >
                                    🗑 删除
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="form-help" style="margin-top: var(--spacing-md);">
            💡 <strong>提示：</strong>点击 <strong>⭐ 设为当前版本</strong> 可切换公开页面展示的简历。支持上传多个版本的简历应对不同求职场景。
        </div>
    <?php endif; ?>
</div>

<?php
// 引入页面页脚
require_once __DIR__ . '/../includes/footer.php';
