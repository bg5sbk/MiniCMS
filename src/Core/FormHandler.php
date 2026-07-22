<?php
/**
 * MiniCMS 表单提交处理类
 * 
 * 负责处理前端表单提交（如联系表单）
 * 将提交数据保存到数据库
 * 
 * @package MiniCMS\Core
 * @version 2.0
 */

namespace MiniCMS\Core;

class FormHandler
{
    private $db = null;
    private $isDbAvailable = false;
    
    public function __construct()
    {
        $this->initializeDatabase();
    }
    
    /**
     * 初始化数据库连接
     */
    private function initializeDatabase()
    {
        $configFile = dirname(__DIR__) . '/mc-files/mc-conf.php';
        
        if (file_exists($configFile)) {
            include $configFile;
            
            if (isset($mc_config['db_host'])) {
                try {
                    $dsn = "mysql:host={$mc_config['db_host']};dbname={$mc_config['db_name']};charset=utf8mb4";
                    $this->db = new \PDO($dsn, $mc_config['db_user'], $mc_config['db_pass']);
                    $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                    $this->isDbAvailable = true;
                } catch (\PDOException $e) {
                    $this->isDbAvailable = false;
                }
            }
        }
    }
    
    /**
     * 处理联系表单提交
     * 
     * @param array $data 表单数据
     * @return array ['success' => bool, 'message' => string]
     */
    public function submitContactForm($data)
    {
        // 验证必要字段
        if (empty($data['name']) || empty($data['email']) || empty($data['message'])) {
            return [
                'success' => false,
                'message' => '请填写所有必填字段'
            ];
        }
        
        // 验证邮箱格式
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => '请输入有效的邮箱地址'
            ];
        }
        
        // 保存到数据库
        if ($this->isDbAvailable) {
            try {
                $stmt = $this->db->prepare(
                    "INSERT INTO form_submissions 
                    (form_type, submitter_name, submitter_email, submitter_phone, message, submitted_data) 
                    VALUES (?, ?, ?, ?, ?, ?)"
                );
                
                $submittedData = json_encode($data, JSON_UNESCAPED_UNICODE);
                
                $result = $stmt->execute([
                    'contact',
                    $data['name'],
                    $data['email'],
                    isset($data['phone']) ? $data['phone'] : '',
                    $data['message'],
                    $submittedData
                ]);
                
                if ($result) {
                    return [
                        'success' => true,
                        'message' => '感谢您的留言，我们会尽快与您联系！'
                    ];
                }
            } catch (\PDOException $e) {
                // 记录错误日志
                error_log("Form submission error: " . $e->getMessage());
            }
        }
        
        // 数据库不可用时，发送邮件（如果配置了）
        // 这里可以添加邮件发送逻辑
        
        return [
            'success' => true,
            'message' => '感谢您的留言，我们会尽快与您联系！'
        ];
    }
    
    /**
     * 获取所有表单提交记录
     * 
     * @param string $formType 表单类型（contact, subscribe, etc.）
     * @param int $limit 数量限制
     * @param bool $unreadOnly 仅获取未读
     * @return array 提交记录列表
     */
    public function getSubmissions($formType = 'all', $limit = 50, $unreadOnly = false)
    {
        if (!$this->isDbAvailable) {
            return [];
        }
        
        try {
            $sql = "SELECT * FROM form_submissions WHERE 1=1";
            $params = [];
            
            if ($formType !== 'all') {
                $sql .= " AND form_type = ?";
                $params[] = $formType;
            }
            
            if ($unreadOnly) {
                $sql .= " AND is_read = 0";
            }
            
            $sql .= " ORDER BY created_at DESC LIMIT ?";
            $params[] = $limit;
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {
            error_log("Get submissions error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * 标记提交记录为已读
     * 
     * @param int $id 提交记录 ID
     * @return bool 是否成功
     */
    public function markAsRead($id)
    {
        if (!$this->isDbAvailable) {
            return false;
        }
        
        try {
            $stmt = $this->db->prepare(
                "UPDATE form_submissions SET is_read = 1 WHERE id = ?"
            );
            return $stmt->execute([$id]);
        } catch (\PDOException $e) {
            error_log("Mark as read error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 删除提交记录
     * 
     * @param int $id 提交记录 ID
     * @return bool 是否成功
     */
    public function deleteSubmission($id)
    {
        if (!$this->isDbAvailable) {
            return false;
        }
        
        try {
            $stmt = $this->db->prepare(
                "DELETE FROM form_submissions WHERE id = ?"
            );
            return $stmt->execute([$id]);
        } catch (\PDOException $e) {
            error_log("Delete submission error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 获取未读消息数量
     * 
     * @return int 未读数量
     */
    public function getUnreadCount()
    {
        if (!$this->isDbAvailable) {
            return 0;
        }
        
        try {
            $stmt = $this->db->query(
                "SELECT COUNT(*) as count FROM form_submissions WHERE is_read = 0"
            );
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            return (int)$row['count'];
        } catch (\PDOException $e) {
            return 0;
        }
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
}
