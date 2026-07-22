-- MiniCMS SQLite 数据库升级脚本
-- 适用于从旧版本升级到支持企业官网功能的版本

-- 1. 扩展 posts 表 (添加新字段)
-- 注意：SQLite ALTER TABLE 功能有限，需要重建表或添加新列
-- 我们先尝试添加新列

-- 为 posts 数据文件添加新字段的支持（在代码层面处理）
-- SQLite 中我们直接创建新表结构

-- 2. 创建 options 表 (全局配置)
CREATE TABLE IF NOT EXISTS options (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    option_name TEXT UNIQUE NOT NULL,
    option_value TEXT,
    autoload INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 3. 创建 menus 表
CREATE TABLE IF NOT EXISTS menus (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    menu_name TEXT NOT NULL,
    menu_slug TEXT UNIQUE NOT NULL,
    menu_location TEXT DEFAULT 'primary',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 4. 创建 menu_items 表
CREATE TABLE IF NOT EXISTS menu_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    menu_id INTEGER NOT NULL,
    parent_id INTEGER DEFAULT 0,
    item_order INTEGER DEFAULT 0,
    item_label TEXT NOT NULL,
    item_url TEXT NOT NULL,
    item_target TEXT DEFAULT '_self',
    item_classes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE CASCADE
);

-- 5. 创建 form_submissions 表 (表单提交)
CREATE TABLE IF NOT EXISTS form_submissions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    form_type TEXT NOT NULL DEFAULT 'contact',
    submitter_name TEXT,
    submitter_email TEXT,
    submitter_phone TEXT,
    message TEXT,
    submitted_data TEXT,
    is_read INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 6. 创建 projects 表 (项目案例)
CREATE TABLE IF NOT EXISTS projects (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    slug TEXT UNIQUE,
    thumbnail TEXT,
    client_name TEXT,
    project_url TEXT,
    description TEXT,
    content TEXT,
    images TEXT,
    meta_description TEXT,
    sort_order INTEGER DEFAULT 0,
    status TEXT DEFAULT 'publish',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 7. 创建 services 表 (服务项目)
CREATE TABLE IF NOT EXISTS services (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    slug TEXT UNIQUE,
    icon_class TEXT,
    thumbnail TEXT,
    short_description TEXT,
    content TEXT,
    meta_description TEXT,
    sort_order INTEGER DEFAULT 0,
    status TEXT DEFAULT 'publish',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 8. 创建 team_members 表 (团队成员)
CREATE TABLE IF NOT EXISTS team_members (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    slug TEXT UNIQUE,
    photo TEXT,
    position TEXT,
    bio TEXT,
    social_links TEXT,
    sort_order INTEGER DEFAULT 0,
    status TEXT DEFAULT 'publish',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 9. 插入默认配置数据
INSERT OR IGNORE INTO options (option_name, option_value) VALUES 
('site_title', '我的企业网站'),
('site_description', '专业、创新、可靠的企业解决方案'),
('site_url', ''),
('logo_text', 'Company Logo'),
('logo_image', ''),
('footer_text', '© 2024 公司名称。保留所有权利。'),
('contact_email', 'info@example.com'),
('contact_phone', '+86 123 4567 8900'),
('contact_address', '北京市朝阳区某某街道 123 号'),
('wechat_qr', ''),
('weibo_url', ''),
('facebook_url', ''),
('twitter_url', ''),
('linkedin_url', ''),
('github_url', ''),
('instagram_url', '');

-- 10. 插入默认菜单
INSERT OR IGNORE INTO menus (menu_name, menu_slug, menu_location) VALUES 
('主导航', 'primary-menu', 'primary'),
('页脚导航', 'footer-menu', 'footer');

-- 获取主菜单 ID
INSERT OR IGNORE INTO menu_items (menu_id, parent_id, item_order, item_label, item_url) VALUES 
(1, 0, 1, '首页', '/'),
(1, 0, 2, '关于我们', '/about'),
(1, 0, 3, '服务项目', '/services'),
(1, 0, 4, '项目案例', '/projects'),
(1, 0, 5, '团队成员', '/team'),
(1, 0, 6, '联系我们', '/contact');

-- 插入示例服务
INSERT OR IGNORE INTO services (title, slug, icon_class, short_description, sort_order) VALUES 
('网站设计', 'web-design', 'fa fa-paint-brush', '专业的网站界面设计服务', 1),
('开发服务', 'development', 'fa fa-code', '高质量的前后端开发', 2),
('移动应用', 'mobile-app', 'fa fa-mobile', 'iOS 和 Android 应用开发', 3),
('技术咨询', 'consulting', 'fa fa-comments', '专业技术咨询与解决方案', 4);

-- 插入示例团队
INSERT OR IGNORE INTO team_members (name, slug, position, sort_order) VALUES 
('张三', 'zhang-san', '创始人 & CEO', 1),
('李四', 'li-si', '技术总监', 2),
('王五', 'wang-wu', '设计主管', 3);

-- 插入示例项目
INSERT OR IGNORE INTO projects (title, slug, client_name, short_description, sort_order) VALUES 
('电商平台 A', 'ecommerce-a', '某零售公司', '大型电商平台开发', 1),
('企业官网 B', 'corporate-b', '某制造企业', '企业形象官网建设', 2);

