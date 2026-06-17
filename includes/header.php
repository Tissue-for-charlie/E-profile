<?php
/**
 * ============================================================
 * 文件名: header.php
 * 功能描述: 全局页面头部
 *   包含 HTML5 文档声明、<head> 元数据、CSS 引入、导航栏。
 *   所有面向用户的页面都应 require 本文件。
 *
 * 使用方式:
 *   require_once __DIR__ . '/../includes/auth.php';  // 或其他前置依赖
 *   require_once __DIR__ . '/../includes/header.php';
 *
 * 依赖文件:
 *   - includes/auth.php  (isLoggedIn, isAdmin, h, getFlashMessage 等)
 *   - css/style.css       (全局样式)
 *
 * 语义化标签（对应课程第1讲）:
 *   <header>  — 页头区域
 *   <nav>     — 导航区域
 *   <main>    — 主要内容区域
 * ============================================================
 */

// 确保 auth.php 中的函数可用（如果调用方还没引入的话）
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/auth.php';
}
?>
<!DOCTYPE html>
<!-- HTML5 文档声明，必须是第一行，告诉浏览器使用标准模式渲染 -->
<html lang="zh-CN">
<head>
    <!-- 字符编码：UTF-8 支持中文和全球语言文字 -->
    <meta charset="UTF-8">

    <!-- 视口设置：确保在移动设备上正确缩放和显示 -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- 页面标题，显示在浏览器标签栏 -->
    <title>个人简介 - Profile</title>

    <!-- 引入全局样式表 -->
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>

<!-- ===== 顶部导航栏 ===== -->
<header class="site-header">
    <div class="header-inner">
        <!-- 网站品牌/Logo，点击回到首页 -->
        <div class="site-brand">
        <a href="/index.php">📄 Profile</a>
        </div>

        <!-- 导航链接列表 -->
        <nav>
            <ul class="site-nav">
                <!-- 布局切换按钮：仅在展示页面显示，管理面板不显示 -->
                <?php if (strpos($_SERVER['REQUEST_URI'], '/admin/') === false): ?>
                <li class="layout-switcher-li">
                    <button
                        id="layout-switcher-btn"
                        class="layout-switcher-btn"
                        title="切换页面布局"
                        aria-label="切换页面布局"
                        type="button"
                    >
                        <span class="layout-icon" aria-hidden="true">☰</span>
                        <span class="layout-label">布局</span>
                    </button>
                </li>
                <?php endif; ?>
                <!-- 首页链接，始终可见 -->
                <li><a href="/index.php">首页</a></li>

                <?php if (isLoggedIn()): ?>
                    <!-- ===== 已登录状态 ===== -->
                    <!-- 显示当前用户名 -->
                    <li><span class="nav-username">👤 <?php echo h($_SESSION['username']); ?></span></li>

                    <?php if (isAdmin()): ?>
                        <!-- 管理员专属导航链接 -->
                        <li><a href="/admin/dashboard.php">📊 管理面板</a></li>
                    <?php endif; ?>

                    <!-- 所有登录用户可见的退出链接 -->
                    <li><a href="/logout.php" class="nav-logout">退出</a></li>

                <?php else: ?>
                    <!-- ===== 未登录状态 ===== -->
                    <!-- 公开访问时显示登录入口，不影响简历浏览体验 -->
                    <li><a href="/login.php">登录</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>

<!-- ===== 主内容区域开始 ===== -->
<main class="site-main">

<?php
// ===== 显示 Flash Message（一次性提示消息） =====
// 用于表单提交后的反馈，如"保存成功"、"操作失败"等
$flash = getFlashMessage();
if ($flash): ?>
    <div class="alert alert-<?php echo h($flash['type']); ?>" id="flash-message">
        <?php echo h($flash['message']); ?>
    </div>
<?php endif; ?>
