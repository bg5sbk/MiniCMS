<?php
/**
 * MiniCMS 菜单管理类（带缓存优化）
 * 
 * 负责生成和管理导航菜单
 * 支持多级嵌套菜单和自定义菜单位置
 * 集成文件缓存提升性能
 * 
 * @package MiniCMS\Core
 * @version 2.0
 */

namespace MiniCMS\Core;

class MenuManager
{
    private static $instance = null;
    private $menus = [];
    private $db = null;
    private $cache = null;
    private $isDbAvailable = false;
    private $cacheTtl = 3600; // 1 小时缓存
    
    /**
     * 私有构造函数，防止直接实例化
     */
    private function __construct()
    {
        $this->cache = new Cache();
        $this->initializeDatabase();
        $this->loadMenus();
    }
    
    /**
     * 获取单例实例
     */
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 初始化数据库连接
     */
    private function initializeDatabase()
    {
        $configFile = dirname(__DIR__) . '/mc-files/mc-conf.php';
        
        if (file_exists($configFile)) {
            include $configFile;
            
            if (isset($mc_config['db_host'])) {
                try {
                    $dsn = "mysql:host={$mc_config['db_host']};dbname={$mc_config['db_name']};charset=utf8mb4";
                    $this->db = new \PDO($dsn, $mc_config['db_user'], $mc_config['db_pass']);
                    $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                    $this->isDbAvailable = true;
                } catch (\PDOException $e) {
                    $this->isDbAvailable = false;
                }
            }
        }
    }
    
