<?php
/**
 * MiniCMS SQLite 安装脚本
 * 
 * 访问此文件将自动创建数据库和表结构
 */

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!DOCTYPE html>\n<html><head><meta charset='UTF-8'><title>MiniCMS 安装</title>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;}";
echo ".success{color:green;padding:10px;background:#e8f5e9;margin:10px 0;border-radius:4px;}";
echo ".error{color:red;padding:10px;background:#ffebee;margin:10px 0;border-radius:4px;}";
echo ".info{color:#1976d2;padding:10px;background:#e3f2fd;margin:10px 0;border-radius:4px;}";
echo "h1{color:#333;}pre{background:#f5f5f5;padding:10px;overflow:auto;}</style></head><body>\n";

echo "<h1>🎉 MiniCMS SQLite 安装向导</h1>\n";

try {
    // 检查 mc-files 目录
    $mcFilesDir = __DIR__ . '/mc-files';
    
    echo "<div class='info'>📁 检查目录：{$mcFilesDir}</div>\n";
    
    if (!is_dir($mcFilesDir)) {
        echo "<div class='info'>➕ 创建目录...</div>\n";
        if (mkdir($mcFilesDir, 0755, true)) {
            echo "<div class='success'>✅ 目录创建成功</div>\n";
        } else {
            throw new Exception("无法创建目录，请检查权限");
        }
    } else {
        echo "<div class='success'>✅ 目录已存在</div>\n";
    }
    
    // 检查写入权限
    if (!is_writable($mcFilesDir)) {
        throw new Exception("mc-files 目录不可写，请设置权限为 755 或 777");
    }
    echo "<div class='success'>✅ 目录可写</div>\n";
    
    // 数据库文件路径
    $dbPath = $mcFilesDir . '/database.db';
    echo "<div class='info'>💾 数据库路径：{$dbPath}</div>\n";
    
    // 读取 SQL 文件
    $sqlFile = __DIR__ . '/upgrade_sqlite_schema.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("找不到 SQL 文件：{$sqlFile}");
    }
    
    echo "<div class='info'>📄 读取 SQL 文件...</div>\n";
    $sqlContent = file_get_contents($sqlFile);
    
    // 连接数据库
    echo "<div class='info'>🔌 连接数据库...</div>\n";
    $pdo = new PDO("sqlite:" . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("PRAGMA foreign_keys = ON");
    
    echo "<div class='success'>✅ 数据库连接成功</div>\n";
    
    // 执行 SQL 语句
    echo "<div class='info'>⚙️ 执行 SQL 语句...</div>\n";
    
    // 分割 SQL 语句（按分号分隔）
    $statements = array_filter(array_map('trim', explode(';', $sqlContent)));
    
    $createdTables = [];
    $insertedRows = 0;
    
    foreach ($statements as $sql) {
        if (empty($sql) || strpos($sql, '--') === 0) {
            continue;
        }
        
        try {
            $pdo->exec($sql);
            
            // 统计创建的表
            if (stripos($sql, 'CREATE TABLE') !== false) {
                preg_match('/CREATE TABLE.*?(\w+)/i', $sql, $matches);
                if (isset($matches[1])) {
                    $createdTables[] = $matches[1];
                }
            }
            
            // 统计插入的行数
            if (stripos($sql, 'INSERT') !== false) {
                $insertedRows++;
            }
            
        } catch (PDOException $e) {
            // 忽略"已存在"的错误
            if (strpos($e->getMessage(), 'already exists') === false &&
                strpos($e->getMessage(), 'IGNORE') !== false) {
                echo "<div class='error'>⚠️ SQL 警告：" . $e->getMessage() . "</div>\n";
            }
        }
    }
    
    echo "<div class='success'>✅ 数据库初始化完成</div>\n";
    
    // 显示创建的表
    if (!empty($createdTables)) {
        echo "<div class='info'>📊 创建的数据表：</div>\n<ul>";
        foreach ($createdTables as $table) {
            echo "<li><strong>{$table}</strong></li>";
        }
        echo "</ul>";
    }
    
    echo "<div class='info'>📝 插入的初始数据：约 {$insertedRows} 条记录</div>\n";
    
    // 验证表是否创建成功
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<div class='success'>✅ 当前数据库包含以下表：</div>\n<ul>";
    foreach ($tables as $table) {
        echo "<li><strong>{$table}</strong></li>";
    }
    echo "</ul>";
    
    // 完成
    echo "<div class='success' style='font-size:1.2em;font-weight:bold;'>";
    echo "🎉 安装成功！<br><br>";
    echo "现在您可以：<br>";
    echo "1. 删除此 install.php 文件（安全建议）<br>";
    echo "2. 访问网站首页查看效果<br>";
    echo "3. 继续开发后台管理功能";
    echo "</div>\n";
    
    echo "<p><a href='bootstrap.php' style='display:inline-block;padding:10px 20px;background:#4CAF50;color:white;text-decoration:none;border-radius:4px;'>访问网站首页 →</a></p>\n";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ 安装失败：" . $e->getMessage() . "</div>\n";
    echo "<div class='info'>请检查：<br>";
    echo "1. mc-files 目录是否存在且可写<br>";
    echo "2. PHP 是否启用了 PDO SQLite 扩展<br>";
    echo "3. upgrade_sqlite_schema.sql 文件是否存在</div>\n";
}

echo "</body></html>";
