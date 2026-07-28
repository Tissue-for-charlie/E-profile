<?php
/**
 * ============================================================
 * 文件名: save_project.php
 * 功能描述: 奖项/证书保存处理（纯后端，无 HTML 输出）
 *   处理来自 manage_projects.php 的表单提交，
 *   支持新增奖项和编辑已有奖项。
 *   附件文件通过 finfo 进行 MIME 类型验证。
 *
 * 安全措施:
 *   1. 只接受 POST 请求
 *   2. CSRF Token 验证
 *   3. Prepared Statement 防 SQL 注入
 *   4. finfo MIME 类型白名单验证
 *   5. 文件大小限制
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
    header('Location: /admin/manage_projects.php');
    exit;
}

// ===== 2. 登录验证 =====
requireLogin();

// ===== 3. CSRF Token 验证 =====
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    setFlashMessage('error', '安全验证失败，请返回页面重新提交。');
    header('Location: /admin/manage_projects.php');
    exit;
}

// ===== 4. 获取并清理表单数据 =====
$project_id   = (int)($_POST['project_id'] ?? 0);  // 0 表示新增，>0 表示编辑
$title        = trim($_POST['title'] ?? '');
$description  = trim($_POST['description'] ?? '');

// 如果点击的是删除按钮
if (isset($_POST['action']) && $_POST['action'] === 'delete' && $project_id > 0) {
    $user_id = getEffectiveUserId();
    $conn = getDBConnection();

    // 先查询附件路径（用于删除文件）
    $stmt = mysqli_prepare($conn,
        "SELECT attachment_path FROM projects WHERE id = ? AND user_id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $project_id, $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $project = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if ($project) {
        // 删除磁盘上的附件文件
        if (!empty($project['attachment_path'])) {
            $file_path = __DIR__ . '/../' . ltrim($project['attachment_path'], '/');
            if (file_exists($file_path)) {
                @unlink($file_path);
            }
        }

        // 删除数据库记录
        $delete_stmt = mysqli_prepare($conn, "DELETE FROM projects WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($delete_stmt, 'ii', $project_id, $user_id);
        if (mysqli_stmt_execute($delete_stmt)) {
            setFlashMessage('success', '项目已删除。'
            setFlashMessage('success', '项目已删除。');
            logAdminAction('delete_project', 'project', $project_id, h($title));
        } else {
            setFlashMessage('error', '删除失败，请稍后重试。');
        }
        mysqli_stmt_close($delete_stmt);
    }

    mysqli_close($conn);
    header('Location: /admin/manage_projects.php');
    exit;
}

// ===== 5. 服务端数据验证 =====

// 标题不能为空
if (empty($title)) {
    setFlashMessage('error', '项目标题不能为空。');
    header('Location: /admin/manage_projects.php' . ($project_id > 0 ? '?edit=' . $project_id : ''));
    exit;
}

// 标题长度检查
if (mb_strlen($title) > 200) {
    setFlashMessage('error', '项目标题不能超过200个字符。');
    header('Location: /admin/manage_projects.php' . ($project_id > 0 ? '?edit=' . $project_id : ''));
    exit;
}

// ===== 6. 附件上传处理 =====
$attachment_name = '';  // 原始文件名
$attachment_path = '';  // 服务器路径

// 允许的文件 MIME 类型（图片 + 文档 + 压缩包）
$allowed_types = [
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
    'application/pdf',
    'application/msword',                                                      // .doc
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document', // .docx
    'application/zip',
    'application/x-zip-compressed',
    'application/x-rar-compressed',
    'application/vnd.rar',
];
$max_file_size = 10 * 1024 * 1024;  // 10MB（项目附件允许比头像更大的文件）
$upload_dir    = __DIR__ . '/../uploads/projects/';

// 以下 MIME 到扩展名的映射，仅包含非标准映射项
// 标准项（如 image/png→png）将在生成文件名时直接使用 MIME 的第二部分
$ext_map = [
    'image/jpeg'                                                                 => 'jpg',
    'image/png'                                                                  => 'png',
    'image/gif'                                                                  => 'gif',
    'image/webp'                                                                 => 'webp',
    'application/pdf'                                                            => 'pdf',
    'application/msword'                                                         => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document'   => 'docx',
    'application/zip'                                                            => 'zip',
    'application/x-zip-compressed'                                               => 'zip',
    'application/x-rar-compressed'                                               => 'rar',
    'application/vnd.rar'                                                        => 'rar',
];

// 处理文件上传
if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['attachment'];

    // 使用 finfo 检测真实 MIME 类型（不信任客户端提供的 Content-Type）
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime_type, $allowed_types)) {
        setFlashMessage('error', '不支持的附件格式。支持的格式：图片（JPG/PNG/GIF/WebP）、PDF、Word（DOC/DOCX）、压缩包（ZIP/RAR）。');
        header('Location: /admin/manage_projects.php' . ($project_id > 0 ? '?edit=' . $project_id : ''));
        exit;
    }

    // 验证文件大小
    if ($file['size'] > $max_file_size) {
        setFlashMessage('error', '附件文件不能超过 10MB，请压缩后重新上传。');
        header('Location: /admin/manage_projects.php' . ($project_id > 0 ? '?edit=' . $project_id : ''));
        exit;
    }

    // 确保上传目录存在
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            setFlashMessage('error', '服务器配置错误，无法创建上传目录。请联系管理员。');
            header('Location: /admin/manage_projects.php');
            exit;
        }
    }

    // 生成唯一文件名，防止覆盖和冲突
    $user_id = getEffectiveUserId();
    $ext = isset($ext_map[$mime_type]) ? $ext_map[$mime_type] : 'bin';
    $new_filename = 'project_' . $user_id . '_' . time() . '.' . $ext;
    $dest_path = $upload_dir . $new_filename;

    // 移动上传文件到目标目录
    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        setFlashMessage('error', '附件上传失败，请稍后重试。');
        header('Location: /admin/manage_projects.php' . ($project_id > 0 ? '?edit=' . $project_id : ''));
        exit;
    }

    // 如果是编辑旧项目且上传了新附件，删除旧附件文件
    if ($project_id > 0) {
        $conn_check = getDBConnection();
        $old_stmt = mysqli_prepare($conn_check, "SELECT attachment_path FROM projects WHERE id = ? AND user_id = ? LIMIT 1");
        mysqli_stmt_bind_param($old_stmt, 'ii', $project_id, $user_id);
        mysqli_stmt_execute($old_stmt);
        $old_result = mysqli_stmt_get_result($old_stmt);
        $old_project = mysqli_fetch_assoc($old_result);
        mysqli_stmt_close($old_stmt);
        mysqli_close($conn_check);

        if ($old_project && !empty($old_project['attachment_path'])) {
            $old_file_path = __DIR__ . '/../' . ltrim($old_project['attachment_path'], '/');
            if (strpos($old_project['attachment_path'], '/uploads/projects/') === 0 && file_exists($old_file_path)) {
                @unlink($old_file_path);
            }
        }
    }

    // 更新附件信息
    $attachment_name = $file['name'];  // 原始文件名
    $attachment_path = '/uploads/projects/' . $new_filename;
} elseif ($project_id > 0) {
    // 编辑模式下没有上传新文件，保留原有的附件信息
    $conn_keep = getDBConnection();
    $keep_stmt = mysqli_prepare($conn_keep,
        "SELECT attachment_name, attachment_path FROM projects WHERE id = ? AND user_id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($keep_stmt, 'ii', $project_id, getEffectiveUserId());
    mysqli_stmt_execute($keep_stmt);
    $keep_result = mysqli_stmt_get_result($keep_stmt);
    $keep_project = mysqli_fetch_assoc($keep_result);
    mysqli_stmt_close($keep_stmt);
    mysqli_close($conn_keep);

    if ($keep_project) {
        $attachment_name = $keep_project['attachment_name'];
        $attachment_path = $keep_project['attachment_path'];
    }
}

// 处理"移除附件"操作
if (isset($_POST['remove_attachment']) && $_POST['remove_attachment'] === '1' && $project_id > 0) {
    // 删除磁盘上的附件文件
    if (!empty($attachment_path)) {
        $old_file = __DIR__ . '/../' . ltrim($attachment_path, '/');
        if (strpos($attachment_path, '/uploads/projects/') === 0 && file_exists($old_file)) {
            @unlink($old_file);
        }
    }
    $attachment_name = '';
    $attachment_path = '';
}

// ===== 7. 数据库操作 =====
$conn = getDBConnection();
$user_id = getEffectiveUserId();

if ($project_id > 0) {
    // 编辑模式：更新已有项目记录
    $stmt = mysqli_prepare($conn,
        "UPDATE projects
         SET title = ?, description = ?, attachment_name = ?, attachment_path = ?
         WHERE id = ? AND user_id = ?"
    );
    mysqli_stmt_bind_param($stmt, 'ssssii',
        $title, $description, $attachment_name, $attachment_path,
        $project_id, $user_id
    );

    if (mysqli_stmt_execute($stmt)) {
        setFlashMessage('success', '✅ 项目"' . h($title) . '"已更新！');
            logAdminAction('edit_project', 'project', $project_id, h($title));
    } else {
        setFlashMessage('error', '更新失败，请稍后重试。');
    }
    mysqli_stmt_close($stmt);
} else {
    // 新增模式：插入新项目记录
    $stmt = mysqli_prepare($conn,
        "INSERT INTO projects (user_id, title, description, attachment_name, attachment_path)
         VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, 'issss',
        $user_id, $title, $description, $attachment_name, $attachment_path
    );

    if (mysqli_stmt_execute($stmt)) {
        setFlashMessage('success', '✅ 新项目"' . h($title) . '"已添加！');
            $new_project_id = mysqli_insert_id($conn);
            logAdminAction('add_project', 'project', $new_project_id, h($title));
    } else {
        setFlashMessage('error', '添加失败，请稍后重试。');
    }
    mysqli_stmt_close($stmt);
}

mysqli_close($conn);

// ===== 8. 重定向回管理页面（PRG 模式） =====
header('Location: /admin/manage_projects.php');
exit;
