import os

base = r"D:\phpstudy_pro\WWW\E-profile"
admin = os.path.join(base, "admin")

# 1. clean_logs.php - backup auto-clean
with open(os.path.join(admin, "clean_logs.php"), "rb") as f:
    d = f.read()

auto_code = b"""
// Auto-clean backups older than 30 days
if ($is_super_admin) {
    $backup_dir = __DIR__ . "/backups";
    if (is_dir($backup_dir)) {
        $all_files = scandir($backup_dir);
        foreach ($all_files as $f) {
            $fpath = $backup_dir . "/" . $f;
            if (is_file($fpath) && time() - filemtime($fpath) > 30 * 24 * 3600) {
                @unlink($fpath);
            }
        }
    }
}

// Get backup list
"""

pat = b"// \xe8\x8e\xb7\xe5\x8f\x96\xe5\xa4\x87\xe4\xbb\xbd\xe5\x88\x97\xe8\xa1\xa8"
if pat in d:
    d = d.replace(pat, auto_code)
    with open(os.path.join(admin, "clean_logs.php"), "wb") as f:
        f.write(d)
    print("1. clean_logs.php: auto-clean added")
else:
    print("1. clean_logs.php: NOT FOUND")

# 2. doregister.php
with open(os.path.join(base, "doregister.php"), "rb") as f:
    d = f.read()

reg_code = b"    logAdminAction('register', 'user', $new_user_id, $username);\n    setFlashMessage('success', "
pat = b"    setFlashMessage('success', "
if pat in d:
    # Only replace the first occurrence (registration success, not later ones)
    pos = d.find(pat, 3000)  # find the one after line 100
    if pos > 0:
        d = d[:pos] + reg_code + d[pos+len(pat):]
        with open(os.path.join(base, "doregister.php"), "wb") as f:
            f.write(d)
        print("2. doregister.php: register log added")
    else:
        print("2. doregister.php: pattern not found at expected location")
else:
    print("2. doregister.php: pattern NOT FOUND")

# 3. manage_users.php - toggle_role and delete
# We need simpler patterns that don't have quote conflicts
with open(os.path.join(admin, "manage_users.php"), "rb") as f:
    lines = f.read().split(b"\n")

# Find toggle_role success message and add log before it
for i, line in enumerate(lines):
    if b"setFlashMessage('success'," in line and b"\\xe8\\xa7\\x92\\xe8\\x89\\xb2\\xe5\\xb7\\xb2\\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe4\\xb8\\xba" in line:
        lines[i] = b"            logAdminAction('toggle_role', 'user', $target_id, '\\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe8\\xa7\\x92\\xe8\\x89\\xb2: ' . $new_role);\n" + line
        print(f"3a. manage_users.php: toggle_role log at line {i+1}")
        break

for i, line in enumerate(lines):
    if b"setFlashMessage('success'," in line and b"\\xe5\\xb7\\xb2\\xe8\\xa2\\xab\\xe5\\x88\\xa0\\xe9\\x99\\xa4" in line:
        lines[i] = b"            logAdminAction('delete_user', 'user', $target_id, '\\xe5\\x88\\xa0\\xe9\\x99\\xa4\\xe7\\x94\\xa8\\xe6\\x88\\xb7: ' . h($target_user['username']));\n" + line
        print(f"3b. manage_users.php: delete_user log at line {i+1}")
        break

with open(os.path.join(admin, "manage_users.php"), "wb") as f:
    f.write(b"\n".join(lines))

# 4. manage_resumes.php
with open(os.path.join(admin, "manage_resumes.php"), "rb") as f:
    lines = f.read().split(b"\n")

for i, line in enumerate(lines):
    if b"\\xe5\\xb7\\xb2\\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe5\\xbd\\x93\\xe5\\x89\\x8d\\xe4\\xbd\\xbf\\xe7\\x94\\xa8\\xe7\\x9a\\x84\\xe7\\xae\\x80\\xe5\\x8e\\x86\\xe7\\x89\\x88\\xe6\\x9c\\xac" in line:
        lines[i] = b"            logAdminAction('toggle_active', 'resume', $target_id, '\\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe7\\xae\\x80\\xe5\\x8e\\x86');\n" + line
        print(f"4a. manage_resumes.php: toggle_active log at line {i+1}")
        break

