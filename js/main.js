/**
 * ============================================================
 * 文件名: main.js
 * 功能描述: 全局前端交互脚本
 *   提供页面级别的轻量交互功能：
 *   1. Flash Message 自动消失
 *   2. 平滑滚动（锚点导航）
 *   3. 表单客户端验证辅助
 *   4. 表格行点击高亮
 *
 * 设计原则:
 *   - 纯 Vanilla JavaScript（无 jQuery/框架依赖）
 *   - 渐进增强（Progressive Enhancement）：
 *     即使 JS 被禁用，页面核心功能仍可正常工作
 *   - 事件委托减少 DOM 事件绑定数量
 *
 * 对应课程知识:
 *   - DOMContentLoaded 事件 —— 等 DOM 加载完成后再操作
 *   - DOM 操作 —— querySelector / classList
 *   - 事件处理 —— addEventListener (DOM 2级事件)
 *   - setTimeout 定时器 —— 延迟执行
 * ============================================================
 */

// 等待 DOM 完全加载后再执行脚本
// DOMContentLoaded 比 window.onload 更早触发（不需要等图片等资源加载完）
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

    // ===== 1. Flash Message 自动消失 =====
    initFlashMessage();

    // ===== 2. 平滑滚动 =====
    initSmoothScroll();

    // ===== 3. 导航栏当前页面高亮 =====
    initActiveNavHighlight();

    // ===== 4. 布局切换器 =====
    initLayoutSwitcher();
});

/**
 * Flash Message（一次性提示消息）自动消失
 *
 * 在 4 秒后自动淡出并移除消息元素。
 * 用户在浏览页面时看到操作反馈后，消息自动消失，不干扰阅读。
 */
function initFlashMessage() {
    var flashMsg = document.getElementById('flash-message');

    // 如果没有 flash 消息，直接返回
    if (!flashMsg) {
        return;
    }

    // 4 秒后开始淡出动画
    setTimeout(function () {
        // 添加淡出过渡效果
        flashMsg.style.transition = 'opacity 0.5s ease';
        flashMsg.style.opacity = '0';

        // 过渡动画结束后（0.5秒后）从 DOM 中移除元素
        setTimeout(function () {
            if (flashMsg.parentNode) {
                flashMsg.parentNode.removeChild(flashMsg);
            }
        }, 500);
    }, 4000);  // 4 秒显示时间
}

/**
 * 启用页面内平滑滚动
 *
 * 拦截所有指向页面内锚点（#xxx）的链接点击事件，
 * 使用 scrollIntoView 实现平滑滚动效果。
 *
 * 使用事件委托（Event Delegation）：在 document 上监听，
 * 而不是给每个链接单独绑定事件，性能更好。
 */
function initSmoothScroll() {
    document.addEventListener('click', function (event) {
        var target = event.target;

        // 向上查找最近的 <a> 标签（因为点击的可能只是链接内的文字）
        while (target && target.tagName !== 'A') {
            target = target.parentNode;
            if (!target || target === document) {
                return;  // 点击的不是链接，退出
            }
        }

        // 获取链接的 href 属性
        var href = target.getAttribute('href');

        // 只处理页面内锚点链接（以 # 开头）
        if (href && href.startsWith('#')) {
            var targetElement = document.querySelector(href);

            if (targetElement) {
                // 阻止默认跳转行为
                event.preventDefault();

                // 使用 scrollIntoView 实现平滑滚动
                targetElement.scrollIntoView({
                    behavior: 'smooth',  // 平滑滚动
                    block: 'start'       // 滚动到元素顶部
                });
            }
        }
    });
}

/**
 * 根据当前 URL 高亮导航栏中的对应链接
 *
 * 比较每个导航链接的 href 与当前页面路径，
 * 匹配的链接添加高亮样式，帮助用户了解当前位置。
 */
function initActiveNavHighlight() {
    var currentPath = window.location.pathname;

    // 找到站点导航栏中的所有链接
    var navLinks = document.querySelectorAll('.site-nav a');

    // 遍历每个链接，判断是否匹配当前页面
    for (var i = 0; i < navLinks.length; i++) {
        var link = navLinks[i];
        var linkPath = link.getAttribute('href');

        // 如果链接路径与当前路径匹配（完全匹配或首页匹配）
        if (linkPath && linkPath !== '#' && currentPath.indexOf(linkPath.replace('/','')) !== -1) {
            // 添加高亮样式
            link.style.color = '#ffffff';
            link.style.background = 'rgba(255, 255, 255, 0.15)';
        }
    }
}

/**
 * ===== 4. 布局切换器 =====
 *
 * 在导航栏中循环切换页面布局模式：
 *   默认布局 → 双栏布局 → 瀑布流布局 → 回到默认
 *
 * 布局偏好保存在 localStorage，键名为 'profile-layout-preference'。
 * 只在个人简介页（存在 .profile-hero 元素）上应用布局。
 */

