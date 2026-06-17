<?php
/**
 * ============================================================
 * 文件名: dologin.php
 * 功能描述: 登录处理程序（纯后端，无 HTML 输出）
 *   接收 login.php 提交的表单数据，验证用户身份。
 *   验证通过后设置 SESSION 并跳转；失败则返回错误提示。
 *
 * 安全措施（基于《WEB安全与开发》课程知识点）:
 *   1. CSRF Token 验证        —— 防止跨站请求伪造（第23讲）
 *   2. Prepared Statement     —— 防止 SQL 注入（第18-20讲）
 *   3. password_verify()      —— 安全密码比对，防时序攻击（第20讲）
 *   4. session_regenerate_id  —— 登录后重新生成会话ID，防会话固定攻击
 *   5. DOS 防护: 不区分"用户名不存在"和"密码错误"（防止用户枚举）
 *
 * 依赖文件:
 *   - config/database.php
 *   - includes/auth.php
 * ============================================================
 */

// 引入数据库连接和认证函数
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// ===== 1. 只接受 POST 请求 =====
// GET 请求不应触发登录操作，直接拒绝
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /login.php');
    exit;
}

// ===== 2. CSRF Token 验证 =====
// 验证表单中的 token 是否与 SESSION 中存储的一致
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    setFlashMessage('error', '安全验证失败，请刷新页面后重新提交。');
    header('Location: /login.php');
    exit;
}

// ===== 3. 获取并初步验证用户输入 =====
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// 检查用户名和密码是否为空
if (empty($username) || empty($password)) {
    setFlashMessage('error', '用户名和密码不能为空。');
    header('Location: /login.php');
    exit;
}

// ===== 4. 数据库查询 =====
// 获取数据库连接
$conn = getDBConnection();

// 使用 prepared statement 查询用户
// 问号 ? 是占位符，稍后由 mysqli_stmt_bind_param 绑定实际值
// 这样做可以彻底防止 SQL 注入 —— SQL 结构与数据分离
$stmt = mysqli_prepare($conn,
    "SELECT id, username, password, role, full_name
     FROM users
     WHERE username = ?
     LIMIT 1"
);

// 绑定参数: 's' 表示 $username 是字符串类型
mysqli_stmt_bind_param($stmt, 's', $username);

// 执行查询
mysqli_stmt_execute($stmt);

// 获取结果集（不直接获取数据，先绑定变量）
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// ===== 5. 验证身份 =====
$login_success = false;

if ($user) {
    // 用户存在，使用 password_verify 验证密码
    // password_verify 是用哈希比较的安全方法，能抵抗时序攻击
    // 注意：不能直接用 == 或 === 比较哈希值！
    if (password_verify($password, $user['password'])) {
        $login_success = true;
    }
}

// ===== 6. 处理登录结果 =====
if ($login_success) {
    // === 登录成功 ===

    // 重新生成 session ID，防止会话固定攻击（Session Fixation）
    // 参数 true 表示删除旧的 session 文件
    session_regenerate_id(true);

    // 将用户信息存入 SESSION，供后续页面验证登录状态时使用
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];

    // 关闭 prepared statement 和数据库连接
    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    // 根据角色重定向到不同页面
    // admin → 管理面板, user → 首页（只读）
    if ($user['role'] === 'admin') {
        header('Location: /admin/dashboard.php');
    } else {
        header('Location: /index.php');
    }
    exit;
} else {
    // === 登录失败 ===

    // 安全原则：不区分"用户名不存在"还是"密码错误"
    // 如果告诉攻击者"用户名不存在"，他们就能枚举出有效用户名
    // 统一返回模糊的错误消息
    setFlashMessage('error', '用户名或密码错误，请重试。');

    // 清理资源
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    mysqli_close($conn);

    // 重定向回登录页面，错误消息通过 Flash Message 显示
    header('Location: /login.php');
    exit;
}
