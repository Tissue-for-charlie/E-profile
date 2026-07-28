<?php
/**
 * ============================================================
 * 文件名: auth.php
 * 功能描述: 认证与授权工具函数集合
 *   提供登录验证、角色检查、CSRF 防护、输出转义等功能。
 *   所有需要权限控制的页面都应 require 本文件。
 *
 * 依赖文件:
 *   - includes/session.php  (会话管理)
 *   - config/database.php   (数据库连接)
 *
 * 安全措施（基于《WEB安全与开发》课程知识）:
 *   1. Session 守卫 —— 检查 $_SESSION['user_id'] 确认登录状态
 *   2. 角色检查   —— 区分 admin 和 user 权限
 *   3. CSRF Token —— 防止跨站请求伪造攻击（课程第23讲）
 *   4. XSS 防护   —— htmlspecialchars() 输出转义（课程第18-19讲）
 * ============================================================
 */

// 确保 session 已启动
require_once __DIR__ . '/session.php';

// ===== 1. 登录状态检查 =====

/**
 * 检查用户是否已登录
 *
 * 判断依据：SESSION 中是否存在 user_id
 * 登录成功后 dologin.php 会将用户信息存入 SESSION
 *
 * @return bool  已登录返回 true，否则返回 false
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

/**
 * 要求用户必须登录才能访问页面
 *
 * 如果未登录，重定向到登录页面并终止脚本执行。
 * 在每个需要登录才能访问的 PHP 文件开头调用此函数。
 *
 * 使用场景: admin/dashboard.php, admin/edit_profile.php 等
 */
function requireLogin()
{
    if (!isLoggedIn()) {
        // 未登录，跳转到登录页
        header('Location: /login.php');
        exit;
    }
}

/**
 * 要求用户必须是管理员角色才能访问
 *
 * 先检查登录状态，再检查角色是否为 admin。
 * 非管理员访问时终止脚本并提示权限不足。
 *
 * 使用场景: admin/manage_users.php（只有管理员能管理用户）
 */
function requireAdmin()
{
    requireLogin(); // 先确保已登录

    if ($_SESSION['role'] !== 'admin') {
        // 已登录但不是管理员 —— 权限不足
        die('权限不足：仅管理员可执行此操作。<br><a href="/index.php">返回首页</a>');
    }
}

// ===== 2. 当前用户信息获取 =====

/**
 * 获取当前登录用户的 ID
 *
 * @return int|null  用户 ID，未登录返回 null
 */
function getCurrentUserId()
{
    return $_SESSION['user_id'] ?? null;
}

/**
 * 判断当前用户是否为管理员
 *
 * @return bool  是管理员返回 true
 */
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * 判断当前用户是否为超级管理员（系统初始 admin 用户）
 *
 * 超级管理员（username='admin'，由 setup.php 创建）拥有最高权限，
 * 可以管理所有其他用户（包括其他管理员）。
 *
 * 被升级为 admin 的普通用户只能管理 role='user' 的普通用户，
 * 不能操作超级管理员或其他已升级的管理员。
 *
 * @return bool
 */
function isSuperAdmin()
{
    return isset($_SESSION['username']) && $_SESSION['username'] === 'admin';
}

/**
 * 获取当前操作应作用于哪个用户的 ID
 *
 * 系统设计为单人作品展示站，所有管理员共享同一套站主资料。
 * - 超级管理员（username='admin'）：操作自己的数据，返回自己的 ID
 * - 升级后的管理员（role='admin' 但 username≠'admin'）：操作站主的数据，返回超级管理员的 ID
 * - 普通用户：操作自己的数据，返回自己的 ID
 *
 * 使用场景: 所有涉及"操作谁的数据"的查询和写入（profile 编辑、项目管理、简历管理）
 * 注意: 身份验证（CSRF、登录检查、禁止自操作等）仍用 getCurrentUserId()
 *
 * @return int 当前操作应作用于的用户 ID
 */
function getEffectiveUserId()
{
    // 超级管理员操作自己的数据
    if (isSuperAdmin()) {
        return getCurrentUserId();
    }

    // 升级后的管理员操作超级管理员（站主）的数据
    if (isAdmin()) {
        // 查询超级管理员（username='admin'，由 setup.php 创建）的 ID
        // 独立打开/关闭连接，不干扰调用方已有的 $conn
        $conn = getDBConnection();
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = 'admin' LIMIT 1");
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        // 找到超级管理员则返回其 ID，否则回退为当前用户（数据库异常时的安全回退）
        return $row ? (int)$row['id'] : getCurrentUserId();
    }

    // 普通用户操作自己的数据
    return getCurrentUserId();
}

// ===== 3. CSRF 防护（跨站请求伪造防护，课程第23讲知识点） =====