// 布局配置数组
var LAYOUT_CONFIGS = [
    { name: 'default',   icon: '☰', title: '切换页面布局 (当前: 默认布局)' },
    { name: 'dual',      icon: '◫', title: '切换页面布局 (当前: 双栏布局)' },
    { name: 'waterfall', icon: '▥', title: '切换页面布局 (当前: 瀑布流布局)' }
];

var LAYOUT_STORAGE_KEY = 'profile-layout-preference';

/**
 * 当前是否为可应用布局的页面（即存在 .profile-hero）
 */
function isProfilePage() {
    return document.querySelector('.profile-hero') !== null;
}

/**
 * 根据布局名称获取其在配置数组中的索引
 */
function getLayoutIndex(name) {
    for (var i = 0; i < LAYOUT_CONFIGS.length; i++) {
        if (LAYOUT_CONFIGS[i].name === name) return i;
    }
    return 0;  // 未匹配时返回默认
}

/**
 * 获取当前布局索引（从 localStorage 读取，失败则回退默认）
 */
function getCurrentLayoutIndex() {
    var saved = null;
    try {
        saved = localStorage.getItem(LAYOUT_STORAGE_KEY);
    } catch (e) {
        // localStorage 不可用时静默回退
    }
    return getLayoutIndex(saved);
}

/**
 * 应用指定索引的布局
 */
function applyLayout(index) {
    if (!isProfilePage()) return;

    var layout = LAYOUT_CONFIGS[index];

    // 移除 body 上所有旧的 layout-* 类
    for (var i = 0; i < LAYOUT_CONFIGS.length; i++) {
        document.body.classList.remove('layout-' + LAYOUT_CONFIGS[i].name);
    }

    // 添加目标布局类
    document.body.classList.add('layout-' + layout.name);

    // 更新按钮图标和提示文字
    var iconEl = document.querySelector('#layout-switcher-btn .layout-icon');
    var btn = document.getElementById('layout-switcher-btn');
    if (iconEl) iconEl.textContent = layout.icon;
    if (btn) btn.title = layout.title;

    // 持久化到 localStorage
    try {
        localStorage.setItem(LAYOUT_STORAGE_KEY, layout.name);
    } catch (e) {
        // 静默失败
    }
}

/**
 * 切换到下一个布局
 */
function cycleLayout() {
    if (!isProfilePage()) return;

    var current = getCurrentLayoutIndex();
    var next = (current + 1) % LAYOUT_CONFIGS.length;
    applyLayout(next);
}

/**
 * 初始化布局切换器：绑定按钮事件 + 恢复上次布局
 */
function initLayoutSwitcher() {
    var btn = document.getElementById('layout-switcher-btn');
    if (btn) {
        btn.addEventListener('click', cycleLayout);
    }

    // 恢复保存的布局偏好
    if (isProfilePage()) {
        applyLayout(getCurrentLayoutIndex());
    }
}

/**
 * 头像上传预览
 *
 * 当用户选择文件后，通过 FileReader 读取并在页面上即时预览，
 * 免去上传后才能看到效果的等待。
 *
 * @param {HTMLInputElement} input  文件选择 input 元素
 */
function previewAvatar(input) {
    var file = input.files[0];
    if (!file) return;

    // 显示文件名
    var fileNameSpan = document.getElementById('avatar-file-name');
    if (fileNameSpan) {
        fileNameSpan.textContent = file.name;
    }

    // 验证文件类型
    var allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (allowedTypes.indexOf(file.type) === -1) {
        alert('不支持的文件格式。请选择 JPG、PNG、GIF 或 WebP 格式的图片。');
        input.value = '';
        if (fileNameSpan) fileNameSpan.textContent = '未选择文件';
        return;
    }

    // 验证文件大小 (2MB)
    if (file.size > 2 * 1024 * 1024) {
        alert('图片文件不能超过 2MB，请压缩后重新上传。');
        input.value = '';
        if (fileNameSpan) fileNameSpan.textContent = '未选择文件';
        return;
    }

    // 使用 FileReader 读取本地图片并显示预览
    var reader = new FileReader();
    reader.onload = function (e) {
        var preview = document.getElementById('avatar-preview');
        var placeholder = document.getElementById('avatar-placeholder');

        if (preview) {
            preview.src = e.target.result;
            preview.style.display = 'inline-block';
        }
        if (placeholder) {
            placeholder.style.display = 'none';
        }

        // 清除"移除头像"标记
        var removeFlag = document.getElementById('remove-avatar-flag');
        if (removeFlag) removeFlag.value = '0';
    };
    reader.readAsDataURL(file);
}

/**
 * 移除头像
 *
 * 清除预览、显示占位符、设置移除标记。
 * 保存时 save_profile.php 会删除旧头像文件并清空 avatar_url。
 */
