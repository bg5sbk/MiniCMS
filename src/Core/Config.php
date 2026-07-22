<?php
/**
 * MiniCMS 配置文件
 * 适配 SQLite 数据库
 * 
 * @package MiniCMS
 * @version 3.0 (SQLite)
 */

namespace MiniCMS\Core;

class Config
{
    private static $instance = null;
    private $config = [];
    private $dbPath;
    private $pdo = null;
    
    private function __construct()
    {
        // 定义 SQLite 数据库文件路径
        $this->dbPath = dirname(__DIR__, 2) . '/mc-files/database.db';
        
        // 初始化数据库连接
        $this->connectDatabase();
        
        // 加载配置
        $this->loadConfig();
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 建立 SQLite 数据库连接
     */
    private function connectDatabase()
    {
        try {
            // 检查 mc-files 目录是否存在且可写
            $dir = dirname($this->dbPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            
            if (!is_writable($dir)) {
                throw new \Exception("Directory '{$dir}' is not writable. Please check permissions.");
            }

            // 创建 PDO SQLite 连接
            $this->pdo = new \PDO("sqlite:" . $this->dbPath);
            $this->pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);
            
            // 启用外键支持
            $this->pdo->exec("PRAGMA foreign_keys = ON");
            
        } catch (\PDOException $e) {
            die("Database Connection Failed: " . $e->getMessage());
        }
    }
    
    /**
     * 获取 PDO 连接实例
     */
    public function getDb()
    {
        if ($this->pdo === null) {
            $this->connectDatabase();
        }
        return $this->pdo;
    }
    
    /**
     * 获取数据库文件路径
     */
    public function getDbPath()
    {
        return $this->dbPath;
    }
    
    private function loadConfig()
    {
        // 默认配置
        $this->config = [
            'site_link' => $this->getBaseUrl(),
            'site_name' => '我的网站',
            'site_desc' => '有一个 MiniCMS 网站',
            'user_name' => 'admin',
            'user_pass' => 'admin',
            'user_nick' => '某人',
            'comment_code' => '',
        ];
        
        // 尝试从数据库加载配置 (如果表存在)
        try {
            $stmt = $this->pdo->query("SELECT option_name, option_value FROM options");
            while ($row = $stmt->fetch()) {
                // 映射旧配置键名
                $keyMap = [
                    'site_title' => 'site_name',
                    'site_description' => 'site_desc',
                    'site_url' => 'site_link',
                ];
                
                $key = $row['option_name'];
                if (isset($keyMap[$key])) {
                    $key = $keyMap[$key];
                }
                
                $this->config[$key] = $row['option_value'];
            }
        } catch (\PDOException $e) {
            // 表不存在时忽略，使用默认配置
        }
    }
    
    /**
     * 获取基础 URL
     */
    private function getBaseUrl()
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || 
                    (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $basePath = str_replace('/bootstrap.php', '', $scriptName);
        $basePath = str_replace('/index.php', '', $basePath);
        
        return $protocol . $host . rtrim($basePath, '/');
    }
    
    public function get($key, $default = null)
    {
        return isset($this->config[$key]) ? $this->config[$key] : $default;
    }
    
    public function set($key, $value)
    {
        $this->config[$key] = $value;
    }
    
    public function getAll()
    {
        return $this->config;
    }
    
    /**
     * 保存配置到数据库 (优先) 和配置文件 (回退)
     */
    public function save()
    {
        // 尝试保存到数据库
        try {
            foreach ($this->config as $key => $value) {
                // 映射回数据库键名
                $keyMap = [
                    'site_name' => 'site_title',
                    'site_desc' => 'site_description',
                    'site_link' => 'site_url',
                ];
                
                $dbKey = isset($keyMap[$key]) ? $keyMap[$key] : $key;
                
                $stmt = $this->pdo->prepare("INSERT OR REPLACE INTO options (option_name, option_value) VALUES (?, ?)");
                $stmt->execute([$dbKey, $value]);
            }
            return true;
        } catch (\PDOException $e) {
            // 数据库失败时回退到文件
            $configFile = dirname(__DIR__) . '/mc-files/mc-conf.php';
            $code = "<?php\n\$mc_config = " . var_export($this->config, true) . "\n?>";
            return file_put_contents($configFile, $code);
        }
    }
}
