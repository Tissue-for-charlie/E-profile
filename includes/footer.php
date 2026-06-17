<?php
/**
 * ============================================================
 * 文件名: footer.php
 * 功能描述: 全局页面页脚
 *   关闭 <main> 和 <body> 标签，显示版权信息。
 *   所有面向用户的页面都应在内容结束后 require 本文件。
 *
 * 使用方式:
 *   require_once __DIR__ . '/../includes/footer.php';
 * ============================================================
 */
?>
</main><!-- /.site-main -->

<!-- ===== 页脚区域 ===== -->
<footer class="site-footer">
    <p>&copy; <?php echo date('Y'); ?> Personal Profile. All rights reserved.</p>
    <p style="font-size: 12px; opacity: 0.7; margin-top: 4px;">
        Built with HTML5, CSS3, JavaScript &amp; PHP
    </p>
</footer>

<!-- ===== 右上角浮动气泡：简历预览 + 下载 ===== -->
<?php if (!empty($active_resume)): ?>
<div class="floating-corner-topright">
    <a
        href="<?php echo h($active_resume['file_path']); ?>"
        class="floating-resume-btn floating-resume-preview"
        target="_blank"
        rel="noopener noreferrer"
    >
        👁️ 预览简历
    </a>
    <a
        href="<?php echo h($active_resume['file_path']); ?>"
        class="floating-resume-btn floating-resume-download"
        download
    >
        ⬇️ 下载简历
    </a>
</div>
<?php endif; ?>

<!-- ===== 引入 JavaScript（放在页面底部，加快渲染速度） ===== -->
<script src="/js/main.js"></script>
</body>
</html>
