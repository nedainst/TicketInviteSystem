<?php
/**
 * SecurityManager Class
 * Comprehensive security system untuk mencegah kecurangan absensi
 */

class SecurityManager {
    private $conn;
    private $pdo;
    
    // Security thresholds
    const MAX_SCANS_PER_MINUTE = 5;
    const MAX_SCANS_PER_HOUR = 20;
    const SUSPICIOUS_SCAN_INTERVAL = 3; // seconds
    const BLACKLIST_DURATION = 3600; // 1 hour
    
    public function __construct() {
        $this->conn = getConnection();
        global $pdo;
        $this->pdo = $pdo;
    }
    
    /**
     * Main validation function - checks all security rules
     */
    public function validateScan($invitation_id, $event_id, $source = 'invitation') {
        $result = [
            'allowed' => true,
            'message' => '',
            'violations' => []
        ];
        
        // Get device info
        $device_info = $this->getDeviceInfo();
        
        // Check 1: Blacklist
        if (!$this->checkBlacklist($device_info['ip'], $device_info['fingerprint'])) {
            $result['allowed'] = false;
            $result['message'] = 'Perangkat atau IP Anda diblokir karena aktivitas mencurigakan';
            $result['violations'][] = 'blacklisted';
            return $result;
        }
        
        // Check 2: Rate limiting
        $rate_limit = $this->checkRateLimit($device_info['ip'], $device_info['fingerprint']);
        if (!$rate_limit['allowed']) {
            $result['allowed'] = false;
            $result['message'] = $rate_limit['message'];
            $result['violations'][] = 'rate_limit';
            $this->logSuspiciousActivity('rapid_scan', $invitation_id, $event_id, $device_info);
            return $result;
        }
        
        // Check 3: Duplicate scan
        $duplicate_check = $this->checkDuplicateScan($invitation_id, $source);
        if ($duplicate_check['is_duplicate']) {
            $result['allowed'] = false;
            $result['message'] = "Anda sudah melakukan check-in pada " . $duplicate_check['previous_scan_time'];
            $result['violations'][] = 'duplicate_scan';
            $this->logScanAttempt($invitation_id, $event_id, 'duplicate', $device_info);
            return $result;
        }
        
        // Check 4: Device scan limit per event
        $device_scan_count = $this->getDeviceScanCount($event_id, $device_info['fingerprint']);
        $event_settings = $this->getEventSecuritySettings($event_id);
        
        if ($event_settings['max_scan_per_device'] && $device_scan_count >= $event_settings['max_scan_per_device']) {
            $result['allowed'] = false;
            $result['message'] = 'Perangkat ini sudah digunakan untuk check-in maksimal ' . $event_settings['max_scan_per_device'] . ' kali';
            $result['violations'][] = 'device_limit_exceeded';
            $this->logSuspiciousActivity('duplicate_device', $invitation_id, $event_id, $device_info);
            return $result;
        }
        
        // Check 5: Time window validation
        if ($event_settings['security_enabled']) {
            $time_check = $this->checkTimeWindow($event_id, $event_settings);
            if (!$time_check['allowed']) {
                $result['allowed'] = false;
                $result['message'] = $time_check['message'];
                $result['violations'][] = 'time_violation';
                $this->logSuspiciousActivity('time_violation', $invitation_id, $event_id, $device_info);
                return $result;
            }
        }
        
        // Check 6: Location verification (jika diaktifkan)
        if ($event_settings['require_location']) {
            $location_check = $this->checkLocation($event_id, $event_settings);
            if (!$location_check['allowed']) {
                $result['allowed'] = false;
                $result['message'] = $location_check['message'];
                $result['violations'][] = 'location_mismatch';
                $this->logSuspiciousActivity('location_mismatch', $invitation_id, $event_id, $device_info);
                return $result;
            }
        }
        
        // All checks passed - log successful scan
        $this->logScanAttempt($invitation_id, $event_id, 'success', $device_info);
        
        return $result;
    }
    
