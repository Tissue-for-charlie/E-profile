-- ============================================================
-- E-profile 数据库导出文件
-- 导出时间: 2026-06-16 21:26:18
-- 数据库名: profile_db
-- MySQL 版本: 5.7.26
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 表: `profile`
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `profile`;
CREATE TABLE `profile` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `skills` text COLLATE utf8mb4_unicode_ci,
  `experience` text COLLATE utf8mb4_unicode_ci,
  `campus_experience` text COLLATE utf8mb4_unicode_ci COMMENT '校园经历（学生会、社团、竞赛等）',
  `education` text COLLATE utf8mb4_unicode_ci,
  `contact_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `contact_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `github_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `linkedin_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `job_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '求职状态',
  `wechat_qr_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '微信二维码路径',
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '简历创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `profile_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='个人简介表：存储简历各模块的详细内容，与users一对一关联';

INSERT INTO `profile` (`id`, `user_id`, `bio`, `skills`, `experience`, `campus_experience`, `education`, `contact_email`, `contact_phone`, `github_url`, `linkedin_url`, `job_status`, `wechat_qr_url`, `updated_at`, `created_at`) VALUES
('1', '1', '中国内地实力派男歌手、音乐制作人，拥有极具辨识度的空灵宽音域嗓音，美声专业科班出身，可驾驭国风、流行、摇滚、美声、二次元、影视 OST 等多元曲风。深耕音乐行业十余年，产出数百首影视主题曲、个人原创单曲与专辑，兼具舞台演唱、歌曲词曲创作、和声编曲、综艺舞台统筹能力，业内公认优质 OST 演唱者，擅长用细腻共情的演绎传递歌曲情绪，对待音乐严谨专注，拥有稳定高质量的持续创作输出能力。', '美声唱法，流行演唱，国风歌曲演绎，影视 OST 演唱，词曲创作，和声编写，舞台现场演唱，多语言歌曲演唱（中文、英文、俄语、日语、乌克兰语），声乐教学，综艺舞台表演，专辑制作统筹，二次元歌曲演绎', '2020 - 至今 周深工作室 独立歌手 / 音乐制作人\r\n独立统筹个人音乐作品全流程，完成多张个人实体专辑、数十首原创单曲的词曲、演唱、和声录制与制作对接\r\n承接影视、动画、游戏主题曲演唱工作，年均产出 20 + 首影视 OST，代表作《大鱼》《花开忘忧》《大鱼》《光亮》等\r\n举办多轮全国个人巡回演唱会，独立完成整场曲目编排、舞台和声设计、现场演唱统筹\r\n参与《歌手》《声生不息》《时光音乐会》等头部音综，完成上百首改编舞台作品，多次拿下当期演唱榜单第一\r\n主导公益歌曲、央视主旋律音乐作品录制，多次登上央视晚会、大型国家级文艺汇演舞台\r\n\r\n2016-2019 梦响强音文化传播有限公司 签约歌手\r\n发行首张个人专辑《深的深》，完成《大鱼海棠》印象曲《大鱼》录制，歌曲成为现象级金曲，斩获多项音乐大奖\r\n参与《声入人心》第一季，深耕美声与流行融合演唱，拓宽美声通俗化演绎赛道\r\n为《如懿传》《水形物语》等影视项目献唱推广曲，拓展影视音乐赛道\r\n线下音乐节、商业演出常态化，积累大量现场舞台演唱经验\r\n\r\n2010-2013 网络平台音乐人（网名：卡布叻） 网络歌手\r\n在 YY 语音平台长期直播演唱，积累早期粉丝与舞台演唱经验，打磨稳定的气息、真假声转换技巧\r\n自主翻唱海内外流行、动漫歌曲，产出上百首翻唱音频作品，沉淀多元曲风驾驭能力', '2023\r\n\r\n2024', '2012-2016 乌克兰利沃夫国立立谢科音乐科学院 声乐歌剧（美声） 本科\r\n\r\n2011-2012 乌克兰利沃夫国立医学院 口腔医学 预科（中途转学音乐）', '3057697563@qq.com', '15919331052', 'https://github.com/Tissue-for-charlie', '', 'internship', '/uploads/qrcodes/qrcode_1_1781556364.jpg', '2026-06-16 17:21:57', '2026-06-16 04:05:58'),
('3', '3', NULL, NULL, NULL, NULL, NULL, '', '', '', '', '', '', '2026-06-16 04:10:33', '2026-06-16 04:05:58'),
('4', '4', '11', '', '', NULL, '', '', '', '', '', '', '', '2026-06-16 04:10:33', '2026-06-16 04:05:58');

-- ------------------------------------------------------------
-- 表: `projects`
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `projects`;
CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text,
  `attachment_name` varchar(255) DEFAULT '',
  `attachment_path` varchar(255) DEFAULT '',
  `sort_order` int(11) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4;

