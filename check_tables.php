<?php
require_once "inc/koneksi.php";

echo "Checking database tables...\n\n";

// Check if tables exist
$tables = ['tasks', 'task_comments', 'task_subtasks'];
foreach ($tables as $table) {
    $result = $mysqli->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows > 0) {
        echo "✅ Table '$table' exists\n";
    } else {
        echo "❌ Table '$table' does not exist\n";
    }
}

echo "\nChecking tasks table structure...\n";
$result = $mysqli->query("DESCRIBE tasks");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "❌ Could not describe tasks table\n";
}

echo "\nChecking task_comments table structure...\n";
$result = $mysqli->query("DESCRIBE task_comments");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "❌ Could not describe task_comments table\n";
}

echo "\nChecking task_subtasks table structure...\n";
$result = $mysqli->query("DESCRIBE task_subtasks");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
    }
} else {
    echo "❌ Could not describe task_subtasks table\n";
}

echo "\nChecking sample data...\n";
$result = $mysqli->query("SELECT COUNT(*) as count FROM tasks");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Tasks count: " . $row['count'] . "\n";
}

$result = $mysqli->query("SELECT COUNT(*) as count FROM task_comments");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Comments count: " . $row['count'] . "\n";
}

$result = $mysqli->query("SELECT COUNT(*) as count FROM task_subtasks");
if ($result) {
    $row = $result->fetch_assoc();
    echo "Subtasks count: " . $row['count'] . "\n";
}

$mysqli->close();
?>
