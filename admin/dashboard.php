<?php
/**
 * ============================================================
 * 文件名: dashboard.php
 * 功能描述: 管理员控制面板
 *   登录后的管理中心，展示：
 *   1. 统计概览（用户数、资料完成度）
 *   2. 快速操作入口（编辑简介、管理用户）
 *   3. 资料填写状态概览
 *
 * 权限要求: 已登录用户（管理员和普通用户均可访问，
 *           但部分功能仅管理员可见）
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

// 要求必须登录才能访问此页面
requireLogin();

// 获取数据库连接
$conn = getDBConnection();

// ===== 查询统计数据 =====

// 1. 统计总用户数
$result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$total_users = mysqli_fetch_assoc($result)['total'];

// 2. 查询当前用户的 profile 资料（仅激活版本）

$stmt = mysqli_prepare($conn,
    "SELECT p.*, u.full_name, u.avatar_url, u.title, u.intended_position,
            u.gender, u.age, u.location, u.major, u.political_status
     FROM profile p
     JOIN users u ON p.user_id = u.id
     WHERE u.id = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'i', getEffectiveUserId());
mysqli_stmt_execute($stmt);
$profile_result = mysqli_stmt_get_result($stmt);
$profile = mysqli_fetch_assoc($profile_result);
mysqli_stmt_close($stmt);

// 3. 计算资料完整度
// 检查 users + profile 表中所有在公开页展示的字段，计算填写百分比
// 排除 full_name（总是有值，由注册时填入）
$filled_count = 0;
$total_fields = 19;
if ($profile) {
    // users 表字段（8 个）：头衔、头像、性别、年龄、常住地、专业、意向岗位、政治面貌
    // profile 表字段（10 个）：bio、技能、经历、教育、邮箱、电话、GitHub、LinkedIn、求职状态、二维码
    $check_fields = [
        'title',              // 职位/头衔
        'avatar_url',          // 个人头像
        'gender',             // 性别
        'age',                // 年龄
        'location',           // 常住地
        'major',              // 专业
        'intended_position',  // 意向岗位
        'political_status',   // 政治面貌
        'bio',                // 个人简介
        'skills',             // 技能列表
        'experience',         // 工作/项目经历
        'campus_experience',  // 校园经历
        'education',          // 教育背景
        'contact_email',      // 联系邮箱
        'contact_phone',      // 联系电话
        'github_url',         // GitHub 链接
        'linkedin_url',       // LinkedIn 链接
        'job_status',         // 求职状态
        'wechat_qr_url',      // 微信二维码
    ];
    foreach ($check_fields as $field) {
        if (!empty($profile[$field])) {
            $filled_count++;
        }
    }
}
$completeness = $total_fields > 0 ? round(($filled_count / $total_fields) * 100) : 0;

mysqli_close($conn);

// 生成页面级 CSRF Token（仪表盘有多个表单，共享同一 token）
$page_csrf_token = generateCSRFToken();

// 引入页面头部
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== 页面标题 ===== -->
<h1 style="margin-bottom: var(--spacing-lg);">
    📊 管理面板
    <span style="font-size: var(--font-size-sm); color: var(--color-text-light); font-weight: 400;">
        欢迎回来，<?php echo h($_SESSION['full_name'] ?: $_SESSION['username']); ?>
    </span>
</h1>

<!-- ===== 统计概览卡片 ===== -->
<div class="dashboard-grid">
    <!-- 资料完整度卡片 -->
    <div class="stat-card">
        <div class="stat-number"><?php echo $completeness; ?>%</div>
        <div class="stat-label">资料完整度</div>
    </div>

    <!-- 用户总数卡片 -->
    <div class="stat-card">
        <div class="stat-number"><?php echo (int)$total_users; ?></div>
        <div class="stat-label">系统用户总数</div>
    </div>

    <!-- 已填字段数卡片 -->
    <div class="stat-card">
        <div class="stat-number"><?php echo $filled_count; ?>/<?php echo $total_fields; ?></div>
        <div class="stat-label">已填写字段</div>
    </div>

    <!-- 角色卡片 -->
    <div class="stat-card">
        <div class="stat-number" style="font-size: var(--font-size-lg); text-transform: uppercase;">
            <?php echo isAdmin() ? '🔑 Admin' : '👤 User'; ?>
        </div>
        <div class="stat-label">当前角色</div>
    </div>

</div>



<!-- ===== 快速操作按钮 ===== -->
<div class="card">
    <h2 class="card-title">⚡ 快速操作</h2>
    <div class="action-buttons">
        <!-- 编辑个人简介 —— 所有登录用户可见 -->
        <a href="/admin/edit_profile.php" class="btn btn-primary">
            ✏️ 编辑个人简介
        </a>

        <?php if (isAdmin()): ?>
            <!-- 以下按钮仅管理员可见 -->
<a href="/admin/manage_projects.php" class="btn btn-secondary">
                🏆 管理奖项/证书
            </a>
            <a href="/admin/manage_resumes.php" class="btn btn-secondary">
                📄 管理简历PDF
            </a>
        <?php endif; ?>

        <!-- 查看公开页面 -->
        <a href="/index.php" class="btn btn-secondary">
            👁️ 查看公开页面
        </a>

        <!-- 返回登录/注册 -->
        <a href="/login.php?force=1" class="btn btn-secondary">
            🔐 登录页
        </a>
    </div>
</div>


<!-- ===== 系统管理 ===== -->
<div class="card">
    <h2 class="card-title">🔧 系统管理</h2>
    <div class="action-buttons">
        <?php if (isAdmin()): ?>
            <a href="/admin/manage_users.php" class="btn btn-secondary">
                👥 管理用户
            </a>
        
            <a href="/admin/system_logs.php" class="btn btn-secondary">
                📊 系统日志
            </a>
                    <a href="/admin/change_password.php" class="btn btn-secondary">
                🔑 修改密码
            </a>
            <a href="/admin/clean_logs.php" class="btn btn-secondary">
                🗑️ 日志清理
            </a>
        <?php endif; ?>
    </div>
</div>
</div>
<!-- ===== 资料状态详情 ===== -->
<div class="card">
    <h2 class="card-title">📋 资料填写状态</h2>
    <?php if ($completeness < 100): ?>
        <p class="text-muted mb-2">
            ⚠️ 您的个人简介资料尚未填写完整。
            完整的信息能让 HR 更好地了解您。
        </p>
    <?php else: ?>
        <p class="text-muted mb-2" style="color: var(--color-success) !important;">
            ✅ 您的个人简介资料已全部填写完成！
        </p>
    <?php endif; ?>

    <!-- 各字段状态表格 -->
    <div class="table-container">
        <table class="data-table">
            <thead>
                <tr>
                    <th>字段名称</th>
                    <th>填写状态</th>
                    <th>说明</th>
                </tr>
            </thead>
            <tbody>
                <!-- ===== 基本信息（users 表） ===== -->
                <tr><td colspan="3" style="background:#f0f4f8;font-weight:700;text-align:center;">📋 基本信息</td></tr>
                <tr>
                    <td data-label="字段名称">职位/头衔</td>
                    <td data-label="填写状态"><?php echo !empty($profile['title']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">Hero 区域显示的头衔</td>
                </tr>
                <tr>
                    <td data-label="字段名称">个人头像</td>
                    <td data-label="填写状态"><?php echo !empty($profile['avatar_url']) ? '✅ 已上传' : '❌ <span class="text-danger">未上传</span>'; ?></td>
                    <td data-label="说明">圆形头像，Hero 区域展示</td>
                </tr>
                <tr>
                    <td data-label="字段名称">性别</td>
                    <td data-label="填写状态"><?php echo !empty($profile['gender']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">基本信息标签行展示</td>
                </tr>
                <tr>
                    <td data-label="字段名称">年龄</td>
                    <td data-label="填写状态"><?php echo !empty($profile['age']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">基本信息标签行展示</td>
                </tr>
                <tr>
                    <td data-label="字段名称">常住地</td>
                    <td data-label="填写状态"><?php echo !empty($profile['location']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">基本信息标签行展示</td>
                </tr>
                <tr>
                    <td data-label="字段名称">专业</td>
                    <td data-label="填写状态"><?php echo !empty($profile['major']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">基本信息标签行展示</td>
                </tr>
                <tr>
                    <td data-label="字段名称">意向岗位</td>
                    <td data-label="填写状态"><?php echo !empty($profile['intended_position']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">🔵 高亮徽章突出展示，HR 重点关注</td>
                </tr>
                <tr>
                    <td data-label="字段名称">政治面貌</td>
                    <td data-label="填写状态"><?php echo !empty($profile['political_status']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">基本信息标签行展示</td>
                </tr>

                <!-- ===== 简历内容（profile 表） ===== -->
                <tr><td colspan="3" style="background:#f0f4f8;font-weight:700;text-align:center;">📝 简历内容</td></tr>
                <tr>
                    <td data-label="字段名称">个人简介 (Bio)</td>
                    <td data-label="填写状态"><?php echo !empty($profile['bio']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">"关于我"区域，页面核心内容</td>
                </tr>
                <tr>
                    <td data-label="字段名称">技能列表 (Skills)</td>
                    <td data-label="填写状态"><?php echo !empty($profile['skills']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">标签云形式展示的职业技能</td>
                </tr>
                <tr>
                    <td data-label="字段名称">工作经历 (Experience)</td>
                    <td data-label="填写状态"><?php echo !empty($profile['experience']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">时间线样式展示的工作/项目经历</td>
                </tr>
                <tr>
                    <td data-label="字段名称">校园经历 (Campus)</td>
                    <td data-label="填写状态"><?php echo !empty($profile['campus_experience']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">时间线样式展示的校园经历（学生会、社团、竞赛等）</td>
                </tr>
                <tr>
                    <td data-label="字段名称">教育背景 (Education)</td>
                    <td data-label="填写状态"><?php echo !empty($profile['education']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">时间线样式展示的学历信息</td>
                </tr>

                <!-- ===== 联系方式 ===== -->
                <tr><td colspan="3" style="background:#f0f4f8;font-weight:700;text-align:center;">📬 联系方式</td></tr>
                <tr>
                    <td data-label="字段名称">联系邮箱</td>
                    <td data-label="填写状态"><?php echo !empty($profile['contact_email']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">HR 联系您的主要渠道</td>
                </tr>
                <tr>
                    <td data-label="字段名称">联系电话</td>
                    <td data-label="填写状态"><?php echo !empty($profile['contact_phone']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">联系方式区域展示</td>
                </tr>
                <tr>
                    <td data-label="字段名称">GitHub 链接</td>
                    <td data-label="填写状态"><?php echo !empty($profile['github_url']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">代码仓库，展示技术能力</td>
                </tr>
                <tr>
                    <td data-label="字段名称">LinkedIn 链接</td>
                    <td data-label="填写状态"><?php echo !empty($profile['linkedin_url']) ? '✅ 已填写' : '❌ <span class="text-danger">未填写</span>'; ?></td>
                    <td data-label="说明">职业社交平台主页</td>
                </tr>

                <!-- ===== 其他 ===== -->
                <tr><td colspan="3" style="background:#f0f4f8;font-weight:700;text-align:center;">💼 其他</td></tr>
                <tr>
                    <td data-label="字段名称">求职状态</td>
                    <td data-label="填写状态"><?php echo !empty($profile['job_status']) ? '✅ 已设置' : '❌ <span class="text-danger">未设置</span>'; ?></td>
                    <td data-label="说明">左下角固定悬浮气泡，快速标识求职意向</td>
                </tr>
                <tr>
                    <td data-label="字段名称">微信二维码</td>
                    <td data-label="填写状态"><?php echo !empty($profile['wechat_qr_url']) ? '✅ 已上传' : '❌ <span class="text-danger">未上传</span>'; ?></td>
                    <td data-label="说明">左下角固定悬浮二维码，方便 HR 扫码添加</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php
// 引入页面页脚
require_once __DIR__ . '/../includes/footer.php';
