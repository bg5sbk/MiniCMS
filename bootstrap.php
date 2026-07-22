<?php
/**
 * MiniCMS 2.0 重构版（性能优化版）
 * 
 * @package MiniCMS
 * @version 2.0
 */

// 开启输出缓冲，减少 HTTP 请求次数
ob_start();

// 定义常量
if (!defined('THEME_NAME')) {
    define('THEME_NAME', 'rynox');
}

if (!defined('DB_TYPE')) {
    define('DB_TYPE', 'sqlite');
}

// 注册自动加载器
require_once __DIR__ . '/src/Autoloader.php';
MiniCMS\Autoloader::getInstance();

use MiniCMS\Core\Config;
use MiniCMS\Core\Router;
use MiniCMS\Core\TemplateTags;
use MiniCMS\Core\PostManager;
use MiniCMS\Core\PageManager;
use MiniCMS\Core\Database;
use MiniCMS\Core\Cache;

// 初始化配置
$config = Config::getInstance();

// 初始化路由
$router = new Router();

// 设置全局变量以保持向后兼容
$GLOBALS['mc_config'] = $config->getAll();
$GLOBALS['mc_get_type'] = $router->getType();
$GLOBALS['mc_get_name'] = $router->getName();
$GLOBALS['mc_page_num'] = $router->getPageNum();

// 根据路由类型处理请求
if ($router->isPost()) {
    $postManager = new PostManager();
    $post = $postManager->getPost($router->getName());
    
    if ($post) {
        $GLOBALS['mc_post_id'] = $router->getName();
        $GLOBALS['mc_post'] = $post;
        
        $dataFile = __DIR__ . '/mc-files/posts/data/' . $router->getName() . '.dat';
        if (file_exists($dataFile)) {
            $GLOBALS['mc_data'] = unserialize(file_get_contents($dataFile));
        }
    } else {
        mc404();
    }
}
else if ($router->isTag()) {
    $postManager = new PostManager();
    $posts = $postManager->getPosts();
    
    $tagPosts = [];
    foreach ($posts as $id => $post) {
        if (in_array($router->getName(), $post['tags'])) {
            $tagPosts[$id] = $post;
        }
    }
    
    $GLOBALS['mc_posts'] = $tagPosts;
}
else if ($router->isDate()) {
    $postManager = new PostManager();
    $posts = $postManager->getPosts();
    
    $datePosts = [];
    foreach ($posts as $id => $post) {
        if (strpos($post['date'], $router->getName()) === 0) {
            $datePosts[$id] = $post;
        }
    }
    
    $GLOBALS['mc_posts'] = $datePosts;
}
else if ($router->isArchive()) {
    $postManager = new PostManager();
    $posts = $postManager->getPosts();
    
    $tagsArray = [];
    $dateArray = [];
    
    foreach ($posts as $postId => $post) {
        $dateArray[] = substr($post['date'], 0, 7);
        $tagsArray = array_merge($tagsArray, $post['tags']);
    }
    
    $GLOBALS['mc_tags'] = array_values(array_unique($tagsArray));
    $GLOBALS['mc_dates'] = array_values(array_unique($dateArray));
}
else if ($router->isPage()) {
    $pageManager = new PageManager();
    $page = $pageManager->getPage($router->getName());
    
    if ($page) {
        $GLOBALS['mc_post_id'] = $router->getName();
        $GLOBALS['mc_post'] = $page;
        
        $dataFile = __DIR__ . '/mc-files/pages/data/' . $page['file'] . '.dat';
        if (file_exists($dataFile)) {
            $GLOBALS['mc_data'] = unserialize(file_get_contents($dataFile));
        }
    } else {
        mc404();
    }
}
else {
    $postManager = new PostManager();
    $GLOBALS['mc_posts'] = $postManager->getPosts();
}

// 辅助函数
function mc404()
{
    header('HTTP/1.0 404 Not Found');
    echo "<h1>404 Not Found</h1>";
    echo "The page that you have requested could not be found.";
    exit();
}

// 加载视图或 RSS
if (!$router->isRss()) {
    require __DIR__ . '/mc-files/theme/index.php';
} else {
    require __DIR__ . '/mc-files/mc-rss.php';
}