INSERT INTO `projects` (`id`, `user_id`, `title`, `description`, `attachment_name`, `attachment_path`, `sort_order`, `created_at`) VALUES
('1', '1', 'TMEA', '很棒', '032a207978a115bad9c55b03d2efaadd.jpg', '/uploads/projects/project_1_1781537847.jpg', '0', '2026-06-15 23:37:27'),
('2', '1', '送花', '222', '006h2FEJly1i3o9atg8fdj318m0u0jzk.jpg', '/uploads/projects/project_1_1781538917.jpg', '0', '2026-06-15 23:55:17'),
('3', '1', 'QQ音乐最佳男歌手', 'award', 'bf08ceccbae62b3eb31c06dd41f968e9.jpg', '/uploads/projects/project_1_1781598551.jpg', '0', '2026-06-16 16:29:11'),
('4', '1', '图库', '111', '杨子菁-OPPO校园主理人.pdf', '/uploads/projects/project_1_1781599310.pdf', '0', '2026-06-16 16:41:50');

-- ------------------------------------------------------------
-- 表: `resumes`
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `resumes`;
CREATE TABLE `resumes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `resumes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4;

INSERT INTO `resumes` (`id`, `user_id`, `file_name`, `file_path`, `is_active`, `created_at`) VALUES
('1', '1', '英语六级学习规划建议.pdf', '/uploads/resumes/resume_1_1781538072.pdf', '0', '2026-06-15 23:41:12'),
('2', '1', '杨子菁(2025-2026-2)课表.pdf', '/uploads/resumes/resume_1_1781538845.pdf', '1', '2026-06-15 23:54:05');

-- ------------------------------------------------------------
-- 表: `users`
-- ------------------------------------------------------------

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','user') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `gender` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '性别',
  `age` tinyint(3) unsigned DEFAULT NULL COMMENT '年龄',
  `location` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '常住地',
  `major` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '专业',
  `intended_position` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '意向岗位（公开页突出显示）',
  `political_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '政治面貌',
  `security_question` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '密保问题',
  `security_answer` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '密保答案（哈希）',
  `avatar_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表：存储登录账户、角色和个人基本信息';

INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `title`, `gender`, `age`, `location`, `major`, `intended_position`, `political_status`, `avatar_url`, `created_at`) VALUES
('1', 'admin', '$2y$10$Rv0xDQMzhdYh7VNWWJfwO.bguu.69MstlYQCMRxyqYfXr97W47yEa', 'admin', '周深', '歌手', '男', '21', '广州', '计算机', '前端开发', '共青团员', '/uploads/avatars/avatar_1_1781556364.png', '2026-06-15 17:39:41'),
('3', 'user1', '$2y$10$u0/DNLKDB8i7vQwdx9xwVOQVF3oqLFVi6BCRRQ6xP9mEUYPZTSf4G', 'admin', 'tissue', '', '', NULL, '', '', '', '', '', '2026-06-15 17:55:13'),
('4', 'user2', '$2y$10$ItlMOW5swaSn8ddm7eeASeipoCUWuVEO6xW7BUyvl0vGu0mTKx8IO', 'user', '小明', '11', '', NULL, '', '', '', '', '', '2026-06-15 17:58:11');

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 表 `login_log` - 登录日志
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `login_log`;
CREATE TABLE `login_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT '尝试登录的用户名',
  `ip_address` varchar(45) NOT NULL COMMENT '来源IP',
  `success` tinyint(1) NOT NULL DEFAULT 0 COMMENT '是否成功: 1成功, 0失败',
  `user_agent` varchar(500) DEFAULT '' COMMENT '浏览器UA',
  `attempt_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '尝试时间',
  PRIMARY KEY (`id`),
  KEY `username` (`username`),
  KEY `ip_address` (`ip_address`),
  KEY `attempt_time` (`attempt_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='登录尝试日志，用于监控暴力破解';

-- ------------------------------------------------------------
-- 表 `operation_log` - 管理员操作日志
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `operation_log`;
CREATE TABLE `operation_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT '操作者ID',
  `username` varchar(50) NOT NULL COMMENT '操作者用户名',
  `action` varchar(50) NOT NULL COMMENT '操作类型: update_profile, add_project, edit_project, delete_project, upload_resume, toggle_active, delete_resume, toggle_role, delete_user',
  `target_type` varchar(50) DEFAULT '' COMMENT '操作对象: profile, project, resume, user',
  `target_id` int(11) DEFAULT NULL COMMENT '操作对象ID',
  `details` text COLLATE utf8mb4_unicode_ci COMMENT '操作详情',
  `ip_address` varchar(45) DEFAULT '' COMMENT '操作者IP',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '操作时间',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `action` (`action`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员操作日志，记录所有关键操作';
