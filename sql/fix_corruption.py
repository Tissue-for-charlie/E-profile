import os, re, sys

root = 'D:/phpstudy_pro/WWW/E-profile'

def remove_wrong_lines(path, marker, start_line=0, end_line=80):
    with open(path, 'rb') as f:
        lines = f.readlines()
    new_lines = []
    changed = False
    for i, line in enumerate(lines):
        if start_line <= i <= end_line and marker in line:
            changed = True
            continue
        new_lines.append(line)
    if changed:
        with open(path, 'wb') as f:
            f.writelines(new_lines)
    return changed

def insert_after(path, marker, insert_content):
    with open(path, 'rb') as f:
        data = bytearray(f.read())
    idx = data.find(marker)
    if idx < 0:
        return False
    idx += len(marker)
    data[idx:idx] = insert_content
    with open(path, 'wb') as f:
        f.write(data)
    return True

# Fix dologin.php - remove wrong calls from docblock
remove_wrong_lines(root + '/dologin.php', b'logLoginAttempt', 0, 80)

# Add at correct position: after  = true;
insert_after(root + '/dologin.php',
    b'         = true;',
    b'\n    logLoginAttempt(, true);')

# Add at correct failure position
insert_after(root + '/dologin.php',
    b'        }\n    }\n\n    //\n    if () {\n        // ===\n\n        session_regenerate_id',
    b'')

# Fix save_profile.php
remove_wrong_lines(root + '/admin/save_profile.php', b'logAdminAction', 0, 10)

# Insert before close of success block
insert_after(root + '/admin/save_profile.php',
    b"setFlashMessage('success',",
    b"\n    logAdminAction('update_profile', 'profile', null, 'edit');")

print('Done!')
