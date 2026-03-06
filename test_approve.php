<?php
// Test approve_registration.php
session_start();

// Mock admin session
$_SESSION['admin_id'] = 1;

// Get a pending registration
require_once 'config.php';
$conn = getConnection();
$result = $conn->query("SELECT id, name, email FROM registrations WHERE status = 'pending' LIMIT 1");

if ($result && $result->num_rows > 0) {
    $reg = $result->fetch_assoc();
    echo "Testing with pending registration:\n";
    echo "ID: " . $reg['id'] . "\n";
    echo "Name: " . $reg['name'] . "\n";
    echo "Email: " . $reg['email'] . "\n\n";
    
    // Simulate POST request
    $_SERVER['REQUEST_METHOD'] = 'POST';
    file_put_contents('php://input', json_encode(['action' => 'approve', 'id' => $reg['id']]));
    
    echo "Calling approve_registration.php...\n\n";
    
    // Capture output
    ob_start();
    include 'approve_registration.php';
    $output = ob_get_clean();
    
    echo "Response:\n";
    echo $output . "\n";
    
    // Validate JSON
    $json = json_decode($output, true);
    if ($json === null) {
        echo "\nERROR: Invalid JSON!\n";
        echo "JSON Error: " . json_last_error_msg() . "\n";
    } else {
        echo "\nJSON is valid!\n";
        print_r($json);
    }
} else {
    echo "No pending registrations found. Please register first.\n";
}
?>
