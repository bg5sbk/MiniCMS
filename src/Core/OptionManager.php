<?php
/**
 * MiniCMS 选项管理类（带缓存优化）
 * 
 * 负责读取和写入全局配置选项
 * 支持数据库存储（优先）和配置文件回退
 * 集成文件缓存提升性能
 * 
 * @package MiniCMS\Core
 * @version 2.0
 */

namespace MiniCMS\Core;

class OptionManager
{
    private static $instance = null;
    private $options = [];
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
        $this->loadOptions();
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
        // 尝试从配置文件加载数据库信息
        $configFile = dirname(__DIR__) . '/mc-files/mc-conf.php';
        
        if (file_exists($configFile)) {
            include $configFile;
            
            // 检查是否有数据库配置（新版本可能添加）
            if (isset($mc_config['db_host'])) {
                try {
                    $dsn = "mysql:host={$mc_config['db_host']};dbname={$mc_config['db_name']};charset=utf8mb4";
                    $this->db = new \PDO($dsn, $mc_config['db_user'], $mc_config['db_pass']);
                    $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                    $this->isDbAvailable = true;
                } catch (\PDOException $e) {
                    // 数据库不可用，使用文件存储回退
                    $this->isDbAvailable = false;
                }
            }
        }
    }
    
    /**
     * 加载所有选项
     * 优先从缓存加载，其次从数据库加载，如果数据库不可用则使用默认值
     */
    private function loadOptions()
    {
        // 尝试从缓存加载
        $cachedOptions = $this->cache->get('options_all');
        if ($cachedOptions !== null) {
            $this->options = $cachedOptions;
            $this->mergeLegacyConfig();
            return;
        }
        
        if ($this->isDbAvailable) {
            try {
                $stmt = $this->db->query("SELECT option_name, option_value FROM options");
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $this->options[$row['option_name']] = $row['option_value'];
                }
                
                // 保存到缓存
                $this->cache->set('options_all', $this->options, $this->cacheTtl);
            } catch (\PDOException $e) {
                // 表不存在或其他错误，使用默认值
                $this->loadDefaultOptions();
            }
        } else {
            // 数据库不可用，加载默认选项
            $this->loadDefaultOptions();
        }
        
        // 合并旧配置文件的设置（向后兼容）
        $this->mergeLegacyConfig();
    }
    
    /**
     * 加载默认选项
     */
    private function loadDefaultOptions()
    {
        $defaults = [
            'site_logo' => '',
            'site_favicon' => '',
            'contact_email' => '',
            'contact_phone' => '',
            'contact_address' => '',
            'social_weibo' => '',
            'social_wechat' => '',
            'social_github' => '',
            'social_linkedin' => '',
            'footer_copyright' => '© 2024 公司名称。All rights reserved.',
            'footer_icp' => '',
            'hero_title' => '欢迎来到我们的网站',
            'hero_subtitle' => '专业的解决方案提供商',
            'hero_button_text' => '了解更多',
            'hero_button_link' => '/about',
            'analytics_code' => '',
        ];
        
        foreach ($defaults as $key => $value) {
            if (!isset($this->options[$key])) {
                $this->options[$key] = $value;
            }
        }
    }
    
    /**
     * 合并旧配置文件中的设置（向后兼容）
     */
    private function mergeLegacyConfig()
    {
        global $mc_config;
        
        if (isset($mc_config) && is_array($mc_config)) {
            // 将旧配置映射到新选项
            if (!empty($mc_config['site_name']) && empty($this->options['site_name'])) {
                $this->options['site_name'] = $mc_config['site_name'];
            }
            if (!empty($mc_config['site_desc']) && empty($this->options['site_description'])) {
                $this->options['site_description'] = $mc_config['site_desc'];
            }
            if (!empty($mc_config['site_link']) && empty($this->options['site_url'])) {
                $this->options['site_url'] = $mc_config['site_link'];
            }
        }
    }
    
    /**
     * 获取单个选项值
     * 
     * @param string $name 选项名称
     * @param mixed $default 默认值（如果选项不存在）
     * @return mixed 选项值
     */
    public function get($name, $default = null)
    {
        if (isset($this->options[$name])) {
            return $this->options[$name];
        }
        return $default;
    }
    
    /**
     * 设置选项值
     * 
     * @param string $name 选项名称
     * @param mixed $value 选项值
     * @return bool 是否成功
     */
    public function set($name, $value)
    {
        $this->options[$name] = $value;
        
        // 清除缓存（下次读取会重新加载）
        $this->cache->delete('options_all');
        
        if ($this->isDbAvailable) {
            try {
                // 检查选项是否存在
                $stmt = $this->db->prepare("SELECT id FROM options WHERE option_name = ?");
                $stmt->execute([$name]);
                
                if ($stmt->fetch()) {
                    // 更新现有选项
                    $updateStmt = $this->db->prepare(
                        "UPDATE options SET option_value = ?, updated_at = datetime('now') WHERE option_name = ?"
                    );
                    return $updateStmt->execute([$value, $name]);
                } else {
                    // 插入新选项
                    $insertStmt = $this->db->prepare(
                        "INSERT INTO options (option_name, option_value) VALUES (?, ?)"
                    );
                    return $insertStmt->execute([$name, $value]);
                }
            } catch (\PDOException $e) {
                return false;
            }
        }
        
        // 数据库不可用时，仅保存在内存中
        return true;
    }
    
    /**
     * 批量设置选项
     * 
     * @param array $options 选项数组
     * @return bool 是否全部成功
     */
    public function setMultiple($options)
    {
        $success = true;
        foreach ($options as $name => $value) {
            if (!$this->set($name, $value)) {
                $success = false;
            }
        }
        return $success;
    }
    
    /**
     * 删除选项
     * 
     * @param string $name 选项名称
     * @return bool 是否成功
     */
    public function delete($name)
    {
        unset($this->options[$name]);
        
        if ($this->isDbAvailable) {
            try {
                $stmt = $this->db->prepare("DELETE FROM options WHERE option_name = ?");
                return $stmt->execute([$name]);
            } catch (\PDOException $e) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * 获取所有选项
     * 
     * @return array 所有选项
     */
    public function getAll()
    {
        return $this->options;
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