    /**
     * 加载所有菜单
     * 优先从缓存加载，其次从数据库加载
     */
    private function loadMenus()
    {
        // 尝试从缓存加载
        $cachedMenus = $this->cache->get('menus_all');
        if ($cachedMenus !== null) {
            $this->menus = $cachedMenus;
            return;
        }
        
        if (!$this->isDbAvailable) {
            $this->loadDefaultMenus();
            return;
        }
        
        try {
            // 加载菜单定义
            $stmt = $this->db->query("SELECT * FROM menus ORDER BY id");
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $this->menus[$row['menu_location']] = [
                    'id' => $row['id'],
                    'name' => $row['menu_name'],
                    'location' => $row['menu_location'],
                    'description' => $row['description'],
                    'items' => []
                ];
            }
            
            // 加载菜单项
            if (!empty($this->menus)) {
                $stmt = $this->db->query(
                    "SELECT * FROM menu_items ORDER BY sort_order ASC"
                );
                $allItems = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                
                // 构建树形结构
                foreach ($this->menus as $location => &$menu) {
                    $menu['items'] = $this->buildMenuTree($allItems, $menu['id'], 0);
                }
            }
            
            // 保存到缓存
            $this->cache->set('menus_all', $this->menus, $this->cacheTtl);
        } catch (\PDOException $e) {
            $this->loadDefaultMenus();
        }
    }
    
    /**
     * 构建菜单树形结构
     */
    private function buildMenuTree($items, $menuId, $parentId)
    {
        $tree = [];
        
        foreach ($items as $item) {
            if ($item['menu_id'] == $menuId && $item['parent_id'] == $parentId) {
                $children = $this->buildMenuTree($items, $menuId, $item['id']);
                
                $menuItem = [
                    'id' => $item['id'],
                    'label' => $item['item_label'],
                    'url' => $item['item_url'],
                    'target' => $item['item_target'],
                    'class' => $item['item_class'],
                    'children' => $children
                ];
                
                $tree[] = $menuItem;
            }
        }
        
        return $tree;
    }
    
    /**
     * 加载默认菜单（当数据库不可用时）
     */
    private function loadDefaultMenus()
    {
        $this->menus = [
            'primary' => [
                'id' => 1,
                'name' => '主导航菜单',
                'location' => 'primary',
                'description' => '网站顶部主导航',
                'items' => [
                    [
                        'id' => 1,
                        'label' => '首页',
                        'url' => '/',
                        'target' => '_self',
                        'class' => '',
                        'children' => []
                    ],
                    [
                        'id' => 2,
                        'label' => '关于我们',
                        'url' => '/about',
                        'target' => '_self',
                        'class' => '',
                        'children' => []
                    ],
                    [
                        'id' => 3,
                        'label' => '服务项目',
                        'url' => '/services',
                        'target' => '_self',
                        'class' => '',
                        'children' => []
                    ],
                    [
                        'id' => 4,
                        'label' => '项目案例',
                        'url' => '/projects',
                        'target' => '_self',
                        'class' => '',
                        'children' => []
                    ],
                    [
                        'id' => 5,
                        'label' => '团队成员',
                        'url' => '/team',
                        'target' => '_self',
                        'class' => '',
                        'children' => []
                    ],
                    [
                        'id' => 6,
                        'label' => '联系我们',
                        'url' => '/contact',
                        'target' => '_self',
                        'class' => '',
                        'children' => []
                    ]
                ]
            ],
            'footer' => [
                'id' => 2,
                'name' => '页脚菜单',
                'location' => 'footer',
                'description' => '网站页脚导航',
                'items' => [
                    [
                        'id' => 7,
                        'label' => '隐私政策',
                        'url' => '/privacy',
                        'target' => '_self',
                        'class' => '',
                        'children' => []
                    ],
                    [
                        'id' => 8,
                        'label' => '服务条款',
                        'url' => '/terms',
                        'target' => '_self',
                        'class' => '',
                        'children' => []
                    ]
                ]
            ]
        ];
    }
    
    /**
     * 渲染菜单 HTML
     * 
     * @param string $location 菜单位置 (primary, footer, etc.)
     * @param array $options 渲染选项
     * @return string 菜单 HTML
     */
    public function render($location = 'primary', $options = [])
    {
        if (!isset($this->menus[$location])) {
            return '';
        }
        
        $menu = $this->menus[$location];
        $items = $menu['items'];
        
        if (empty($items)) {
            return '';
        }
        
        $ulClass = isset($options['ul_class']) ? $options['ul_class'] : 'nav-menu';
        $liClass = isset($options['li_class']) ? $options['li_class'] : '';
        $aClass = isset($options['a_class']) ? $options['a_class'] : '';
        $submenuClass = isset($options['submenu_class']) ? $options['submenu_class'] : 'sub-menu';
        $depth = isset($options['depth']) ? $options['depth'] : -1; // -1 = unlimited
        
        return $this->renderMenuItems($items, $ulClass, $liClass, $aClass, $submenuClass, 0, $depth);
    }
    
    /**
     * 递归渲染菜单项
     */
    private function renderMenuItems($items, $ulClass, $liClass, $aClass, $submenuClass, $currentDepth, $maxDepth)
    {
        if (empty($items)) {
            return '';
        }
        
        if ($maxDepth !== -1 && $currentDepth >= $maxDepth) {
            return '';
        }
        
        $html = "<ul class=\"{$ulClass}\">\n";
        
        foreach ($items as $item) {
            $hasChildren = !empty($item['children']);
            $liClasses = trim($liClass . ($hasChildren ? ' menu-item-has-children' : ''));
            
            $html .= "  <li class=\"{$liClasses}\">\n";
            $html .= "    <a href=\"" . htmlspecialchars($item['url']) . "\" " .
                     "target=\"" . htmlspecialchars($item['target']) . "\" " .
                     "class=\"" . htmlspecialchars($aClass) . "\">" .
                     htmlspecialchars($item['label']) . "</a>\n";
            
            if ($hasChildren) {
                $html .= $this->renderMenuItems(
                    $item['children'],
                    $submenuClass,
                    $liClass,
                    $aClass,
                    $submenuClass,
                    $currentDepth + 1,
                    $maxDepth
                );
            }
            
            $html .= "  </li>\n";
        }
        
        $html .= "</ul>\n";
        
        return $html;
    }
    
    /**
     * 获取菜单数据（用于模板中的自定义渲染）
     * 
     * @param string $location 菜单位置
     * @return array 菜单数据
     */
    public function getMenu($location = 'primary')
    {
        return isset($this->menus[$location]) ? $this->menus[$location] : null;
    }
    
    /**
     * 获取所有可用的菜单位置
     * 
     * @return array 菜单位置列表
     */
    public function getLocations()
    {
        return array_keys($this->menus);
    }
    
    /**
     * 检查数据库是否可用
     * 
     * @return bool
     */
    public function isDatabaseAvailable()
    {
        return $this->isDbAvailable;
    }
    
    /**
     * 防止克隆
     */
    private function __clone() {}
    
    /**
     * 防止反序列化
     */
    public function __wakeup()
    {
        throw new \Exception("Cannot unserialize singleton");
    }
}
