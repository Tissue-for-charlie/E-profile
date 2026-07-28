<?php
/**
 * ============================================================
 * 文件名: header.php
 * 功能描述: 全局页面头部
 *   包含 HTML 文档声明、meta 数据、CSS 引入、导航栏
 * ============================================================
 */

// 输出安全响应头
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("X-Permitted-Cross-Domain-Policies: none");
header("Referrer-Policy: strict-origin-when-cross-origin");

// 确保 auth.php 中的函数可用
if (!function_exists('isLoggedIn')) {
    require_once __DIR__ . '/auth.php';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>个人简介 - Profile</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>

<!-- ===== 顶部导航栏 ===== -->
<header class="site-header">
    <div class="header-inner">
        <div class="site-brand">
        <a href="/index.php">📄 Profile</a>
        </div>

        <nav>
            <ul class="site-nav">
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
                <li><a href="/index.php">首页</a></li>

                <?php if (isLoggedIn()): ?>
                    <li><span class="nav-username">👁 <?php echo h($_SESSION['username']); ?></span></li>

                    <?php if (isAdmin()): ?>
                        <li><a href="/admin/dashboard.php">📑 管理面板</a></li>
                    <?php endif; ?>

                    <li><a href="/logout.php" class="nav-logout">退出</a></li>

                <?php else: ?>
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
$flash = getFlashMessage();
if ($flash): ?>
    <div class="alert alert-<?php echo h($flash['type']); ?>" id="flash-message">
        <?php echo h($flash['message']); ?>
    </div>
<?php endif; ?>