function removeAvatar() {
    if (!confirm('确定要移除当前头像吗？移除后将显示默认头像。')) return;

    // 隐藏头像图片预览，显示占位符
    var preview = document.getElementById('avatar-preview');
    var placeholder = document.getElementById('avatar-placeholder');
    if (preview) preview.style.display = 'none';
    if (placeholder) placeholder.style.display = 'flex';

    // 清除文件选择
    var fileInput = document.getElementById('avatar-file');
    if (fileInput) fileInput.value = '';

    // 清除文件名提示
    var fileNameSpan = document.getElementById('avatar-file-name');
    if (fileNameSpan) fileNameSpan.textContent = '未选择文件';

    // 设置隐藏域标记（告诉后端删除头像）
    var removeFlag = document.getElementById('remove-avatar-flag');
    if (removeFlag) removeFlag.value = '1';
}

/**
 * 表单提交前的通用确认对话框
 *
 * 可用于任何需要确认操作的按钮
 * 使用方式: <button onclick="return confirmAction('确定要执行此操作吗？')">
 *
 * @param {string} message  确认提示文本
 * @returns {boolean}       用户点击"确定"返回 true，"取消"返回 false
 */
function confirmAction(message) {
    return confirm(message);
}

/**
 * 微信二维码上传预览
 *
 * 复用头像上传的 FileReader 预览模式。
 * 当用户在编辑页面选择二维码图片后，即时在页面上预览，
 * 免去上传后才能看到效果的等待。
 *
 * @param {HTMLInputElement} input  文件选择 input 元素
 */
function previewQR(input) {
    var file = input.files[0];
    if (!file) return;

    // 更新文件名提示
    var fileNameSpan = document.getElementById('qr-file-name');
    if (fileNameSpan) {
        fileNameSpan.textContent = file.name;
    }

    // 客户端验证：仅允许图片格式
    var allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (allowedTypes.indexOf(file.type) === -1) {
        alert('不支持的文件格式。请选择 JPG、PNG、GIF 或 WebP 格式的图片。');
        input.value = '';
        if (fileNameSpan) fileNameSpan.textContent = '未选择文件';
        return;
    }

    // 客户端验证：文件大小不超过 2MB
    if (file.size > 2 * 1024 * 1024) {
        alert('图片文件不能超过 2MB，请压缩后重新上传。');
        input.value = '';
        if (fileNameSpan) fileNameSpan.textContent = '未选择文件';
        return;
    }

    // 使用 FileReader 读取本地图片并显示预览
    var reader = new FileReader();
    reader.onload = function (e) {
        var preview = document.getElementById('qr-preview');
        var placeholder = document.getElementById('qr-placeholder');

        if (preview) {
            preview.src = e.target.result;
            preview.style.display = 'inline-block';
        }
        if (placeholder) {
            placeholder.style.display = 'none';
        }

        // 清除"移除二维码"标记（因为用户重新选择了文件）
        var removeFlag = document.getElementById('remove-qr-flag');
        if (removeFlag) removeFlag.value = '0';
    };
    reader.readAsDataURL(file);
}

/**
 * 移除微信二维码
 *
 * 清除预览、显示占位符、设置移除标记。
 * 保存时 save_profile.php 会删除旧二维码文件并清空 wechat_qr_url。
 */
function removeQR() {
    if (!confirm('确定要移除当前微信二维码吗？移除后联系方式中将不再显示二维码。')) return;

    // 隐藏二维码图片预览，显示占位符
    var preview = document.getElementById('qr-preview');
    var placeholder = document.getElementById('qr-placeholder');
    if (preview) preview.style.display = 'none';
    if (placeholder) placeholder.style.display = 'flex';

    // 清除文件选择器
    var fileInput = document.getElementById('qr-file');
    if (fileInput) fileInput.value = '';

    // 清除文件名提示
    var fileNameSpan = document.getElementById('qr-file-name');
    if (fileNameSpan) fileNameSpan.textContent = '未选择文件';

    // 设置隐藏域标记（告诉后端删除二维码）
    var removeFlag = document.getElementById('remove-qr-flag');
    if (removeFlag) removeFlag.value = '1';
}

/**
 * 项目附件文件名预览
 *
 * 用户选择附件文件后，在页面上显示选中的文件名，
 * 仅做客户端反馈，不做格式验证（服务端会做 finfo MIME 检测）。
 *
 * @param {HTMLInputElement} input  文件选择 input 元素
 */
function previewAttachment(input) {
    var file = input.files[0];
    if (!file) return;
    var fileNameSpan = document.getElementById('attachment-file-name');
    if (fileNameSpan) {
        fileNameSpan.textContent = file.name;
    }
}

/**
 * 简历版本切换
 *
 * 当用户在公开页面的下拉菜单中切换简历版本时，
 * 同步更新"在线预览"和"下载简历"两个按钮的链接地址。
 *
 * @param {string} filePath  新选中的简历文件路径
 */
