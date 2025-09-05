<?php
class Logger {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Sistem logu kaydet
     */
    public function log($action_type, $table_name = null, $record_id = null, $old_values = null, $new_values = null, $description = null) {
        try {
            $user_id = $_SESSION['kullanici_id'] ?? null;
            $user_role = $_SESSION['rol'] ?? null;
            $ip_address = $this->getClientIP();
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $query = "INSERT INTO system_logs (user_id, user_role, action_type, table_name, record_id, old_values, new_values, ip_address, user_agent, description) 
                      VALUES (:user_id, :user_role, :action_type, :table_name, :record_id, :old_values, :new_values, :ip_address, :user_agent, :description)";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':user_role', $user_role);
            $stmt->bindParam(':action_type', $action_type);
            $stmt->bindParam(':table_name', $table_name);
            $stmt->bindParam(':record_id', $record_id);
            $stmt->bindParam(':old_values', $old_values);
            $stmt->bindParam(':new_values', $new_values);
            $stmt->bindParam(':ip_address', $ip_address);
            $stmt->bindParam(':user_agent', $user_agent);
            $stmt->bindParam(':description', $description);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Loglama hatası: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Giriş logu
     */
    public function logLogin($user_id, $email) {
        $description = "Kullanıcı giriş yaptı: " . $email;
        return $this->log('login', null, null, null, null, $description);
    }
    
    /**
     * Çıkış logu
     */
    public function logLogout($user_id, $email) {
        $description = "Kullanıcı çıkış yaptı: " . $email;
        return $this->log('logout', null, null, null, null, $description);
    }
    
    /**
     * Kayıt oluşturma logu
     */
    public function logCreate($table_name, $record_id, $new_values, $description = null) {
        if (!$description) {
            $description = ucfirst($table_name) . " kaydı oluşturuldu (ID: $record_id)";
        }
        return $this->log('create', $table_name, $record_id, null, json_encode($new_values), $description);
    }
    
    /**
     * Kayıt güncelleme logu
     */
    public function logUpdate($table_name, $record_id, $old_values, $new_values, $description = null) {
        if (!$description) {
            $description = ucfirst($table_name) . " kaydı güncellendi (ID: $record_id)";
        }
        return $this->log('update', $table_name, $record_id, json_encode($old_values), json_encode($new_values), $description);
    }
    
    /**
     * Kayıt silme logu
     */
    public function logDelete($table_name, $record_id, $old_values, $description = null) {
        if (!$description) {
            $description = ucfirst($table_name) . " kaydı silindi (ID: $record_id)";
        }
        return $this->log('delete', $table_name, $record_id, json_encode($old_values), null, $description);
    }
    
    /**
     * Atama logu
     */
    public function logAssign($table_name, $record_id, $new_values, $description = null) {
        if (!$description) {
            $description = ucfirst($table_name) . " ataması yapıldı (ID: $record_id)";
        }
        return $this->log('assign', $table_name, $record_id, null, json_encode($new_values), $description);
    }
    
    /**
     * Atama kaldırma logu
     */
    public function logUnassign($table_name, $record_id, $old_values, $description = null) {
        if (!$description) {
            $description = ucfirst($table_name) . " ataması kaldırıldı (ID: $record_id)";
        }
        return $this->log('unassign', $table_name, $record_id, json_encode($old_values), null, $description);
    }
    
    /**
     * İstemci IP adresini al
     */
    private function getClientIP() {
        $ip_keys = array('HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR');
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Son logları getir
     */
    public function getRecentLogs($limit = 50) {
        try {
            $query = "SELECT sl.*, u.ad_soyad 
                      FROM system_logs sl 
                      LEFT JOIN users u ON sl.user_id = u.id 
                      ORDER BY sl.created_at DESC 
                      LIMIT :limit";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Log getirme hatası: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Belirli bir tablo için logları getir
     */
    public function getLogsByTable($table_name, $limit = 50) {
        try {
            $query = "SELECT sl.*, u.ad_soyad 
                      FROM system_logs sl 
                      LEFT JOIN users u ON sl.user_id = u.id 
                      WHERE sl.table_name = :table_name 
                      ORDER BY sl.created_at DESC 
                      LIMIT :limit";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':table_name', $table_name);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Tablo log getirme hatası: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Belirli bir kullanıcı için logları getir
     */
    public function getLogsByUser($user_id, $limit = 50) {
        try {
            $query = "SELECT sl.*, u.ad_soyad 
                      FROM system_logs sl 
                      LEFT JOIN users u ON sl.user_id = u.id 
                      WHERE sl.user_id = :user_id 
                      ORDER BY sl.created_at DESC 
                      LIMIT :limit";
            
            $stmt = $this->db->prepare($query);
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Kullanıcı log getirme hatası: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Log istatistiklerini getir
     */
    public function getLogStats() {
        try {
            $stats = [];
            
            // Toplam log sayısı
            $query = "SELECT COUNT(*) as total FROM system_logs";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Bugünkü log sayısı
            $query = "SELECT COUNT(*) as today FROM system_logs WHERE DATE(created_at) = CURDATE()";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $stats['today'] = $stmt->fetch(PDO::FETCH_ASSOC)['today'];
            
            // Bu haftaki log sayısı
            $query = "SELECT COUNT(*) as week FROM system_logs WHERE YEARWEEK(created_at) = YEARWEEK(NOW())";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $stats['week'] = $stmt->fetch(PDO::FETCH_ASSOC)['week'];
            
            // Bu ayki log sayısı
            $query = "SELECT COUNT(*) as month FROM system_logs WHERE MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $stats['month'] = $stmt->fetch(PDO::FETCH_ASSOC)['month'];
            
            // Action type'a göre dağılım
            $query = "SELECT action_type, COUNT(*) as count FROM system_logs GROUP BY action_type ORDER BY count DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $stats['by_action'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Tablo bazında dağılım
            $query = "SELECT table_name, COUNT(*) as count FROM system_logs WHERE table_name IS NOT NULL GROUP BY table_name ORDER BY count DESC";
            $stmt = $this->db->prepare($query);
            $stmt->execute();
            $stats['by_table'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return $stats;
        } catch (Exception $e) {
            error_log("Log istatistik hatası: " . $e->getMessage());
            return [];
        }
    }
}
?>