/**
 * 生成 CSRF Token 并存入 SESSION
 *
 * 原理:
 *   CSRF（Cross-Site Request Forgery）攻击利用用户已登录的身份，
 *   在用户不知情的情况下伪造请求执行敏感操作。
 *   防御方法：在表单中加入一次性随机 Token，服务端验证该 Token。
 *
 * 使用方式:
 *   在显示表单的页面调用此函数，将返回值放入隐藏域
 *   在表单处理页面调用 validateCSRFToken() 验证
 *
 * @return string  32字节随机字符串的十六进制表示（64个字符）
 */
function generateCSRFToken()
{
    // bin2hex(random_bytes(32)) 生成64位十六进制随机字符串
    // random_bytes 是 PHP 7.0+ 的加密安全随机数生成器
    $token = bin2hex(random_bytes(32));

    // 存入 SESSION，供后续验证使用
    $_SESSION['csrf_token'] = $token;

    return $token;
}

/**
 * 验证 CSRF Token 是否有效
 *
 * 将用户提交的 token 与 SESSION 中的 token 进行哈希比较（防时序攻击）。
 * 验证成功后销毁 token（一次性使用，防止重放攻击）。
 *
 * @param string $token  用户提交的 CSRF token
 * @return bool          验证通过返回 true，否则返回 false
 */
function validateCSRFToken($token)
{
    // 如果 SESSION 中没有 token 或用户提交的为空，验证失败
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }

    // 使用 hash_equals 进行安全比较（防止时序攻击）
    // 不能用 === 或 ==，因为它们的比较时间取决于字符差异的位置
    $valid = hash_equals($_SESSION['csrf_token'], $token);

    // 无论验证是否通过，都删除 token
    // 一次性 token，防止重放攻击（replay attack）
    unset($_SESSION['csrf_token']);

    return $valid;
}

/**
 * 获取 CSRF Token 隐藏域 HTML
 *
 * 便捷函数，一次调用同时生成 token 并输出隐藏 input
 *
 * @return string  HTML 隐藏域代码，可直接在表单中使用
 */
function csrfField()
{
    $token = generateCSRFToken();
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

// ===== 4. XSS 防护（跨站脚本攻击防护，课程第18-19讲知识点） =====

/**
 * 输出前转义 —— 防止 XSS 攻击
 *
 * 原理:
 *   XSS（Cross-Site Scripting）攻击者在页面中注入恶意 <script> 标签。
 *   htmlspecialchars() 将 HTML 特殊字符转换为实体：
 *     < → &lt;   > → &gt;   " → &quot;   ' → &#039;   & → &amp;
 *   这样浏览器就会将恶意代码当作文本显示，而不是执行。
 *
 * @param string $str  需要转义的字符串
 * @return string      转义后的安全字符串
 */
function h($str)
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// ===== 5. 消息提示（Flash Message） =====

/**
 * 设置一次性提示消息（Flash Message）
 *
 * 消息存储在 SESSION 中，在下次页面加载时显示并被清除。
 * 常用于表单提交后的反馈（如"保存成功"、"操作失败"）。
 *
 * @param string $type    消息类型: 'success' / 'error' / 'info'
 * @param string $message 消息文本内容
 */
function setFlashMessage($type, $message)
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * 获取并清除 Flash Message
 *
 * @return array|null  消息数组 ['type'=>'success','message'=>'...'] 或 null
 */
function getFlashMessage()
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']); // 只显示一次，获取后立即清除
        return $flash;
    }
    return null;
}

// ===== 6. 登录日志记录 =====

/**
 * 记录登录尝试到数据库
 *
 * @param string $username  尝试登录的用户名
 * @param bool   $success   是否成功
 */
function logLoginAttempt($username, $success)
{
    require_once __DIR__ . '/../config/database.php';
    $conn = getDBConnection();

    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);

    $stmt = mysqli_prepare($conn,
        "INSERT INTO login_log (username, ip_address, success, user_agent) VALUES (?, ?, ?, ?)"
    );
    $s = $success ? 1 : 0;
    mysqli_stmt_bind_param($stmt, 'ssis', $username, $ip, $s, $ua);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}

// ===== 7. 操作日志记录 =====

/**
 * 记录管理员关键操作
 *
 * @param string $action      操作类型: update_profile, add_project, edit_project, delete_project, upload_resume, toggle_active, delete_resume, toggle_role, delete_user
 * @param string $target_type 操作对象类型: profile, project, resume, user
 * @param int|null $target_id 操作对象ID
 * @param string $details     操作详情
 */
function logAdminAction($action, $target_type = '', $target_id = null, $details = '')
{
    require_once __DIR__ . '/../config/database.php';
    $conn = getDBConnection();

    $user_id = $_SESSION['user_id'] ?? 0;
    $username = $_SESSION['username'] ?? 'unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';

    $stmt = mysqli_prepare($conn,
        "INSERT INTO operation_log (user_id, username, action, target_type, target_id, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, 'isssiss', $user_id, $username, $action, $target_type, $target_id, $details, $ip);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    mysqli_close($conn);
}
