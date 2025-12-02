<?php
echo "<h2>Fixing NutriMate Structure...</h2>";

// Fix folder names
if (is_dir('assetscss')) {
    rename('assetscss', 'assets/css');
    echo "<p>✅ Renamed assetscss to assets/css</p>";
}

if (is_dir('assetsjs')) {
    rename('assetsjs', 'assets/js');
    echo "<p>✅ Renamed assetsjs to assets/js</p>";
}

// Fix file names
$file_renames = [
    'addmeal.php' => 'add_meal.php',
    'addfood.php' => 'add_food.php',
    'reminder.php' => 'reminders.php',
    'set_updemo.php' => 'setup_demo.php'
];

foreach ($file_renames as $old => $new) {
    if (file_exists($old) && !file_exists($new)) {
        rename($old, $new);
        echo "<p>✅ Renamed $old to $new</p>";
    }
}

// Move files to includes folder
$files_to_move = ['config.php', 'header.php', 'footer.php', 'functions.php'];

foreach ($files_to_move as $file) {
    if (file_exists($file) && !file_exists("includes/$file")) {
        rename($file, "includes/$file");
        echo "<p>✅ Moved $file to includes/ folder</p>";
    }
}

// Update require paths in index.php
if (file_exists('index.php')) {
    $content = file_get_contents('index.php');
    $content = str_replace(
        "require_once 'includes/config.php';",
        "require_once __DIR__ . '/includes/config.php';",
        $content
    );
    file_put_contents('index.php', $content);
    echo "<p>✅ Updated require path in index.php</p>";
}

// Create missing directories if needed
$dirs_to_create = ['assets/css', 'assets/js', 'assets/images'];
foreach ($dirs_to_create as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
        echo "<p>✅ Created directory: $dir</p>";
    }
}

echo "<hr>";
echo "<h3>✅ Structure Fixed!</h3>";
echo "<p><a href='index.php'>Click here to go to NutriMate Login</a></p>";
echo "<p>If you still see errors, try:</p>";
echo "<ol>";
echo "<li>Clear browser cache (Ctrl+F5)</li>";
echo "<li>Restart XAMPP Apache</li>";
echo "<li>Run this script again</li>";
echo "</ol>";
?>