<?php
/**
 * ============================================================
 * 文件名: index.php
 * 功能描述: 公开个人简介展示页（网站首页）
 *   这是整个项目的核心页面 —— 向HR或访客展示个人简历。
 *   无需登录即可浏览（公开访问），管理员登录后可见"编辑"按钮。
 *
 * 页面布局（卡片式）:
 *   1. Hero 区       —— 姓名、头衔、联系方式
 *   2. Bio 区        —— 个人简介/关于我
 *   3. Skills 区     —— 专业技能标签云
 *   4. Experience    —— 工作与项目经历（时间线）
 *   5. Education     —— 教育背景（时间线）
 *   6. Campus        —— 校园经历（时间线）
 *   7. Awards        —— 奖项与证书（卡片网格）
 *   8. Contact       —— 联系方式详情
 *
 * 数据来源:
 *   从数据库查询 admin 用户的 profile 数据。
 *   通过 JOIN 联表查询 users 和 profile 两张表。
 *
 * 权限控制:
 *   - 未登录: 纯浏览模式，无编辑按钮
 *   - 普通用户登录: 纯浏览模式，无编辑按钮（只读）
 *   - 管理员登录: 浏览模式 + 右下角浮动编辑按钮
 *
 * 安全措施:
 *   - 所有输出使用 h() 函数（htmlspecialchars）转义，防 XSS
 *   - 使用 prepared statement 查询数据库，防 SQL 注入
 *
 * 依赖文件:
 *   - config/database.php
 *   - includes/auth.php（提供 isLoggedIn, isAdmin, h 函数）
 *   - includes/header.php / footer.php
 * ============================================================
 */

// 引入数据库连接和认证函数
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// ===== 查询要展示的个人简介数据 =====
$conn = getDBConnection();

// 查询 admin 角色的用户及其 profile 数据
// JOIN 联表查询：将 users 和 profile 两张表通过 user_id 关联
// WHERE u.username = 'admin' 确保展示的是管理员的资料
// 使用 prepared statement 防止 SQL 注入
$stmt = mysqli_prepare($conn,
    "SELECT u.full_name, u.avatar_url,
            u.gender, u.age, u.location, u.major, u.political_status,
            u.title, u.intended_position,
            p.bio, p.skills, p.experience, p.campus_experience, p.education,
            p.contact_email, p.contact_phone, p.github_url, p.linkedin_url,
            p.job_status, p.wechat_qr_url
     FROM users u
     JOIN profile p ON u.id = p.user_id
     WHERE u.username = 'admin'
     LIMIT 1"
);

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$profile = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// ===== 查询奖项/证书列表 =====
// 仅展示 admin 用户的按创建时间倒序排列
$stmt_projects = mysqli_prepare($conn,
    "SELECT id, title, description, attachment_name, attachment_path
     FROM projects
     WHERE user_id = (SELECT id FROM users WHERE username = 'admin' LIMIT 1)
     ORDER BY sort_order DESC, created_at DESC"
);
mysqli_stmt_execute($stmt_projects);
$proj_result = mysqli_stmt_get_result($stmt_projects);
$projects = [];
while ($row = mysqli_fetch_assoc($proj_result)) {
    $projects[] = $row;
}
mysqli_stmt_close($stmt_projects);

// ===== 查询简历文件 =====
// 查询当前激活的简历（用于公开页面展示）
$stmt_resume = mysqli_prepare($conn,
    "SELECT id, file_name, file_path
     FROM resumes
     WHERE user_id = (SELECT id FROM users WHERE username = 'admin' LIMIT 1)
       AND is_active = 1
     LIMIT 1"
);
mysqli_stmt_execute($stmt_resume);
$resume_result = mysqli_stmt_get_result($stmt_resume);
$active_resume = mysqli_fetch_assoc($resume_result);
mysqli_stmt_close($stmt_resume);

mysqli_close($conn);

// 如果没有找到管理员资料（数据库尚未初始化），设置默认空值
if (!$profile) {
    $profile = [
        'full_name'     => '未设置',
        'title'         => '请先运行数据库初始化脚本',
        'avatar_url'    => '',
        'bio'           => '',
        'skills'        => '',
        'experience'         => '',
        'campus_experience'  => '',
        'education'          => '',
        'contact_email' => '',
        'contact_phone' => '',
        'github_url'    => '',
        'linkedin_url'  => '',
        'job_status'         => '',
        'wechat_qr_url'      => '',
        'gender'             => '',
        'age'                => '',
        'location'           => '',
        'major'              => '',
        'intended_position'  => '',
        'political_status'   => '',
    ];
}

// 将中文逗号分隔的技能字符串转为数组，用于生成标签云
$skills_array = [];
if (!empty($profile['skills'])) {
    // array_map('trim', ...) 去除每个技能前后空格
    // array_filter 去除空字符串
    $skills_array = array_filter(array_map('trim', explode('，', $profile['skills'])));
}