    /**
     * Check if IP or device is blacklisted
     */
    private function checkBlacklist($ip, $fingerprint) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM security_blacklist 
            WHERE is_active = TRUE 
            AND (expires_at IS NULL OR expires_at > NOW())
            AND ((blacklist_type = 'ip' AND value = ?) OR (blacklist_type = 'device' AND value = ?))
        ");
        $stmt->execute([$ip, $fingerprint]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] == 0;
    }
    
    /**
     * Check rate limiting
     */
    private function checkRateLimit($ip, $fingerprint) {
        $result = ['allowed' => true, 'message' => ''];
        
        // Check per-minute limit
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM scan_logs 
            WHERE (ip_address = ? OR device_fingerprint = ?)
            AND scan_time >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
        ");
        $stmt->execute([$ip, $fingerprint]);
        $minute_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($minute_count >= self::MAX_SCANS_PER_MINUTE) {
            $result['allowed'] = false;
            $result['message'] = 'Terlalu banyak percobaan scan. Tunggu 1 menit dan coba lagi.';
            
            // Auto-blacklist temporary
            $this->addToBlacklist('ip', $ip, 'Rate limit exceeded', self::BLACKLIST_DURATION);
            return $result;
        }
        
        // Check per-hour limit
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*) as count 
            FROM scan_logs 
            WHERE (ip_address = ? OR device_fingerprint = ?)
            AND scan_time >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->execute([$ip, $fingerprint]);
        $hour_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        if ($hour_count >= self::MAX_SCANS_PER_HOUR) {
            $result['allowed'] = false;
            $result['message'] = 'Terlalu banyak percobaan scan dalam 1 jam. Silakan coba lagi nanti.';
            
            // Auto-blacklist for longer duration
            $this->addToBlacklist('ip', $ip, 'Hourly rate limit exceeded', self::BLACKLIST_DURATION * 2);
            return $result;
        }
        
        // Check rapid successive scans (< 3 seconds)
        $stmt = $this->pdo->prepare("
            SELECT scan_time 
            FROM scan_logs 
            WHERE (ip_address = ? OR device_fingerprint = ?)
            ORDER BY scan_time DESC 
            LIMIT 1
        ");
        $stmt->execute([$ip, $fingerprint]);
        $last_scan = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($last_scan) {
            $seconds_diff = time() - strtotime($last_scan['scan_time']);
            if ($seconds_diff < self::SUSPICIOUS_SCAN_INTERVAL) {
                $result['allowed'] = false;
                $result['message'] = 'Tunggu beberapa detik sebelum scan berikutnya.';
                return $result;
            }
        }
        
        return $result;
    }
    
    /**
     * Check for duplicate scan
     */
    private function checkDuplicateScan($invitation_id, $source) {
        $stmt = $this->pdo->prepare("
            SELECT scan_time 
            FROM attendance 
            WHERE invitation_id = ? AND source = ?
            ORDER BY scan_time DESC 
            LIMIT 1
        ");
        $stmt->execute([$invitation_id, $source]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            return [
                'is_duplicate' => true,
                'previous_scan_time' => date('d/m/Y H:i:s', strtotime($existing['scan_time']))
            ];
        }
        
        return ['is_duplicate' => false];
    }
    
    /**
     * Get device scan count for specific event
     */
    private function getDeviceScanCount($event_id, $fingerprint) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(DISTINCT a.invitation_id) as count 
            FROM attendance a
            WHERE a.event_id = ? AND a.device_fingerprint = ?
        ");
        $stmt->execute([$event_id, $fingerprint]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] ?? 0;
    }
    
    /**
     * Get event security settings
     */
    private function getEventSecuritySettings($event_id) {
        $stmt = $this->pdo->prepare("
            SELECT security_enabled, scan_time_window_before, scan_time_window_after,
                   require_location, event_latitude, event_longitude, location_radius,
                   prevent_duplicate_scan, max_scan_per_device, event_date, event_time
            FROM events 
            WHERE id = ?
        ");
        $stmt->execute([$event_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    /**
     * Check time window (apakah scan dilakukan dalam waktu yang valid)
     */
    private function checkTimeWindow($event_id, $settings) {
        $result = ['allowed' => true, 'message' => ''];
        
        $event_datetime = strtotime($settings['event_date'] . ' ' . $settings['event_time']);
        $current_time = time();
        
        $minutes_before = $settings['scan_time_window_before'] ?? 60;
        $minutes_after = $settings['scan_time_window_after'] ?? 180;
        
        $window_start = $event_datetime - ($minutes_before * 60);
        $window_end = $event_datetime + ($minutes_after * 60);
        
        if ($current_time < $window_start) {
            $hours_until = ceil(($window_start - $current_time) / 3600);
            $result['allowed'] = false;
            $result['message'] = "Check-in belum dibuka. Silakan coba lagi sekitar $hours_until jam sebelum acara dimulai.";
        } elseif ($current_time > $window_end) {
            $result['allowed'] = false;
            $result['message'] = "Waktu check-in sudah ditutup. Hubungi panitia jika Anda memerlukan bantuan.";
        }
        
        return $result;
    }
    
    /**
     * Check location (GPS verification)
     */
    private function checkLocation($event_id, $settings) {
        $result = ['allowed' => true, 'message' => ''];
        
        // Get current location from POST/SESSION
        $current_lat = $_POST['latitude'] ?? $_SESSION['scan_latitude'] ?? null;
        $current_lng = $_POST['longitude'] ?? $_SESSION['scan_longitude'] ?? null;
        
        if (!$current_lat || !$current_lng) {
            $result['allowed'] = false;
            $result['message'] = 'Lokasi GPS diperlukan untuk check-in. Silakan aktifkan lokasi di perangkat Anda.';
            return $result;
        }
        
        // Calculate distance
        $event_lat = $settings['event_latitude'];
        $event_lng = $settings['event_longitude'];
        $max_radius = $settings['location_radius'] ?? 100; // meters
        
        $distance = $this->calculateDistance($current_lat, $current_lng, $event_lat, $event_lng);
        
        if ($distance > $max_radius) {
            $result['allowed'] = false;
            $result['message'] = "Anda berada " . round($distance) . " meter dari lokasi acara. Check-in hanya dapat dilakukan dalam radius $max_radius meter.";
        }
        
        return $result;
    }
    
    /**
     * Calculate distance between two GPS coordinates (Haversine formula)
     */
    private function calculateDistance($lat1, $lon1, $lat2, $lon2) {
        $earth_radius = 6371000; // meters
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);
        
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $earth_radius * $c;
        
        return $distance;
    }
    
    /**
     * Get device information
     */
    private function getDeviceInfo() {
        return [
            'ip' => $this->getClientIP(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'fingerprint' => $this->generateDeviceFingerprint(),
            'latitude' => $_POST['latitude'] ?? null,
            'longitude' => $_POST['longitude'] ?? null
        ];
    }
    
    /**
     * Get real client IP (considering proxies)
     */
    private function getClientIP() {
        $ip_keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 
                    'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER)) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, 
                        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    /**
     * Generate device fingerprint
     */
    private function generateDeviceFingerprint() {
        $components = [
            $_SERVER['HTTP_USER_AGENT'] ?? '',
            $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
            $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '',
            $_POST['screen_resolution'] ?? '',
            $_POST['timezone'] ?? '',
            $_POST['canvas_fingerprint'] ?? ''
        ];
        
        return hash('sha256', implode('|', $components));
    }
    
    /**
     * Log scan attempt
     */
    private function logScanAttempt($invitation_id, $event_id, $status, $device_info) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO scan_logs 
                (invitation_id, event_id, scan_status, ip_address, user_agent, device_fingerprint, 
                 location_lat, location_lng, scan_source) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'web')
            ");
            
            $stmt->execute([
                $invitation_id,
                $event_id,
                $status,
                $device_info['ip'],
                $device_info['user_agent'],
                $device_info['fingerprint'],
                $device_info['latitude'],
                $device_info['longitude']
            ]);
        } catch (Exception $e) {
            error_log("Failed to log scan attempt: " . $e->getMessage());
        }
    }
    
    /**
     * Log suspicious activity
     */
    private function logSuspiciousActivity($type, $invitation_id, $event_id, $device_info) {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO suspicious_activities 
                (activity_type, invitation_id, event_id, ip_address, device_fingerprint, 
                 description, severity) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $severity = $this->determineSeverity($type);
            $description = $this->generateDescription($type, $device_info);
            
            $stmt->execute([
                $type,
                $invitation_id,
                $event_id,
                $device_info['ip'],
                $device_info['fingerprint'],
                $description,
                $severity
            ]);
        } catch (Exception $e) {
            error_log("Failed to log suspicious activity: " . $e->getMessage());
        }
    }
    
    /**
     * Add to blacklist
     */
    private function addToBlacklist($type, $value, $reason, $duration_seconds = null) {
        try {
            $expires_at = $duration_seconds ? date('Y-m-d H:i:s', time() + $duration_seconds) : null;
            
            $stmt = $this->pdo->prepare("
                INSERT INTO security_blacklist (blacklist_type, value, reason, expires_at) 
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                reason = VALUES(reason), 
                expires_at = VALUES(expires_at),
                is_active = TRUE
            ");
            
            $stmt->execute([$type, $value, $reason, $expires_at]);
        } catch (Exception $e) {
            error_log("Failed to add to blacklist: " . $e->getMessage());
        }
    }
    
    /**
     * Determine severity level
     */
    private function determineSeverity($type) {
        $severity_map = [
            'rapid_scan' => 'high',
            'duplicate_device' => 'high',
            'time_violation' => 'medium',
            'location_mismatch' => 'high',
            'multiple_scan' => 'critical',
            'ip_suspicious' => 'medium'
        ];
        
        return $severity_map[$type] ?? 'medium';
    }
    
    /**
     * Generate description for suspicious activity
     */
    private function generateDescription($type, $device_info) {
        $descriptions = [
            'rapid_scan' => "Rapid successive scans detected from IP: {$device_info['ip']}",
            'duplicate_device' => "Multiple scans from same device: {$device_info['fingerprint']}",
            'time_violation' => "Scan attempted outside valid time window",
            'location_mismatch' => "GPS location does not match event location",
            'multiple_scan' => "Multiple duplicate scan attempts detected",
            'ip_suspicious' => "Suspicious IP activity detected"
        ];
        
        return $descriptions[$type] ?? "Suspicious activity detected";
    }
    
    /**
     * Get security statistics
     */
    public function getSecurityStats($event_id = null) {
        $where = $event_id ? "WHERE event_id = $event_id" : "";
        
        $stmt = $this->pdo->query("
            SELECT 
                COUNT(*) as total_scans,
                COUNT(CASE WHEN scan_status = 'duplicate' THEN 1 END) as duplicate_attempts,
                COUNT(CASE WHEN scan_status = 'suspicious' THEN 1 END) as suspicious_scans,
                COUNT(CASE WHEN scan_status = 'blocked' THEN 1 END) as blocked_scans,
                COUNT(DISTINCT ip_address) as unique_ips,
                COUNT(DISTINCT device_fingerprint) as unique_devices
            FROM scan_logs
            $where
        ");
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
