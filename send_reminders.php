<?php
/**
 * Cron Job untuk mengirim reminder otomatis
 * Jalankan script ini setiap hari untuk mengirim reminder H-3 dan H-1
 * 
 * Cara setup di cPanel/cron:
 * 0 8 * * * php /path/to/send_reminders.php
 * 
 * Atau manual test:
 * php send_reminders.php
 */

require_once 'config.php';
require_once 'EmailService.php';

// Set execution time unlimited untuk proses panjang
set_time_limit(0);

$emailService = new EmailService();
$today = date('Y-m-d');

echo "=== Starting Reminder Service ===\n";
echo "Date: $today\n\n";

try {
    // Ambil acara yang akan datang dalam 3 hari (untuk H-3)
    $date3Days = date('Y-m-d', strtotime('+3 days'));
    $stmt = $pdo->prepare("
        SELECT id, event_name, event_date, event_time, event_location 
        FROM events 
        WHERE event_date = ? 
        AND id NOT IN (
            SELECT DISTINCT event_id FROM reminder_logs 
            WHERE reminder_type = 'H-3' AND sent_date = ?
        )
    ");
    $stmt->execute([$date3Days, $today]);
    $eventsH3 = $stmt->fetchAll();
    
    echo "Found " . count($eventsH3) . " events for H-3 reminder\n";
    
    // Kirim reminder H-3
    foreach ($eventsH3 as $event) {
        echo "\nProcessing event: {$event['event_name']}\n";
        
        // Ambil semua undangan untuk event ini
        $invStmt = $pdo->prepare("
            SELECT id, invitation_code, guest_name, guest_email 
            FROM invitations 
            WHERE event_id = ? AND guest_email IS NOT NULL AND guest_email != ''
        ");
        $invStmt->execute([$event['id']]);
        $invitations = $invStmt->fetchAll();
        
        echo "  Found " . count($invitations) . " guests with email\n";
        
        foreach ($invitations as $inv) {
            echo "  Sending to: {$inv['guest_email']}... ";
            
            $result = $emailService->sendReminderH3(
                $inv['guest_email'],
                $inv['guest_name'],
                $event,
                $inv['invitation_code']
            );
            
            if ($result) {
                echo "✓ Sent\n";
                
                // Log reminder
                $logStmt = $pdo->prepare("
                    INSERT INTO reminder_logs (event_id, invitation_id, reminder_type, sent_date) 
                    VALUES (?, ?, 'H-3', ?)
                ");
                $logStmt->execute([$event['id'], $inv['id'], $today]);
            } else {
                echo "✗ Failed\n";
            }
            
            // Delay untuk avoid spam filter
            usleep(500000); // 0.5 second
        }
    }
    
    // Ambil acara yang akan datang besok (untuk H-1)
    $dateTomorrow = date('Y-m-d', strtotime('+1 day'));
    $stmt = $pdo->prepare("
        SELECT id, event_name, event_date, event_time, event_location 
        FROM events 
        WHERE event_date = ? 
        AND id NOT IN (
            SELECT DISTINCT event_id FROM reminder_logs 
            WHERE reminder_type = 'H-1' AND sent_date = ?
        )
    ");
    $stmt->execute([$dateTomorrow, $today]);
    $eventsH1 = $stmt->fetchAll();
    
    echo "\n\nFound " . count($eventsH1) . " events for H-1 reminder\n";
    
    // Kirim reminder H-1
    foreach ($eventsH1 as $event) {
        echo "\nProcessing event: {$event['event_name']}\n";
        
        // Ambil semua undangan untuk event ini
        $invStmt = $pdo->prepare("
            SELECT id, invitation_code, guest_name, guest_email 
            FROM invitations 
            WHERE event_id = ? AND guest_email IS NOT NULL AND guest_email != ''
        ");
        $invStmt->execute([$event['id']]);
        $invitations = $invStmt->fetchAll();
        
        echo "  Found " . count($invitations) . " guests with email\n";
        
        foreach ($invitations as $inv) {
            echo "  Sending to: {$inv['guest_email']}... ";
            
            $result = $emailService->sendReminderH1(
                $inv['guest_email'],
                $inv['guest_name'],
                $event,
                $inv['invitation_code']
            );
            
            if ($result) {
                echo "✓ Sent\n";
                
                // Log reminder
                $logStmt = $pdo->prepare("
                    INSERT INTO reminder_logs (event_id, invitation_id, reminder_type, sent_date) 
                    VALUES (?, ?, 'H-1', ?)
                ");
                $logStmt->execute([$event['id'], $inv['id'], $today]);
            } else {
                echo "✗ Failed\n";
            }
            
            usleep(500000); // 0.5 second
        }
    }
    
    echo "\n\n=== Reminder Service Completed ===\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