// 获取姓名的第一个字符，用于生成默认头像占位符
$name_first_char = mb_substr($profile['full_name'], 0, 1, 'UTF-8');

// ===== 求职状态标签和样式映射（页面内多处使用，提前计算） =====
$status_labels = [
    'internship'  => '🎓 可实习',
    'seeking'     => '💼 全职求职中',
    'not_looking' => '🔒 暂不看机会',
];
$status_class_map = [
    'internship'  => 'job-status-internship',
    'seeking'     => 'job-status-seeking',
    'not_looking' => 'job-status-not-looking',
];
$status_label = $status_labels[$profile['job_status']] ?? '';
$status_class = $status_class_map[$profile['job_status']] ?? '';

// 引入页面头部（包含 <head>、CSS、导航栏等）
require_once __DIR__ . '/includes/header.php';
?>

<!-- ============================================================
     页面主体：个人简历卡片式布局
     每个 <section class="card"> 代表一个简历模块
     ============================================================ -->

<!-- ===== 1. Hero 区域：姓名、头衔、联系方式概览 ===== -->
<div class="profile-hero card">
    <?php if (!empty($profile['avatar_url'])): ?>
        <!-- 如果有头像URL，显示图片 -->
        <img
            src="<?php echo h($profile['avatar_url']); ?>"
            alt="<?php echo h($profile['full_name']); ?> 的头像"
            class="profile-avatar"
        >
    <?php else: ?>
        <!-- 没有头像时，用姓名首字作为占位符 -->
        <div class="profile-avatar-placeholder">
            <?php echo h($name_first_char); ?>
        </div>
    <?php endif; ?>

    <!-- 姓名 —— 使用 h() 转义输出，防止 XSS -->
    <h1 class="profile-name"><?php echo h($profile['full_name']); ?></h1>

    <!-- 头衔/职位 -->
    <?php if (!empty($profile['title'])): ?>
        <p class="profile-title"><?php echo h($profile['title']); ?></p>
    <?php endif; ?>

    <!-- 意向岗位：高亮徽章突出显示，方便HR快速识别求职方向 -->
    <?php if (!empty($profile['intended_position'])): ?>
        <div class="profile-intended-position">
            🎯 <?php echo h($profile['intended_position']); ?>
        </div>
    <?php endif; ?>

    <!-- 基本信息标签行：性别、年龄、常住地、专业、政治面貌 -->
    <?php
    // 收集非空的基本信息字段，以标签形式展示
    $basic_info_tags = [];
    if (!empty($profile['gender']))            $basic_info_tags[] = $profile['gender'];
    if (!empty($profile['age']))               $basic_info_tags[] = $profile['age'] . '岁';
    if (!empty($profile['location']))          $basic_info_tags[] = '📍' . $profile['location'];
    if (!empty($profile['major']))             $basic_info_tags[] = '🎓' . $profile['major'];
    if (!empty($profile['political_status']))  $basic_info_tags[] = $profile['political_status'];
    ?>
    <?php if (!empty($basic_info_tags)): ?>
        <div class="profile-basic-info">
            <?php foreach ($basic_info_tags as $tag): ?>
                <span class="basic-info-tag"><?php echo h($tag); ?></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 联系方式概览（图标行） -->
    <div class="profile-contact">
        <?php if (!empty($profile['contact_email'])): ?>
            <a href="mailto:<?php echo h($profile['contact_email']); ?>" title="发送邮件">
                📧 <?php echo h($profile['contact_email']); ?>
            </a>
        <?php endif; ?>

        <?php if (!empty($profile['contact_phone'])): ?>
            <span title="联系电话">
                📱 <?php echo h($profile['contact_phone']); ?>
            </span>
        <?php endif; ?>

        <?php if (!empty($profile['github_url'])): ?>
            <a href="<?php echo h($profile['github_url']); ?>" target="_blank" rel="noopener noreferrer" title="GitHub 主页">
                🔗 GitHub
            </a>
        <?php endif; ?>

        <?php if (!empty($profile['linkedin_url'])): ?>
            <a href="<?php echo h($profile['linkedin_url']); ?>" target="_blank" rel="noopener noreferrer" title="LinkedIn 主页">
                💼 LinkedIn
            </a>
        <?php endif; ?>
    </div>
</div>



<!-- ===== 2. 个人简介 / 关于我 ===== -->
<?php if (!empty($profile['bio'])): ?>
    <section class="card">
        <h2 class="card-title">📝 关于我</h2>
        <!--
            nl2br() 将换行符 \n 转换为 <br> 标签。
            注意: 先 nl2br 再 h() 转义 — h() 不转义 <br>，
            但 <br> 是我们主动生成的，安全可控。
        -->
        <p style="line-height: 1.8;"><?php echo nl2br(h($profile['bio'])); ?></p>
    </section>
