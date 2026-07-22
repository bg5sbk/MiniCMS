-- MiniCMS 数据库升级脚本 (第一阶段)
-- 目标：支持 Rynox 企业官网风格的多内容类型系统
-- 执行前请务必备份现有数据库！

-- ============================================
-- 1. 扩展 posts 表以支持多种内容类型
-- ============================================

-- 添加 post_type 字段：区分文章、页面、服务、团队、项目等
ALTER TABLE posts 
ADD COLUMN post_type VARCHAR(50) DEFAULT 'post' AFTER id;

-- 添加缩略图字段
ALTER TABLE posts 
ADD COLUMN thumbnail VARCHAR(255) DEFAULT '' AFTER content;

-- 添加 meta 描述字段（SEO）
ALTER TABLE posts 
ADD COLUMN meta_description VARCHAR(160) DEFAULT '' AFTER thumbnail;

-- 添加排序字段
ALTER TABLE posts 
ADD COLUMN sort_order INT DEFAULT 0 AFTER meta_description;

-- 添加自定义字段（JSON 格式存储额外信息）
ALTER TABLE posts 
ADD COLUMN custom_fields TEXT DEFAULT NULL AFTER sort_order;

-- 为 post_type 建立索引以提高查询效率
CREATE INDEX idx_post_type ON posts(post_type);

-- ============================================
-- 2. 创建 options 表：存储全局设置
-- ============================================

CREATE TABLE IF NOT EXISTS options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    option_name VARCHAR(100) NOT NULL UNIQUE,
    option_value TEXT,
    autoload CHAR(1) DEFAULT 'Y',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_option_name (option_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 插入默认选项值
INSERT INTO options (option_name, option_value, autoload) VALUES
('site_logo', '', 'Y'),
('site_favicon', '', 'Y'),
('contact_email', '', 'Y'),
('contact_phone', '', 'Y'),
('contact_address', '', 'Y'),
('social_weibo', '', 'N'),
('social_wechat', '', 'N'),
('social_github', '', 'N'),
('social_linkedin', '', 'N'),
('footer_copyright', '© 2024 公司名称。All rights reserved.', 'Y'),
('footer_icp', '', 'Y'),
('hero_title', '欢迎来到我们的网站', 'Y'),
('hero_subtitle', '专业的解决方案提供商', 'Y'),
('hero_button_text', '了解更多', 'Y'),
('hero_button_link', '/about', 'Y'),
('analytics_code', '', 'N');

-- ============================================
-- 3. 创建 menus 表：菜单管理
-- ============================================

CREATE TABLE IF NOT EXISTS menus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_name VARCHAR(100) NOT NULL,
    menu_location VARCHAR(50) DEFAULT 'primary',
    description VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_location (menu_location)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 插入默认菜单
INSERT INTO menus (menu_name, menu_location, description) VALUES
('主导航菜单', 'primary', '网站顶部主导航'),
('页脚菜单', 'footer', '网站页脚导航');

-- ============================================
-- 4. 创建 menu_items 表：菜单项
-- ============================================

CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    menu_id INT NOT NULL,
    parent_id INT DEFAULT 0,
    item_label VARCHAR(100) NOT NULL,
    item_url VARCHAR(255) NOT NULL,
    item_target VARCHAR(20) DEFAULT '_self',
    item_class VARCHAR(100) DEFAULT '',
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES menu_items(id) ON DELETE SET NULL,
    INDEX idx_menu_id (menu_id),
    INDEX idx_parent_id (parent_id),
    INDEX idx_sort_order (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 插入默认菜单项（主导航）
INSERT INTO menu_items (menu_id, parent_id, item_label, item_url, sort_order) VALUES
(1, 0, '首页', '/', 1),
(1, 0, '关于我们', '/about', 2),
(1, 0, '服务项目', '/services', 3),
(1, 0, '项目案例', '/projects', 4),
(1, 0, '团队成员', '/team', 5),
(1, 0, '联系我们', '/contact', 6);

-- ============================================
-- 5. 创建 form_submissions 表：表单提交记录
-- ============================================

CREATE TABLE IF NOT EXISTS form_submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    form_type VARCHAR(50) NOT NULL,
    submitter_name VARCHAR(100),
    submitter_email VARCHAR(100),
    submitter_phone VARCHAR(50),
    message TEXT,
    submitted_data TEXT,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_form_type (form_type),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. 创建 projects 表：项目案例详细信息
-- ============================================

CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    client_name VARCHAR(100),
    project_url VARCHAR(255),
    project_date DATE,
    project_category VARCHAR(50),
    project_images TEXT COMMENT 'JSON 数组存储图片路径',
    project_description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    INDEX idx_category (project_category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. 创建 services 表：服务详细信息
-- ============================================

CREATE TABLE IF NOT EXISTS services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    service_icon VARCHAR(100),
    service_short_desc VARCHAR(255),
    service_features TEXT COMMENT 'JSON 数组存储特性列表',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. 创建 team_members 表：团队成员详细信息
-- ============================================

CREATE TABLE IF NOT EXISTS team_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    post_id INT NOT NULL,
    member_position VARCHAR(100),
    member_bio TEXT,
    social_links TEXT COMMENT 'JSON 对象存储社交链接',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 9. 数据迁移：将现有 posts 标记为 'post' 类型
-- ============================================

UPDATE posts SET post_type = 'post' WHERE post_type IS NULL OR post_type = '';

-- ============================================
-- 升级完成提示
-- ============================================
-- 升级成功！现在系统支持：
-- 1. 多种内容类型：post(文章), page(页面), service(服务), team(团队), project(项目)
-- 2. 全局选项管理：Logo、社交链接、联系信息等
-- 3. 动态菜单系统：支持多级嵌套菜单
-- 4. 表单提交记录：联系表单数据存储
-- 5. 扩展内容详情：项目、服务、团队的详细字段
--
-- 下一步：运行 PHP 代码更新以适配新数据结构
