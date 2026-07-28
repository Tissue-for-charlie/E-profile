<?php
/**
 * ============================================================
 * 文件名: doregister.php
 * 功能描述: 注册处理程序（纯后端，无 HTML 输出）
 *   接收 register.php 提交的表单数据，验证并创建新用户。
 *   注册成功后自动跳转到登录页面。
 *
 * 安全措施:
 *   1. CSRF Token 验证
 *   2. Prepared Statement —— 防止 SQL 注入
 *   3. password_hash()  —— 密码哈希存储，永不存明文
 *   4. 用户名唯一性检查 —— 防止重复注册
 *   5. 输入验证与清理  —— trim() 去除首尾空格
 *
 * 依赖文件:
 *   - config/database.php
 *   - includes/auth.php
 * ============================================================
 */

// 引入依赖
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// ===== 1. 只接受 POST 请求 =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /register.php');
    exit;
}

// ===== 2. CSRF Token 验证 =====
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    setFlashMessage('error', '安全验证失败，请刷新页面后重新提交。');
    header('Location: /register.php');
    exit;
}

// ===== 3. 获取用户输入并验证 =====
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';
$full_name = trim($_POST['full_name'] ?? '');

// 验证用户名格式：3-20个字母、数字或下划线
if (empty($username) || !preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
    setFlashMessage('error', '用户名格式不正确。请使用3-20位字母、数字或下划线。');
    header('Location: /register.php');
    exit;
}

// 验证密码长度
if (empty($password) || strlen($password) < 6) {
    setFlashMessage('error', '密码长度至少为6位。');
    header('Location: /register.php');
    exit;
}

// 验证两次密码是否一致
if ($password !== $password_confirm) {
    setFlashMessage('error', '两次输入的密码不一致，请重新输入。');
    header('Location: /register.php');
    exit;
}

// ===== 4. 连接数据库并检查用户名是否已存在 =====
$conn = getDBConnection();

// 使用 prepared statement 检查用户名是否已注册
// 防止 SQL 注入同时检查唯一性
$check_stmt = mysqli_prepare($conn,
    "SELECT id FROM users WHERE username = ? LIMIT 1"
);
mysqli_stmt_bind_param($check_stmt, 's', $username);
mysqli_stmt_execute($check_stmt);
mysqli_stmt_store_result($check_stmt);  // 将结果集暂存，以便获取行数

// 如果用户名已存在，返回错误
if (mysqli_stmt_num_rows($check_stmt) > 0) {
    mysqli_stmt_close($check_stmt);
    mysqli_close($conn);
    setFlashMessage('error', '该用户名已被注册，请更换用户名。');
    header('Location: /register.php');
    exit;
}
mysqli_stmt_close($check_stmt);

// ===== 5. 密码哈希处理 =====
// password_hash() 使用 bcrypt 算法生成单向哈希
// PASSWORD_DEFAULT 会随着 PHP 升级自动使用当前最安全的算法
// 生成的哈希字符串包含算法标识、salt 和哈希值（如 $2y$10$...）
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// ===== 6. 插入新用户 =====
// 使用 prepared statement 插入用户数据
// 新注册的用户角色固定为 'user'（普通用户，只读权限）
// 只有管理员（admin）才能编辑内容
$insert_stmt = mysqli_prepare($conn,
    "INSERT INTO users (username, password, role, full_name, security_question, security_answer)
     VALUES (?, ?, 'user', ?, ?, ?)"
);
$security_question = $_POST['security_question'] ?? '';
$security_answer_raw = $_POST['security_answer'] ?? '';
$security_answer_hash = password_hash($security_answer_raw, PASSWORD_DEFAULT);
mysqli_stmt_bind_param($insert_stmt, 'sssss', $username, $password_hash, $full_name, $security_question, $security_answer_hash);

if (mysqli_stmt_execute($insert_stmt)) {
    // 获取新插入用户的 ID
    $new_user_id = mysqli_insert_id($conn);

    // ===== 7. 为新用户创建空的 profile 记录 =====
    // 每个用户都需要一条 profile 记录（一对一关系）
    // 初始为空，管理员后续可为该用户添加信息
    $profile_stmt = mysqli_prepare($conn,
        "INSERT INTO profile (user_id) VALUES (?)"
    );
    mysqli_stmt_bind_param($profile_stmt, 'i', $new_user_id);
    mysqli_stmt_execute($profile_stmt);
    mysqli_stmt_close($profile_stmt);

    // 注册成功提示
    logAdminAction('register', 'user', $new_user_id, $username);
    setFlashMessage('success', '注册成功！请使用您的用户名和密码登录。');
} else {
    // 插入失败（数据库错误）
    setFlashMessage('error', '注册失败，请稍后重试。');
}

// ===== 8. 清理资源 & 跳转 =====
mysqli_stmt_close($insert_stmt);
mysqli_close($conn);

// 注册成功后跳转到登录页
header('Location: /login.php');
exit;
