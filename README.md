# 📄 E-Profile — 电子简历 / 档案管理系统

> 基于 PHP + MySQL 的个人简历展示与管理系统，面向 HR / 招聘方提供优雅的公开简历浏览体验，同时为管理员提供完善的后台内容编辑功能。

---

## 📋 目录

- [项目简介](#项目简介)
- [功能特性](#功能特性)
- [技术栈](#技术栈)
- [项目结构](#项目结构)
- [数据库设计](#数据库设计)
- [安全设计](#安全设计)
- [环境要求](#环境要求)
- [快速开始](#快速开始)
- [使用指南](#使用指南)
- [浏览器兼容性](#浏览器兼容性)
- [后续规划](#后续规划)
- [许可证](#许可证)

---

## 项目简介

**E-Profile** 是一个面向个人的轻量级电子简历 / 档案管理系统。项目采用 **PHP + MySQL** 架构，无需任何框架依赖，可在任意支持 PHP 的 Web 服务器上快速部署。

系统核心包括两大部分：

| 模块 | 说明 |
|------|------|
| **公开展示页** | 卡片式布局展示个人简历，访客无需登录即可浏览全部内容 |
| **后台管理面板** | 管理员登录后可编辑简历内容、管理用户、上传作品附件和简历 PDF |

### 适用场景

- 应届毕业生 / 求职者搭建个人在线简历
- 自由职业者展示项目作品集
- 企业内部员工档案信息管理
- 高校学生个人成果展示

---

## 功能特性

### 🔍 公开展示页（首页）

- **Hero 区域** — 头像、姓名、职位头衔、意向岗位（高亮徽章）、性别、年龄、常住地、专业、政治面貌
- **关于我** — 个人简介文段，支持多段落文本
- **技能标签云** — 以胶囊标签形式展示专业技能，悬停交互动效
- **工作 / 项目经历** — 时间线（Timeline）布局，支持多段经历分段展示
- **教育背景** — 时间线布局展示学历信息
- **校园经历** — 时间线布局展示学生会、社团、竞赛等活动经历
- **奖项与证书** — CSS Grid 自适应卡片网格，支持图片缩略图和非图片文件的 emoji 图标展示
- **联系方式** — 邮箱、电话、GitHub、LinkedIn 图标链接
- **求职状态气泡** — 左下角固定悬浮气泡，直观展示"可实习 / 全职求职中 / 暂不看机会"
- **微信二维码** — 左下角固定悬浮二维码卡片，方便 HR 扫码添加微信
- **简历预览与下载** — 右上角浮动按钮，支持 PDF 简历在线预览和下载

### 🎨 多布局模式

| 布局 | 说明 |
|------|------|
| **默认布局** | 单栏居中，最大宽度 900px，适合专注阅读 |
| **双栏布局** | CSS Columns 双栏，适合宽屏浏览 |
| **瀑布流布局** | CSS Columns 三栏瀑布流，类似 Pinterest 风格 |

布局偏好自动保存至 `localStorage`，刷新后保持。移动端自动回退为单栏模式。

### 🔐 用户认证系统

- **用户注册** — 用户名/密码注册，含 CSRF Token 防护
- **用户登录** — bcrypt 密码验证，防时序攻击
- **角色管理** — `admin`（管理员，可编辑内容）和 `user`（普通用户，只读）双角色
- **超级管理员** — `username=admin` 的系统初始管理员，拥有最高权限
- **会话安全** — 登录后 Session ID 重新生成，防会话固定攻击
- **Flash Message** — 一次性操作反馈提示，4 秒自动消失

### 📊 管理员控制面板

- **资料完整度追踪** — 19 项字段填写百分比统计
- **统计概览** — 系统用户总数、已填写字段数、当前角色
- **个人简介编辑** — 分模块编辑 Hero 信息、简历内容、联系方式、求职状态
- **头像 / 二维码上传** — 支持 JPG/PNG/GIF/WebP，客户端即时预览
- **用户管理** — 查看用户列表、修改角色、删除用户（仅管理员）
- **奖项 / 证书管理** — 标题、描述、附件（图片 / PDF / 文档）上传与排序
- **简历 PDF 管理** — 多版本 PDF 上传，支持版本切换（激活 / 停用）

### 🛡️ 安全措施

完整覆盖《WEB 安全与开发》课程核心知识点：

- ✅ **XSS 防护** — 所有输出统一经 `htmlspecialchars()` 转义
- ✅ **SQL 注入防护** — 全站使用 MySQLi Prepared Statement
- ✅ **CSRF 防护** — 所有表单含一次性 Token，`hash_equals` 防时序比较
- ✅ **密码安全** — `password_hash()` bcrypt 哈希存储，`password_verify()` 安全比对
- ✅ **会话安全** — `session_regenerate_id(true)` 防会话固定
- ✅ **文件上传安全** — 服务端 MIME 类型检测（`finfo`），白名单扩展名校验
- ✅ **信息泄露防护** — 登录失败不区分"用户名不存在"与"密码错误"

### 📱 响应式设计

- 移动端（≤768px）自适应布局
- 导航栏折叠适配
- 表格自动转为卡片模式
- 项目网格切换为单列
- 浮动气泡尺寸缩减

### 🖨️ 打印友好

- `@media print` 隐藏导航、按钮、浮动元素等交互组件
- 强制单栏布局打印
- 卡片阴影移除，添加细线边框
- 内容跨页不截断（`break-inside: avoid`）

---

## 技术栈

| 层级 | 技术 |
|------|------|
| **后端语言** | PHP 7.0+ |
| **Web 服务器** | Apache / Nginx（推荐使用 phpstudy_pro 集成环境） |
| **数据库** | MySQL 5.7+ / MariaDB 10.2+ |
| **前端** | HTML5 + CSS3 + Vanilla JavaScript（无框架依赖） |
| **字符集** | UTF-8（utf8mb4） |
| **密码哈希** | bcrypt（`PASSWORD_DEFAULT`） |
| **数据库扩展** | MySQLi（面向过程风格） |

### 设计理念

- **零框架依赖** — 纯原生 PHP + Vanilla JS，无 Composer / npm 依赖
- **渐进增强** — JavaScript 禁用时核心功能仍可正常工作
- **语义化 HTML** — 合理使用 `<header>`、`<nav>`、`<main>`、`<section>` 等语义标签
- **CSS 设计令牌** — 通过 CSS 自定义属性（`--color-primary` 等）统一管理设计变量
- **BEM 风格命名** — CSS 类名清晰可读，便于维护扩展

---

## 项目结构

```
E-profile/
│
├── admin/                       # 🔐 后台管理模块（需登录）
│   ├── dashboard.php            #   管理控制面板（统计总览 + 快速入口）
│   ├── edit_profile.php         #   编辑个人简介（分模块表单）
│   ├── save_profile.php         #   保存个人简介（POST 处理）
│   ├── manage_users.php         #   用户管理（列表 / 修改角色 / 删除）
│   ├── manage_projects.php      #   奖项与证书管理（CRUD + 附件上传）
│   ├── save_project.php         #   保存奖项/证书（POST 处理）
│   ├── manage_resumes.php       #   简历 PDF 管理（上传 / 版本切换 / 删除）
│   └── save_resume.php          #   保存简历 PDF（POST 处理）
│
├── config/                      # ⚙️ 配置文件
│   └── database.php             #   数据库连接配置（常量 + getDBConnection 函数）
│
├── includes/                    # 🧩 公共组件
│   ├── header.php               #   全局页面头部（HTML5 声明、导航栏、Flash Message）
│   ├── footer.php               #   全局页面页脚（关闭标签、引入 JS）
│   ├── auth.php                 #   认证与授权函数（登录检查、角色判断、CSRF、XSS 防护）
│   └── session.php              #   Session 配置与管理
│
├── css/                         # 🎨 样式文件
│   └── style.css                #   全局样式表（设计令牌、组件、响应式、打印样式）
│
├── js/                          # ⚡ 脚本文件
│   └── main.js                  #   全局交互脚本（Flash 消失、平滑滚动、布局切换、图片预览）
│
├── sql/                         # 🗄️ 数据库脚本
│   └── setup.php                #   数据库初始化（建库 / 建表 / 创建默认管理员）
│
├── uploads/                     # 📁 用户上传目录
│   ├── avatars/                 #   头像图片
│   ├── projects/                #   奖项/证书附件
│   ├── resumes/                 #   简历 PDF 文件
│   └── qrcodes/                 #   微信二维码图片
│
├── index.php                    # 🏠 公开简历展示页（网站首页，无需登录）
├── login.php                    # 🔑 用户登录页面
├── dologin.php                  # 🔑 登录处理程序（POST，无 HTML）
├── register.php                 # 📝 用户注册页面
├── doregister.php               # 📝 注册处理程序（POST，无 HTML）
├── logout.php                   # 🚪 退出登录处理
├── test.php                     # 🧪 环境测试脚本
├── profile_db_backup.sql        # 💾 数据库备份文件
├── .gitignore                   # 🙈 Git 忽略规则
└── README.md                    # 📖 项目文档（本文件）
```

---

## 数据库设计

### ER 关系

```
users (用户表)                  profile (个人简介表)
┌─────────────────────┐        ┌──────────────────────┐
│ id (PK)             │───────<│ user_id (FK, UNIQUE) │
│ username (UNIQUE)   │        │ bio                  │
│ password (bcrypt)   │        │ skills               │
│ role (admin/user)   │        │ experience           │
│ full_name           │        │ campus_experience    │
│ title               │        │ education            │
│ avatar_url          │        │ contact_email        │
│ gender              │        │ contact_phone        │
│ age                 │        │ github_url           │
│ location            │        │ linkedin_url         │
│ major               │        │ job_status           │
│ intended_position   │        │ wechat_qr_url        │
│ political_status    │        │ updated_at           │
│ created_at          │        └──────────────────────┘
└─────────────────────┘
        │
        │ 1:N
        ▼
┌─────────────────────┐        ┌──────────────────────┐
│ projects            │        │ resumes              │
│ (奖项/证书表)        │        │ (简历文件表)           │
├─────────────────────┤        ├──────────────────────┤
│ id (PK)             │        │ id (PK)              │
│ user_id (FK)        │        │ user_id (FK)         │
│ title               │        │ file_name            │
│ description         │        │ file_path            │
│ attachment_name     │        │ is_active            │
│ attachment_path     │        │ created_at           │
│ sort_order          │        └──────────────────────┘
│ created_at          │
└─────────────────────┘
```

### 核心数据表说明

| 表名 | 用途 | 关键字段 |
|------|------|----------|
| `users` | 用户账户与基本信息 | `id`, `username`, `password`（bcrypt）, `role`, `full_name` |
| `profile` | 简历详细内容（与 users 1:1） | `bio`, `skills`, `experience`, `education`, `contact_*` |
| `projects` | 奖项 / 证书展示（与 users 1:N） | `title`, `description`, `attachment_path`, `sort_order` |
| `resumes` | 简历 PDF 多版本管理（与 users 1:N） | `file_name`, `file_path`, `is_active` |

### 设计要点

- **外键约束** — 所有关联表均设置 `FOREIGN KEY ... ON DELETE CASCADE`，用户删除时级联清理数据
- **utf8mb4 字符集** — 完整支持 Unicode（含 emoji 和生僻汉字）
- **InnoDB 引擎** — 支持事务和外键
- **Timestamp 自动更新** — `updated_at` 字段随记录修改自动更新

---

## 安全设计

本项目实现了《WEB 安全与开发》课程中涵盖的主要安全防护措施：

### 1. XSS（跨站脚本攻击）防护

```php
// 所有输出前统一转义（includes/auth.php）
function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// 使用示例
echo h($profile['full_name']);    // 安全输出
echo nl2br(h($profile['bio']));   // 先转义再转换换行符
```

### 2. SQL 注入防护

```php
// 全站使用 MySQLi Prepared Statement
$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE username = ?");
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
```

### 3. CSRF（跨站请求伪造）防护

```php
// 表单生成 Token（includes/auth.php）
function generateCSRFToken() {
    $token = bin2hex(random_bytes(32));
    $_SESSION['csrf_token'] = $token;
    return $token;
}

// 服务端验证（hash_equals 防时序攻击）
function validateCSRFToken($token) {
    $valid = hash_equals($_SESSION['csrf_token'], $token);
    unset($_SESSION['csrf_token']);  // 一次性 Token，防重放
    return $valid;
}
```

### 4. 密码安全

- 密码使用 `password_hash()` 以 bcrypt 算法哈希后存储，明文永不入库
- 验证使用 `password_verify()` 安全比对，抵抗时序攻击

### 5. 会话安全

- 登录成功后调用 `session_regenerate_id(true)` 重新生成 Session ID
- 防止会话固定攻击（Session Fixation）

### 6. 文件上传安全

- 服务端通过 `finfo`（Fileinfo 扩展）检测 MIME 类型
- 白名单扩展名校验
- 文件名随机化处理（保留扩展名）
- 上传目录设置 `.htaccess` 禁止直接执行脚本

---

## 环境要求

### 最低要求

| 组件 | 版本要求 |
|------|----------|
| PHP | ≥ 7.0 |
| MySQL | ≥ 5.7 或 MariaDB ≥ 10.2 |
| Web 服务器 | Apache 2.4+ / Nginx 1.10+ |
| PHP 扩展 | `mysqli`, `fileinfo`, `session`, `mbstring` |

### 推荐环境

- **[phpstudy_pro](https://www.xp.cn/)** — Windows 平台 PHP 集成开发环境，一键部署 Apache + MySQL + PHP
- PHP 7.4 或 8.0+
- MySQL 5.7+

---

## 快速开始

### 第一步：环境准备

确保 PHP 和 MySQL 服务已启动（使用 phpstudy_pro 或其他集成环境）。

### 第二步：部署项目

将项目文件放置于 Web 服务器的文档根目录（如 phpstudy_pro 的 `WWW/` 目录下）：

```bash
# 克隆项目
git clone <repository-url> E-profile
cd E-profile
```

### 第三步：配置数据库连接

编辑 `config/database.php`，根据您的 MySQL 配置修改连接参数：

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password_here');   // 修改为实际密码
define('DB_NAME', 'profile_db');
```

### 第四步：初始化数据库

在浏览器中访问：

```
http://localhost/sql/setup.php
```

脚本将自动完成以下操作：
1. 创建 `profile_db` 数据库（utf8mb4 字符集）
2. 创建 `users` / `profile` / `projects` / `resumes` 表
3. 插入默认管理员账户

### 第五步：访问系统

| 地址 | 说明 |
|------|------|
| `http://localhost/index.php` | 公开简历展示页 |
| `http://localhost/login.php` | 用户登录 |
| `http://localhost/register.php` | 用户注册 |
| `http://localhost/admin/dashboard.php` | 管理控制面板（需登录） |

### 默认管理员账户

| 用户名 | 密码 |
|--------|------|
| `admin` | `admin123` |

> ⚠️ **安全提示**：首次登录后请立即修改默认密码！初始化完成后建议删除 `sql/setup.php` 文件，防止被恶意调用。

---

## 使用指南

### 管理员操作流程

1. **登录** → 使用 `admin` / `admin123` 登录（或已注册的管理员账户）
2. **编辑个人简介** → 进入「管理面板」→「编辑个人简介」
   - 填写 Hero 区域信息（姓名、头衔、意向岗位、性别、年龄等）
   - 上传个人头像（支持 JPG/PNG/GIF/WebP，≤2MB）
   - 填写「关于我」文段
   - 填写技能列表（使用中文逗号 `，` 分隔）
   - 填写工作经历 / 教育背景 / 校园经历（支持多段落，空行分隔即为不同时间段条目）
   - 填写联系方式（邮箱、电话、GitHub、LinkedIn）
   - 设置求职状态（可实习 / 全职求职中 / 暂不看机会）
   - 上传微信二维码（方便 HR 扫码联系）
3. **管理奖项 / 证书** → 进入「管理奖项/证书」，添加竞赛获奖、证书等信息
4. **管理简历 PDF** → 进入「管理简历PDF」，上传多版本简历 PDF 文件
5. **查看公开页面** → 点击「查看公开页面」预览最终效果

### 普通用户

普通注册用户登录后可以浏览公开页面和管理面板，但只能查看自己的信息（只读），无法编辑内容。

### 布局切换

在公开简历展示页，点击导航栏中的「布局」按钮可循环切换三种布局模式。偏好将自动保存。

---

## 浏览器兼容性

| 浏览器 | 最低版本 |
|--------|----------|
| Chrome | 60+ |
| Firefox | 55+ |
| Safari | 12+ |
| Edge | 79+ |

> 项目使用了 CSS Grid、CSS Custom Properties、ES6 等现代前端特性，不支持 IE 11 及更早版本。

---

## 后续规划

- [ ] 支持多用户各自拥有独立展示页（子页面 / 子域名路由）
- [ ] 简历导出为 PDF 功能
- [ ] 站点访问统计（页面浏览次数）
- [ ] 社交媒体分享优化（Open Graph 标签）
- [ ] 暗色模式（Dark Mode）
- [ ] RESTful API 接口
- [ ] Docker 一键部署支持

---

## 许可证

本项目仅用于学习和个人用途。

---

> 📄 **E-Profile** — Built with ❤️ using PHP + MySQL. Designed for simplicity and security.
