<
/**
 * ============================================================
 * 文件名: save_profile.php
 * 功能描述: 保存个人简介修改（纯后端，无 HTML 输出）
 *   接收 edit_profile.php 提交的表单数据，更新数据库。
 *   同时更新 users 表（姓名、头衔、头像）和 profile 表（简介内容）。
 *
 * 安全措施:
 *   1. CSRF Token 验证       —— 防跨站请求伪造（第23讲）
 *   2. Prepared Statement    —— 防 SQL 注入（第18-20讲）
 *   3. 输入验证              —— filter_var 验证邮箱和URL格式
 *   4. 文件上传验证          —— MIME类型白名单、文件大小限制
 *   5. htmlspecialchars 转义 —— 防 XSS（但是存储原始值在DB）
 *   6. 登录状态验证          —— 未登录不能保存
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
    header('Location: /admin/dashboard.php');
    exit;
}

// ===== 2. 登录验证 =====
requireLogin();

// ===== 3. CSRF Token 验证 =====
if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    setFlashMessage('error', '安全验证失败，请返回页面重新提交。');
    header('Location: /admin/edit_profile.php');
    exit;
}

// ===== 4. 获取并清理表单数据 =====
$full_name     = trim($_POST['full_name'] ?? '');
$title         = trim($_POST['title'] ?? '');
$bio           = trim($_POST['bio'] ?? '');
$skills        = trim($_POST['skills'] ?? '');
$experience         = trim($_POST['experience'] ?? '');
$campus_experience  = trim($_POST['campus_experience'] ?? '');
$education          = trim($_POST['education'] ?? '');
$contact_email = trim($_POST['contact_email'] ?? '');
$contact_phone = trim($_POST['contact_phone'] ?? '');
$github_url    = trim($_POST['github_url'] ?? '');
$linkedin_url  = trim($_POST['linkedin_url'] ?? '');
$job_status    = trim($_POST['job_status'] ?? '');

// 基本信息补充字段
$gender            = trim($_POST['gender'] ?? '');
$age               = trim($_POST['age'] ?? '');
$location          = trim($_POST['location'] ?? '');
$major             = trim($_POST['major'] ?? '');
$intended_position = trim($_POST['intended_position'] ?? '');
$political_status  = trim($_POST['political_status'] ?? '');

// 校验求职状态值（白名单验证，防止非法值存入数据库）
$allowed_statuses = ['', 'internship', 'seeking', 'not_looking'];
if (!in_array($job_status, $allowed_statuses)) {
    $job_status = '';  // 非法值回退为"不显示"
}

// 校验性别值（白名单验证）
$allowed_genders = ['', '男', '女', '其他'];
if (!in_array($gender, $allowed_genders)) {
    $gender = '';
}

// 校验年龄（若填写，必须为 1-150 的正整数）
if ($age !== '') {
    $age_int = filter_var($age, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 150]]);
    if ($age_int === false) {
        setFlashMessage('error', '年龄必须为 1-150 之间的整数。');
        header('Location: /admin/edit_profile.php');
        exit;
    }
    $age = $age_int;
} else {
    $age = null;  // 未填写存 NULL
}

// 校验政治面貌值（白名单验证）
$allowed_political = ['', '中共党员', '中共预备党员', '共青团员', '群众', '其他'];
if (!in_array($political_status, $allowed_political)) {
    $political_status = '';
}

// 提前获取当前用户ID（后续头像和二维码上传都需要使用）
$user_id = getEffectiveUserId();

// ===== 5. 头像上传处理 =====
// current_avatar: 隐藏域中保存的当前头像路径（用于保留或删除）
$avatar_url     = trim($_POST['current_avatar'] ?? '');
$remove_avatar  = isset($_POST['remove_avatar']) && $_POST['remove_avatar'] === '1';
$upload_dir     = __DIR__ . '/../uploads/avatars/';
$max_file_size  = 2 * 1024 * 1024;  // 2MB
$allowed_types  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$ext_map        = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

// 处理"移除头像"操作
if ($remove_avatar) {
    $old_avatar_path = __DIR__ . '/../' . ltrim($avatar_url, '/');
    if (!empty($avatar_url) && strpos($avatar_url, '/uploads/avatars/') === 0 && file_exists($old_avatar_path)) {
        @unlink($old_avatar_path);
    }
    $avatar_url = '';
}

// 处理新文件上传
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['avatar'];

    // 验证文件 MIME 类型（使用 finfo 而非信任客户端提供的 MIME）
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime_type, $allowed_types)) {
        setFlashMessage('error', '不支持的文件格式。请上传 JPG、PNG、GIF 或 WebP 格式的图片。');
        header('Location: /admin/edit_profile.php');
        exit;
    }

    // 验证文件大小
    if ($file['size'] > $max_file_size) {
        setFlashMessage('error', '图片文件不能超过 2MB，请压缩后重新上传。');
        header('Location: /admin/edit_profile.php');
        exit;
    }

    // 确保上传目录存在
    if (!is_dir($upload_dir)) {
        if (!mkdir($upload_dir, 0755, true)) {
            setFlashMessage('error', '服务器配置错误，无法创建上传目录。请联系管理员。');
            header('Location: /admin/edit_profile.php');
            exit;
        }
    }

    // 生成唯一文件名，防止覆盖和冲突
    $user_id = getEffectiveUserId();
    $ext = $ext_map[$mime_type];
    $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
    $dest_path = $upload_dir . $new_filename;

    // 移动上传文件到目标目录
    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        setFlashMessage('error', '头像上传失败，请稍后重试。');
        header('Location: /admin/edit_profile.php');
        exit;
    }

    // 删除用户旧头像文件（避免残留文件堆积）
    $old_avatar_path = __DIR__ . '/../' . ltrim($avatar_url, '/');
    if (!empty($avatar_url) && strpos($avatar_url, '/uploads/avatars/') === 0 && file_exists($old_avatar_path)) {
        @unlink($old_avatar_path);
    }

    // 更新为新头像路径（相对于网站根目录的路径）
    $avatar_url = '/uploads/avatars/' . $new_filename;
}

// ===== 微信二维码上传处理 =====
// Record avatar change
if ($remove_avatar || (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK)) {
    logAdminAction('avatar_upload', 'profile', $user_id, $remove_avatar ? 'remove_avatar' : 'change_avatar');
}

// 完全复用头像上传的处理模式：MIME验证 → 大小检查 → 目录创建 → 唯一文件名 → 移动文件 → 清理旧文件
$wechat_qr_url    = trim($_POST['current_wechat_qr'] ?? '');
$remove_wechat_qr = isset($_POST['remove_wechat_qr']) && $_POST['remove_wechat_qr'] === '1';
$qr_upload_dir    = __DIR__ . '/../uploads/qrcodes/';

// 处理"移除二维码"操作
if ($remove_wechat_qr) {
    $old_qr_path = __DIR__ . '/../' . ltrim($wechat_qr_url, '/');
    if (!empty($wechat_qr_url) && strpos($wechat_qr_url, '/uploads/qrcodes/') === 0 && file_exists($old_qr_path)) {
        @unlink($old_qr_path);
    }
    $wechat_qr_url = '';
}

// 处理新文件上传
if (isset($_FILES['wechat_qr']) && $_FILES['wechat_qr']['error'] === UPLOAD_ERR_OK) {
    $qr_file = $_FILES['wechat_qr'];

    // 使用 finfo 检测真实 MIME 类型（不信任客户端提供的 Content-Type）
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $qr_mime_type = finfo_file($finfo, $qr_file['tmp_name']);
    finfo_close($finfo);

    // 验证文件类型（复用头像上传的 $allowed_types 白名单）
    if (!in_array($qr_mime_type, $allowed_types)) {
        setFlashMessage('error', '不支持的二维码图片格式。请上传 JPG、PNG、GIF 或 WebP 格式。');
        header('Location: /admin/edit_profile.php');
        exit;
    }

    // 验证文件大小（复用头像上传的 $max_file_size）
    if ($qr_file['size'] > $max_file_size) {
        setFlashMessage('error', '二维码图片不能超过 2MB，请压缩后重新上传。');
        header('Location: /admin/edit_profile.php');
        exit;
    }

    // 确保上传目录存在
    if (!is_dir($qr_upload_dir)) {
        if (!mkdir($qr_upload_dir, 0755, true)) {
            setFlashMessage('error', '服务器配置错误，无法创建上传目录。请联系管理员。');
            header('Location: /admin/edit_profile.php');
            exit;
        }
    }

    // 生成唯一文件名，防止覆盖和冲突
    $qr_ext = $ext_map[$qr_mime_type];
    $qr_new_filename = 'qrcode_' . $user_id . '_' . time() . '.' . $qr_ext;
    $qr_dest_path = $qr_upload_dir . $qr_new_filename;

    // 移动上传文件到目标目录
    if (!move_uploaded_file($qr_file['tmp_name'], $qr_dest_path)) {
        setFlashMessage('error', '二维码上传失败，请稍后重试。');
        header('Location: /admin/edit_profile.php');
        exit;
    }

    // 删除旧二维码文件（避免残留文件堆积）
    $old_qr_path = __DIR__ . '/../' . ltrim($wechat_qr_url, '/');
    if (!empty($wechat_qr_url) && strpos($wechat_qr_url, '/uploads/qrcodes/') === 0 && file_exists($old_qr_path)) {
        @unlink($old_qr_path);
    }

    // 更新为新二维码路径（相对于网站根目录）
    $wechat_qr_url = '/uploads/qrcodes/' . $qr_new_filename;
}

// ===== 6. 服务端数据验证 =====

// 邮箱格式验证
if (!empty($contact_email) && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
    setFlashMessage('error', '请输入有效的邮箱地址。');
    header('Location: /admin/edit_profile.php');
    exit;
}

// URL 格式验证
if (!empty($github_url) && !filter_var($github_url, FILTER_VALIDATE_URL)) {
    setFlashMessage('error', '请输入有效的 GitHub URL。');
    header('Location: /admin/edit_profile.php');
    exit;
}

if (!empty($linkedin_url) && !filter_var($linkedin_url, FILTER_VALIDATE_URL)) {
    setFlashMessage('error', '请输入有效的 LinkedIn URL。');
    header('Location: /admin/edit_profile.php');
    exit;
}

// 姓名长度检查
if (mb_strlen($full_name) > 50) {
    setFlashMessage('error', '姓名长度不能超过50个字符。');
    header('Location: /admin/edit_profile.php');
    exit;
}

// ===== 7. 更新数据库 =====
$conn = getDBConnection();
$user_id = getEffectiveUserId();

// 更新 users 表：姓名、头衔、意向岗位、基本信息、头像URL

$stmt_users = mysqli_prepare($conn,
    "UPDATE users SET full_name = ?, title = ?, intended_position = ?,
                      gender = ?, age = ?, location = ?,
                      major = ?, political_status = ?, avatar_url = ?
     WHERE id = ?"
);
mysqli_stmt_bind_param($stmt_users, 'ssssissssi',
    $full_name, $title, $intended_position,
    $gender, $age, $location,
    $major, $political_status, $avatar_url,
    $user_id
);

if (!mysqli_stmt_execute($stmt_users)) {
    error_log('Profile save: users update failed for user_id=' . $user_id);
    setFlashMessage('error', '保存失败（更新基本信息时出错），请稍后重试。');
    mysqli_stmt_close($stmt_users);
    mysqli_close($conn);
    header('Location: /admin/edit_profile.php');
    exit;
}

// 保存 users 表受影响行数（在 close 之前获取，用于综合判断）
$users_affected = mysqli_stmt_affected_rows($stmt_users);
mysqli_stmt_close($stmt_users);

// 更新 profile 表：个人简介详细内容
$stmt_profile = mysqli_prepare($conn,
    "UPDATE profile
     SET bio = ?, skills = ?, experience = ?, campus_experience = ?, education = ?,
         contact_email = ?, contact_phone = ?, github_url = ?, linkedin_url = ?,
         job_status = ?, wechat_qr_url = ?
     WHERE user_id = ?"
);
mysqli_stmt_bind_param(
    $stmt_profile,
    'sssssssssssi',
    $bio, $skills, $experience, $campus_experience, $education,
    $contact_email, $contact_phone, $github_url, $linkedin_url,
    $job_status, $wechat_qr_url,
    $user_id
);

$profile_updated = false;
if (mysqli_stmt_execute($stmt_profile)) {
    $profile_updated = (mysqli_stmt_affected_rows($stmt_profile) > 0);
} else {
    error_log('Profile save: profile update failed for user_id=' . $user_id);
    setFlashMessage('error', '保存失败（更新简介内容时出错），请稍后重试。');
    mysqli_stmt_close($stmt_profile);
    mysqli_close($conn);
    header('Location: /admin/edit_profile.php');
    exit;
}

// 综合判断：users 表（姓名/头衔/头像）或 profile 表有更新都算保存成功
if ($users_affected > 0 || $profile_updated) {
    $_SESSION['full_name'] = $full_name;
    setFlashMessage('success', '✅ 个人简介已保存成功！');
    logAdminAction('update_profile', 'profile', null, 'edit');
} else {
    setFlashMessage('info', '内容未发生变化，无需保存。');
}

// ===== 8. 清理资源并跳转 =====
mysqli_stmt_close($stmt_profile);
mysqli_close($conn);

header('Location: /admin/dashboard.php');
exit;
