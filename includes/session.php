<?php
/**
 * ============================================================
 * 文件名: session.php
 * 功能描述: 会话初始化辅助文件
 *   确保 session_start() 只被调用一次。
 *   所有需要操作 SESSION 的页面都应该先 require 本文件。
 *
 * 原理:
 *   PHP 的 session 机制通过服务端文件存储用户状态数据，
 *   浏览器通过 Cookie（PHPSESSID）关联到服务端 session 文件。
 *
 * 安全:
 *   session_status() 检查避免重复 start 导致的 PHP 警告。
 * ============================================================
 */

// 只有在 session 未激活时才启动，避免重复调用 session_start() 报错
if (session_status() === PHP_SESSION_NONE) {
    // 启动 PHP 会话，服务器生成唯一的 session_id 并通过 Cookie 发送给浏览器
    session_start();
}
