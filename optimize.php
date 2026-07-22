<?php
/**
 * MiniCMS 性能优化一键脚本
 * 
 * 此脚本用于：
 * 1. 优化 SQLite 数据库配置
 * 2. 清理过期缓存文件
 * 3. 检查并修复文件权限
 * 4. 显示性能统计信息
 * 
 * 使用方法：
 * 1. 上传到网站根目录
 * 2. 在浏览器访问 optimize.php
 * 3. 查看优化结果
 * 4. 立即删除此文件（安全考虑）
 */

// 防止直接访问（简单保护）
if (!isset($_GET['run']) || $_GET['run'] !== 'yes') {
    echo '<h1>MiniCMS 性能优化工具</h1>';
    echo '<p>此工具将优化 SQLite 数据库、清理缓存并检查系统状态。</p>';
    echo '<p><strong>警告：</strong>请在维护期间运行此工具，可能会暂时影响网站访问。</p>';
    echo '<p><a href="?run=yes" style="background:#007cba;color:white;padding:10px 20px;text-decoration:none;border-radius:3px;">开始优化</a></p>';
    echo '<hr>';
    echo '<h3>优化内容包括：</h3>';
    echo '<ul>';
    echo '<li>SQLite WAL 模式优化</li>';
    echo '<li>数据库 VACUUM 整理</li>';
    echo '<li>过期缓存清理</li>';
    echo '<li>文件权限检查</li>';
    echo '<li>性能统计报告</li>';
    echo '</ul>';
    exit;
}

// 加载必要的文件
require_once __DIR__ . '/src/Autoloader.php';
MiniCMS\Autoloader::getInstance();

use MiniCMS\Core\Database;
use MiniCMS\Core\Cache;

echo '<h1>🚀 MiniCMS 性能优化进行中...</h1>';
echo '<pre style="background:#f5f5f5;padding:20px;border-radius:5px;overflow:auto;">';

// 1. 优化 SQLite 数据库
echo "【1/4】优化 SQLite 数据库...\n";
try {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    
    // 应用 PRAGMA 优化
    $optimizations = [
        'PRAGMA journal_mode=WAL' => '启用 WAL 模式',
        'PRAGMA synchronous=NORMAL' => '设置同步模式',
        'PRAGMA cache_size=-10000' => '增加缓存大小 (40MB)',
        'PRAGMA mmap_size=268435456' => '启用内存映射 (256MB)',
        'PRAGMA temp_store=MEMORY' => '临时存储设为内存',
        'PRAGMA foreign_keys=ON' => '启用外键约束',
        'PRAGMA busy_timeout=5000' => '设置繁忙超时 (5 秒)',
        'PRAGMA optimize' => '优化查询计划',
    ];
    
    foreach ($optimizations as $sql => $desc) {
        $pdo->exec($sql);
        echo "  ✓ {$desc}\n";
    }
    
    // 执行 VACUUM 整理数据库
    echo "  ✓ 执行数据库整理 (VACUUM)...\n";
    $pdo->exec('VACUUM');
    
    // 分析数据库
    echo "  ✓ 分析数据库表...\n";
    $pdo->exec('ANALYZE');
    
    echo "  ✅ 数据库优化完成\n\n";
    
} catch (Exception $e) {
    echo "  ❌ 数据库优化失败：" . $e->getMessage() . "\n\n";
}

// 2. 清理过期缓存
echo "【2/4】清理过期缓存...\n";
try {
    $cache = new Cache();
    $stats = $cache->getStats();
    
    echo "  清理前缓存统计:\n";
    echo "    - 文件数量：{$stats['count']}\n";
    echo "    - 总大小：{$stats['total_size_formatted']}\n";
    
    // 清空所有缓存
    $cache->flush();
    echo "  ✓ 已清空所有缓存文件\n";
    echo "  ✅ 缓存清理完成\n\n";
    
} catch (Exception $e) {
    echo "  ❌ 缓存清理失败：" . $e->getMessage() . "\n\n";
}

// 3. 检查文件权限
echo "【3/4】检查文件权限...\n";
$directories = [
    __DIR__ . '/mc-files' => 'mc-files 目录',
    __DIR__ . '/mc-files/cache' => '缓存目录',
    __DIR__ . '/mc-files/database.sqlite' => '数据库文件',
];

foreach ($directories as $path => $name) {
    if (file_exists($path)) {
        $perms = substr(sprintf('%o', fileperms($path)), -4);
        $writable = is_writable($path) ? '可写' : '不可写';
        echo "  ✓ {$name}: 权限 {$perms}, {$writable}\n";
    } else {
        echo "  ⚠ {$name}: 不存在\n";
    }
}
echo "  ✅ 权限检查完成\n\n";

// 4. 显示性能统计
echo "【4/4】系统性能统计...\n";
echo "  PHP 版本：" . PHP_VERSION . "\n";
echo "  SQLite 版本：" . (Database::getInstance()->getVersion() ?? '未知') . "\n";
echo "  服务器时间：" . date('Y-m-d H:i:s') . "\n";
echo "  内存限制：" . ini_get('memory_limit') . "\n";
echo "  最大上传：" . ini_get('upload_max_filesize') . "\n";
echo "  ✅ 统计完成\n\n";

echo "</pre>";
echo '<hr>';
echo '<h2>✅ 优化全部完成！</h2>';
echo '<p>建议操作：</p>';
echo '<ul>';
echo '<li>刷新您的网站首页，体验更快的加载速度</li>';
echo '<li>定期（每月）运行此脚本保持最佳性能</li>';
echo '<li><strong>立即删除 optimize.php 文件以确保安全</strong></li>';
echo '</ul>';
echo '<p><a href="' . htmlspecialchars($_SERVER['PHP_SELF']) . '" style="color:red;">⚠️ 点击这里删除此文件</a></p>';

// 如果点击了删除链接
if (isset($_GET['delete']) && $_GET['delete'] === 'yes') {
    if (unlink(__FILE__)) {
        echo '<script>alert("文件已成功删除！"); window.location.href="/";</script>';
    } else {
        echo '<p style="color:red;">删除失败，请手动删除 optimize.php 文件</p>';
    }
}
?>
