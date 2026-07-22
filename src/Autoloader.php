<?php
/**
 * MiniCMS 自动加载器
 * 
 * @package MiniCMS
 * @version 2.0
 */

namespace MiniCMS;

class Autoloader
{
    private static $instance = null;
    private $baseDir;
    
    private function __construct()
    {
        $this->baseDir = dirname(__DIR__);
        $this->register();
    }
    
    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function register()
    {
        spl_autoload_register([$this, 'load']);
    }
    
    public function load($class)
    {
        $prefix = 'MiniCMS\\';
        
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }
        
        $relativeClass = substr($class, $len);
        
        $file = $this->baseDir . '/' . str_replace('\\', '/', $relativeClass) . '.php';
        
        if (file_exists($file)) {
            require $file;
        }
    }
}
