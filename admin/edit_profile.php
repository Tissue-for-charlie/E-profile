<?php
/**
 * ============================================================
 * 文件名: edit_profile.php
 * 功能描述: 编辑个人简介信息
 *   展示一个预填好的表单，用户可修改个人简介的各项内容。
 *   表单提交到 save_profile.php 处理保存。
 *
 * 权限要求: 必须登录（所有角色均可编辑自己的资料，但实际应用中
 *           管理员编辑的是主展示资料，普通用户只读）
 *
 * 安全措施:
 *   - 登录验证
 *   - CSRF Token
 *   - 表单内容使用 htmlspecialchars 转义，防止 XSS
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

// 获取数据库连接
$conn = getDBConnection();

// ===== 查询 profile 数据（含头像和 users 表基本字段） =====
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
$result = mysqli_stmt_get_result($stmt);
$profile = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// 如果没有激活的 profile 记录（极端情况），设置默认空值
if (!$profile) {
    $profile = [
        'full_name'          => $_SESSION['full_name'] ?? '',
        'title'              => '',        // 头衔
        'avatar_url'         => '',
        'bio'                => '',
        'skills'             => '',
        'experience'         => '',
        'campus_experience'  => '',
        'education'          => '',
        'contact_email'      => '',
        'contact_phone'      => '',
        'github_url'         => '',
        'linkedin_url'       => '',
        'job_status'         => '',        // 求职状态，默认为空
        'wechat_qr_url'      => '',        // 微信二维码路径
        'gender'             => '',        // 性别（男/女/其他）
        'age'                => '',        // 年龄
        'location'           => '',        // 常住地
        'major'              => '',        // 专业
        'intended_position'  => '',        // 意向岗位
        'political_status'   => '',        // 政治面貌
    ];
}

// 获取当前头像路径（用于预览和保留）
$current_avatar = $profile['avatar_url'] ?? '';
$avatar_preview = '';
$has_avatar = false;
if (!empty($current_avatar)) {
    $has_avatar = true;
    $avatar_preview = h($current_avatar);
}

// ===== 生成 CSRF Token =====
$page_csrf_token = generateCSRFToken();

mysqli_close($conn);

// 引入页面头部
require_once __DIR__ . '/../includes/header.php';
?>

<!-- ===== 页面标题 ===== -->
<h1 style="margin-bottom: var(--spacing-lg);">✏️ 编辑个人简介</h1>

<!-- ===== 编辑表单 ===== -->
<div class="card">
    <!--
        表单提交到 save_profile.php
        method="post" —— 数据量大，且包含敏感操作，必须用 POST
    -->
    <form action="/admin/save_profile.php" method="post" enctype="multipart/form-data" onsubmit="return confirm('确定要保存修改吗？')">
        <!-- CSRF 防护：隐藏的 Token 字段 -->
        <input type="hidden" name="csrf_token" value="<?php echo $page_csrf_token; ?>">

        <!-- ===== 头像上传区域 ===== -->
        <h2 class="card-title">📷 个人头像</h2>

        <div class="avatar-upload-section">
            <!-- 头像预览区 -->
            <div class="avatar-preview-container">
                <?php if ($has_avatar): ?>
                    <img
                        id="avatar-preview"
                        class="avatar-preview-img"
                        src="<?php echo $avatar_preview; ?>"
                        alt="当前头像"
                    >
                    <div class="avatar-preview-placeholder-inline" id="avatar-placeholder" style="display:none;">
                        <?php echo h(mb_substr($profile['full_name'] ?: $_SESSION['username'], 0, 1, 'UTF-8')); ?>
                    </div>
                <?php else: ?>
                    <div class="avatar-preview-placeholder-inline" id="avatar-placeholder">
                        <?php echo h(mb_substr($profile['full_name'] ?: $_SESSION['username'], 0, 1, 'UTF-8')); ?>
                    </div>
                    <img id="avatar-preview" class="avatar-preview-img" src="" alt="头像预览" style="display:none;">
                <?php endif; ?>
            </div>

            <!-- 上传控件 -->
            <div class="avatar-upload-controls">
                <label for="avatar-file" class="btn btn-secondary btn-sm avatar-upload-btn">
                    📁 选择图片
                </label>
                <input
                    type="file"
                    id="avatar-file"
                    name="avatar"
                    accept="image/jpeg,image/png,image/gif,image/webp"
                    style="display:none;"
                    onchange="previewAvatar(this)"
                >
                <span class="form-help" id="avatar-file-name">未选择文件</span>
                <?php if ($has_avatar): ?>
                    <button
                        type="button"
                        class="btn btn-danger btn-sm"
                        onclick="removeAvatar()"
                        title="删除当前头像，恢复默认"
                    >
                        🗑️ 移除头像
                    </button>
                <?php endif; ?>
            </div>

            <!-- 隐藏域：当前头像路径 & 是否移除头像标记 -->
            <input type="hidden" name="current_avatar" id="current-avatar" value="<?php echo $avatar_preview; ?>">
            <input type="hidden" name="remove_avatar" id="remove-avatar-flag" value="0">

            <div class="form-help" style="margin-top:4px;">
                支持 JPG / PNG / GIF / WebP 格式，文件大小不超过 2MB。建议上传正方形图片。
            </div>
        </div>

        <!-- ===== 基本信息区域 ===== -->
        <h2 class="card-title">基本信息</h2>

        <!-- 全名 -->
        <div class="form-group">
            <label for="full_name">姓名</label>
            <input
                type="text"
                id="full_name"
                name="full_name"
                class="form-control"
                value="<?php echo h($profile['full_name']); ?>"
                placeholder="例如：张三"
                maxlength="50"
            >
        </div>

        <!-- 头衔/职位 -->
        <div class="form-group">
            <label for="title">职位/头衔</label>
            <input
                type="text"
                id="title"
                name="title"
                class="form-control"
                value="<?php echo h($profile['title']); ?>"
                placeholder="例如：全栈开发工程师"
                maxlength="100"
            >
            <div class="form-help">您的职位或头衔，将在公开页面的 Hero 区域显示。</div>
        </div>

        <!-- ===== 基本信息补充：性别、年龄、常住地、专业、意向岗位、政治面貌 ===== -->
        <h2 class="card-title mt-3">📋 基本信息补充</h2>

        <!-- 第一行：性别 + 年龄 + 常住地 -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: var(--spacing-md);">
            <!-- 性别：下拉选择 -->
            <div class="form-group">
                <label for="gender">性别</label>
                <select id="gender" name="gender" class="form-control">
                    <option value="" <?php echo empty($profile['gender']) ? 'selected' : ''; ?>>-- 不选择 --</option>
                    <option value="男" <?php echo (isset($profile['gender']) && $profile['gender'] === '男') ? 'selected' : ''; ?>>男</option>
                    <option value="女" <?php echo (isset($profile['gender']) && $profile['gender'] === '女') ? 'selected' : ''; ?>>女</option>
                    <option value="其他" <?php echo (isset($profile['gender']) && $profile['gender'] === '其他') ? 'selected' : ''; ?>>其他</option>
                </select>
            </div>

            <!-- 年龄：数字输入 -->
            <div class="form-group">
                <label for="age">年龄</label>
                <input
                    type="number"
                    id="age"
                    name="age"
                    class="form-control"
                    value="<?php echo h($profile['age']); ?>"
                    placeholder="例如：22"
                    min="1"
                    max="150"
                >
            </div>

            <!-- 常住地：文本输入 -->
            <div class="form-group">
                <label for="location">常住地</label>
                <input
                    type="text"
                    id="location"
                    name="location"
                    class="form-control"
                    value="<?php echo h($profile['location']); ?>"
                    placeholder="例如：北京"
                    maxlength="100"
                >
            </div>
        </div>

        <!-- 第二行：专业 + 政治面貌 -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: var(--spacing-md);">
            <!-- 专业：文本输入 -->
            <div class="form-group">
                <label for="major">专业</label>
                <input
                    type="text"
                    id="major"
                    name="major"
                    class="form-control"
                    value="<?php echo h($profile['major']); ?>"
                    placeholder="例如：计算机科学与技术"
                    maxlength="100"
                >
            </div>

            <!-- 政治面貌：下拉选择 -->
            <div class="form-group">
                <label for="political_status">政治面貌</label>
                <select id="political_status" name="political_status" class="form-control">
                    <option value="" <?php echo empty($profile['political_status']) ? 'selected' : ''; ?>>-- 不选择 --</option>
                    <option value="中共党员" <?php echo (isset($profile['political_status']) && $profile['political_status'] === '中共党员') ? 'selected' : ''; ?>>中共党员</option>
                    <option value="中共预备党员" <?php echo (isset($profile['political_status']) && $profile['political_status'] === '中共预备党员') ? 'selected' : ''; ?>>中共预备党员</option>
                    <option value="共青团员" <?php echo (isset($profile['political_status']) && $profile['political_status'] === '共青团员') ? 'selected' : ''; ?>>共青团员</option>
                    <option value="群众" <?php echo (isset($profile['political_status']) && $profile['political_status'] === '群众') ? 'selected' : ''; ?>>群众</option>
                    <option value="其他" <?php echo (isset($profile['political_status']) && $profile['political_status'] === '其他') ? 'selected' : ''; ?>>其他</option>
                </select>
            </div>
        </div>

        <!-- 意向岗位：独立一行 + 提示 -->
        <div class="form-group">
            <label for="intended_position">意向岗位</label>
            <input
                type="text"
                id="intended_position"
                name="intended_position"
                class="form-control"
                value="<?php echo h($profile['intended_position']); ?>"
                placeholder="例如：后端开发工程师"
                maxlength="100"
            >
            <div class="form-help">💡 意向岗位将在公开页面以高亮徽章突出显示，方便 HR 快速了解您的求职方向。</div>
        </div>

        <!-- ===== 个人简介区域 ===== -->
        <h2 class="card-title mt-3">个人简介 (Bio)</h2>

        <div class="form-group">
            <label for="bio">关于我</label>
            <textarea
                id="bio"
                name="bio"
                class="form-control"
                rows="5"
                placeholder="写一段简短的自我介绍，让HR快速了解你..."
            ><?php echo h($profile['bio']); ?></textarea>
            <div class="form-help">支持多行文本。一行一个段落，空行分隔。</div>
        </div>

        <!-- ===== 技能区域 ===== -->
        <h2 class="card-title mt-3">专业技能</h2>

        <div class="form-group">
            <label for="skills">专业技能</label>
            <textarea
                id="skills"
                name="skills"
                class="form-control"
                rows="3"
                placeholder="技能用中文逗号分隔，例如：PHP，JavaScript，MySQL，HTML5，CSS3，Python"
            ><?php echo h($profile['skills']); ?></textarea>
            <div class="form-help">用中文逗号（，）分隔每个技能，页面中将以标签形式展示。</div>
        </div>

        <!-- ===== 工作经历区域 ===== -->
        <h2 class="card-title mt-3">工作与项目经历</h2>

        <div class="form-group">
            <label for="experience">经历描述</label>
            <textarea
                id="experience"
                name="experience"
                class="form-control"
                rows="8"
                placeholder="按时间倒序描述您的工作或项目经历...
例如：
2023-至今  全栈开发工程师 | 某公司
• 负责公司官网前后端开发
• 使用 PHP + MySQL 构建后台管理系统"
            ><?php echo h($profile['experience']); ?></textarea>
            <div class="form-help">建议格式：时间段 | 公司/项目名称 | 职位 — 然后分点描述。</div>
        </div>

        <!-- ===== 教育背景区域 ===== -->
        <h2 class="card-title mt-3">教育背景</h2>

        <div class="form-group">
            <label for="education">教育背景</label>
            <textarea
                id="education"
                name="education"
                class="form-control"
                rows="4"
                placeholder="例如：
2020-2024  某某大学  计算机科学与技术  本科"
            ><?php echo h($profile['education']); ?></textarea>
            <div class="form-help">建议格式：时间段 | 学校名称 | 专业 | 学历 — 多个学历用空行分隔，每段左侧自动生成时间线节点。</div>
        </div>

        <!-- ===== 校园经历区域 ===== -->
        <h2 class="card-title mt-3">校园经历</h2>

        <div class="form-group">
            <label for="campus_experience">校园经历</label>
            <textarea
                id="campus_experience"
                name="campus_experience"
                class="form-control"
                rows="6"
                placeholder="描述您的校园经历，如学生会、社团、竞赛、志愿者活动等...
例如：
2023-2024  校学生会 | 宣传部部长
• 负责学校大型活动的宣传策划和海报设计
• 组织策划校园文化节，参与人数超过2000人"
            ><?php echo h($profile['campus_experience']); ?></textarea>
            <div class="form-help">建议格式：时间段 | 组织/社团名称 | 担任职务 — 然后分点描述具体工作和成果。</div>
        </div>

        <!-- ===== 联系方式区域 ===== -->
        <h2 class="card-title mt-3">联系方式</h2>

        <!-- 邮箱 -->
        <div class="form-group">
            <label for="contact_email">联系邮箱</label>
            <input
                type="email"
                id="contact_email"
                name="contact_email"
                class="form-control"
                value="<?php echo h($profile['contact_email']); ?>"
                placeholder="example@email.com"
            >
        </div>

        <!-- 电话 -->
        <div class="form-group">
            <label for="contact_phone">联系电话</label>
            <input
                type="text"
                id="contact_phone"
                name="contact_phone"
                class="form-control"
                value="<?php echo h($profile['contact_phone']); ?>"
                placeholder="138-0000-0000"
            >
        </div>

        <!-- GitHub -->
        <div class="form-group">
            <label for="github_url">GitHub 主页</label>
            <input
                type="url"
                id="github_url"
                name="github_url"
                class="form-control"
                value="<?php echo h($profile['github_url']); ?>"
                placeholder="https://github.com/your-username"
            >
        </div>

        <!-- LinkedIn -->
        <div class="form-group">
            <label for="linkedin_url">LinkedIn / 领英 主页</label>
            <input
                type="url"
                id="linkedin_url"
                name="linkedin_url"
                class="form-control"
                value="<?php echo h($profile['linkedin_url']); ?>"
                placeholder="https://linkedin.com/in/your-profile"
            >
        </div>

        <!-- ===== 求职状态选择 ===== -->
        <!-- 设置后在公开首页顶部显示颜色横幅，方便猎头/HR快速识别当前求职意向 -->
        <h2 class="card-title mt-3">💼 求职状态</h2>
        <div class="form-group">
            <label for="job_status">当前求职状态</label>
            <select id="job_status" name="job_status" class="form-control">
                <option value="" <?php echo empty($profile['job_status']) ? 'selected' : ''; ?>>-- 不显示 --</option>
                <option value="internship" <?php echo (isset($profile['job_status']) && $profile['job_status'] === 'internship') ? 'selected' : ''; ?>>🟢 可实习</option>
                <option value="seeking" <?php echo (isset($profile['job_status']) && $profile['job_status'] === 'seeking') ? 'selected' : ''; ?>>🔵 全职求职中</option>
                <option value="not_looking" <?php echo (isset($profile['job_status']) && $profile['job_status'] === 'not_looking') ? 'selected' : ''; ?>>⚪ 暂不看机会</option>
            </select>
            <div class="form-help">选择后将公开展示在个人简介页面顶部。选择"不显示"则隐藏横幅。</div>
        </div>

        <!-- ===== 微信二维码上传区域 ===== -->
        <!-- 复用头像上传的 UI 模式：隐藏 file input + 样式化 label + FileReader 即时预览 -->
        <h2 class="card-title mt-3">💬 微信二维码</h2>

        <div class="avatar-upload-section">
            <!-- 二维码预览区：有二维码显示图片，无二维码显示占位符 -->
            <div class="qr-preview-container">
                <?php if (!empty($profile['wechat_qr_url'])): ?>
                    <img
                        id="qr-preview"
                        class="qr-preview-img"
                        src="<?php echo h($profile['wechat_qr_url']); ?>"
                        alt="微信二维码"
                    >
                    <div class="avatar-preview-placeholder-inline" id="qr-placeholder" style="display:none;">
                        📱
                    </div>
                <?php else: ?>
                    <div class="avatar-preview-placeholder-inline" id="qr-placeholder">📱</div>
                    <img id="qr-preview" class="qr-preview-img" src="" alt="二维码预览" style="display:none;">
                <?php endif; ?>
            </div>

            <!-- 上传控件：label 触发隐藏的 file input，onchange 调用 previewQR() 即时预览 -->
            <div class="avatar-upload-controls">
                <label for="qr-file" class="btn btn-secondary btn-sm avatar-upload-btn">
                    📁 选择二维码图片
                </label>
                <input
                    type="file"
                    id="qr-file"
                    name="wechat_qr"
                    accept="image/jpeg,image/png,image/gif,image/webp"
                    style="display:none;"
                    onchange="previewQR(this)"
                >
                <span class="form-help" id="qr-file-name">未选择文件</span>
                <?php if (!empty($profile['wechat_qr_url'])): ?>
                    <button
                        type="button"
                        class="btn btn-danger btn-sm"
                        onclick="removeQR()"
                        title="删除当前二维码"
                    >
                        🗑️ 移除二维码
                    </button>
                <?php endif; ?>
            </div>

            <!-- 隐藏域：当前二维码路径 & 是否移除二维码标记 -->
            <input type="hidden" name="current_wechat_qr" id="current-wechat-qr" value="<?php echo h($profile['wechat_qr_url'] ?? ''); ?>">
            <input type="hidden" name="remove_wechat_qr" id="remove-qr-flag" value="0">

            <div class="form-help" style="margin-top:4px;">
                支持 JPG / PNG / GIF / WebP 格式，文件大小不超过 2MB。HR 可通过扫码直接联系您。
            </div>
        </div>

        <!-- ===== 操作按钮 ===== -->
        <div class="form-group" style="margin-top: var(--spacing-xl); display: flex; gap: var(--spacing-md);">
            <!-- 保存按钮 -->
            <button type="submit" class="btn btn-primary">
                💾 保存修改
            </button>

            <!-- 取消按钮：返回管理面板 -->
            <a href="/admin/dashboard.php" class="btn btn-secondary">
                取消
            </a>

            <!-- 查看公开页面 -->
            <a href="/index.php" class="btn btn-secondary">
                👁️ 查看效果
            </a>
        </div>
    </form>
</div>

<?php
// 引入页面页脚
require_once __DIR__ . '/../includes/footer.php';
