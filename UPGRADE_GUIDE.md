# MiniCMS 第一阶段升级指南

## 📋 概述

本阶段将 MiniCMS 从简单的博客系统升级为支持企业官网的多内容类型 CMS，为 Rynox 模板集成打下基础。

## 🔧 数据库升级步骤

### 1. 备份现有数据库（重要！）

```bash
# 使用 mysqldump 备份
mysqldump -u 用户名 -p 数据库名 > minicms_backup_$(date +%Y%m%d).sql

# 或者通过 phpMyAdmin 导出
```

### 2. 执行数据库升级脚本

```bash
# 登录 MySQL
mysql -u 用户名 -p 数据库名

# 在 MySQL 命令行中执行
source /path/to/upgrade_schema.sql;

# 或者直接执行
mysql -u 用户名 -p 数据库名 < upgrade_schema.sql
```

### 3. 验证数据库升级

```sql
-- 检查新表是否创建成功
SHOW TABLES;

-- 检查 posts 表的新字段
DESCRIBE posts;

-- 检查 options 表数据
SELECT * FROM options LIMIT 5;

-- 检查菜单数据
SELECT * FROM menus;
SELECT * FROM menu_items;
```

## 📁 新增核心文件

### 已创建的文件：

1. **`src/Core/OptionManager.php`** - 全局选项管理
   - 单例模式实现
   - 支持数据库和配置文件双存储
   - 向后兼容旧配置

2. **`src/Core/MenuManager.php`** - 菜单管理
   - 多级嵌套菜单支持
   - 菜单位置管理（primary, footer等）
   - HTML 渲染功能

3. **`src/Core/FormHandler.php`** - 表单处理
   - 联系表单提交处理
   - 表单数据验证
   - 未读消息管理

4. **`src/Core/PostManager.php`** - 已更新
   - 支持多种内容类型（post, page, service, team, project）
   - 按类型过滤查询
   - 自定义排序支持

5. **`upgrade_schema.sql`** - 数据库升级脚本
   - 扩展 posts 表
   - 创建 options、menus、menu_items 等表
   - 插入默认数据

## 🎯 新增内容类型

| 类型 | 说明 | 用途 |
|------|------|------|
| `post` | 文章 | 博客文章、新闻动态 |
| `page` | 页面 | 静态页面（关于、联系等） |
| `service` | 服务 | 服务项目展示 |
| `team` | 团队 | 团队成员介绍 |
| `project` | 项目 | 案例作品展示 |

## 📊 数据库结构变更

### posts 表新增字段：
- `post_type` - 内容类型
- `thumbnail` - 缩略图路径
- `meta_description` - SEO 描述
- `sort_order` - 自定义排序
- `custom_fields` - JSON 格式自定义字段

### 新增数据表：
- `options` - 全局设置
- `menus` - 菜单定义
- `menu_items` - 菜单项
- `form_submissions` - 表单提交记录
- `projects` - 项目详情
- `services` - 服务详情
- `team_members` - 团队成员详情

## 💻 代码使用示例

### 获取全局选项
```php
use MiniCMS\Core\OptionManager;

$options = OptionManager::getInstance();
$logo = $options->get('site_logo');
$email = $options->get('contact_email');
```

### 渲染菜单
```php
use MiniCMS\Core\MenuManager;

$menu = MenuManager::getInstance();
echo $menu->render('primary', [
    'ul_class' => 'nav-menu',
    'li_class' => 'menu-item',
    'a_class' => 'nav-link'
]);
```

### 获取服务项目
```php
use MiniCMS\Core\PostManager;

$postManager = new PostManager();
$services = $postManager->getPostsByType('service', 6);

foreach ($services as $service) {
    echo '<h3>' . $service['title'] . '</h3>';
    echo '<p>' . $service['excerpt'] . '</p>';
}
```

### 处理联系表单
```php
use MiniCMS\Core\FormHandler;

$formHandler = new FormHandler();
$result = $formHandler->submitContactForm([
    'name' => $_POST['name'],
    'email' => $_POST['email'],
    'phone' => $_POST['phone'],
    'message' => $_POST['message']
]);

if ($result['success']) {
    echo $result['message'];
} else {
    echo '提交失败：' . $result['message'];
}
```

## ⚠️ 注意事项

1. **必须先备份数据库** - 升级脚本会修改表结构
2. **PHP 版本要求** - PHP 7.4+（推荐 8.0+）
3. **PDO 扩展** - 必须启用 PDO MySQL 扩展
4. **文件权限** - 确保 mc-files 目录可写

## 🔄 回滚方案

如果升级出现问题，可以通过备份恢复：

```bash
mysql -u 用户名 -p 数据库名 < minicms_backup_YYYYMMDD.sql
```

## 📝 下一步计划

第二阶段将实现：
1. 后台主题选项面板
2. 菜单管理界面
3. 表单 submissions 查看器
4. 多内容类型编辑器
5. Rynox 模板集成

## ✅ 验证清单

- [ ] 数据库备份完成
- [ ] SQL 脚本执行成功
- [ ] 新表创建成功
- [ ] 默认数据插入成功
- [ ] PHP 文件语法检查通过
- [ ] 网站能正常访问
- [ ] 后台能正常登录

---

**升级完成后，请运行以下命令验证 PHP 文件语法：**

```bash
php -l src/Core/OptionManager.php
php -l src/Core/MenuManager.php
php -l src/Core/FormHandler.php
php -l src/Core/PostManager.php
```
