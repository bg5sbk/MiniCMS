<?php
/**
 * MiniCMS 路由类
 * 
 * @package MiniCMS
 * @version 2.0
 */

namespace MiniCMS\Core;

class Router
{
    private $type = 'index';
    private $name = '';
    private $pageNum = 1;
    
    public function __construct()
    {
        $this->parseRequest();
    }
    
    private function parseRequest()
    {
        $queryString = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
        
        if (preg_match('|^post/([a-z0-5]{6})$|', $queryString, $matches)) {
            $this->type = 'post';
            $this->name = $matches[1];
        }
        else if (preg_match('|^tag/([^/]+)(/\?page=([0-9]+)){0,1}$|', $queryString, $matches)) {
            $this->type = 'tag';
            $this->name = urldecode($matches[1]);
            $this->pageNum = isset($matches[3]) ? $matches[3] : 1;
        }
        else if (preg_match('|^date/([0-9]{4}-[0-9]{2})(/\?page=([0-9]+)){0,1}$|', $queryString, $matches)) {
            $this->type = 'date';
            $this->name = urldecode($matches[1]);
            $this->pageNum = isset($matches[3]) ? $matches[3] : 1;
        }
        else if (preg_match('|^archive/$|', $queryString, $matches)) {
            $this->type = 'archive';
        }
        else if ($queryString == 'rss/') {
            $this->type = 'rss';
            $this->pageNum = isset($_GET['page']) ? $_GET['page'] : 1;
        }
        else if (preg_match('|^(([-a-zA-Z0-5]+/)+)$|', $queryString, $matches)) {
            $this->type = 'page';
            $this->name = substr($matches[1], 0, -1);
        } else {
            $this->type = 'index';
            $this->pageNum = isset($_GET['page']) ? $_GET['page'] : 1;
        }
    }
    
    public function getType()
    {
        return $this->type;
    }
    
    public function getName()
    {
        return $this->name;
    }
    
    public function getPageNum()
    {
        return $this->pageNum;
    }
    
    public function isPost()
    {
        return $this->type === 'post';
    }
    
    public function isPage()
    {
        return $this->type === 'page';
    }
    
    public function isTag()
    {
        return $this->type === 'tag';
    }
    
    public function isDate()
    {
        return $this->type === 'date';
    }
    
    public function isArchive()
    {
        return $this->type === 'archive';
    }
    
    public function isRss()
    {
        return $this->type === 'rss';
    }
    
    public function isIndex()
    {
        return $this->type === 'index';
    }
}
