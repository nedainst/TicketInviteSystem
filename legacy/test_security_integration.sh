#!/bin/bash
# Script Testing Integrasi Sistem Keamanan
# Run: bash test_security_integration.sh

echo "🔍 Testing Integrasi Sistem Keamanan E-Invitation"
echo "================================================="
echo ""

# Colors
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Test 1: Check File Existence
echo "📁 Test 1: Checking File Existence..."
files=(
    "SecurityManager.php"
    "security_monitoring.php"
    "setup_security.sql"
    "validate.php"
    "guest_scan_location.php"
    "validate_guest_checkin.php"
    "api/v1/index.php"
)

for file in "${files[@]}"; do
    if [ -f "$file" ]; then
        echo -e "${GREEN}✓${NC} $file exists"
    else
        echo -e "${RED}✗${NC} $file NOT FOUND!"
    fi
done
echo ""

# Test 2: Check PHP Syntax
echo "🔧 Test 2: Checking PHP Syntax..."
php_files=(
    "SecurityManager.php"
    "security_monitoring.php"
    "validate.php"
    "guest_scan_location.php"
    "validate_guest_checkin.php"
    "api/v1/index.php"
)

for file in "${php_files[@]}"; do
    if php -l "$file" > /dev/null 2>&1; then
        echo -e "${GREEN}✓${NC} $file syntax OK"
    else
        echo -e "${RED}✗${NC} $file has syntax errors!"
        php -l "$file"
    fi
done
echo ""

# Test 3: Check require_once statements
echo "🔗 Test 3: Checking SecurityManager Integration..."
files_should_have_security=(
    "validate.php"
    "guest_scan_location.php"
    "validate_guest_checkin.php"
    "security_monitoring.php"
)

for file in "${files_should_have_security[@]}"; do
    if grep -q "require_once.*SecurityManager" "$file"; then
        echo -e "${GREEN}✓${NC} $file includes SecurityManager"
    else
        echo -e "${RED}✗${NC} $file MISSING SecurityManager include!"
    fi
done
echo ""

# Test 4: Check validateScan usage
echo "🛡️ Test 4: Checking validateScan() Implementation..."
files_should_validate=(
    "validate.php"
    "guest_scan_location.php"
    "validate_guest_checkin.php"
)

for file in "${files_should_validate[@]}"; do
    if grep -q "validateScan" "$file"; then
        echo -e "${GREEN}✓${NC} $file uses validateScan()"
    else
        echo -e "${YELLOW}⚠${NC} $file might not call validateScan()"
    fi
done
echo ""

# Test 5: Check API SecurityManager
echo "🌐 Test 5: Checking API Integration..."
if grep -q "require_once.*SecurityManager" "api/v1/index.php"; then
    echo -e "${GREEN}✓${NC} API includes SecurityManager"
else
    echo -e "${RED}✗${NC} API MISSING SecurityManager!"
fi

if grep -q "validateScan" "api/v1/index.php"; then
    echo -e "${GREEN}✓${NC} API uses validateScan()"
else
    echo -e "${YELLOW}⚠${NC} API might not validate scans"
fi
echo ""

# Test 6: Check Menu Integration
echo "📋 Test 6: Checking Menu Integration..."
if grep -q "security_monitoring.php" "menu.php"; then
    echo -e "${GREEN}✓${NC} Menu includes Security Monitoring link"
else
    echo -e "${YELLOW}⚠${NC} Menu might not have Security Monitoring link"
fi
echo ""

# Test 7: Check Report Integration
echo "📊 Test 7: Checking Report Integration..."
if grep -q "ip_address.*device_fingerprint" "report.php"; then
    echo -e "${GREEN}✓${NC} Report includes security columns"
else
    echo -e "${YELLOW}⚠${NC} Report might not show security info"
fi

if grep -q "ip_address" "export_data.php"; then
    echo -e "${GREEN}✓${NC} Export includes security data"
else
    echo -e "${YELLOW}⚠${NC} Export might not include security data"
fi
echo ""

# Test 8: Check SQL Setup
echo "💾 Test 8: Checking SQL Setup..."
if [ -f "setup_security.sql" ]; then
    if grep -q "CREATE TABLE.*scan_logs" "setup_security.sql"; then
        echo -e "${GREEN}✓${NC} SQL creates scan_logs table"
    fi
    if grep -q "CREATE TABLE.*suspicious_activities" "setup_security.sql"; then
        echo -e "${GREEN}✓${NC} SQL creates suspicious_activities table"
    fi
    if grep -q "CREATE TABLE.*security_blacklist" "setup_security.sql"; then
        echo -e "${GREEN}✓${NC} SQL creates security_blacklist table"
    fi
    if grep -q "ALTER TABLE attendance" "setup_security.sql"; then
        echo -e "${GREEN}✓${NC} SQL modifies attendance table"
    fi
    if grep -q "ALTER TABLE events" "setup_security.sql"; then
        echo -e "${GREEN}✓${NC} SQL modifies events table"
    fi
fi
echo ""

# Summary
echo "================================================="
echo "✅ Integration Test Complete!"
echo ""
echo "Next Steps:"
echo "1. Run setup_security.sql in phpMyAdmin"
echo "2. Access security_monitoring.php"
echo "3. Test scan functionality"
echo "4. Monitor suspicious activities"
echo ""
