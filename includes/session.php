<?php
/**
 * ============================================================
 * 文件名: session.php
 * 功能描述: 会话初始化辅助文件
 *   确保 session_start() 只被调用一次。
 *   所有需要操作 SESSION 的页面都应该先 require 本文件。
 *
 * 安全特性:
 *   1. session_status() 检查避免重复 start 导致的 PHP 警告
 *   2. 30 分钟无操作自动超时
 *   3. 关闭浏览器后会话自动失效（cookie_lifetime=0）
 *   4. Cookie 安全标志: Secure + HttpOnly + SameSite=Strict
 * ============================================================
 */

// 设置会话 Cookie 参数（每次请求都重新设置，确保参数生效）
session_set_cookie_params([
    'lifetime' => 0,        // 0 = 关闭浏览器即过期
    'path'     => '/',
    'domain'   => '',
    'secure'   => true,     // 仅 HTTPS
    'httponly' => true,     // 禁止 JavaScript 访问
    'samesite' => 'Strict'  // 严格 SameSite 策略
]);

// 只有在 session 未激活时才启动，避免重复调用 session_start() 报错
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===== 会话超时检测（15 分钟无操作自动退出） =====
// 放在 if 块外面，确保每次请求都检查
if (isset($_SESSION['LAST_ACTIVITY'])) {
    $session_timeout = 900; // 15 分钟（比 30 分钟更安全）
    $elapsed = time() - $_SESSION['LAST_ACTIVITY'];
    if ($elapsed > $session_timeout) {
        // 超时：清除所有会话数据
        $_SESSION = [];
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }
}
// 更新最后活动时间
$_SESSION['LAST_ACTIVITY'] = time();