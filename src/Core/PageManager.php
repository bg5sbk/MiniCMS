<?php
/**
 * MiniCMS 页面管理类
 * 
 * @package MiniCMS
 * @version 2.0
 */

namespace MiniCMS\Core;

class PageManager
{
    private $pages = [];
    private $indexFile = '';
    
    public function __construct()
    {
        $this->loadPages();
    }
    
    private function loadPages($state = 'publish')
    {
        $this->indexFile = dirname(__DIR__) . '/mc-files/pages/index/' . $state . '.php';
        
        if (file_exists($this->indexFile)) {
            include $this->indexFile;
            
            if (isset($mc_pages) && is_array($mc_pages)) {
                $this->pages = $mc_pages;
            }
        }
    }
    
    public function getPages($state = 'publish')
    {
        $this->loadPages($state);
        return $this->pages;
    }
    
    public function getPage($path, $state = 'publish')
    {
        $this->loadPages($state);
        
        if (isset($this->pages[$path])) {
            return $this->pages[$path];
        }
        
        return null;
    }
    
    public function savePage($data)
    {
        $pagePath = $data['path'];
        $state = isset($data['state']) ? $data['state'] : 'publish';
        
        $this->loadPages($state);
        $this->pages[$pagePath] = $data;
        
        ksort($this->pages);
        
        $result = file_put_contents(
            $this->indexFile,
            "<?php\n\$mc_pages=" . var_export($this->pages, true) . "\n?>"
        );
        
        $dataFile = dirname(__DIR__) . '/mc-files/pages/data/' . $data['file'] . '.dat';
        file_put_contents($dataFile, serialize($data));
        
        return $result;
    }
    
    public function deletePage($path, $state = 'publish')
    {
        $this->loadPages($state);
        
        if (!isset($this->pages[$path])) {
            return false;
        }
        
        $page = $this->pages[$path];
        $page['prev_state'] = $state;
        
        unset($this->pages[$path]);
        
        file_put_contents(
            $this->indexFile,
            "<?php\n\$mc_pages=" . var_export($this->pages, true) . "\n?>"
        );
        
        if ($state !== 'delete') {
            $deleteIndexFile = dirname(__DIR__) . '/mc-files/pages/index/delete.php';
            
            if (file_exists($deleteIndexFile)) {
                include $deleteIndexFile;
                
                if (isset($mc_pages)) {
                    $mc_pages[$path] = $page;
                    file_put_contents(
                        $deleteIndexFile,
                        "<?php\n\$mc_pages=" . var_export($mc_pages, true) . "\n?>"
                    );
                }
            }
        } else {
            $dataFile = dirname(__DIR__) . '/mc-files/pages/data/' . $page['file'] . '.dat';
            if (file_exists($dataFile)) {
                unlink($dataFile);
            }
        }
        
        return true;
    }
    
    public function revertPage($path)
    {
        $this->loadPages('delete');
        
        if (!isset($this->pages[$path])) {
            return false;
        }
        
        $page = $this->pages[$path];
        $prevState = $page['prev_state'];
        
        unset($page['prev_state']);
        unset($this->pages[$path]);
        
        file_put_contents(
            $this->indexFile,
            "<?php\n\$mc_pages=" . var_export($this->pages, true) . "\n?>"
        );
        
        $prevStateIndexFile = dirname(__DIR__) . '/mc-files/pages/index/' . $prevState . '.php';
        
        if (file_exists($prevStateIndexFile)) {
            include $prevStateIndexFile;
            
            if (isset($mc_pages)) {
                $mc_pages[$path] = $page;
                ksort($mc_pages);
                
                file_put_contents(
                    $prevStateIndexFile,
                    "<?php\n\$mc_pages=" . var_export($mc_pages, true) . "\n?>"
                );
            }
        }
        
        return true;
    }
}
