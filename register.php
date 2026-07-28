<?php
/**
 * ============================================================
 * 文件名: register.php
 * 功能描述: 用户注册页面
 *   提供注册表单，新用户填写信息后可创建普通用户账户。
 *   普通用户登录后只能浏览（只读），不能编辑内容。
 *
 * 表单提交到: doregister.php
 *
 * 安全措施:
 *   - CSRF Token 防护
 *   - 密码确认（两次输入一致）
 *   - 客户端 JS 初步验证 + 服务端最终验证
 *   - 密码最小长度限制
 *
 * 页面风格: 居中卡片式布局，与登录页风格统一
 * ============================================================
 */

// 引入依赖
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// 已登录用户不需要注册，直接跳转首页
if (isLoggedIn() && !isset($_GET['force'])) {
    header('Location: /index.php');
    exit;
}

// 引入页面头部
require_once __DIR__ . '/includes/header.php';
?>

<!-- ===== 注册表单区域 ===== -->
<div class="auth-container">
    <div class="auth-card">
        <h1>📝 用户注册</h1>

        <!--
            注册表单:
            - action: 提交到 doregister.php 处理
            - method: POST（用户数据通过请求体提交）
            - onsubmit: 客户端 JS 初步验证，拦截明显错误，减轻服务端压力
        -->
        <form action="/doregister.php" method="post" id="register-form" autocomplete="off" onsubmit="return validateRegisterForm()">
            <!-- CSRF 防护 Token -->
            <?php echo csrfField(); ?>

            <!-- 用户名字段 -->
            <div class="form-group">
                <label for="username">用户名 <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    placeholder="3-20个字符，字母或数字"
                    required
                    minlength="3"
                    maxlength="20"
                    pattern="[a-zA-Z0-9_]{3,20}"
                    autofocus
                >
                <div class="form-help">用户名由 3-20 个字母、数字或下划线组成</div>
            </div>

            <!-- 密码字段 -->
            <div class="form-group">
                <label for="password">密码 <span class="text-danger">*</span></label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="至少6位密码"
                    required
                    minlength="6"
                >
                <div class="form-help">密码长度至少6位</div>
            </div>

            <!-- 确认密码字段 -->
            <div class="form-group">
                <label for="password_confirm">确认密码 <span class="text-danger">*</span></label>
                <input
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    class="form-control"
                    placeholder="请再次输入密码"
                    required
                >
                <div id="password-match-msg" class="form-help text-danger hidden">两次输入的密码不一致</div>
            </div>

            <!-- 全名字段（选填） -->
            <div class="form-group">
                <label for="full_name">姓名</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    class="form-control"
                    placeholder="请输入您的姓名（选填）"
                    maxlength="50"
                >
            </div>

            <!-- 密保问题（用于找回密码） -->
            <div class="form-group">
                <label for="security_question">密保问题 <span class="text-danger">*</span></label>
                <select id="security_question" name="security_question" class="form-control" required>
                    <option value="">-- 请选择密保问题 --</option>
                    <option value="你就读的第一所小学叫什么？">你就读的第一所小学叫什么？</option>
                    <option value="你的母亲的姓名是？">你的母亲的姓名是？</option>
                    <option value="你最喜欢的老师叫什么？">你最喜欢的老师叫什么？</option>
                    <option value="你的出生城市是？">你的出生城市是？</option>
                    <option value="你的第一只宠物的名字是？">你的第一只宠物的名字是？</option>
                    <option value="你高中最好的朋友叫什么？">你高中最好的朋友叫什么？</option>
                </select>
                <div class="form-help">用于忘记密码时验证身份，请牢记答案</div>
            </div>
            <!-- 提交按钮 -->
            <div class="form-group">
                <label for="security_answer">密保答案 <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="security_answer"
                    name="security_answer"
                    class="form-control"
                    placeholder="请输入您的密保答案"
                    required
                    maxlength="100"
                >
                <div class="form-help">请填写真实答案，区分大小写</div>
            </div>
            <div class="form-group" style="margin-top: 24px;">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    注 册
                </button>
                 
       </div>
        </form>

        <!-- 底部链接 -->
        <div class="auth-footer">
            已有账户？
            <a href="/login.php?force=1">立即登录</a>
            &nbsp;|&nbsp;
            <a href="/index.php">返回首页</a>
        </div>
    </div>
</div>

<!-- ===== 客户端表单验证脚本 ===== -->
<!-- 放在 footer 之前，确保 DOM 已加载 -->
<script>
/**
 * 注册表单客户端验证
 *
 * JS 端验证的优点是即时反馈，用户体验好。
 * 但不能依赖仅客户端验证，服务端必须再次验证（客户端可以绕过）。
 *
 * @returns {boolean}  验证通过返回 true，否则 false（阻止表单提交）
 */
function validateRegisterForm() {
    var password = document.getElementById('password').value;
    var passwordConfirm = document.getElementById('password_confirm').value;
    var msgEl = document.getElementById('password-match-msg');

    // 验证两次密码是否一致
    if (password !== passwordConfirm) {
        msgEl.classList.remove('hidden');
        document.getElementById('password_confirm').focus();
        return false;  // 阻止表单提交
    }

    msgEl.classList.add('hidden');

    // 验证密码长度
    if (password.length < 6) {
        alert('密码长度至少为6位。');
        return false;
    }

    return true;  // 验证通过，允许提交
}
</script>

<?php
// 引入页面页脚
require_once __DIR__ . '/includes/footer.php';
