<?php
/**
 * ============================================================
 * 文件名: setup.php
 * 功能描述: 数据库初始化脚本
 *   1. 创建 profile_db 数据库（如果不存在）
 *   2. 创建 users 表（用户账户与角色）
 *   3. 创建 profile 表（个人简介内容，与users一对一关联）
 *   4. 插入默认管理员账户 admin/admin123（密码使用bcrypt哈希）
 *   5. 为管理员创建空的 profile 记录
 *
 * 使用方法:
 *   浏览器访问 http://localhost/sql/setup.php
 *   或命令行执行 php setup.php
 *
 * 安全注意:
 *   初始化完成后建议删除或重命名此文件，防止被他人恶意调用
 * ============================================================
 */

// ===== 数据库连接配置 =====
// phpstudy_pro 默认 MySQL 用户名/密码: root/root
// 如果您的 phpstudy_pro 设置了不同密码，请修改下方变量
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '123456';       // phpstudy_pro 默认密码为 root
$db_name = 'profile_db';

// ===== 关闭错误显示（生产环境应关闭详细错误） =====
// 注释掉下行可查看详细错误信息用于调试
// ini_set('display_errors', 0);

// ===== HTML 页面头部 =====
echo '<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据库初始化 - Profile App</title>
    <style>
        body { font-family: "Microsoft YaHei", sans-serif; max-width: 700px; margin: 50px auto; padding: 20px; background: #ecf0f1; }
        .msg { padding: 12px 16px; margin: 8px 0; border-radius: 6px; border-left: 4px solid; }
        .success { background: #d4edda; color: #155724; border-color: #28a745; }
        .error { background: #f8d7da; color: #721c24; border-color: #dc3545; }
        .info { background: #d1ecf1; color: #0c5460; border-color: #17a2b8; }
        pre { background: #2c3e50; color: #ecf0f1; padding: 15px; border-radius: 6px; overflow-x: auto; }
    </style>
</head>
<body>
<h1>🔧 Profile App 数据库初始化</h1>';

// ===== 步骤 1: 连接到 MySQL 服务器（不指定数据库） =====
echo '<div class="info msg">📡 正在连接 MySQL 服务器...</div>';

$conn = @mysqli_connect($db_host, $db_user, $db_pass);

// 检查连接是否成功
if (!$conn) {
    echo '<div class="error msg">❌ 连接 MySQL 失败: ' . htmlspecialchars(mysqli_connect_error()) . '</div>';
    echo '<p><strong>请确认:</strong></p>
    <ul>
        <li>phpstudy_pro 中 MySQL 服务已启动</li>
        <li>MySQL 用户名/密码正确（默认: root/root）</li>
        <li>如果密码不是 root，请修改本文件第 21 行的 $db_pass</li>
    </ul>';
    exit;
}
echo '<div class="success msg">✅ 成功连接到 MySQL 服务器</div>';

// 设置字符集为 utf8mb4（支持中文和emoji）
mysqli_set_charset($conn, 'utf8mb4');

// ===== 步骤 2: 创建数据库 =====
echo '<div class="info msg">📦 正在创建数据库 profile_db（字符集 utf8mb4）...</div>';

$sql_create_db = "CREATE DATABASE IF NOT EXISTS `$db_name`
                  DEFAULT CHARACTER SET utf8mb4
                  COLLATE utf8mb4_unicode_ci";

if (mysqli_query($conn, $sql_create_db)) {
    echo '<div class="success msg">✅ 数据库 profile_db 已就绪</div>';
} else {
    echo '<div class="error msg">❌ 创建数据库失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    exit;
}

// ===== 步骤 3: 选择数据库 =====
mysqli_select_db($conn, $db_name);

// ===== 步骤 4: 创建 users 表 =====
echo '<div class="info msg">📋 正在创建 users 表（用户账户与角色）...</div>';

$sql_users = "CREATE TABLE IF NOT EXISTS `users` (
    -- 主键，自增ID，唯一标识每个用户
    `id`         INT AUTO_INCREMENT PRIMARY KEY,

    -- 用户名，不可为空，不可重复，用于登录
    `username`   VARCHAR(50)  NOT NULL UNIQUE,

    -- 密码，使用 bcrypt 哈希存储（password_hash），明文永不入库
    `password`   VARCHAR(255) NOT NULL,

    -- 角色：admin（管理员，可编辑内容）或 user（普通用户，只读）
    `role`       ENUM('admin', 'user') NOT NULL DEFAULT 'user',

    -- 用户全名，用于页面展示
    `full_name`  VARCHAR(100) DEFAULT '',

    -- 职称/头衔，如「全栈开发工程师」
    `title`      VARCHAR(100) DEFAULT '',

    -- 头像图片URL，可为空（空则使用默认头像）
    `avatar_url` VARCHAR(255) DEFAULT '',

    -- 账户创建时间，自动填入当前时间戳
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='用户表：存储登录账户、角色和个人基本信息'";

if (mysqli_query($conn, $sql_users)) {
    echo '<div class="success msg">✅ users 表已就绪</div>';
} else {
    echo '<div class="error msg">❌ 创建 users 表失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    exit;
}

// ===== 步骤 5: 创建 profile 表 =====
echo '<div class="info msg">📋 正在创建 profile 表（个人简介详细内容）...</div>';

$sql_profile = "CREATE TABLE IF NOT EXISTS `profile` (
    -- 主键，自增ID
    `id`             INT AUTO_INCREMENT PRIMARY KEY,

    -- 外键，关联到 users 表的 id，一对一关系，CASCADE 删除
    `user_id`        INT NOT NULL UNIQUE,

    -- 个人简介/关于我（支持长文本和HTML标签）
    `bio`            TEXT,

    -- 技能列表，中文逗号分隔存储（如 「PHP，JavaScript，MySQL」）
    `skills`         TEXT,

    -- 工作/项目经历（支持 HTML 格式）
    `experience`     TEXT,
    -- 校园经历（支持 HTML 格式，如学生会、社团、竞赛等）
    `campus_experience` TEXT,

    -- 教育背景
    `education`      TEXT,

    -- 联系邮箱
    `contact_email`  VARCHAR(100) DEFAULT '',

    -- 联系电话
    `contact_phone`  VARCHAR(30)  DEFAULT '',

    -- GitHub 个人主页链接
    `github_url`     VARCHAR(255) DEFAULT '',

    -- LinkedIn / 领英链接
    `linkedin_url`   VARCHAR(255) DEFAULT '',

    -- 资料最后更新时间，修改时自动更新
    `updated_at`     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- 外键约束：user_id 引用 users(id)，用户删除时级联删除其 profile
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='个人简介表：存储简历各模块的详细内容，与users一对一关联'";

if (mysqli_query($conn, $sql_profile)) {
    echo '<div class="success msg">✅ profile 表已就绪</div>';
} else {
    echo '<div class="error msg">❌ 创建 profile 表失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    exit;
}

// ===== 步骤 6: 插入默认管理员账户 =====
echo '<div class="info msg">👤 正在创建默认管理员账户 (admin / admin123)...</div>';

// 使用 password_hash 生成 bcrypt 哈希，PASSWORD_DEFAULT 使用当前推荐的算法
// 存储的是哈希值，而非明文密码，防止数据库泄露后密码被直接利用
$admin_password_hash = password_hash('admin123', PASSWORD_DEFAULT);

// 先检查 admin 用户是否已存在
$check_sql = "SELECT id FROM users WHERE username = 'admin' LIMIT 1";
$check_result = mysqli_query($conn, $check_sql);

if (mysqli_num_rows($check_result) > 0) {
    echo '<div class="info msg">⚠️ admin 用户已存在，跳过插入</div>';
} else {
    // 使用 prepared statement 插入管理员（防止 SQL 注入，虽然这里是固定值，但养成好习惯）
    $stmt = mysqli_prepare($conn,
        "INSERT INTO users (username, password, role, full_name, title)
         VALUES (?, ?, 'admin', ?, ?)"
    );
    $admin_username = 'admin';
    $default_name = '管理员';
    $default_title = '全栈开发工程师';
    mysqli_stmt_bind_param($stmt, 'ssss', $admin_username, $admin_password_hash, $default_name, $default_title);


    if (mysqli_stmt_execute($stmt)) {
        $admin_user_id = mysqli_insert_id($conn);
        echo '<div class="success msg">✅ 管理员账户创建成功 (用户名: admin, 密码: admin123)</div>';

        // ===== 步骤 7: 为管理员创建空 profile 记录 =====
        $stmt2 = mysqli_prepare($conn,
            "INSERT INTO profile (user_id) VALUES (?)"
        );
        mysqli_stmt_bind_param($stmt2, 'i', $admin_user_id);

        if (mysqli_stmt_execute($stmt2)) {
            echo '<div class="success msg">✅ 管理员 profile 记录已创建（内容为空，请登录后编辑）</div>';
        } else {
            echo '<div class="error msg">❌ 创建 profile 记录失败: ' . htmlspecialchars(mysqli_stmt_error($stmt2)) . '</div>';
        }
        mysqli_stmt_close($stmt2);
    } else {
        echo '<div class="error msg">❌ 创建管理员账户失败: ' . htmlspecialchars(mysqli_stmt_error($stmt)) . '</div>';
    }
    mysqli_stmt_close($stmt);
}

// ===== 步骤 8: 为 profile 表添加求职状态和微信二维码字段 =====
echo '<div class="info msg">💼 正在添加求职状态和微信二维码字段...</div>';

// 检查 job_status 字段是否已存在，避免重复执行时报错
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM profile LIKE 'job_status'");
if (mysqli_num_rows($check_col) === 0) {
    $sql_add_job_status = "ALTER TABLE `profile`
        ADD COLUMN `job_status` VARCHAR(20) DEFAULT ''
        COMMENT '求职状态: internship(可实习) / seeking(全职求职中) / not_looking(暂不看机会)'
        AFTER `linkedin_url`";
    if (mysqli_query($conn, $sql_add_job_status)) {
        echo '<div class="success msg">✅ profile.job_status 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 job_status 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ job_status 字段已存在，跳过</div>';
}

// 检查 wechat_qr_url 字段是否已存在
$check_col2 = mysqli_query($conn, "SHOW COLUMNS FROM profile LIKE 'wechat_qr_url'");
if (mysqli_num_rows($check_col2) === 0) {
    $sql_add_qr = "ALTER TABLE `profile`
        ADD COLUMN `wechat_qr_url` VARCHAR(255) DEFAULT ''
        COMMENT '微信二维码图片路径'
        AFTER `job_status`";
    if (mysqli_query($conn, $sql_add_qr)) {
        echo '<div class="success msg">✅ profile.wechat_qr_url 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 wechat_qr_url 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ wechat_qr_url 字段已存在，跳过</div>';
}

// 检查 campus_experience 字段是否已存在
$check_campus = mysqli_query($conn, "SHOW COLUMNS FROM profile LIKE 'campus_experience'");
if (mysqli_num_rows($check_campus) === 0) {
    $sql_add_campus = "ALTER TABLE `profile`
        ADD COLUMN `campus_experience` TEXT
        COMMENT '校园经历（学生会、社团、竞赛等）'
        AFTER `experience`";
    if (mysqli_query($conn, $sql_add_campus)) {
        echo '<div class="success msg">✅ profile.campus_experience 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 campus_experience 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ campus_experience 字段已存在，跳过</div>';
}

// ===== 步骤 8b: 为 users 表新增基本信息字段（性别、年龄、常住地、专业、意向岗位、政治面貌） =====
echo '<div class="info msg">📋 正在检查并添加 users 表基本信息补充字段...</div>';

// 检查并添加 gender（性别）字段
$check_gender = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'gender'");
if (mysqli_num_rows($check_gender) === 0) {
    $sql_gender = "ALTER TABLE `users` ADD COLUMN `gender` VARCHAR(10) DEFAULT '' COMMENT '性别' AFTER `title`";
    if (mysqli_query($conn, $sql_gender)) {
        echo '<div class="success msg">✅ users.gender 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 gender 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ gender 字段已存在，跳过</div>';
}

// 检查并添加 age（年龄）字段
$check_age = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'age'");
if (mysqli_num_rows($check_age) === 0) {
    $sql_age = "ALTER TABLE `users` ADD COLUMN `age` TINYINT UNSIGNED DEFAULT NULL COMMENT '年龄' AFTER `gender`";
    if (mysqli_query($conn, $sql_age)) {
        echo '<div class="success msg">✅ users.age 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 age 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ age 字段已存在，跳过</div>';
}

// 检查并添加 location（常住地）字段
$check_location = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'location'");
if (mysqli_num_rows($check_location) === 0) {
    $sql_location = "ALTER TABLE `users` ADD COLUMN `location` VARCHAR(100) DEFAULT '' COMMENT '常住地' AFTER `age`";
    if (mysqli_query($conn, $sql_location)) {
        echo '<div class="success msg">✅ users.location 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 location 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ location 字段已存在，跳过</div>';
}

// 检查并添加 major（专业）字段
$check_major = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'major'");
if (mysqli_num_rows($check_major) === 0) {
    $sql_major = "ALTER TABLE `users` ADD COLUMN `major` VARCHAR(100) DEFAULT '' COMMENT '专业' AFTER `location`";
    if (mysqli_query($conn, $sql_major)) {
        echo '<div class="success msg">✅ users.major 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 major 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ major 字段已存在，跳过</div>';
}

// 检查并添加 intended_position（意向岗位）字段
$check_intended = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'intended_position'");
if (mysqli_num_rows($check_intended) === 0) {
    $sql_intended = "ALTER TABLE `users` ADD COLUMN `intended_position` VARCHAR(100) DEFAULT '' COMMENT '意向岗位（公开页突出显示）' AFTER `major`";
    if (mysqli_query($conn, $sql_intended)) {
        echo '<div class="success msg">✅ users.intended_position 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 intended_position 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ intended_position 字段已存在，跳过</div>';
}

// 检查并添加 political_status（政治面貌）字段
$check_political = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'political_status'");
if (mysqli_num_rows($check_political) === 0) {
    $sql_political = "ALTER TABLE `users` ADD COLUMN `political_status` VARCHAR(50) DEFAULT '' COMMENT '政治面貌' AFTER `intended_position`";
    if (mysqli_query($conn, $sql_political)) {
        echo '<div class="success msg">✅ users.political_status 字段已添加</div>';
    } else {
        echo '<div class="error msg">❌ 添加 political_status 字段失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
    }
} else {
    echo '<div class="info msg">⚠️ political_status 字段已存在，跳过</div>';
}

// ===== 步骤 9: 创建简历文件表（支持多版本简历切换） =====
echo '<div class="info msg">📄 正在创建 resumes 表...</div>';

$sql_resumes = "CREATE TABLE IF NOT EXISTS `resumes` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY
                  COMMENT '简历ID，自增主键',
    `user_id`     INT NOT NULL
                  COMMENT '所属用户ID，关联 users 表',
    `file_name`   VARCHAR(255) NOT NULL
                  COMMENT '上传时的原始文件名',
    `file_path`   VARCHAR(255) NOT NULL
                  COMMENT '服务器上的文件路径（相对网站根目录）',
    `is_active`   TINYINT(1) DEFAULT 0
                  COMMENT '是否为当前使用的简历版本，1=激活，同一用户仅一条为1',
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                  COMMENT '上传时间',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='简历PDF文件表：存储多版本简历，支持版本切换与在线预览'";

if (mysqli_query($conn, $sql_resumes)) {
    echo '<div class="success msg">✅ resumes 表已就绪</div>';
} else {
    echo '<div class="error msg">❌ 创建 resumes 表失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
}

// ===== 步骤 10: 创建奖项/证书展示表 =====
echo '<div class="info msg">🏆 正在创建 projects 表...</div>';

$sql_projects = "CREATE TABLE IF NOT EXISTS `projects` (
    `id`               INT AUTO_INCREMENT PRIMARY KEY
                       COMMENT '项目ID，自增主键',
    `user_id`          INT NOT NULL
                       COMMENT '所属用户ID，关联 users 表',
    `title`            VARCHAR(200) NOT NULL
                       COMMENT '奖项/证书标题',
    `description`      TEXT
                       COMMENT '项目描述，支持多行文本',
    `attachment_name`  VARCHAR(255) DEFAULT ''
                       COMMENT '附件原始文件名（用于下载提示）',
    `attachment_path`  VARCHAR(255) DEFAULT ''
                       COMMENT '附件服务器路径（相对网站根目录）',
    `sort_order`       INT DEFAULT 0
                       COMMENT '排序权重，数值越大越靠前显示',
    `created_at`       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                       COMMENT '创建时间',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='奖项/证书展示表：竞赛获奖、课程项目等个人经历展示'";

if (mysqli_query($conn, $sql_projects)) {
    echo '<div class="success msg">✅ projects 表已就绪</div>';
} else {
    echo '<div class="error msg">❌ 创建 projects 表失败: ' . htmlspecialchars(mysqli_error($conn)) . '</div>';
}

// ===== 步骤 11: 验证结果 =====
echo '<div class="info msg">🔍 验证数据库中已创建的表...</div>';

// 同时验证新表和新字段
$profile_cols = mysqli_query($conn, "SHOW COLUMNS FROM profile");
$col_names = [];
while ($col = mysqli_fetch_assoc($profile_cols)) {
    $col_names[] = $col['Field'];
}
echo '<div class="success msg">✅ profile 表字段: ' . htmlspecialchars(implode(', ', $col_names)) . '</div>';

$tables_result = mysqli_query($conn, "SHOW TABLES");
$tables = [];
while ($row = mysqli_fetch_row($tables_result)) {
    $tables[] = $row[0];
}

echo '<div class="success msg">✅ 数据库中的表: ' . htmlspecialchars(implode(', ', $tables)) . '</div>';

// 查看 users 表结构
$desc_result = mysqli_query($conn, "DESCRIBE users");
echo '<h3>📊 users 表结构</h3><pre>';
echo "字段名          | 类型         | 是否可为空 | 键   | 默认值\n";
echo str_repeat('-', 70) . "\n";
while ($row = mysqli_fetch_assoc($desc_result)) {
    printf("%-16s | %-12s | %-11s | %-4s | %s\n",
        $row['Field'], $row['Type'], $row['Null'], $row['Key'], $row['Default'] ?? 'NULL');
}
echo '</pre>';

// 关闭数据库连接
mysqli_close($conn);

// ===== 完成 =====
echo '<div class="success msg" style="font-size: 1.2em; padding: 20px;">
    🎉 <strong>数据库初始化完成!</strong><br><br>
    默认管理员账户: <strong>admin</strong> / <strong>admin123</strong><br>
    首次使用请立即登录并修改密码，同时编辑您的个人简介内容。
</div>';

echo '<p style="text-align: center; margin-top: 20px;">
    <a href="/index.php" style="display: inline-block; padding: 10px 24px; background: #3498db; color: white; text-decoration: none; border-radius: 6px;">🏠 前往首页</a>
    &nbsp;
    <a href="/login.php" style="display: inline-block; padding: 10px 24px; background: #2c3e50; color: white; text-decoration: none; border-radius: 6px;">🔑 前往登录</a>
</p>';

echo '<p style="text-align: center; color: #e74c3c; margin-top: 30px;">
    ⚠️ <strong>安全提示:</strong> 初始化完成后，建议删除 sql/setup.php 文件，防止被他人恶意调用重置数据。
</p>';

echo '</body></html>';
