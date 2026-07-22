<?php
/**
 * MiniCMS 文件缓存驱动类
 * 
 * 提供基于文件的缓存系统，支持：
 * - 多级缓存键
 * - 自动过期处理
 * - 缓存组管理
 * - 原子写入操作
 * 
 * @package MiniCMS\Core
 * @author MiniCMS Team
 * @version 2.0
 */

namespace MiniCMS\Core;

class Cache
{
    /**
     * 缓存目录路径
     */
    private string $cacheDir;
    
    /**
     * 默认缓存有效期（秒）
     */
    private int $defaultTtl = 3600;
    
    /**
     * 是否启用缓存
     */
    private bool $enabled = true;
    
    /**
     * 缓存组前缀
     */
    private string $groupPrefix = '';
    
    /**
     * 构造函数
     * 
     * @param string|null $cacheDir 缓存目录路径，默认为 mc-files/cache
     * @param int $defaultTtl 默认缓存时间（秒）
     */
    public function __construct(?string $cacheDir = null, int $defaultTtl = 3600)
    {
        $this->cacheDir = $cacheDir ?? __DIR__ . '/../../mc-files/cache';
        $this->defaultTtl = $defaultTtl;
        
        // 确保缓存目录存在且可写
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
        
        // 创建 .htaccess 防止直接访问
        $htaccessFile = $this->cacheDir . '/.htaccess';
        if (!file_exists($htaccessFile)) {
            file_put_contents($htaccessFile, "Deny from all");
        }
    }
    
    /**
     * 生成缓存文件路径
     * 
     * @param string $key 缓存键
     * @return string 缓存文件完整路径
     */
    private function getCachePath(string $key): string
    {
        // 将缓存键转换为安全的文件名
        $safeKey = md5($this->groupPrefix . $key);
        return $this->cacheDir . '/' . substr($safeKey, 0, 2) . '/' . $safeKey . '.cache';
    }
    
    /**
     * 确保缓存子目录存在
     * 
     * @param string $key 缓存键
     */
    private function ensureCacheDir(string $key): void
    {
        $safeKey = md5($this->groupPrefix . $key);
        $subDir = $this->cacheDir . '/' . substr($safeKey, 0, 2);
        
        if (!is_dir($subDir)) {
            mkdir($subDir, 0755, true);
        }
    }
    
    /**
     * 从缓存获取数据
     * 
     * @param string $key 缓存键
     * @param mixed $default 缓存不存在时的默认值
     * @return mixed 缓存的数据或默认值
     */
    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->enabled) {
            return $default;
        }
        
        $cachePath = $this->getCachePath($key);
        
        if (!file_exists($cachePath)) {
            return $default;
        }
        
        // 检查是否过期
        $mtime = filemtime($cachePath);
        if (time() - $mtime > $this->defaultTtl) {
            @unlink($cachePath);
            return $default;
        }
        
        $content = file_get_contents($cachePath);
        if ($content === false) {
            return $default;
        }
        
        $data = @unserialize($content);
        return $data !== false ? $data : $default;
    }
    
    /**
     * 设置缓存
     * 
     * @param string $key 缓存键
     * @param mixed $value 要缓存的值
     * @param int|null $ttl 缓存有效期（秒），null 使用默认值
     * @return bool 是否成功
     */
    public function set(string $key, mixed $value, ?int $ttl = null): bool
    {
        if (!$this->enabled) {
            return false;
        }
        
        $this->ensureCacheDir($key);
        $cachePath = $this->getCachePath($key);
        
        $serialized = serialize($value);
        
        // 原子写入：先写临时文件再重命名
        $tempFile = $cachePath . '.tmp.' . getmypid();
        $result = file_put_contents($tempFile, $serialized, LOCK_EX);
        
        if ($result !== false) {
            return rename($tempFile, $cachePath);
        }
        
        return false;
    }
    
    /**
     * 删除缓存
     * 
     * @param string $key 缓存键
     * @return bool 是否成功删除
     */
    public function delete(string $key): bool
    {
        $cachePath = $this->getCachePath($key);
        if (file_exists($cachePath)) {
            return @unlink($cachePath);
        }
        return true;
    }
    
    /**
     * 清空所有缓存
     * 
     * @return bool 是否成功
     */
    public function flush(): bool
    {
        if (!is_dir($this->cacheDir)) {
            return true;
        }
        
        $files = glob($this->cacheDir . '/*/*.cache');
        $success = true;
        
        foreach ($files as $file) {
            if (!@unlink($file)) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * 检查缓存是否存在且未过期
     * 
     * @param string $key 缓存键
     * @return bool
     */
    public function has(string $key): bool
    {
        $cachePath = $this->getCachePath($key);
        
        if (!file_exists($cachePath)) {
            return false;
        }
        
        $mtime = filemtime($cachePath);
        return (time() - $mtime) <= $this->defaultTtl;
    }
    
    /**
     * 获取缓存统计信息
     * 
     * @return array 包含缓存文件数量、总大小等信息
     */
    public function getStats(): array
    {
        $files = glob($this->cacheDir . '/*/*.cache');
        $totalSize = 0;
        $count = count($files);
        
        foreach ($files as $file) {
            $totalSize += filesize($file);
        }
        
        return [
            'count' => $count,
            'total_size' => $totalSize,
            'total_size_formatted' => $this->formatBytes($totalSize),
            'directory' => $this->cacheDir
        ];
    }
    
    /**
     * 设置缓存组前缀
     * 
     * @param string $prefix 前缀字符串
     * @return self
     */
    public function setGroup(string $prefix): self
    {
        $this->groupPrefix = $prefix . ':';
        return $this;
    }
    
    /**
     * 启用/禁用缓存
     * 
     * @param bool $enabled 是否启用
     * @return self
     */
    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;
        return $this;
    }
    
    /**
     * 格式化字节数
     * 
     * @param int $bytes 字节数
     * @return string 格式化后的字符串
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    /**
     * 获取或设置缓存（如果不存在则执行回调）
     * 
     * @param string $key 缓存键
     * @param callable $callback 生成缓存数据的回调函数
     * @param int|null $ttl 缓存有效期
     * @return mixed
     */
    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        if ($this->has($key)) {
            return $this->get($key);
        }
        
        $value = $callback();
        $this->set($key, $value, $ttl);
        
        return $value;
    }
}
