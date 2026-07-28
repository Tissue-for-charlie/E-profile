<?php
/**
 * ============================================================
 * 文件名: login.php
 * 功能描述: 用户登录页面
 *   提供登录表单，包含用户名和密码输入框。
 *   已登录用户访问此页面会自动跳转到首页。
 *
 * 表单提交到: dologin.php
 *
 * 安全措施:
 *   - CSRF Token 防止跨站请求伪造
 *   - 密码使用 type="password" 隐藏输入
 *   - autocomplete="off" 防止浏览器缓存敏感信息
 *   - 已登录用户不显示登录表单，直接重定向
 *
 * 页面风格: 居中卡片式布局，简洁沉稳
 * ============================================================
 */

// 引入依赖文件
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// 如果用户已经登录，直接跳转到首页（无需重复登录）
if (isLoggedIn() && !isset($_GET['force'])) {
    header('Location: /index.php');
    exit;
}

// 引入页面头部（包含 <head> 和导航栏）
require_once __DIR__ . '/includes/header.php';
?>

<!-- ===== 登录表单区域 ===== -->
<div class="auth-container">
    <div class="auth-card">
        <!-- 页面标题 -->
        <h1>🔐 用户登录</h1>

        <!--
            登录表单:
            - action: 提交到 dologin.php 处理
            - method: POST（密码等敏感数据不应通过 URL 传递，所以使用 POST）
            - autocomplete: off 表示禁用浏览器自动填充
        -->
        <form action="/dologin.php" method="post" autocomplete="off">
            <!--
                CSRF Token 隐藏域
                用于防止跨站请求伪造攻击（课程第23讲）
                服务端会验证此 token 是否与 SESSION 中的一致
            -->
            <?php echo csrfField(); ?>

            <!-- 用户名字段 -->
            <div class="form-group">
                <label for="username">用户名</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    placeholder="请输入用户名"
                    required
                    autofocus
                >
            </div>

            <!-- 密码字段 -->
            <div class="form-group">
                <label for="password">密码</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="请输入密码"
                    required
                >
            </div>

            <!-- 提交按钮 -->
            <div class="form-group" style="margin-top: 24px;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    登 录
                </button>
            </div>
        </form>

        <!-- 底部链接：跳转到注册页面 -->
        <div class="auth-footer">
            还没有账户？
            <a href="/register.php?force=1">立即注册</a>
            &nbsp;|&nbsp;
            <a href="/index.php">返回首页</a>
        </div>
    </div>
</div>

<?php
// 引入页面页脚
require_once __DIR__ . '/includes/footer.php';
