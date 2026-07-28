# Write a comprehensive fix Python script
import os

base = r"D:\phpstudy_pro\WWW\E-profile"
admin = os.path.join(base, "admin")

# ===== 1. clean_logs.php - Add backup auto-clean =====
with open(os.path.join(admin, "clean_logs.php"), "rb") as f:
    d = f.read()

# Add auto-clean after getting backup list (around the backup area)
pat_auto = b"// \xe8\x8e\xb7\xe5\x8f\x96\xe5\xa4\x87\xe4\xbb\xbd\xe5\x88\x97\xe8\xa1\xa8"
auto_clean = b"""// \xe8\x87\xaa\xe5\x8a\xa8\xe6\xb8\x85\xe7\x90\x86\xe8\xb6\x85\xe6\x9c\x9f\xe5\xa4\x87\xe4\xbb\xbd\xef\xbc\x8830\xe5\xa4\xa9\xe5\x89\x8d\xe7\x9a\x84\xe5\xa4\x87\xe4\xbb\xbd\xe6\x96\x87\xe4\xbb\xb6\xef\xbc\x89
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

"""
if pat_auto in d:
    d = d.replace(pat_auto, auto_clean)
    with open(os.path.join(admin, "clean_logs.php"), "wb") as f:
        f.write(d)
    print("clean_logs.php: auto-clean added")
else:
    print("clean_logs.php: Pattern NOT found!")

# ===== 2. doregister.php - Add register log =====
with open(os.path.join(base, "doregister.php"), "rb") as f:
    d = f.read()

pat_reg = b"    setFlashMessage('success', '\xe6\xb3\xa8\xe5\x86\x8c\xe6\x88\x90\xe5\x8a\x9f"
new = b"    logAdminAction('register', 'user', $new_user_id, $username);\n" + pat_reg
if pat_reg in d:
    d = d.replace(pat_reg, new)
    with open(os.path.join(base, "doregister.php"), "wb") as f:
        f.write(d)
    print("doregister.php: register log added")
else:
    print("doregister.php: Pattern NOT found!")

# ===== 3. manage_users.php - Add delete/toggle_role logs =====
with open(os.path.join(admin, "manage_users.php"), "rb") as f:
    d = f.read()

# toggle_role: find the success message
pat_toggle = b"'\\xe7\\x94\\xa8\\xe6\\x88\\xb7 \\"' . h($target_user['username']) . '\" \\xe7\\x9a\\x84\\xe8\\xa7\\x92\\xe8\\x89\\xb2\\xe5\\xb7\\xb2\\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe4\\xb8\\xba: ' . h($new_role)"
new_toggle = b"logAdminAction('toggle_role', 'user', $target_id, '\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe8\\xa7\\x92\\xe8\\x89\\xb2\\xef\\xbc\\x9a' . $new_role);\n" + pat_toggle
if pat_toggle in d:
    d = d.replace(pat_toggle, new_toggle)
    print("manage_users.php: toggle_role log added")
else:
    print("manage_users.php: toggle_role NOT found!")

# delete: find the success message
pat_del = b"'\\xe7\\x94\\xa8\\xe6\\x88\\xb7 \\"' . h($target_user['username']) . '\" \\xe5\\xb7\\xb2\\xe8\\xa2\\xab\\xe5\\x88\\xa0\\xe9\\x99\\xa4\\xe3\\x80\\x82'"
new_del = b"logAdminAction('delete_user', 'user', $target_id, '\xe5\\x88\\xa0\\xe9\\x99\\xa4\\xe7\\x94\\xa8\\xe6\\x88\\xb7\\xef\\xbc\\x9a' . h($target_user['username']));\n" + pat_del
if pat_del in d:
    d = d.replace(pat_del, new_del)
    print("manage_users.php: delete_user log added")
else:
    print("manage_users.php: delete_user NOT found!")

with open(os.path.join(admin, "manage_users.php"), "wb") as f:
    f.write(d)

# ===== 4. manage_resumes.php - Add toggle_active/delete_resume logs =====
with open(os.path.join(admin, "manage_resumes.php"), "rb") as f:
    d = f.read()

# set_active
pat_active = b"setFlashMessage('success', '\\xe5\\xb7\\xb2\\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe5\\xbd\\x93\\xe5\\x89\\x8d\\xe4\\xbd\\xbf\\xe7\\x94\\xa8\\xe7\\x9a\\x84\\xe7\\xae\\x80\\xe5\\x8e\\x86\\xe7\\x89\\x88\\xe6\\x9c\\xac\\xe3\\x80\\x82')"
new_active = b"logAdminAction('toggle_active', 'resume', $target_id, '\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe7\\xae\\x80\\xe5\\x8e\\x86');\n" + pat_active
if pat_active in d:
    d = d.replace(pat_active, new_active)
    print("manage_resumes.php: toggle_active log added")
else:
    print("manage_resumes.php: toggle_active NOT found!")

