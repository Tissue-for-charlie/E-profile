<?php
/**
 * ============================================================
 * 文件名: save_resume.php
 * 功能描述: 简历PDF文件上传保存（纯后端，无 HTML 输出）
 *   处理来自 manage_resumes.php 的简历文件上传。
 *   使用 finfo 验证文件是否为真正的 PDF 格式。
 *
 * 安全措施:
 *   1. 只接受 POST 请求
 *   2. CSRF Token 验证
 *   3. Prepared Statement 防 SQL 注入
 *   4. finfo MIME 类型验证（仅允许 application/pdf）
 *   5. 文件大小限制（最大 10MB）
 *   6. 登录状态验证
 *
 * 依赖文件:
 *   - ../config/database.php
 *   - ../includes/auth.php
 * ============================================================
 */

// 引入依赖
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// ===== 1. 只接受 POST 请求 =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /admin/manage_resumes.php');
    exit;
}

// ===== 2. 登录验证 =====
requireLogin();

// ===== 3. CSRF Token 验证 =====
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    setFlashMessage('error', '安全验证失败，请返回页面重新提交。');
    header('Location: /admin/manage_resumes.php');
    exit;
}

// ===== 4. 文件上传验证 =====
// 检查是否有文件上传且没有错误
if (!isset($_FILES['resume']) || $_FILES['resume']['error'] !== UPLOAD_ERR_OK) {
    // 根据不同的错误码返回不同的提示
    $error_messages = [
        UPLOAD_ERR_INI_SIZE   => '文件大小超过服务器限制。',
        UPLOAD_ERR_FORM_SIZE  => '文件大小超过表单限制。',
        UPLOAD_ERR_PARTIAL    => '文件上传不完整，请重试。',
        UPLOAD_ERR_NO_FILE    => '请选择一个 PDF 文件。',
        UPLOAD_ERR_NO_TMP_DIR => '服务器配置错误，缺少临时目录。',
        UPLOAD_ERR_CANT_WRITE => '服务器无法写入文件，请联系管理员。',
    ];
    $error_code = $_FILES['resume']['error'] ?? UPLOAD_ERR_NO_FILE;
    $error_msg = $error_messages[$error_code] ?? '文件上传失败，请稍后重试。';
    setFlashMessage('error', $error_msg);
    header('Location: /admin/manage_resumes.php');
    exit;
}

$file = $_FILES['resume'];

// ===== 5. MIME 类型验证（使用 finfo 检测真实类型，不信任客户端声明） =====
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime_type = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

// 简历仅允许 PDF 格式
if ($mime_type !== 'application/pdf') {
    setFlashMessage('error', '仅支持 PDF 格式的简历文件。检测到的文件类型为: ' . h($mime_type));
    header('Location: /admin/manage_resumes.php');
    exit;
}

// ===== 6. 文件大小验证（最大 10MB） =====
$max_file_size = 10 * 1024 * 1024;  // 10MB
if ($file['size'] > $max_file_size) {
    setFlashMessage('error', '简历文件不能超过 10MB，请压缩后重新上传。');
    header('Location: /admin/manage_resumes.php');
    exit;
}

// ===== 7. 准备上传目录 =====
$upload_dir = __DIR__ . '/../uploads/resumes/';
if (!is_dir($upload_dir)) {
    if (!mkdir($upload_dir, 0755, true)) {
        setFlashMessage('error', '服务器配置错误，无法创建上传目录。请联系管理员。');
        header('Location: /admin/manage_resumes.php');
        exit;
    }
}

// ===== 8. 生成唯一文件名并移动文件 =====
$user_id = getEffectiveUserId();
// 保留原始文件名的扩展名部分
$original_name = $file['name'];
$new_filename = 'resume_' . $user_id . '_' . time() . '.pdf';
$dest_path = $upload_dir . $new_filename;

if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
    setFlashMessage('error', '简历上传失败，请稍后重试。');
    header('Location: /admin/manage_resumes.php');
    exit;
}

// ===== 9. 写入数据库 =====
$conn = getDBConnection();

// 获取当前用户的简历数量，判断是否为首个简历（首个自动设为激活版本）
$count_stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS cnt FROM resumes WHERE user_id = ?");
mysqli_stmt_bind_param($count_stmt, 'i', $user_id);
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$count_row = mysqli_fetch_assoc($count_result);
$is_first = ((int)$count_row['cnt'] === 0);
mysqli_stmt_close($count_stmt);

// 相对路径存入数据库（相对于网站根目录）
$file_path = '/uploads/resumes/' . $new_filename;

// 插入简历记录
$stmt = mysqli_prepare($conn,
    "INSERT INTO resumes (user_id, file_name, file_path, is_active)
     VALUES (?, ?, ?, ?)"
);
$is_active = $is_first ? 1 : 0;  // 如果是第一个简历，自动设为当前版本
mysqli_stmt_bind_param($stmt, 'issi', $user_id, $original_name, $file_path, $is_active);

if (mysqli_stmt_execute($stmt)) {
    logAdminAction('upload_resume', 'resume', null, $original_name);

    setFlashMessage('success', '✅ 简历"' . h($original_name) . '"已上传！' . ($is_active ? '已自动设为当前使用的版本。' : ''));
} else {
    // 数据库写入失败，删除已上传的文件
    @unlink($dest_path);
    setFlashMessage('error', '简历信息保存失败，请稍后重试。');
}

mysqli_stmt_close($stmt);
mysqli_close($conn);

// ===== 10. 重定向回管理页面（PRG 模式） =====
header('Location: /admin/manage_resumes.php');
exit;
