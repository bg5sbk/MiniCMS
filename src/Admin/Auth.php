<?php
/**
 * MiniCMS 认证类
 * 
 * @package MiniCMS
 * @version 2.0
 */

namespace MiniCMS\Admin;

use MiniCMS\Core\Config;

class Auth
{
    private $config;
    
    public function __construct()
    {
        $this->config = Config::getInstance();
    }
    
    public function isLoggedIn()
    {
        if (!isset($_COOKIE['mc_token'])) {
            return false;
        }
        
        $token = $_COOKIE['mc_token'];
        $expectedToken = md5($this->config->get('user_name') . '_' . $this->config->get('user_pass'));
        
        return $token === $expectedToken;
    }
    
    public function login($username, $password)
    {
        if ($username === $this->config->get('user_name') && 
            $password === $this->config->get('user_pass')) {
            
            $token = md5($this->config->get('user_name') . '_' . $this->config->get('user_pass'));
            setcookie('mc_token', $token);
            
            return true;
        }
        
        return false;
    }
    
    public function logout()
    {
        setcookie('mc_token', '', time() - 3600);
    }
    
    public function requireLogin()
    {
        if (!$this->isLoggedIn()) {
            header('Location: index.php');
            exit();
        }
    }
}