<?php endif; ?>

<!-- ===== 3. 专业技能标签云 ===== -->
<?php if (!empty($skills_array)): ?>
    <section class="card">
        <h2 class="card-title">🛠 专业技能</h2>
        <div class="skills-container">
            <?php foreach ($skills_array as $skill): ?>
                <!-- 每个技能显示为一个蓝色胶囊标签 -->
                <span class="skill-tag"><?php echo h($skill); ?></span>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ===== 4. 工作/项目经历（时间线布局） ===== -->
<?php if (!empty($profile['experience'])): ?>
    <section class="card">
        <h2 class="card-title">💼 工作与项目经历</h2>
        <!-- 经历内容按空行分段，每段生成一个带左侧圆点的时间线条目 -->
        <?php
        // 使用正则按空行拆分（兼容 \n 和 \r\n），每段独立渲染时间线节点
        $exp_paragraphs = preg_split('/\n\s*\n/', trim($profile['experience']));
        foreach ($exp_paragraphs as $para):
            $para = trim($para);
            if (empty($para)) continue;
        ?>
        <div class="timeline-item">
            <div class="timeline-content">
                <?php echo nl2br(h($para)); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<!-- ===== 5. 教育背景（时间线布局） ===== -->
<?php if (!empty($profile['education'])): ?>
    <section class="card">
        <h2 class="card-title">🎓 教育背景</h2>
        <!-- 教育内容按空行分段，每段生成一个带左侧圆点的时间线条目 -->
        <?php
        // 使用正则按空行拆分（兼容 \n 和 \r\n），每段独立渲染时间线节点
        $edu_paragraphs = preg_split('/\n\s*\n/', trim($profile['education']));
        foreach ($edu_paragraphs as $para):
            $para = trim($para);
            if (empty($para)) continue;
        ?>
        <div class="timeline-item">
            <div class="timeline-content">
                <?php echo nl2br(h($para)); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<!-- ===== 校园经历（时间线布局） ===== -->
<?php if (!empty($profile['campus_experience'])): ?>
    <section class="card">
        <h2 class="card-title">🏫 校园经历</h2>
        <!-- 校园经历内容按空行分段，每段生成一个带左侧圆点的时间线条目 -->
        <?php
        // 使用正则按空行拆分（兼容 \n 和 \r\n），每段独立渲染时间线节点
        $campus_paragraphs = preg_split('/\n\s*\n/', trim($profile['campus_experience']));
        foreach ($campus_paragraphs as $para):
            $para = trim($para);
            if (empty($para)) continue;
        ?>
        <div class="timeline-item">
            <div class="timeline-content">
                <?php echo nl2br(h($para)); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<!-- ===== 奖项/证书展示 ===== -->
