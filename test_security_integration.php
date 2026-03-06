<?php
/**
 * Security Integration Test - PHP Version
 * Run: php test_security_integration.php
 */

echo "🔍 Testing Integrasi Sistem Keamanan E-Invitation\n";
echo "=================================================\n\n";

$passed = 0;
$failed = 0;
$warnings = 0;

/**
 * Test Functions
 */
function test($description, $condition, $isWarning = false) {
    global $passed, $failed, $warnings;
    
    if ($condition) {
        echo "✓ $description\n";
        $passed++;
    } else {
        if ($isWarning) {
            echo "⚠ $description\n";
            $warnings++;
        } else {
            echo "✗ $description\n";
            $failed++;
        }
    }
}

// Test 1: File Existence
echo "📁 Test 1: Checking File Existence...\n";
$files = [
    'SecurityManager.php',
    'security_monitoring.php',
    'setup_security.sql',
    'validate.php',
    'guest_scan_location.php',
    'validate_guest_checkin.php',
    'api/v1/index.php',
    'report.php',
    'export_data.php',
    'guest_dashboard.php',
    'menu.php'
];

foreach ($files as $file) {
    test("$file exists", file_exists($file));
}
echo "\n";

// Test 2: PHP Syntax Check
echo "🔧 Test 2: Checking PHP Syntax...\n";
$php_files = [
    'SecurityManager.php',
    'security_monitoring.php',
    'validate.php',
    'guest_scan_location.php',
    'validate_guest_checkin.php',
    'api/v1/index.php'
];

foreach ($php_files as $file) {
    if (file_exists($file)) {
        exec("php -l $file 2>&1", $output, $return);
        test("$file syntax OK", $return === 0);
    }
}
echo "\n";

// Test 3: SecurityManager Class
echo "🛡️ Test 3: Checking SecurityManager Class...\n";
if (file_exists('SecurityManager.php')) {
    require_once 'SecurityManager.php';
    
    test("SecurityManager class exists", class_exists('SecurityManager'));
    test("SecurityManager has validateScan method", method_exists('SecurityManager', 'validateScan'));
    test("SecurityManager has checkBlacklist method", method_exists('SecurityManager', 'checkBlacklist'));
    test("SecurityManager has checkRateLimit method", method_exists('SecurityManager', 'checkRateLimit'));
    test("SecurityManager has logScanAttempt method", method_exists('SecurityManager', 'logScanAttempt'));
}
echo "\n";

// Test 4: Integration Checks
echo "🔗 Test 4: Checking Integration in Files...\n";

// Check validate.php
if (file_exists('validate.php')) {
    $content = file_get_contents('validate.php');
    test("validate.php requires SecurityManager", strpos($content, "require_once 'SecurityManager.php'") !== false);
    test("validate.php uses validateScan", strpos($content, 'validateScan') !== false);
    test("validate.php logs device info", strpos($content, 'device_fingerprint') !== false);
}

// Check guest_scan_location.php
if (file_exists('guest_scan_location.php')) {
    $content = file_get_contents('guest_scan_location.php');
    test("guest_scan_location.php requires SecurityManager", strpos($content, "require_once 'SecurityManager.php'") !== false);
    test("guest_scan_location.php uses validateScan", strpos($content, 'validateScan') !== false);
}

// Check validate_guest_checkin.php
if (file_exists('validate_guest_checkin.php')) {
    $content = file_get_contents('validate_guest_checkin.php');
    test("validate_guest_checkin.php requires SecurityManager", strpos($content, "require_once 'SecurityManager.php'") !== false);
    test("validate_guest_checkin.php uses validateScan", strpos($content, 'validateScan') !== false);
}

// Check API
if (file_exists('api/v1/index.php')) {
    $content = file_get_contents('api/v1/index.php');
    test("API requires SecurityManager", strpos($content, "require_once '../../SecurityManager.php'") !== false);
    test("API uses validateScan", strpos($content, 'validateScan') !== false, true);
}

