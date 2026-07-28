<?php
/**
=========================================================
 * 鏂囦欢鍚? dologin.php
 * 鍔熻兘鎻忚堪: 鐧诲綍澶勭悊绋嬪簭锛堢函鍚庣锛屾棤 HTML 杈撳嚭锛? *   鎺ユ敹 login.php 鎻愪氦鐨勮〃鍗曟暟鎹紝楠岃瘉鐢ㄦ埛韬唤銆? *   楠岃瘉閫氳繃鍚庤缃?SESSION 骞惰烦杞紱澶辫触鍒欒繑鍥為敊璇彁绀恒€? *
 * 瀹夊叏鎺柦锛堝熀浜庛€奧EB瀹夊叏涓庡紑鍙戙€嬭绋嬬煡璇嗙偣锛?
 *   1. CSRF Token 楠岃瘉        鈥斺€?闃叉璺ㄧ珯璇锋眰浼€狅紙绗?3璁诧級
 *   2. Prepared Statement     鈥斺€?闃叉 SQL 娉ㄥ叆锛堢18-20璁诧級
 *   3. password_verify()      鈥斺€?瀹夊叏瀵嗙爜姣斿锛岄槻鏃跺簭鏀诲嚮锛堢20璁诧級
 *   4. session_regenerate_id  鈥斺€?鐧诲綍鍚庨噸鏂扮敓鎴愪細璇滻D锛岄槻浼氳瘽鍥哄畾鏀诲嚮
 *   5. DOS 闃叉姢: 涓嶅尯鍒?鐢ㄦ埛鍚嶄笉瀛樺湪"鍜?瀵嗙爜閿欒"锛堥槻姝㈢敤鎴锋灇涓撅級
 *
 * 渚濊禆鏂囦欢:
 *   - config/database.php
 *   - includes/auth.php
 * ============================================================
 */

// 寮曞叆鏁版嵁搴撹繛鎺ュ拰璁よ瘉鍑芥暟
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// ===== 1. 鍙帴鍙?POST 璇锋眰 =====
// GET 璇锋眰涓嶅簲瑙﹀彂鐧诲綍鎿嶄綔锛岀洿鎺ユ嫆缁?if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /login.php');
    exit;
}

// ===== 2. CSRF Token 楠岃瘉 =====
// 楠岃瘉琛ㄥ崟涓殑 token 鏄惁涓?SESSION 涓瓨鍌ㄧ殑涓€鑷?if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
    setFlashMessage('error', '瀹夊叏楠岃瘉澶辫触锛岃鍒锋柊椤甸潰鍚庨噸鏂版彁浜ゃ€?);
    header('Location: /login.php');
    exit;
}

// ===== 3. 鑾峰彇骞跺垵姝ラ獙璇佺敤鎴疯緭鍏?=====
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// 妫€鏌ョ敤鎴峰悕鍜屽瘑鐮佹槸鍚︿负绌?if (empty($username) || empty($password)) {

    setFlashMessage('error', '鐢ㄦ埛鍚嶅拰瀵嗙爜涓嶈兘涓虹┖銆?);
    header('Location: /login.php');
    exit;
}

// ===== 4. 鏁版嵁搴撴煡璇?=====
// 鑾峰彇鏁版嵁搴撹繛鎺?$conn = getDBConnection();

// 浣跨敤 prepared statement 鏌ヨ鐢ㄦ埛
// 闂彿 ? 鏄崰浣嶇锛岀◢鍚庣敱 mysqli_stmt_bind_param 缁戝畾瀹為檯鍊?// 杩欐牱鍋氬彲浠ュ交搴曢槻姝?SQL 娉ㄥ叆 鈥斺€?SQL 缁撴瀯涓庢暟鎹垎绂?$stmt = mysqli_prepare($conn,
    "SELECT id, username, password, role, full_name
     FROM users
     WHERE username = ?
     LIMIT 1"
);

// 缁戝畾鍙傛暟: 's' 琛ㄧず $username 鏄瓧绗︿覆绫诲瀷
mysqli_stmt_bind_param($stmt, 's', $username);

// 鎵ц鏌ヨ
mysqli_stmt_execute($stmt);

// 鑾峰彇缁撴灉闆嗭紙涓嶇洿鎺ヨ幏鍙栨暟鎹紝鍏堢粦瀹氬彉閲忥級
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// ===== 5. 楠岃瘉韬唤 =====
$login_success = false;

if ($user) {
    // 鐢ㄦ埛瀛樺湪锛屼娇鐢?password_verify 楠岃瘉瀵嗙爜
    // password_verify 鏄敤鍝堝笇姣旇緝鐨勫畨鍏ㄦ柟娉曪紝鑳芥姷鎶楁椂搴忔敾鍑?    // 娉ㄦ剰锛氫笉鑳界洿鎺ョ敤 == 鎴?=== 姣旇緝鍝堝笇鍊硷紒
    if (password_verify($password, $user['password'])) {
        $login_success = true;
    }
}

// ===== 6. 澶勭悊鐧诲綍缁撴灉 =====
if ($login_success) {
    // === 鐧诲綍鎴愬姛 ===

    // 閲嶆柊鐢熸垚 session ID锛岄槻姝細璇濆浐瀹氭敾鍑伙紙Session Fixation锛?    // 鍙傛暟 true 琛ㄧず鍒犻櫎鏃х殑 session 鏂囦欢
    logLoginAttempt($username, true);

    session_regenerate_id(true);

    // 灏嗙敤鎴蜂俊鎭瓨鍏?SESSION锛屼緵鍚庣画椤甸潰楠岃瘉鐧诲綍鐘舵€佹椂浣跨敤
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];
    $_SESSION['full_name'] = $user['full_name'];

    // 鍏抽棴 prepared statement 鍜屾暟鎹簱杩炴帴
    mysqli_stmt_close($stmt);
    mysqli_close($conn);

    // 鏍规嵁瑙掕壊閲嶅畾鍚戝埌涓嶅悓椤甸潰
    // admin 鈫?绠＄悊闈㈡澘, user 鈫?棣栭〉锛堝彧璇伙級
    if ($user['role'] === 'admin') {
        header('Location: /admin/dashboard.php');
    } else {
        header('Location: /index.php');
    }
    exit;
} else {
    // === 鐧诲綍澶辫触 ===

    // 瀹夊叏鍘熷垯锛氫笉鍖哄垎"鐢ㄦ埛鍚嶄笉瀛樺湪"杩樻槸"瀵嗙爜閿欒"
    // 濡傛灉鍛婅瘔鏀诲嚮鑰?鐢ㄦ埛鍚嶄笉瀛樺湪"锛屼粬浠氨鑳芥灇涓惧嚭鏈夋晥鐢ㄦ埛鍚?    // 缁熶竴杩斿洖妯＄硦鐨勯敊璇秷鎭?        logLoginAttempt($username, false);

setFlashMessage('error', '鐢ㄦ埛鍚嶆垨瀵嗙爜閿欒锛岃閲嶈瘯銆?);

    // 娓呯悊璧勬簮
    if (isset($stmt)) {
        mysqli_stmt_close($stmt);
    }
    mysqli_close($conn);

    // 閲嶅畾鍚戝洖鐧诲綍椤甸潰锛岄敊璇秷鎭€氳繃 Flash Message 鏄剧ず
    header('Location: /login.php');
    exit;
}