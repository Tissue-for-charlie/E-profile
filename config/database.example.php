<?php
/**
 * ============================================================
 * 文件名: database.example.php
 * 说明: 数据库配置模板文件
 *
 * 使用方法:
 *   1. 复制此文件为 database.php
 *   2. 根据你的环境修改下方的连接参数
 *   3. database.php 已在 .gitignore 中，不会被提交到 Git
 * ============================================================
 */

// ===== 数据库连接参数（请根据实际环境修改） =====
//
// 本地开发 (phpstudy_pro):
//   主机=localhost, 用户名=root, 密码=root
//
// 云服务器部署:
//   主机=127.0.0.1 (必须用 127.0.0.1 而非 localhost，否则走 Unix socket 会认证失败)
//   用户名和密码根据服务器 MySQL 配置填写
//
define('DB_HOST', 'localhost');    // 本地用 localhost，服务器用 127.0.0.1
define('DB_USER', 'root');         // MySQL 用户名
define('DB_PASS', 'your_password_here');  // MySQL 密码
define('DB_NAME', 'profile_db');   // 数据库名

/**
 * 获取数据库连接
 *
 * 使用 mysqli 面向过程方式创建连接，设置 utf8mb4 字符集。
 *
 * @return mysqli|false  成功返回 mysqli 连接对象，失败返回 false
 */
function getDBConnection()
{
    $conn = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if (!$conn) {
        error_log('Database connection failed: ' . mysqli_connect_error());
        die('数据库连接失败，请稍后重试。如持续出现此问题，请联系管理员。');
    }

    mysqli_set_charset($conn, 'utf8mb4');

    return $conn;
}
