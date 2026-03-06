<?php
$conn = new mysqli('localhost', 'root', '', 'event_attendance');
$result = $conn->query('SELECT id, event_name, event_date FROM events ORDER BY event_date');
echo 'Total events: ' . $result->num_rows . PHP_EOL;
while ($row = $result->fetch_assoc()) {
    echo 'ID: ' . $row['id'] . ' - ' . $row['event_name'] . ' - ' . $row['event_date'] . PHP_EOL;
}

echo "\n\n";
$today = date('Y-m-d');
echo "Today: $today\n\n";

$result2 = $conn->query("SELECT id, event_name, event_date FROM events WHERE event_date >= CURDATE() ORDER BY event_date");
echo 'Events >= Today: ' . $result2->num_rows . PHP_EOL;
while ($row = $result2->fetch_assoc()) {
    echo 'ID: ' . $row['id'] . ' - ' . $row['event_name'] . ' - ' . $row['event_date'] . PHP_EOL;
}
?>
