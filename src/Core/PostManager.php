<?php
/**
 * MiniCMS 文章管理类
 * 
 * 支持多种内容类型：post(文章), page(页面), service(服务), team(团队), project(项目)
 * 
 * @package MiniCMS
 * @version 2.0
 */

namespace MiniCMS\Core;

class PostManager
{
    private $posts = [];
    private $indexFile = '';
    
    public function __construct()
    {
        $this->loadPosts();
    }
    
    /**
     * 加载文章列表
     * 
     * @param string $state 状态 (publish, draft, delete)
     * @param string $postType 文章类型 (post, page, service, team, project)
     */
    private function loadPosts($state = 'publish', $postType = null)
    {
        $this->indexFile = dirname(__DIR__) . '/mc-files/posts/index/' . $state . '.php';
        
        if (file_exists($this->indexFile)) {
            include $this->indexFile;
            
            if (isset($mc_posts) && is_array($mc_posts)) {
                // 如果指定了文章类型，进行过滤
                if ($postType !== null) {
                    $this->posts = array_filter($mc_posts, function($post) use ($postType) {
                        return isset($post['post_type']) && $post['post_type'] === $postType;
                    });
                } else {
                    $this->posts = $mc_posts;
                }
            }
        }
    }
    
    /**
     * 获取文章列表
     * 
     * @param string $state 状态
     * @param string $postType 文章类型（可选）
     * @return array 文章列表
     */
    public function getPosts($state = 'publish', $postType = null)
    {
        $this->loadPosts($state, $postType);
        return $this->posts;
    }
    
    /**
     * 按类型获取文章列表（便捷方法）
     * 
     * @param string $postType 文章类型
     * @param int $limit 数量限制
     * @return array 文章列表
     */
    public function getPostsByType($postType, $limit = -1)
    {
        $posts = $this->getPosts('publish', $postType);
        
        // 按排序字段排序
        usort($posts, function($a, $b) {
            $orderA = isset($a['sort_order']) ? (int)$a['sort_order'] : 0;
            $orderB = isset($b['sort_order']) ? (int)$b['sort_order'] : 0;
            return $orderA - $orderB;
        });
        
        if ($limit > 0) {
            $posts = array_slice($posts, 0, $limit);
        }
        
        return $posts;
    }
    
    /**
     * 获取单篇文章
     * 
     * @param string|int $id 文章 ID
     * @param string $state 状态
     * @return array|null 文章数据
     */
    public function getPost($id, $state = 'publish')
    {
        $this->loadPosts($state);
        
        if (isset($this->posts[$id])) {
            return $this->posts[$id];
        }
        
        return null;
    }
    
    /**
     * 保存文章
     * 
     * @param array $data 文章数据
     * @return bool 是否成功
     */
    public function savePost($data)
    {
        $postId = $data['id'];
        $state = isset($data['state']) ? $data['state'] : 'publish';
        
        // 确保包含 post_type
        if (!isset($data['post_type'])) {
            $data['post_type'] = 'post';
        }
        
        $this->loadPosts($state);
        $this->posts[$postId] = $data;
        
        uasort($this->posts, [$this, 'sortPosts']);
        
        $result = file_put_contents(
            $this->indexFile,
            "<?php\n\$mc_posts=" . var_export($this->posts, true) . "\n?>"
        );
        
        $dataFile = dirname(__DIR__) . '/mc-files/posts/data/' . $postId . '.dat';
        file_put_contents($dataFile, serialize($data));
        
        return $result;
    }
    
    /**
     * 删除文章
     * 
     * @param string|int $id 文章 ID
     * @param string $state 状态
     * @return bool 是否成功
     */
    public function deletePost($id, $state = 'publish')
    {
        $this->loadPosts($state);
        
        if (!isset($this->posts[$id])) {
            return false;
        }
        
        $post = $this->posts[$id];
        $post['prev_state'] = $state;
        
        unset($this->posts[$id]);
        
        file_put_contents(
            $this->indexFile,
            "<?php\n\$mc_posts=" . var_export($this->posts, true) . "\n?>"
        );
        
        if ($state !== 'delete') {
            $deleteIndexFile = dirname(__DIR__) . '/mc-files/posts/index/delete.php';
            
            if (file_exists($deleteIndexFile)) {
                include $deleteIndexFile;
                
                if (isset($mc_posts)) {
                    $mc_posts[$id] = $post;
                    file_put_contents(
                        $deleteIndexFile,
                        "<?php\n\$mc_posts=" . var_export($mc_posts, true) . "\n?>"
                    );
                }
            }
        } else {
            $dataFile = dirname(__DIR__) . '/mc-files/posts/data/' . $id . '.dat';
            if (file_exists($dataFile)) {
                unlink($dataFile);
            }
        }
        
        return true;
    }
    
    /**
     * 恢复删除的文章
     * 
     * @param string|int $id 文章 ID
     * @return bool 是否成功
     */
    public function revertPost($id)
    {
        $this->loadPosts('delete');
        
        if (!isset($this->posts[$id])) {
            return false;
        }
        
        $post = $this->posts[$id];
        $prevState = $post['prev_state'];
        
        unset($post['prev_state']);
        unset($this->posts[$id]);
        
        file_put_contents(
            $this->indexFile,
            "<?php\n\$mc_posts=" . var_export($this->posts, true) . "\n?>"
        );
        
        $prevStateIndexFile = dirname(__DIR__) . '/mc-files/posts/index/' . $prevState . '.php';
        
        if (file_exists($prevStateIndexFile)) {
            include $prevStateIndexFile;
            
            if (isset($mc_posts)) {
                $mc_posts[$id] = $post;
                uasort($mc_posts, [$this, 'sortPosts']);
                
                file_put_contents(
                    $prevStateIndexFile,
                    "<?php\n\$mc_posts=" . var_export($mc_posts, true) . "\n?>"
                );
            }
        }
        
        return true;
    }
    
    /**
     * 排序文章（按日期和发布时间）
     */
    private function sortPosts($a, $b)
    {
        // 首先按 sort_order 排序
        $orderA = isset($a['sort_order']) ? (int)$a['sort_order'] : 0;
        $orderB = isset($b['sort_order']) ? (int)$b['sort_order'] : 0;
        
        if ($orderA !== $orderB) {
            return $orderA - $orderB;
        }
        
        // 然后按日期排序
        if ($a['date'] !== $b['date']) {
            return $a['date'] > $b['date'] ? -1 : 1;
        }
        
        // 最后按时间排序
        return $a['time'] > $b['time'] ? -1 : 1;
    }
}
