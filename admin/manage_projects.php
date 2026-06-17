<?php
/**
 * ============================================================
 * 文件名: manage_projects.php
 * 功能描述: 奖项/证书管理页面
 *   展示当前用户的所有奖项/证书，支持新增、编辑和删除。
 *   竞赛获奖、课程设计、开源项目等均可在此管理。
 *
 * 权限要求: 必须登录
 *
 * 安全措施:
 *   - requireLogin() 确保已登录
 *   - CSRF Token 保护所有操作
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

// ===== 查询当前用户的所有项目 =====
$conn = getDBConnection();
$user_id = getEffectiveUserId();

// 按创建时间倒序排列（最新添加的排前面）
$stmt = mysqli_prepare($conn,
    "SELECT id, title, description, attachment_name, attachment_path, created_at
     FROM projects
     WHERE user_id = ?
     ORDER BY sort_order DESC, created_at DESC"
);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$projects = [];
while ($row = mysqli_fetch_assoc($result)) {
    $projects[] = $row;
}
mysqli_stmt_close($stmt);

// ===== 处理编辑模式：如果 URL 中有 ?edit=ID，则加载该项目数据用于预填表单 =====
$editing_project = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    // 从已查询的 $projects 数组中查找（避免重复查询）
    foreach ($projects as $p) {
        if ((int)$p['id'] === $edit_id) {
            $editing_project = $p;
            break;
        }
    }
}

mysqli_close($conn);

// 为整个页面生成一个 CSRF Token，表单和操作链接共用
// 不能多处调用 generateCSRFToken()，因为每次调用都会覆盖 $_SESSION['csrf_token']
$csrf_token = generateCSRFToken();

// 引入页面头部
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== 页面标题 ===== -->
<h1 style="margin-bottom: var(--spacing-lg);">🏆 奖项与证书管理</h1>

<!-- ===== 返回按钮 ===== -->
<div class="mb-3">
    <a href="/admin/dashboard.php" class="btn btn-secondary btn-sm">
        ← 返回管理面板
    </a>
</div>

<!-- ===== 新增/编辑表单 ===== -->
<div class="card">
    <h2 class="card-title">
        <?php echo $editing_project ? '✏️ 编辑项目' : '➕ 新增项目'; ?>
    </h2>

    <!--
        表单提交到 save_project.php
        enctype="multipart/form-data" 是必须的，因为支持文件上传
    -->
    <form action="/admin/save_project.php" method="post" enctype="multipart/form-data">
        <!-- CSRF 防护：使用页面顶部生成的统一 token -->
        <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">

        <!-- 隐藏域：项目ID（0 表示新增，>0 表示编辑） -->
        <input type="hidden" name="project_id" value="<?php echo $editing_project ? (int)$editing_project['id'] : '0'; ?>">

        <!-- 奖项标题 -->
        <div class="form-group">
            <label for="project-title">奖项名称 *</label>
            <input
                type="text"
                id="project-title"
                name="title"
                class="form-control"
                value="<?php echo $editing_project ? h($editing_project['title']) : ''; ?>"
                placeholder="例如：全国大学生数学建模竞赛一等奖"
                maxlength="200"
                required
            >
        </div>

        <!-- 奖项描述 -->
        <div class="form-group">
            <label for="project-desc">奖项描述</label>
            <textarea
                id="project-desc"
                name="description"
                class="form-control"
                rows="4"
                placeholder="描述这个奖项或证书的内容、收获等..."
            ><?php echo $editing_project ? h($editing_project['description']) : ''; ?></textarea>
            <div class="form-help">可选。支持多行文本描述。</div>
        </div>

        <!-- 附件上传 -->
        <div class="form-group">
            <label for="attachment-file">附件（图片 / PDF / 文档 / 压缩包）</label>
            <div style="display: flex; align-items: center; gap: var(--spacing-sm); flex-wrap: wrap;">
                <input
                    type="file"
                    id="attachment-file"
                    name="attachment"
                    class="form-control"
                    style="flex: 1; min-width: 250px;"
                    onchange="previewAttachment(this)"
                >
                <span class="form-help" id="attachment-file-name">
                    <?php if ($editing_project && !empty($editing_project['attachment_name'])): ?>
                        当前附件: <?php echo h($editing_project['attachment_name']); ?>
                    <?php else: ?>
                        未选择文件
                    <?php endif; ?>
                </span>
            </div>
            <div class="form-help">
                支持图片（JPG/PNG/GIF/WebP）、PDF、Word（DOC/DOCX）、压缩包（ZIP/RAR），大小不超过 10MB。
                <?php if ($editing_project && !empty($editing_project['attachment_name'])): ?>
                    <br>如需替换附件，重新选择文件即可；如需删除附件，请勾选下方复选框。
                    <br><label style="margin-top: 4px; display: inline-block; color: var(--color-error);">
                        <input type="checkbox" name="remove_attachment" value="1">
                        删除当前附件
                    </label>
                <?php endif; ?>
            </div>
        </div>

        <!-- 操作按钮 -->
        <div class="form-group" style="margin-top: var(--spacing-lg); display: flex; gap: var(--spacing-md); flex-wrap: wrap;">
            <button type="submit" class="btn btn-primary">
                <?php echo $editing_project ? '💾 更新奖项' : '➕ 添加奖项'; ?>
            </button>
            <?php if ($editing_project): ?>
                <a href="/admin/manage_projects.php" class="btn btn-secondary">取消编辑</a>
                <!-- 编辑模式下的删除按钮 -->
                <button type="submit" name="action" value="delete" class="btn btn-danger"
                        onclick="return confirm('确定要删除奖项 &quot;<?php echo h($editing_project['title']); ?>&quot; 吗？\n\n此操作不可撤销！附件文件也将被删除。')">
                    🗑️ 删除此奖项
                </button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- ===== 已有项目列表 ===== -->
<div class="card mt-3">
    <h2 class="card-title">已有奖项 (<?php echo count($projects); ?>)</h2>

    <?php if (empty($projects)): ?>
        <!-- 没有项目时的空状态 -->
        <div class="empty-state">
            <div class="icon">🏆</div>
            <p>暂无奖项或证书记录。</p>
            <p style="color: var(--color-text-light);">在上方表单中添加第一条奖项记录吧。</p>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>序号</th>
                        <th>标题</th>
                        <th>附件</th>
                        <th>创建时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // 使用页面顶部生成的统一 CSRF Token（不能在此重新生成，会覆盖 session 中的值）
                    $row_num = 0;
                    ?>
                    <?php foreach ($projects as $proj): ?>
                        <tr>
                            <!-- 顺序编号 -->
                            <td data-label="序号"><?php echo ++$row_num; ?></td>

                            <!-- 奖项标题 -->
                            <td data-label="标题">
                                <strong><?php echo h($proj['title']); ?></strong>
                                <?php if (!empty($proj['description'])): ?>
                                    <br><small class="text-muted"><?php echo h(mb_substr($proj['description'], 0, 50, 'UTF-8')); ?><?php echo mb_strlen($proj['description'], 'UTF-8') > 50 ? '...' : ''; ?></small>
                                <?php endif; ?>
                            </td>

                            <!-- 附件信息 -->
                            <td data-label="附件">
                                <?php if (!empty($proj['attachment_name'])): ?>
                                    <a href="<?php echo h($proj['attachment_path']); ?>" target="_blank" rel="noopener noreferrer">
                                        📎 <?php echo h($proj['attachment_name']); ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">无</span>
                                <?php endif; ?>
                            </td>

                            <!-- 创建时间 -->
                            <td data-label="创建时间"><?php echo h($proj['created_at']); ?></td>

                            <!-- 操作按钮 -->
                            <td data-label="操作" style="white-space: nowrap;">
                                <a href="?edit=<?php echo (int)$proj['id']; ?>" class="btn btn-secondary btn-sm">
                                    ✏️ 编辑
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php
// 引入页面页脚
require_once __DIR__ . '/../includes/footer.php';
