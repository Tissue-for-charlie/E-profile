import os

root = 'D:/phpstudy_pro/WWW/E-profile'

# 1. dologin.php
path = os.path.join(root, 'dologin.php')
with open(path, 'rb') as f:
    data = f.read()

t1 = b'login_success = true;\n'
p1 = data.find(t1) + len(t1)
data = data[:p1] + b'    logLoginAttempt($username, true);\n' + data[p1:]

t2 = b"'error', '"
hd = b'\xe7\x94\xa8\xe6\x88\xb7\xe5\x90\x8d\xe6\x88\x96'
t2 = b"setFlashMessage('error', '" + hd
p2 = data.find(t2)
data = data[:p2] + b'    logLoginAttempt($username, false);\n\n    ' + data[p2:]
with open(path, 'wb') as f:
    f.write(data)
print('1. dologin ok')

# 2. save_profile.php
path = os.path.join(root, 'admin/save_profile.php')
with open(path, 'rb') as f:
    data = f.read()
hd2 = b'\xe2\x9c\x94 \xe4\xb8\xaa\xe4\xba\xba\xe7\xae\x80\xe4\xbb\x8b\xe5\xb7\xb2\xe4\xbf\x9d\xe5\xad\x98'
t3 = b"setFlashMessage('success', '" + hd2
p3 = data.find(t3)
end3 = data.find(b');', p3) + 2
ins3 = b"\n    logAdminAction('update_profile', 'profile', null, 'edit');"
data = data[:end3] + ins3 + data[end3:]
with open(path, 'wb') as f:
    f.write(data)
print('2. save_profile ok')

# 3. save_project.php
path = os.path.join(root, 'admin/save_project.php')
with open(path, 'rb') as f:
    data = f.read()

# edit project
hd3 = b'\xe2\x9c\x94 \xe9\xa1\xb9\xe7\x9b\xae'
t4 = b"setFlashMessage('success', '" + hd3 + b' . h('
p4 = data.find(t4)
if p4 > 0:
    end4 = data.find(b');', p4) + 3
    ins4 = b"\n        logAdminAction('edit_project', 'project', $project_id, h($title));"
    data = data[:p4] + data[p4:end4] + ins4 + data[end4:]

# delete project  
hd4 = b'\xe9\xa1\xb9\xe7\x9b\xae\xe5\xb7\xb2\xe5\x88\xa0\xe9\x99\xa4'
t5 = b"setFlashMessage('success', '" + hd4
p5 = data.find(t5)
if p5 > 0:
    end5 = p5 + len(t5) + 4
    ins5 = b"\n        logAdminAction('delete_project', 'project', h($project_id), '');"
    data = data[:end5] + ins5 + data[end5:]

# add new project
hd5 = b'\xe2\x9c\x94 \xe6\x96\xb0\xe9\xa1\xb9\xe7\x9b\xae'
t6 = b"setFlashMessage('success', '" + hd5 + b' . h('
p6 = data.find(t6)
if p6 > 0:
    end6 = data.find(b');', p6) + 3
    ins6 = b"\n        logAdminAction('add_project', 'project', null, h($title));"
    data = data[:p6] + data[p6:end6] + ins6 + data[end6:]

with open(path, 'wb') as f:
    f.write(data)
print('3. save_project ok')

# 4. save_resume.php
path = os.path.join(root, 'admin/save_resume.php')
with open(path, 'rb') as f:
    data = f.read()
hd6 = b'\xe2\x9c\x94 \xe7\xae\x80\xe5\x8e\x86'
t7 = b"setFlashMessage('success', '" + hd6
p7 = data.find(t7)
if p7 > 0:
    ins7 = b"logAdminAction('upload_resume', 'resume', null, $original_name);\n    "
    data = data[:p7] + ins7 + data[p7:]
with open(path, 'wb') as f:
    f.write(data)
print('4. save_resume ok')

print('ALL DONE!')