for i, line in enumerate(lines):
    if b"setFlashMessage('success', '\\xe7\\xae\\x80\\xe5\\x8e\\x86" in line:
        lines[i] = b"            logAdminAction('delete_resume', 'resume', $target_id, h($resume['file_name']));\n" + line
        print(f"4b. manage_resumes.php: delete_resume log at line {i+1}")
        break

with open(os.path.join(admin, "manage_resumes.php"), "wb") as f:
    f.write(b"\n".join(lines))

# 5. save_profile.php - avatar log
with open(os.path.join(admin, "save_profile.php"), "rb") as f:
    d = f.read()

pat_wx = b"// \xe5\xae\x8c\xe5\x85\xa8\xe5\xa4\x8d\xe7\x94\xa8\xe5\xa4\xb4\xe5\x83\x8f\xe4\xb8\x8a\xe4\xbc\xa0\xe7\x9a\x84\xe5\xa4\x84\xe7\x90\x86\xe6\xa8\xa1\xe5\xbc\x8f"
avatar_log = b"""// Record avatar change
if ($remove_avatar || (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK)) {
    logAdminAction('avatar_upload', 'profile', $user_id, $remove_avatar ? 'remove_avatar' : 'change_avatar');
}

""" 
if pat_wx in d:
    d = d.replace(pat_wx, avatar_log + pat_wx)
    with open(os.path.join(admin, "save_profile.php"), "wb") as f:
        f.write(d)
    print("5. save_profile.php: avatar log added")
else:
    print("5. save_profile.php: NOT FOUND")

# 6. logout.php
with open(os.path.join(base, "logout.php"), "rb") as f:
    d = f.read()

d = d.replace(
    b"require_once __DIR__ . '/includes/session.php';",
    b"require_once __DIR__ . '/includes/session.php';\nrequire_once __DIR__ . '/includes/auth.php';"
)
logout_code = b"""// Record logout
$logout_user_id = $_SESSION['user_id'] ?? 0;
$logout_username = $_SESSION['username'] ?? '';
if ($logout_user_id) {
    logAdminAction('logout', 'user', $logout_user_id, $logout_username);
}

"""
d = d.replace(
    b"// ===== Step 1: Clear SESSION =====\n// $_SESSION = [] ",
    logout_code + b"// ===== Step 1: Clear SESSION =====\n// $_SESSION = [] "
)
if b"logout" in d:
    with open(os.path.join(base, "logout.php"), "wb") as f:
        f.write(d)
    print("6. logout.php: logout log added")
else:
    print("6. logout.php: NOT FOUND")

# 7. system_logs.php - update action_labels
with open(os.path.join(admin, "system_logs.php"), "rb") as f:
    d = f.read()

new_labels = b"""    "register"       => "\\xe7\\x94\\xa8\\xe6\\x88\\xb7\\xe6\\xb3\\xa8\\xe5\\x86\\x8c",
    "toggle_role"     => "\\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe8\\xa7\\x92\\xe8\\x89\\xb2",
    "avatar_upload"   => "\\xe6\\x9b\\xb4\\xe6\\x8d\\xa2\\xe5\\xa4\\xb4\\xe5\\x83\\x8f",
    "logout"          => "\\xe9\\x80\\x80\\xe5\\x87\\xba\\xe7\\x99\\xbb\\xe5\\xbd\\x95",
"""

if b'"clean_logs"' in d:
    pos = d.find(b'"clean_logs"')
    # Find the next "];" after this position
    pos_end = d.find(b"\n];", pos)
    if pos_end > 0:
        d = d[:pos_end] + b"," + new_labels + d[pos_end+1:]
        with open(os.path.join(admin, "system_logs.php"), "wb") as f:
            f.write(d)
        print("7. system_logs.php: labels updated")
    else:
        print("7. system_logs.php: array end NOT FOUND")
else:
    print("7. system_logs.php: clean_logs NOT FOUND")

print("\nAll done!")