<!-- 使用 CSS Grid 自适应卡片布局，展示竞赛获奖、课程项目等 -->
<?php if (!empty($projects)): ?>
    <section class="card">
        <h2 class="card-title">🏆 奖项与证书</h2>
        <div class="projects-grid">
            <?php foreach ($projects as $proj): ?>
                <div class="project-card">
                    <!-- 奖项标题 -->
                    <h3 class="project-card-title"><?php echo h($proj['title']); ?></h3>

                    <!-- 奖项描述 -->
                    <?php if (!empty($proj['description'])): ?>
                        <div class="project-card-desc">
                            <?php echo nl2br(h($proj['description'])); ?>
                        </div>
                    <?php endif; ?>

                    <!-- 附件展示：图片缩略图（不显示文件名），非图片放大emoji居中 -->
                    <?php if (!empty($proj['attachment_path'])): ?>
                        <?php
                        $ext = strtolower(pathinfo($proj['attachment_path'], PATHINFO_EXTENSION));
                        $is_image = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'ico', 'tiff', 'tif', 'avif', 'heic', 'heif']);

                        $file_icons = [
                            'doc' => '📝', 'docx' => '📝', 'docm' => '📝',
                            'xls' => '📊', 'xlsx' => '📊', 'xlsm' => '📊', 'csv' => '📊',
                            'ppt' => '📽️', 'pptx' => '📽️', 'pptm' => '📽️',
                            'pdf' => '📕',
                            'zip' => '📦', 'rar' => '📦', '7z' => '📦', 'tar' => '📦', 'gz' => '📦', 'bz2' => '📦', 'xz' => '📦',
                            'txt' => '📃', 'md' => '📃', 'log' => '📃',
                            'php' => '💻', 'js' => '💻', 'ts' => '💻', 'jsx' => '💻', 'tsx' => '💻',
                            'html' => '💻', 'css' => '💻', 'scss' => '💻', 'less' => '💻',
                            'py' => '💻', 'java' => '💻', 'cpp' => '💻', 'c' => '💻', 'go' => '💻', 'rs' => '💻',
                            'sql' => '💻', 'sh' => '💻', 'bat' => '💻', 'xml' => '💻', 'json' => '💻', 'yaml' => '💻', 'yml' => '💻',
                            'mp4' => '🎬', 'avi' => '🎬', 'mov' => '🎬', 'mkv' => '🎬', 'flv' => '🎬', 'wmv' => '🎬', 'webm' => '🎬',
                            'mp3' => '🎵', 'wav' => '🎵', 'flac' => '🎵', 'aac' => '🎵', 'ogg' => '🎵', 'wma' => '🎵',
                        ];
                        $file_icon = $file_icons[$ext] ?? '📎';
                        ?>
                        <?php if ($is_image): ?>
                            <div class="project-card-thumb">
                                <a href="<?php echo h($proj['attachment_path']); ?>" target="_blank" rel="noopener noreferrer">
                                    <img src="<?php echo h($proj['attachment_path']); ?>" alt="<?php echo h($proj['title']); ?>">
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="project-card-file-block">
                                <a href="<?php echo h($proj['attachment_path']); ?>"
                                   target="_blank" rel="noopener noreferrer"
                                   class="file-block-link">
                                    <span class="file-block-icon"><?php echo $file_icon; ?></span>
                                    <span class="file-block-name"><?php echo h($proj['attachment_name'] ?: '查看附件'); ?></span>
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ===== 6. 联系方式详情卡片 ===== -->
<?php if (!empty($profile['contact_email']) || !empty($profile['contact_phone']) || !empty($profile['github_url']) || !empty($profile['linkedin_url'])): ?>
    <section class="card">
        <h2 class="card-title">📬 联系方式</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--spacing-md);">
            <?php if (!empty($profile['contact_email'])): ?>
                <div>
                    <strong>📧 邮箱:</strong><br>
                    <a href="mailto:<?php echo h($profile['contact_email']); ?>">
                        <?php echo h($profile['contact_email']); ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!empty($profile['contact_phone'])): ?>
                <div>
                    <strong>📱 电话:</strong><br>
                    <?php echo h($profile['contact_phone']); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($profile['github_url'])): ?>
                <div>
                    <strong>🔗 GitHub:</strong><br>
                    <a href="<?php echo h($profile['github_url']); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo h($profile['github_url']); ?>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (!empty($profile['linkedin_url'])): ?>
                <div>
                    <strong>💼 LinkedIn:</strong><br>
                    <a href="<?php echo h($profile['linkedin_url']); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo h($profile['linkedin_url']); ?>
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </section>
<?php endif; ?>

<!-- ===== 空状态处理：如果所有字段都为空 ===== -->
<?php if (empty($profile['bio']) && empty($profile['skills']) && empty($profile['experience']) && empty($profile['campus_experience']) && empty($profile['education'])): ?>
    <section class="card">
        <div class="empty-state">
            <div class="icon">📄</div>
            <p>个人简介尚未填写。</p>
            <?php if (isLoggedIn() && isAdmin()): ?>
                <p style="margin-top: var(--spacing-md);">
                    <a href="/admin/edit_profile.php" class="btn btn-primary">
                        ✏️ 立即编辑个人简介
                    </a>
                </p>
            <?php endif; ?>
            <?php if (!isLoggedIn()): ?>
                <p style="margin-top: var(--spacing-sm); color: var(--color-text-light);">
                    如果您是管理员，请<a href="/login.php">登录</a>后编辑内容。
                </p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<!-- ===== 管理员专用：浮动编辑按钮（右下角） ===== -->
<?php if (isLoggedIn() && isAdmin()): ?>
    <a
        href="/admin/edit_profile.php"
        class="edit-float-btn"
        title="编辑个人简介"
    >
        ✏️
    </a>
<?php endif; ?>

<!-- ===== 左下角浮动气泡：求职状态 + 微信二维码 ===== -->
<!-- position: fixed，不随页面滚动，始终固定在视口左下角 -->
<?php if (!empty($profile['job_status']) || !empty($profile['wechat_qr_url'])): ?>
<div class="floating-corner">
    <?php if (!empty($profile['job_status'])): ?>
        <div class="floating-job-status <?php echo $status_class; ?>" title="当前求职状态">
            <?php echo h($status_label); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($profile['wechat_qr_url'])): ?>
        <div class="floating-qr" title="扫码添加微信">
            <img
                src="<?php echo h($profile['wechat_qr_url']); ?>"
                alt="微信二维码"
            >
            <div class="floating-qr-label">💬 微信</div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
// 引入页面页脚（关闭 main/body/html 标签，引入 JS）
require_once __DIR__ . '/includes/footer.php';
