<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount_ml = (int)$_POST['amount_ml'];
    $intake_date = date('Y-m-d');
    
    if ($amount_ml > 0) {
        // Check if user already has water intake for today
        $check_query = "SELECT id FROM water_intake WHERE user_id = $user_id AND intake_date = '$intake_date'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing record
            $update_query = "UPDATE water_intake SET amount_ml = $amount_ml WHERE user_id = $user_id AND intake_date = '$intake_date'";
            mysqli_query($conn, $update_query);
        } else {
            // Insert new record
            $insert_query = "INSERT INTO water_intake (user_id, intake_date, amount_ml) VALUES ('$user_id', '$intake_date', $amount_ml)";
            mysqli_query($conn, $insert_query);
        }
        
        $_SESSION['water_saved'] = true;
    }
}

// Redirect back to dashboard
header('Location: dashboard.php');
exit();
?>