# delete
pat_del = b"setFlashMessage('success', '\\xe7\\xae\\x80\\xe5\\x8e\\x86\\"' . h($resume['file_name']) . '\"\\xe5\\xb7\\xb2\\xe5\\x88\\xa0\\xe9\\x99\\xa4\\xe3\\x80\\x82')"
new_del = b"logAdminAction('delete_resume', 'resume', $target_id, h($resume['file_name']));\n" + pat_del
if pat_del in d:
    d = d.replace(pat_del, new_del)
    print("manage_resumes.php: delete_resume log added")
else:
    print("manage_resumes.php: delete_resume NOT found!")

with open(os.path.join(admin, "manage_resumes.php"), "wb") as f:
    f.write(d)

# ===== 5. save_profile.php - Add avatar upload log =====
with open(os.path.join(admin, "save_profile.php"), "rb") as f:
    d = f.read()

# Add after line 174 (close of avatar upload block)
# Pattern: the line after all avatar processing
# Line 174 closes with an endif, then line 175 has a blank line
# Let's find the beginning of the WeChat QR section
pat_wx = b"// \\xe5\\xae\\x8c\\xe5\\x85\\xa8\\xe5\\xa4\\x8d\\xe7\\x94\\xa8\\xe5\\xa4\\xb4\\xe5\\x83\\x8f\\xe4\\xb8\\x8a\\xe4\\xbc\\xa0\\xe7\\x9a\\x84\\xe5\\xa4\\x84\\xe7\\x90\\x86\\xe6\\xa8\\xa1\\xe5\\xbc\\x8f"
avatar_log = b"""// \xe8\\xae\\xb0\\xe5\\xbd\\x95\\xe5\\xa4\\xb4\\xe5\\x83\\x8f\\xe5\\x8f\\x98\\xe6\\x9b\\xb4\\xe6\\x93\\x8d\\xe4\\xbd\\x9c
if ($remove_avatar || (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK)) {
    logAdminAction('avatar_upload', 'profile', $user_id, $remove_avatar ? '\xe7\\xa7\\xbb\\xe9\\x99\\xa4\\xe5\\xa4\\xb4\\xe5\\x83\\x8f' : '\xe6\\x9b\\xb4\\xe6\\x8d\\xa2\\xe5\\xa4\\xb4\\xe5\\x83\\x8f');
}

"""
if pat_wx in d:
    d = d.replace(pat_wx, avatar_log + pat_wx)
    print("save_profile.php: avatar log added")
else:
    print("save_profile.php: Pattern NOT found!")

with open(os.path.join(admin, "save_profile.php"), "wb") as f:
    f.write(d)

# ===== 6. logout.php - Add logout log =====
with open(os.path.join(base, "logout.php"), "rb") as f:
    d = f.read()

# Add require auth.php
d = d.replace(
    b"require_once __DIR__ . '/includes/session.php';",
    b"require_once __DIR__ . '/includes/session.php';\nrequire_once __DIR__ . '/includes/auth.php';"
)
# Save user data before destroying session
d = d.replace(
    b"// ===== \xe6\xad\xa5\xe9\xaa\xa4 1: \xe6\xb8\x85\xe7\xa9\xba SESSION \xe5\x85\xa8\xe5\xb1\x80\xe6\x95\xb0\xe7\xbb\x84 =====",
    b"""// \xe8\xae\xb0\xe5\xbd\x95\xe7\x99\xbb\\xe5\x87\\xba\xe6\x93\x8d\xe4\xbd\x9c
$logout_user_id = $_SESSION['user_id'] ?? 0;
$logout_username = $_SESSION['username'] ?? '';
if ($logout_user_id) {
    logAdminAction('logout', 'user', $logout_user_id, $logout_username);
}

// ===== \xe6\xad\xa5\xe9\xaa\xa4 1: \xe6\xb8\x85\xe7\xa9\xba SESSION \xe5\x85\xa8\xe5\xb1\x80\xe6\x95\xb0\xe7\xbb\x84 ====="""
)

with open(os.path.join(base, "logout.php"), "wb") as f:
    f.write(d)
print("logout.php: logout log added")

# ===== 7. system_logs.php - Update action_labels =====
with open(os.path.join(admin, "system_logs.php"), "rb") as f:
    d = f.read()

# Add new labels
new_labels = b"""    "register"       => "\\xe7\\x94\\xa8\\xe6\\x88\\xb7\\xe6\\xb3\\xa8\\xe5\\x86\\x8c",
    "toggle_role"     => "\\xe5\\x88\\x87\\xe6\\x8d\\xa2\\xe8\\xa7\\x92\\xe8\\x89\\xb2",
    "avatar_upload"   => "\\xe6\\x9b\\xb4\\xe6\\x8d\\xa2\\xe5\\xa4\\xb4\\xe5\\x83\\x8f",
    "logout"          => "\\xe9\\x80\\x80\\xe5\\x87\\xba\\xe7\\x99\\xbb\\xe5\\xbd\\x95",
"""

# Insert before "];" (the closing of action_labels array)
pat_end = b"\n];\n\n$page_title"
if pat_end in d:
    d = d.replace(pat_end, new_labels + pat_end[1:])
    print("system_logs.php: labels updated")
else:
    print("system_logs.php: Pattern NOT found!")

with open(os.path.join(admin, "system_logs.php"), "wb") as f:
    f.write(d)

print("\nAll fixes applied!")
