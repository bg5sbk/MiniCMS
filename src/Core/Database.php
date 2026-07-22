<?php
/**
 * MiniCMS 数据库连接管理类（SQLite 优化版）
 * 
 * 负责建立和管理 SQLite 数据库连接，包含性能优化配置：
 * - WAL 模式（Write-Ahead Logging）提升并发性能
 * - 内存映射优化读取速度
 * - 缓存大小调整
 * - 同步策略优化
 * 
 * @package MiniCMS\Core
 * @author MiniCMS Team
 * @version 2.0
 */

namespace MiniCMS\Core;

use PDO;
use PDOException;

class Database
{
    /**
     * 单例实例
     */
    private static ?Database $instance = null;
    
    /**
     * PDO 连接实例
     */
    private ?PDO $pdo = null;
    
    /**
     * 数据库文件路径
     */
    private string $dbPath;
    
    /**
     * 是否已优化配置
     */
    private bool $optimized = false;
    
    /**
     * 构造函数（私有，防止直接实例化）
     */
    private function __construct()
    {
        $this->dbPath = __DIR__ . '/../../mc-files/database.sqlite';
        $this->connect();
    }
    
    /**
     * 获取单例实例
     * 
     * @return Database
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * 建立数据库连接
     * 
     * @return void
     * @throws PDOException
     */
    private function connect(): void
    {
        // 确保数据库目录存在
        $dbDir = dirname($this->dbPath);
        if (!is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }
        
        // 如果数据库文件不存在，创建空文件
        if (!file_exists($this->dbPath)) {
            touch($this->dbPath);
            chmod($this->dbPath, 0666);
        }
        
        try {
            // 使用 PDO 连接 SQLite
            $dsn = 'sqlite:' . $this->dbPath;
            $this->pdo = new PDO($dsn, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            
            // 应用性能优化
            $this->applyOptimizations();
            
        } catch (PDOException $e) {
            throw new PDOException("Database connection failed: " . $e->getMessage());
        }
    }
    
    /**
     * 应用 SQLite 性能优化配置
     * 
     * @return void
     */
    private function applyOptimizations(): void
    {
        if ($this->optimized) {
            return;
        }
        
        try {
            // 1. 启用 WAL 模式（Write-Ahead Logging）
            // 允许读写并发，显著提升性能
            $this->pdo->exec('PRAGMA journal_mode=WAL');
            
            // 2. 设置同步模式为 NORMAL
            // 在性能和安全性之间取得平衡
            $this->pdo->exec('PRAGMA synchronous=NORMAL');
            
            // 3. 增加缓存大小（页数，每页默认 4KB）
            // 10000 页 ≈ 40MB 缓存
            $this->pdo->exec('PRAGMA cache_size=-10000');
            
            // 4. 启用内存映射 I/O
            // 提升大文件读取性能，256MB
            $this->pdo->exec('PRAGMA mmap_size=268435456');
            
            // 5. 设置临时存储为内存
            $this->pdo->exec('PRAGMA temp_store=MEMORY');
            
            // 6. 启用外键约束
            $this->pdo->exec('PRAGMA foreign_keys=ON');
            
            // 7. 设置 busy timeout（毫秒）
            // 避免并发写入时的锁定问题
            $this->pdo->exec('PRAGMA busy_timeout=5000');
            
            // 8. 优化查询计划
            $this->pdo->exec('PRAGMA optimize');
            
            $this->optimized = true;
            
        } catch (PDOException $e) {
            // 优化失败不影响基本功能，记录日志或忽略
            error_log("SQLite optimization failed: " . $e->getMessage());
        }
    }
    
    /**
     * 获取 PDO 连接实例
     * 
     * @return PDO
     */
    public function getConnection(): PDO
    {
        if ($this->pdo === null) {
            $this->connect();
        }
        return $this->pdo;
    }
    
    /**
     * 执行查询并返回结果
     * 
     * @param string $sql SQL 语句
     * @param array $params 绑定参数
     * @return array 查询结果
     */
    public function query(string $sql, array $params = []): array
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * 执行单个查询并返回第一行
     * 
     * @param string $sql SQL 语句
     * @param array $params 绑定参数
     * @return array|null 查询结果或 null
     */
    public function queryOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    /**
     * 执行插入操作并返回最后插入的 ID
     * 
     * @param string $sql SQL 语句
     * @param array $params 绑定参数
     * @return int 最后插入的 ID
     */
    public function insert(string $sql, array $params = []): int
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($params);
        return (int) $this->getConnection()->lastInsertId();
    }
    
    /**
     * 执行更新/删除操作
     * 
     * @param string $sql SQL 语句
     * @param array $params 绑定参数
     * @return int 受影响的行数
     */
    public function execute(string $sql, array $params = []): int
    {
        $stmt = $this->getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }
    
    /**
     * 开始事务
     * 
     * @return bool
     */
    public function beginTransaction(): bool
    {
        return $this->getConnection()->beginTransaction();
    }
    
    /**
     * 提交事务
     * 
     * @return bool
     */
    public function commit(): bool
    {
        return $this->getConnection()->commit();
    }
    
    /**
     * 回滚事务
     * 
     * @return bool
     */
    public function rollback(): bool
    {
        return $this->getConnection()->rollBack();
    }
    
    /**
     * 获取数据库路径
     * 
     * @return string
     */
    public function getDbPath(): string
    {
        return $this->dbPath;
    }
    
    /**
     * 检查数据库连接是否正常
     * 
     * @return bool
     */
    public function isConnected(): bool
    {
        try {
            $this->getConnection()->query('SELECT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * 获取 SQLite 版本信息
     * 
     * @return string
     */
    public function getVersion(): string
    {
        return $this->getConnection()->query('SELECT sqlite_version()')->fetchColumn();
    }
    
    /**
     * 克隆禁止（单例模式）
     */
    private function __clone() {}
    
    /**
     * 反序列化禁止（单例模式）
     */
    public function __wakeup()
    {
        throw new \Exception("Cannot unserialize singleton");
    }
}
