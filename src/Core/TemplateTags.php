<?php
/**
 * MiniCMS 模板标签类
 * 
 * @package MiniCMS
 * @version 2.0
 */

namespace MiniCMS\Core;

class TemplateTags
{
    public static function siteName($print = true)
    {
        $config = Config::getInstance();
        $siteName = htmlspecialchars($config->get('site_name'));
        
        if ($print) {
            echo $siteName;
            return;
        }
        
        return $siteName;
    }
    
    public static function siteDesc($print = true)
    {
        $config = Config::getInstance();
        $siteDesc = htmlspecialchars($config->get('site_desc'));
        
        if ($print) {
            echo $siteDesc;
            return;
        }
        
        return $siteDesc;
    }
    
    public static function siteLink($print = true)
    {
        $config = Config::getInstance();
        $siteLink = $config->get('site_link');
        
        if ($print) {
            echo $siteLink;
            return;
        }
        
        return $siteLink;
    }
    
    public static function nickName($print = true)
    {
        $config = Config::getInstance();
        $nickName = htmlspecialchars($config->get('user_nick'));
        
        if ($print) {
            echo $nickName;
            return;
        }
        
        return $nickName;
    }
    
    public static function themeUrl($path, $print = true)
    {
        $config = Config::getInstance();
        $url = $config->get('site_link') . '/mc-files/theme/' . $path;
        
        if ($print) {
            echo $url;
            return;
        }
        
        return $url;
    }
}
