<?php
/**
 * ============================================================
 * 文件名: logout.php
 * 功能描述: 用户退出登录
 *   销毁当前用户的 SESSION 数据并重定向到首页。
 *   退出后用户变为未登录状态，只能浏览公开内容。
 *
 * 流程:
 *   1. 启动 session
 *   2. 清空 $_SESSION 数组
 *   3. 删除服务器上的 session 文件
 *   4. 删除客户端 Cookie
 *   5. 重定向到首页
 *
 * 安全:
 *   彻底清除所有 session 痕迹，防止 session 残留导致的安全问题
 * ============================================================
 */

// 启动会话（session.php 会检查避免重复 start）
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/auth.php';

// ===== 步骤 1: 清空 SESSION 全局数组 =====
// $_SESSION = [] 清空所有 session 变量
$_SESSION = [];

// ===== 步骤 2: 删除服务器端的 session 文件 =====
// session_destroy() 销毁服务端存储的 session 数据
session_destroy();

// ===== 步骤 3: 删除客户端的 session Cookie =====
// 将 PHPSESSID cookie 的过期时间设为过去的时间，浏览器会自动删除它
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),      // Cookie 名称（通常是 PHPSESSID）
        '',                  // 值为空
        time() - 42000,      // 过期时间设为过去（42,000 秒前）
        $params["path"],     // Cookie 路径
        $params["domain"],   // Cookie 域名
        $params["secure"],   // 是否仅 HTTPS
        $params["httponly"]  // 是否仅 HTTP（禁止 JS 访问）
    );
}

// ===== 步骤 4: 重定向到首页 =====
// 退出后回到公开的简历浏览页面
header('Location: /index.php');
exit;
