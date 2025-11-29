<?php
$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'coba';

// Create connection
$conn = new mysqli($host, $user, $pass, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

echo "Connected successfully<br>";

// Check tables
$tables = ['tasks', 'task_comments', 'task_subtasks'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "✅ Table '$table' exists<br>";
    } else {
        echo "❌ Table '$table' does not exist<br>";
    }
}

// Check tasks data
$result = $conn->query("SELECT COUNT(*) as count FROM tasks");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Tasks count: " . $row['count'] . "<br>";
}

// Check if tasks have proper data
$result = $conn->query("SELECT id, title, assigned_users, attachments FROM tasks LIMIT 5");
if ($result) {
    echo "<br>Sample tasks:<br>";
    while ($row = $result->fetch_assoc()) {
        echo "- ID: " . $row['id'] . ", Title: " . $row['title'] . ", Assigned: " . ($row['assigned_users'] ?: 'none') . ", Attachments: " . ($row['attachments'] ?: 'none') . "<br>";
    }
}

$conn->close();
?>
