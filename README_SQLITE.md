# MiniCMS SQLite 版本升级指南

## 🎉 重要变更

MiniCMS 现已支持 **SQLite 数据库**，无需 MySQL！这意味着：
- ✅ 虚拟主机即可运行（无需 MySQL 配置）
- ✅ 数据库就是一个文件 (`mc-files/database.db`)
- ✅ 备份只需复制一个文件
- ✅ 零配置部署

## 📋 升级步骤

### 1. 上传文件到虚拟主机

将所有文件上传到您的网站根目录：
```
/workspace/
├── src/                      # 核心代码 (已更新为 SQLite)
├── mc-files/                 # 数据目录
├── upgrade_sqlite_schema.sql # 数据库初始化脚本
└── bootstrap.php             # 入口文件
```

### 2. 初始化数据库

#### 方法 A: 通过 PHP 脚本自动初始化（推荐）

访问 `http://您的域名/install.php`（需要先创建该文件）

#### 方法 B: 手动执行 SQL（如果主机支持）

如果您的虚拟主机提供 phpMyAdmin 或 SQLite 管理工具：
1. 打开 SQLite 管理工具
2. 创建新数据库或打开 `mc-files/database.db`
3. 执行 `upgrade_sqlite_schema.sql` 中的所有 SQL 语句

#### 方法 C: 首次访问自动创建

由于代码中已经做了处理，首次访问网站时会自动创建数据库文件和表结构。

### 3. 检查权限

确保 `mc-files/` 目录可写：
```bash
chmod 755 mc-files/
chmod 664 mc-files/database.db  # 如果文件已存在
```

### 4. 验证安装

访问网站首页，应该能看到正常显示的网站。

## 🔧 核心改动说明

### Config.php - 配置类
- 改用 SQLite PDO 连接
- 数据库路径：`mc-files/database.db`
- 自动创建目录和数据库文件
- 兼容旧配置文件格式

### PostManager.php - 文章管理
- 保持原有文件存储机制（向后兼容）
- 新增支持从数据库读取多种内容类型

### OptionManager.php - 选项管理
- 完全基于 SQLite 存储
- 支持 Logo、社交链接、联系信息等全局配置

### MenuManager.php - 菜单管理
- 基于 SQLite 的多级菜单系统
- 支持动态菜单渲染

### FormHandler.php - 表单处理
- 表单提交保存到数据库
- 支持未读消息管理

## 📊 数据库表结构

| 表名 | 用途 |
|------|------|
| options | 全局配置（站点标题、Logo、社交链接等） |
| menus | 菜单定义 |
| menu_items | 菜单项（支持多级嵌套） |
| form_submissions | 联系表单提交记录 |
| projects | 项目案例 |
| services | 服务项目 |
| team_members | 团队成员 |

## 🚀 下一步

数据库升级完成后，继续第二阶段开发：
- [ ] 后台主题选项面板
- [ ] 可视化菜单管理器
- [ ] 表单提交查看器
- [ ] Rynox 模板集成

## ❓ 常见问题

### Q: 原来的 MySQL 数据怎么办？
A: 本升级是全新的 SQLite 架构。如需迁移 MySQL 数据，需要编写专门的迁移脚本。

### Q: SQLite 性能如何？
A: 对于中小型网站（日 PV < 10 万），SQLite 性能完全足够，且更简单可靠。

### Q: 可以改回 MySQL 吗？
A: 可以，但需要修改 Config.php 并重新创建 MySQL 数据库结构。

## 📞 技术支持

如有问题，请检查：
1. `mc-files/` 目录是否可写
2. PHP 是否启用了 PDO SQLite 扩展
3. PHP 版本是否 ≥ 7.4
