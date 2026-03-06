<?php
/**
 * Security Helper Class
 * CSRF Protection, Rate Limiting, Input Validation
 */

class Security {
    private static $rateLimit = [];
    
    /**
     * Generate CSRF Token
     */
    public static function generateCSRFToken() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['csrf_token_time'] = time();
        }
        
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verify CSRF Token
     */
    public static function verifyCSRFToken($token) {
        if (!isset($_SESSION['csrf_token']) || !isset($_SESSION['csrf_token_time'])) {
            Logger::security('CSRF token missing', 'high');
            return false;
        }
        
        // Token expires after 2 hours
        if (time() - $_SESSION['csrf_token_time'] > 7200) {
            Logger::security('CSRF token expired', 'medium');
            unset($_SESSION['csrf_token']);
            unset($_SESSION['csrf_token_time']);
            return false;
        }
        
        if (!hash_equals($_SESSION['csrf_token'], $token)) {
            Logger::security('CSRF token mismatch', 'high', ['provided_token' => $token]);
            return false;
        }
        
        return true;
    }
    
    /**
     * Rate Limiting - prevent brute force
     * @param string $identifier - IP address or user ID
     * @param int $maxAttempts - max attempts allowed
     * @param int $timeWindow - time window in seconds
     */
    public static function rateLimit($identifier, $maxAttempts = 5, $timeWindow = 300) {
        $key = md5($identifier);
        $now = time();
        
        // Clean old entries
        if (!isset(self::$rateLimit[$key])) {
            self::$rateLimit[$key] = [];
        }
        
        self::$rateLimit[$key] = array_filter(
            self::$rateLimit[$key],
            function($timestamp) use ($now, $timeWindow) {
                return ($now - $timestamp) < $timeWindow;
            }
        );
        
        // Check if limit exceeded
        if (count(self::$rateLimit[$key]) >= $maxAttempts) {
            $remainingTime = $timeWindow - ($now - min(self::$rateLimit[$key]));
            Logger::security('Rate limit exceeded', 'high', [
                'identifier' => $identifier,
                'attempts' => count(self::$rateLimit[$key]),
                'remaining_time' => $remainingTime
            ]);
            return false;
        }
        
        // Add new attempt
        self::$rateLimit[$key][] = $now;
        return true;
    }
    
    /**
     * Sanitize input
     */
    public static function sanitize($input, $type = 'string') {
        switch ($type) {
            case 'email':
                return filter_var($input, FILTER_SANITIZE_EMAIL);
            case 'int':
                return filter_var($input, FILTER_SANITIZE_NUMBER_INT);
            case 'float':
                return filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
            case 'url':
                return filter_var($input, FILTER_SANITIZE_URL);
            case 'string':
            default:
                return htmlspecialchars(strip_tags($input), ENT_QUOTES, 'UTF-8');
        }
    }
    
    /**
     * Validate input
     */
    public static function validate($input, $rules = []) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $value = $input[$field] ?? null;
            
            // Required check
            if (isset($rule['required']) && $rule['required'] && empty($value)) {
                $errors[$field] = ucfirst($field) . ' is required';
                continue;
            }
            
            // Skip validation if empty and not required
            if (empty($value)) {
                continue;
            }
            
            // Type validation
            if (isset($rule['type'])) {
                switch ($rule['type']) {
                    case 'email':
                        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = 'Invalid email format';
                        }
                        break;
                    case 'url':
                        if (!filter_var($value, FILTER_VALIDATE_URL)) {
                            $errors[$field] = 'Invalid URL format';
                        }
                        break;
                    case 'int':
                        if (!filter_var($value, FILTER_VALIDATE_INT)) {
                            $errors[$field] = 'Must be an integer';
                        }
                        break;
                    case 'float':
                        if (!filter_var($value, FILTER_VALIDATE_FLOAT)) {
                            $errors[$field] = 'Must be a number';
                        }
                        break;
                }
            }
            
            // Length validation
            if (isset($rule['min']) && strlen($value) < $rule['min']) {
                $errors[$field] = ucfirst($field) . ' must be at least ' . $rule['min'] . ' characters';
            }
            
            if (isset($rule['max']) && strlen($value) > $rule['max']) {
                $errors[$field] = ucfirst($field) . ' must not exceed ' . $rule['max'] . ' characters';
            }
            
            // Pattern validation
            if (isset($rule['pattern']) && !preg_match($rule['pattern'], $value)) {
                $errors[$field] = ucfirst($field) . ' format is invalid';
            }
        }
        
        return empty($errors) ? true : $errors;
    }
    
    /**
     * Generate secure random string
     */
    public static function generateRandomString($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Hash password securely
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }
    
    /**
     * Verify password
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Detect SQL injection patterns
     */
    public static function detectSQLInjection($input) {
        $patterns = [
            '/(\bunion\b.*\bselect\b)/i',
            '/(\bselect\b.*\bfrom\b)/i',
            '/(\binsert\b.*\binto\b)/i',
            '/(\bdelete\b.*\bfrom\b)/i',
            '/(\bdrop\b.*\btable\b)/i',
            '/(\bupdate\b.*\bset\b)/i',
            '/(\/\*.*\*\/)/i',
            '/(-{2,})/i',
            '/(;.*)/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                Logger::security('SQL Injection attempt detected', 'critical', [
                    'input' => $input,
                    'pattern' => $pattern
                ]);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Detect XSS patterns
     */
    public static function detectXSS($input) {
        $patterns = [
            '/<script\b[^>]*>(.*?)<\/script>/is',
            '/javascript:/i',
            '/on\w+\s*=/i', // onclick, onerror, etc
            '/<iframe/i',
            '/<object/i',
            '/<embed/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                Logger::security('XSS attempt detected', 'critical', [
                    'input' => $input,
                    'pattern' => $pattern
                ]);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Get Client IP
     */
    public static function getClientIP() {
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
     * Check if IP is blocked
     */
    public static function isIPBlocked($ip) {
        // Implementation: check against database of blocked IPs
        // For now, return false
        return false;
    }
}
