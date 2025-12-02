<?php
// Demo account setup script
require_once 'includes/config.php';

echo "<h2>NutriMate Demo Setup</h2>";

// Create demo user if not exists
$check_query = "SELECT id FROM users WHERE username = 'demo'";
$check_result = mysqli_query($conn, $check_query);

if (mysqli_num_rows($check_result) == 0) {
    $hashed_password = password_hash('demo123', PASSWORD_DEFAULT);
    $insert_query = "INSERT INTO users (username, email, password, full_name, created_at) 
                     VALUES ('demo', 'demo@nutrimate.com', '$hashed_password', 'Demo User', NOW())";
    
    if (mysqli_query($conn, $insert_query)) {
        echo "<p style='color: green;'>✅ Demo user created successfully!</p>";
        echo "<p>Username: <strong>demo</strong></p>";
        echo "<p>Password: <strong>demo123</strong></p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create demo user: " . mysqli_error($conn) . "</p>";
    }
} else {
    echo "<p style='color: orange;'>⚠️ Demo user already exists.</p>";
}

// Add some demo meals for today
$user_query = "SELECT id FROM users WHERE username = 'demo'";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

if ($user) {
    $user_id = $user['id'];
    $today = date('Y-m-d');
    
    // Check if demo meals already exist for today
    $check_meals = "SELECT COUNT(*) as meal_count FROM meals WHERE user_id = $user_id AND meal_date = '$today'";
    $check_result = mysqli_query($conn, $check_meals);
    $check_data = mysqli_fetch_assoc($check_result);
    
    if ($check_data['meal_count'] == 0) {
        // Add breakfast meal
        $breakfast_query = "INSERT INTO meals (user_id, meal_type, meal_date, meal_time, notes) 
                           VALUES ($user_id, 'breakfast', '$today', '08:00:00', 'Demo breakfast')";
        mysqli_query($conn, $breakfast_query);
        $breakfast_id = mysqli_insert_id($conn);
        
        // Add foods to breakfast
        mysqli_query($conn, "INSERT INTO meal_foods (meal_id, food_id, quantity) VALUES ($breakfast_id, 2, 1)"); // Banana
        mysqli_query($conn, "INSERT INTO meal_foods (meal_id, food_id, quantity) VALUES ($breakfast_id, 21, 1)"); // Oatmeal
        
        // Add lunch meal
        $lunch_query = "INSERT INTO meals (user_id, meal_type, meal_date, meal_time, notes) 
                       VALUES ($user_id, 'lunch', '$today', '12:30:00', 'Demo lunch')";
        mysqli_query($conn, $lunch_query);
        $lunch_id = mysqli_insert_id($conn);
        
        // Add foods to lunch
        mysqli_query($conn, "INSERT INTO meal_foods (meal_id, food_id, quantity) VALUES ($lunch_id, 11, 1.5)"); // Chicken
        mysqli_query($conn, "INSERT INTO meal_foods (meal_id, food_id, quantity) VALUES ($lunch_id, 16, 1)"); // Rice
        mysqli_query($conn, "INSERT INTO meal_foods (meal_id, food_id, quantity) VALUES ($lunch_id, 7, 1)"); // Broccoli
        
        echo "<p style='color: green;'>✅ Demo meals added for today!</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Demo meals already exist for today.</p>";
    }
    
    // Add demo goal
    $check_goal = "SELECT COUNT(*) as goal_count FROM goals WHERE user_id = $user_id";
    $goal_result = mysqli_query($conn, $check_goal);
    $goal_data = mysqli_fetch_assoc($goal_result);
    
    if ($goal_data['goal_count'] == 0) {
        $goal_query = "INSERT INTO goals (user_id, goal_type, target_calories, target_protein, target_carbs, target_fat, start_date, end_date, is_active) 
                      VALUES ($user_id, 'balanced_diet', 2000, 75, 250, 67, '$today', DATE_ADD('$today', INTERVAL 30 DAY), 1)";
        mysqli_query($conn, $goal_query);
        echo "<p style='color: green;'>✅ Demo goal added!</p>";
    }
}

echo "<hr>";
echo "<p><a href='index.php'>Go to Login Page</a> | <a href='dashboard.php'>Go to Dashboard</a></p>";
?>