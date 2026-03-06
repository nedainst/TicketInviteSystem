<?php
/**
 * Advanced Logging System
 * Untuk tracking aktivitas, error, dan debugging
 */

class Logger {
    private static $logDir = __DIR__ . '/../logs/';
    private static $maxLogSize = 5242880; // 5MB
    private static $maxLogFiles = 10;
    
    /**
     * Initialize logger - create logs directory if not exists
     */
    public static function init() {
        if (!file_exists(self::$logDir)) {
            mkdir(self::$logDir, 0755, true);
        }
    }
    
    /**
     * Log informasi umum
     */
    public static function info($message, $context = []) {
        self::write('info', $message, $context);
    }
    
    /**
     * Log error
     */
    public static function error($message, $context = []) {
        self::write('error', $message, $context);
    }
    
    /**
     * Log warning
     */
    public static function warning($message, $context = []) {
        self::write('warning', $message, $context);
    }
    
    /**
     * Log aktivitas user
     */
    public static function activity($action, $details = [], $userId = null) {
        $context = [
            'action' => $action,
            'user_id' => $userId ?? $_SESSION['admin_id'] ?? 'guest',
            'user_name' => $_SESSION['admin_name'] ?? 'Guest',
            'ip_address' => self::getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'details' => $details
        ];
        
        self::write('activity', $action, $context);
    }
    
    /**
     * Log API request
     */
    public static function apiRequest($endpoint, $method, $status, $response_time) {
        $context = [
            'endpoint' => $endpoint,
            'method' => $method,
            'status' => $status,
            'response_time' => $response_time . 'ms',
            'ip_address' => self::getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
        ];
        
        self::write('api', "$method $endpoint", $context);
    }
    
    /**
     * Log security event
     */
    public static function security($event, $severity = 'medium', $details = []) {
        $context = [
            'event' => $event,
            'severity' => $severity,
            'ip_address' => self::getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'details' => $details
        ];
        
        self::write('security', $event, $context);
    }
    
    /**
     * Write log to file
     */
    private static function write($level, $message, $context = []) {
        self::init();
        
        $filename = self::$logDir . date('Y-m-d') . '_' . $level . '.log';
        
        // Rotate log if too large
        self::rotateLog($filename);
        
        $timestamp = date('Y-m-d H:i:s');
        $contextJson = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        
        $logEntry = sprintf(
            "[%s] [%s] %s %s\n",
            $timestamp,
            strtoupper($level),
            $message,
            $contextJson
        );
        
        file_put_contents($filename, $logEntry, FILE_APPEND | LOCK_EX);
    }
    
    /**
     * Rotate log file if too large
     */
    private static function rotateLog($filename) {
        if (!file_exists($filename) || filesize($filename) < self::$maxLogSize) {
            return;
        }
        
        // Rename old logs
        for ($i = self::$maxLogFiles - 1; $i >= 1; $i--) {
            $oldFile = $filename . '.' . $i;
            $newFile = $filename . '.' . ($i + 1);
            
            if (file_exists($oldFile)) {
                if ($i == self::$maxLogFiles - 1) {
                    unlink($oldFile); // Delete oldest
                } else {
                    rename($oldFile, $newFile);
                }
            }
        }
        
        // Rename current log
        rename($filename, $filename . '.1');
    }
    
    /**
     * Get client IP address
     */
    private static function getClientIP() {
        $ip = 'UNKNOWN';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        
        return $ip;
    }
    
    /**
     * Get logs by date and level
     */
    public static function getLogs($date = null, $level = 'activity', $limit = 100) {
        $date = $date ?? date('Y-m-d');
        $filename = self::$logDir . $date . '_' . $level . '.log';
        
        if (!file_exists($filename)) {
            return [];
        }
        
        $lines = file($filename, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $logs = array_slice($lines, -$limit);
        
        return array_reverse($logs);
    }
    
    /**
     * Clean old logs (older than X days)
     */
    public static function cleanOldLogs($daysToKeep = 30) {
        self::init();
        
        $files = glob(self::$logDir . '*.log*');
        $cutoffTime = time() - ($daysToKeep * 86400);
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
            }
        }
    }
}
