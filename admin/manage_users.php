<?php
/**
 * ============================================================
 * 文件名: manage_users.php
 * 功能描述: 用户管理页面（仅管理员可访问）
 *   展示所有注册用户的列表，管理员可以：
 *   1. 查看所有用户信息（用户名、角色、注册时间）
 *   2. 切换用户角色（admin ↔ user）
 *   3. 删除用户账户
 *
 * 权限要求: 必须是 admin 角色（普通用户访问会被拦截）
 *
 * 两级管理员权限:
 *   - 超级管理员 (username='admin'，系统初始账号): 可管理所有其他用户
 *   - 普通管理员 (被升级的 admin): 仅可管理 role='user' 的普通用户，
 *     不能操作超级管理员或其他管理员
 *
 * 安全措施:
 *   - requireAdmin() 确保仅管理员可访问
 *   - CSRF Token 在所有操作链接中
 *   - Prepared Statement 防止 SQL 注入
 *   - 禁止删除自己（防止管理员误删自己账户）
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

// ==== 权限检查：仅管理员可以访问 ====
requireAdmin();

// ===== 处理用户操作（切换角色 / 删除） =====
// 操作通过 GET 参数传递: ?action=toggle_role&id=123 或 ?action=delete&id=123
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $target_id = (int)$_GET['id'];  // 强制转为整数，防止注入

    // 验证 CSRF token（操作也需要防 CSRF）
    if (!isset($_GET['csrf_token']) || !validateCSRFToken($_GET['csrf_token'])) {
        setFlashMessage('error', '安全验证失败，请重试。');
        header('Location: /admin/manage_users.php');
        exit;
    }

    // 获取数据库连接
    $conn = getDBConnection();

    if ($action === 'toggle_role') {
        // ==== 切换用户角色（admin ↔ user） ====

        // 不能修改自己的角色（防止把自己降级后无法管理）
        if ($target_id == getCurrentUserId()) {
            setFlashMessage('error', '不能修改自己的角色。');
        } else {
            // 先查询当前角色
            $stmt = mysqli_prepare($conn, "SELECT username, role FROM users WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'i', $target_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $target_user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($target_user) {
                // ===== 权限检查 =====
                // 非超级管理员（被升级的 admin）只能管理普通用户
                if (!isSuperAdmin() && $target_user['role'] !== 'user') {
                    setFlashMessage('error', '权限不足：您只能管理普通用户，不能操作其他管理员。');
                } else {
                    // 切换角色: admin → user, user → admin
                    $new_role = ($target_user['role'] === 'admin') ? 'user' : 'admin';

                    // 使用 prepared statement 更新角色
                    $update_stmt = mysqli_prepare($conn, "UPDATE users SET role = ? WHERE id = ?");
                    mysqli_stmt_bind_param($update_stmt, 'si', $new_role, $target_id);
                    mysqli_stmt_execute($update_stmt);
                    mysqli_stmt_close($update_stmt);

                    logAdminAction("toggle_role", "user", $target_id, "切换角色为: " . $new_role . ", 用户名: " . h($target_user["username"]));

                    setFlashMessage('success',
                        '用户 "' . h($target_user['username']) . '" 的角色已切换为: ' . h($new_role)
                    );
                }
            }
        }
    } elseif ($action === 'delete') {
        // ==== 删除用户 ====

        // 防止管理员删除自己
        if ($target_id == getCurrentUserId()) {
            setFlashMessage('error', '不能删除自己的账户。');
        } else {
            // 先查询用户名和角色（用于权限检查和提示消息）
            $stmt = mysqli_prepare($conn, "SELECT username, role FROM users WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, 'i', $target_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $target_user = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            if ($target_user) {
                // ===== 权限检查 =====
                // 非超级管理员只能管理普通用户
                if (!isSuperAdmin() && $target_user['role'] !== 'user') {
                    setFlashMessage('error', '权限不足：您只能管理普通用户，不能操作其他管理员。');
                } else {
                    // 删除用户
                    // 由于 profile 表设置了 ON DELETE CASCADE 外键约束
                    // 删除 users 记录时会自动删除对应的 profile 记录
                    $delete_stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
                    mysqli_stmt_bind_param($delete_stmt, 'i', $target_id);
                    mysqli_stmt_execute($delete_stmt);
                    mysqli_stmt_close($delete_stmt);

                    logAdminAction("delete_user", "user", $target_id, "删除用户: " . h($target_user["username"]));

                    setFlashMessage('success',
                        '用户 "' . h($target_user['username']) . '" 已被删除。'
                    );
                }
            }
        }
    }

    mysqli_close($conn);

    // 操作完成后重定向（PRG 模式: Post-Redirect-Get，防止刷新时重复操作）
    header('Location: /admin/manage_users.php');
    exit;
}

// ===== 查询所有用户列表 =====
$conn = getDBConnection();

// 查询所有用户，按创建时间倒序排列
$result = mysqli_query($conn,
    "SELECT id, username, role, full_name, created_at
     FROM users
     ORDER BY created_at ASC"
);

// 收集所有用户到数组
$users = [];
while ($row = mysqli_fetch_assoc($result)) {
    $users[] = $row;
}

mysqli_close($conn);

// 引入页面头部
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== 页面标题 ===== -->
<h1 style="margin-bottom: var(--spacing-lg);">👥 用户管理</h1>

<!-- ===== 返回按钮 ===== -->
<div class="mb-3">
    <a href="/admin/dashboard.php" class="btn btn-secondary btn-sm">
        ← 返回管理面板
    </a>
</div>

<!-- ===== 用户列表表格 ===== -->
<div class="card">
    <h2 class="card-title">所有用户 (<?php echo count($users); ?>)</h2>

    <?php if (empty($users)): ?>
        <!-- 没有用户时的空状态 -->
        <div class="empty-state">
            <div class="icon">👤</div>
            <p>暂无注册用户。</p>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>序号</th>
                        <th>用户名</th>
                        <th>姓名</th>
                        <th>角色</th>
                        <th>注册时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // 为整个页面生成一个 CSRF Token，所有操作按钮共用
                    // 不能逐个按钮生成，因为 generateCSRFToken() 会覆盖 $_SESSION['csrf_token']
                    $csrf_token = generateCSRFToken();
                    $row_num = 0;  // 顺序编号计数器
                    ?>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <!-- 顺序编号（按注册先后从 1 递增） -->
                            <td data-label="序号"><?php echo ++$row_num; ?></td>

                            <!-- 用户名 -->
                            <td data-label="用户名">
                                <?php echo h($user['username']); ?>
                                <?php if ($user['id'] == getCurrentUserId()): ?>
                                    <!-- 标记当前登录的管理员自己 -->
                                    <span style="color: var(--color-accent); font-size: 12px;">(你)</span>
                                <?php endif; ?>
                            </td>

                            <!-- 姓名 -->
                            <td data-label="姓名">
                                <?php echo !empty($user['full_name']) ? h($user['full_name']) : '<span class="text-muted">未设置</span>'; ?>
                            </td>

                            <!-- 角色徽章 -->
                            <td data-label="角色">
                                <?php if ($user['role'] === 'admin'): ?>
                                    <span style="display: inline-block; padding: 2px 10px; background: #2c3e50; color: white; border-radius: 12px; font-size: 12px; font-weight: 600;">
                                        🔑 Admin
                                    </span>
                                <?php else: ?>
                                    <span style="display: inline-block; padding: 2px 10px; background: #95a5a6; color: white; border-radius: 12px; font-size: 12px;">
                                        👤 User
                                    </span>
                                <?php endif; ?>
                            </td>

                            <!-- 注册时间 -->
                            <td data-label="注册时间">
                                <?php echo h($user['created_at']); ?>
                            </td>

                            <!-- 操作按钮（仅对有权限管理的用户显示） -->
                            <td data-label="操作" style="white-space: nowrap;">
                                <?php
                                // 权限判断：超级管理员可管理所有人（除自己），普通管理员只能管理 role='user' 的用户
                                $can_manage = ($user['id'] != getCurrentUserId())
                                              && (isSuperAdmin() || $user['role'] === 'user');
                                if ($can_manage):
                                ?>

                                    <!-- 切换角色按钮 -->
                                    <a
                                        href="?action=toggle_role&id=<?php echo (int)$user['id']; ?>&csrf_token=<?php echo $csrf_token; ?>"
                                        class="btn btn-secondary btn-sm"
                                        onclick="return confirm('确定要切换用户 &quot;<?php echo h($user['username']); ?>&quot; 的角色吗？')"
                                        title="切换为 <?php echo $user['role'] === 'admin' ? '普通用户' : '管理员'; ?>"
                                    >
                                        <?php echo $user['role'] === 'admin' ? '⬇ 降级' : '⬆ 升级'; ?>
                                    </a>

                                    <!-- 删除用户按钮 -->
                                    <a
                                        href="?action=delete&id=<?php echo (int)$user['id']; ?>&csrf_token=<?php echo $csrf_token; ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('⚠️ 确定要永久删除用户 &quot;<?php echo h($user['username']); ?>&quot; 吗？\n\n此操作不可撤销！该用户的所有数据将被删除。')"
                                        title="永久删除此用户"
                                    >
                                        🗑 删除
                                    </a>
                                <?php else: ?>
                                    <?php if ($user['id'] == getCurrentUserId()): ?>
                                        <!-- 自己的账户不可操作 -->
                                        <span class="text-muted" style="font-size: 12px;">当前账户</span>
                                    <?php else: ?>
                                        <!-- 非超级管理员不能操作其他管理员 -->
                                        <span class="text-muted" style="font-size: 12px;">无权限</span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- ===== 使用说明 ===== -->
<div class="card mt-3">
    <h2 class="card-title">📖 权限说明</h2>
    <ul style="padding-left: 20px; line-height: 2;">
        <li><strong>🔑 超级管理员</strong>（系统初始 admin 账号）：拥有最高权限，可以管理所有用户（升级、降级、删除）。</li>
        <li><strong>🔑 普通管理员</strong>（由超级管理员从 User 升级而来）：只能管理 <strong>User</strong> 角色的普通用户，<span style="color: #e74c3c;">不能操作超级管理员或其他管理员</span>。</li>
        <li><strong>👤 User (普通用户)</strong>：只能浏览公开的个人简介页面，不可编辑。适合给 HR 查看时创建只读账号。</li>
        <li>新注册的用户默认为 <strong>User</strong> 角色，超级管理员可在此页面将其升级为 Admin。</li>
        <li>删除用户会同步删除其关联的个人简介数据（级联删除）。</li>
    </ul>
</div>

<?php
// 引入页面页脚
require_once __DIR__ . '/../includes/footer.php';