echo "\n";

// Test 5: Menu Integration
echo "📋 Test 5: Checking Menu Integration...\n";
if (file_exists('menu.php')) {
    $content = file_get_contents('menu.php');
    test("Menu has security_monitoring.php link", strpos($content, 'security_monitoring.php') !== false);
    test("Menu shows Security Monitoring", strpos($content, 'Security Monitoring') !== false);
}
echo "\n";

// Test 6: Report Integration
echo "📊 Test 6: Checking Report Integration...\n";
if (file_exists('report.php')) {
    $content = file_get_contents('report.php');
    test("Report queries ip_address", strpos($content, 'ip_address') !== false);
    test("Report queries device_fingerprint", strpos($content, 'device_fingerprint') !== false);
    test("Report queries scan_source", strpos($content, 'scan_source') !== false);
}

if (file_exists('export_data.php')) {
    $content = file_get_contents('export_data.php');
    test("Export includes ip_address", strpos($content, 'ip_address') !== false);
    test("Export includes device_fingerprint", strpos($content, 'device_fingerprint') !== false);
}
echo "\n";

// Test 7: Guest Dashboard
echo "👤 Test 7: Checking Guest Dashboard...\n";
if (file_exists('guest_dashboard.php')) {
    $content = file_get_contents('guest_dashboard.php');
    test("Guest dashboard queries security info", strpos($content, 'ip_address') !== false, true);
    test("Guest dashboard shows scan_source", strpos($content, 'scan_source') !== false, true);
}
echo "\n";

// Test 8: SQL Setup
echo "💾 Test 8: Checking SQL Setup...\n";
if (file_exists('setup_security.sql')) {
    $content = file_get_contents('setup_security.sql');
    test("SQL creates scan_logs table", strpos($content, 'CREATE TABLE IF NOT EXISTS scan_logs') !== false);
    test("SQL creates suspicious_activities table", strpos($content, 'CREATE TABLE IF NOT EXISTS suspicious_activities') !== false);
    test("SQL creates security_blacklist table", strpos($content, 'CREATE TABLE IF NOT EXISTS security_blacklist') !== false);
    test("SQL creates scan_rate_limit table", strpos($content, 'CREATE TABLE IF NOT EXISTS scan_rate_limit') !== false);
    test("SQL modifies attendance table", strpos($content, 'attendance') !== false && strpos($content, 'ip_address') !== false);
    test("SQL modifies events table", strpos($content, 'events') !== false && strpos($content, 'security_enabled') !== false);
}
echo "\n";

// Test 9: Documentation
echo "📚 Test 9: Checking Documentation...\n";
test("SECURITY_SYSTEM_GUIDE.md exists", file_exists('SECURITY_SYSTEM_GUIDE.md'));
test("SECURITY_QUICK_SETUP.md exists", file_exists('SECURITY_QUICK_SETUP.md'));
test("SECURITY_INTEGRATION.md exists", file_exists('SECURITY_INTEGRATION.md'));
echo "\n";

// Summary
echo "=================================================\n";
echo "📊 Test Results Summary:\n";
echo "✓ Passed:   $passed\n";
echo "✗ Failed:   $failed\n";
echo "⚠ Warnings: $warnings\n";
echo "\n";

if ($failed === 0) {
    echo "✅ All critical tests passed!\n";
    echo "\n";
    echo "Next Steps:\n";
    echo "1. ✅ Run setup_security.sql in phpMyAdmin\n";
    echo "2. ✅ Access http://localhost/e_invite/security_monitoring.php\n";
    echo "3. ✅ Test QR scan functionality\n";
    echo "4. ✅ Monitor suspicious activities\n";
    echo "5. ✅ Check scan_logs table for entries\n";
} else {
    echo "❌ Some tests failed. Please review the errors above.\n";
    exit(1);
}

echo "\n";
echo "🛡️ Security System Integration: READY\n";
?>
