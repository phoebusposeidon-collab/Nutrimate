<?php
echo "<h1>Diagnostic Test</h1>";

// Check current directory
echo "<p>Current Directory: " . __DIR__ . "</p>";

// Check if includes folder exists
$includes_path = __DIR__ . '/includes';
echo "<p>Includes folder path: $includes_path</p>";
echo "<p>Includes folder exists: " . (is_dir($includes_path) ? 'YES' : 'NO') . "</p>";

// Check if config.php exists
$config_path = __DIR__ . '/includes/config.php';
echo "<p>Config file path: $config_path</p>";
echo "<p>Config file exists: " . (file_exists($config_path) ? 'YES' : 'NO') . "</p>";

// List all files in current directory
echo "<h2>Files in current directory:</h2>";
echo "<ul>";
$files = scandir(__DIR__);
foreach ($files as $file) {
    if ($file != '.' && $file != '..') {
        $type = is_dir($file) ? '📁 FOLDER' : '📄 FILE';
        echo "<li>$type: $file</li>";
    }
}
echo "</ul>";

// Check includes folder contents
if (is_dir($includes_path)) {
    echo "<h2>Files in includes folder:</h2>";
    echo "<ul>";
    $include_files = scandir($includes_path);
    foreach ($include_files as $file) {
        if ($file != '.' && $file != '..') {
            echo "<li>$file</li>";
        }
    }
    echo "</ul>";
}
?>