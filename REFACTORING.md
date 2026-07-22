# MiniCMS 2.0 重构指南

## 项目概述

MiniCMS 是一个针对个人网站设计的微型内容管理系统。本次重构旨在将原有的过程式代码改造为面向对象结构，提高代码的可维护性和可扩展性。

## 目录结构

```
/workspace
├── src/                          # 重构后的核心代码
│   ├── Core/                     # 核心类
│   │   ├── Config.php           # 配置管理类（单例模式）
│   │   ├── TemplateTags.php     # 模板标签类
│   │   ├── PostManager.php      # 文章管理类
│   │   ├── PageManager.php      # 页面管理类
│   │   └── Router.php           # 路由类
│   ├── Admin/                    # 后台管理类
│   │   └── Auth.php             # 认证类
│   └── Autoloader.php           # 自动加载器
├── bootstrap.php                 # 新的入口文件
├── index.php                     # 原入口文件（保持兼容）
├── mc-admin/                     # 后台目录（待重构）
├── mc-files/                     # 数据文件目录
│   ├── markdown.php             # Markdown 解析器
│   ├── mc-conf.php              # 配置文件
│   ├── mc-core.php              # 核心函数（旧版）
│   ├── mc-rss.php               # RSS 输出
│   ├── mc-tags.php              # 模板标签函数（旧版）
│   ├── posts/                   # 文章数据
│   ├── pages/                   # 页面数据
│   └── theme/                   # 主题文件
└── README                        # 项目说明
```

## 重构改进点

### 1. 面向对象设计
- 使用类封装相关功能
- 实现单例模式管理配置
- 清晰的命名空间划分

### 2. 自动加载
- PSR-4 风格的自动加载器
- 无需手动 require 每个文件

### 3. 路由系统
- 独立的路由类处理 URL 解析
- 提供清晰的路由判断方法

### 4. 配置管理
- 统一的配置获取和设置接口
- 支持配置的持久化保存

### 5. 数据管理
- PostManager 和 PageManager 分别管理文章和页面
- 提供增删改查的完整接口

## 向后兼容性

为了保持与现有主题的兼容性，重构后的代码仍然设置以下全局变量：
- `$mc_config` - 配置数组
- `$mc_get_type` - 请求类型
- `$mc_get_name` - 请求名称
- `$mc_page_num` - 页码
- `$mc_post` - 当前文章/页面
- `$mc_posts` - 文章列表
- `$mc_data` - 文章详细内容

## 使用方式

### 新版入口
```php
require_once 'bootstrap.php';
```

### 原有入口（保持兼容）
```php
require_once 'index.php';
```

## 下一步计划

1. 重构后台管理模块（mc-admin/）
2. 添加数据库抽象层（可选）
3. 实现插件系统
4. 改进主题系统
5. 添加单元测试

## 开发规范

- 遵循 PSR-12 编码规范
- 使用 UTF-8 编码
- 所有类使用命名空间
- 方法要有清晰的文档注释
