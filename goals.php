<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get user info for BMR/TDEE calculation
$user_query = "SELECT weight, height, age, gender, activity_level FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user_data = mysqli_fetch_assoc($user_result);

// Calculate suggested calories if user has complete profile
$suggested_calories = 2000; // Default
if ($user_data['weight'] && $user_data['height'] && $user_data['age'] && $user_data['gender'] && $user_data['activity_level']) {
    $bmr = calculateBMR($user_data['weight'], $user_data['height'], $user_data['age'], $user_data['gender']);
    $tdee = calculateTDEE($bmr, $user_data['activity_level']);
    $suggested_calories = round($tdee);
}

// Handle goal creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['set_goal'])) {
        $goal_type = sanitize($_POST['goal_type']);
        $target_calories = (int)$_POST['target_calories'];
        $target_protein = (int)$_POST['target_protein'];
        $target_carbs = (int)$_POST['target_carbs'];
        $target_fat = (int)$_POST['target_fat'];
        $start_date = sanitize($_POST['start_date']);
        $end_date = sanitize($_POST['end_date']);
        
        // Deactivate all existing goals first
        $deactivate_query = "UPDATE goals SET is_active = 0 WHERE user_id = $user_id";
        mysqli_query($conn, $deactivate_query);
        
        // Insert new goal
        $insert_query = "INSERT INTO goals (user_id, goal_type, target_calories, target_protein, target_carbs, target_fat, start_date, end_date, is_active) 
                         VALUES ('$user_id', '$goal_type', '$target_calories', '$target_protein', '$target_carbs', '$target_fat', '$start_date', '$end_date', 1)";
        
        if (mysqli_query($conn, $insert_query)) {
            $success = "Goal set successfully!";
        } else {
            $error = "Failed to set goal: " . mysqli_error($conn);
        }
    } elseif (isset($_POST['delete_goal'])) {
        $goal_id = (int)$_POST['goal_id'];
        $delete_query = "DELETE FROM goals WHERE id = $goal_id AND user_id = $user_id";
        
        if (mysqli_query($conn, $delete_query)) {
            $success = "Goal deleted successfully!";
        } else {
            $error = "Failed to delete goal.";
        }
    }
}

// Get user's goals (active and historical)
$goals_query = "SELECT * FROM goals WHERE user_id = $user_id ORDER BY is_active DESC, start_date DESC";
$goals_result = mysqli_query($conn, $goals_query);

// Get active goal
$active_goal_query = "SELECT * FROM goals WHERE user_id = $user_id AND is_active = 1 LIMIT 1";
$active_goal_result = mysqli_query($conn, $active_goal_query);
$active_goal = mysqli_fetch_assoc($active_goal_result);

$title = 'Goals - NutriMate';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3 mb-0">
            <i class="bi bi-bullseye"></i> Goals
        </h1>
        <p class="text-muted">Set and track your nutrition goals</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="row">
    <!-- Set New Goal Form -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Set New Goal</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="goal_type" class="form-label">Goal Type</label>
                        <select class="form-select" id="goal_type" name="goal_type" required onchange="updateGoalSuggestions()">
                            <option value="weight_loss">Weight Loss</option>
                            <option value="weight_gain">Weight Gain</option>
                            <option value="maintenance" selected>Weight Maintenance</option>
                            <option value="muscle_gain">Muscle Gain</option>
                            <option value="balanced_diet">Balanced Diet</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="target_calories" class="form-label">Daily Calorie Target</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="target_calories" name="target_calories" 
                                   value="<?php echo $suggested_calories; ?>" min="1000" max="5000" step="50" required>
                            <span class="input-group-text">calories</span>
                        </div>
                        <small class="text-muted">
                            Suggested: 
                            <span id="suggested-calories"><?php echo $suggested_calories; ?></span> calories
                            <?php if ($user_data['weight'] && $user_data['height'] && $user_data['age']): ?>
                                (based on your profile)
                            <?php else: ?>
                                <a href="profile.php">Complete your profile</a> for personalized suggestions
                            <?php endif; ?>
                        </small>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="target_protein" class="form-label">Protein (g/day)</label>
                            <input type="number" class="form-control" id="target_protein" name="target_protein" 
                                   value="50" min="10" max="300" step="5">
                        </div>
                        <div class="col-md-6">
                            <label for="target_carbs" class="form-label">Carbs (g/day)</label>
                            <input type="number" class="form-control" id="target_carbs" name="target_carbs" 
                                   value="250" min="50" max="500" step="5">
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="target_fat" class="form-label">Fat (g/day)</label>
                            <input type="number" class="form-control" id="target_fat" name="target_fat" 
                                   value="70" min="20" max="150" step="5">
                        </div>
                        <div class="col-md-6">
                            <label for="goal_duration" class="form-label">Goal Duration (weeks)</label>
                            <select class="form-select" id="goal_duration" name="goal_duration" onchange="updateEndDate()">
                                <option value="1">1 week</option>
                                <option value="2">2 weeks</option>
                                <option value="4" selected>4 weeks</option>
                                <option value="8">8 weeks</option>
                                <option value="12">12 weeks</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo date('Y-m-d', strtotime('+4 weeks')); ?>" required>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="set_goal" class="btn btn-primary">
                            <i class="bi bi-check-circle"></i> Set Goal
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Goal Recommendations -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightbulb"></i> Goal Recommendations</h5>
            </div>
            <div class="card-body">
                <div class="accordion" id="goalAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne">
                                Weight Loss
                            </button>
                        </h2>
                        <div id="collapseOne" class="accordion-collapse collapse show" data-bs-parent="#goalAccordion">
                            <div class="accordion-body">
                                <p><strong>Calories:</strong> 500-1000 deficit per day</p>
                                <p><strong>Macros:</strong> High protein (30%), moderate carbs (40%), low fat (30%)</p>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="setGoalType('weight_loss')">
                                    Use This Template
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo">
                                Muscle Gain
                            </button>
                        </h2>
                        <div id="collapseTwo" class="accordion-collapse collapse" data-bs-parent="#goalAccordion">
                            <div class="accordion-body">
                                <p><strong>Calories:</strong> 250-500 surplus per day</p>
                                <p><strong>Macros:</strong> High protein (40%), high carbs (40%), moderate fat (20%)</p>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="setGoalType('muscle_gain')">
                                    Use This Template
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Current and Previous Goals -->
    <div class="col-md-6">
        <!-- Active Goal -->
        <?php if ($active_goal): ?>
        <div class="card mb-4">
            <div class="card-header bg-success text-white">
                <h5 class="mb-0"><i class="bi bi-star"></i> Active Goal</h5>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h4 class="mb-1"><?php echo ucfirst(str_replace('_', ' ', $active_goal['goal_type'])); ?></h4>
                        <small class="text-muted">
                            <?php echo date('M j, Y', strtotime($active_goal['start_date'])); ?> - 
                            <?php echo date('M j, Y', strtotime($active_goal['end_date'])); ?>
                            (<?php echo round((strtotime($active_goal['end_date']) - time()) / (60 * 60 * 24)); ?> days left)
                        </small>
                    </div>
                    <form method="POST" action="" style="display: inline;">
                        <input type="hidden" name="goal_id" value="<?php echo $active_goal['id']; ?>">
                        <button type="submit" name="delete_goal" class="btn btn-sm btn-outline-danger" 
                                onclick="return confirm('Delete this goal?')">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                </div>
                
                <div class="progress mb-3" style="height: 25px;">
                    <?php
                    $days_total = (strtotime($active_goal['end_date']) - strtotime($active_goal['start_date'])) / (60 * 60 * 24);
                    $days_passed = (time() - strtotime($active_goal['start_date'])) / (60 * 60 * 24);
                    $progress = min(max($days_passed / $days_total * 100, 0), 100);
                    ?>
                    <div class="progress-bar bg-success" role="progressbar" 
                         style="width: <?php echo $progress; ?>%">
                        <?php echo round($progress); ?>% Complete
                    </div>
                </div>
                
                <div class="row text-center">
                    <div class="col-3">
                        <div class="p-2 border rounded">
                            <h6 class="mb-1">Calories</h6>
                            <h4 class="mb-0"><?php echo $active_goal['target_calories']; ?></h4>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded">
                            <h6 class="mb-1">Protein</h6>
                            <h4 class="mb-0"><?php echo $active_goal['target_protein']; ?>g</h4>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded">
                            <h6 class="mb-1">Carbs</h6>
                            <h4 class="mb-0"><?php echo $active_goal['target_carbs']; ?>g</h4>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded">
                            <h6 class="mb-1">Fat</h6>
                            <h4 class="mb-0"><?php echo $active_goal['target_fat']; ?>g</h4>
                        </div>
                    </div>
                </div>
                
                <!-- Today's Progress -->
                <?php
                $today = date('Y-m-d');
                $today_totals_query = "SELECT 
                    SUM(f.calories * mf.quantity) as calories,
                    SUM(f.protein * mf.quantity) as protein,
                    SUM(f.carbs * mf.quantity) as carbs,
                    SUM(f.fat * mf.quantity) as fat
                    FROM meals m
                    JOIN meal_foods mf ON m.id = mf.meal_id
                    JOIN foods f ON mf.food_id = f.id
                    WHERE m.user_id = $user_id AND m.meal_date = '$today'";
                $today_totals_result = mysqli_query($conn, $today_totals_query);
                $today_totals = mysqli_fetch_assoc($today_totals_result);
                ?>
                
                <div class="mt-4">
                    <h6>Today's Progress</h6>
                    <div class="row">
                        <div class="col-6">
                            <small>Calories:</small>
                            <div class="progress mb-2">
                                <div class="progress-bar" role="progressbar" 
                                     style="width: <?php echo min(($today_totals['calories'] / $active_goal['target_calories']) * 100, 100); ?>%">
                                    <?php echo round($today_totals['calories'] ?? 0); ?> / <?php echo $active_goal['target_calories']; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <small>Protein:</small>
                            <div class="progress mb-2">
                                <div class="progress-bar bg-primary" role="progressbar" 
                                     style="width: <?php echo min(($today_totals['protein'] / $active_goal['target_protein']) * 100, 100); ?>%">
                                    <?php echo round($today_totals['protein'] ?? 0, 1); ?> / <?php echo $active_goal['target_protein']; ?>g
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="card mb-4">
            <div class="card-body text-center py-5">
                <i class="bi bi-bullseye display-4 text-muted"></i>
                <h4 class="mt-3">No Active Goal</h4>
                <p class="text-muted">Set your first goal to start tracking progress!</p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Previous Goals -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Goal History</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($goals_result) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php while ($goal = mysqli_fetch_assoc($goals_result)): 
                            if (!$goal['is_active']): // Skip active goal as it's already displayed ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-1"><?php echo ucfirst(str_replace('_', ' ', $goal['goal_type'])); ?></h6>
                                        <small class="text-muted">
                                            <?php echo date('M j, Y', strtotime($goal['start_date'])); ?> - 
                                            <?php echo date('M j, Y', strtotime($goal['end_date'])); ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <strong><?php echo $goal['target_calories']; ?> cal/day</strong><br>
                                        <small class="text-muted">Completed</small>
                                    </div>
                                </div>
                            </div>
                            <?php endif;
                        endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-3">No previous goals found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Update end date based on duration
function updateEndDate() {
    const duration = parseInt(document.getElementById('goal_duration').value);
    const startDate = new Date(document.getElementById('start_date').value);
    const endDate = new Date(startDate);
    endDate.setDate(endDate.getDate() + (duration * 7)); // weeks to days
    
    // Format date as YYYY-MM-DD
    const formattedDate = endDate.toISOString().split('T')[0];
    document.getElementById('end_date').value = formattedDate;
}

// Update start date when changed
document.getElementById('start_date').addEventListener('change', updateEndDate);

// Set goal type from template
function setGoalType(type) {
    document.getElementById('goal_type').value = type;
    updateGoalSuggestions();
}

// Update calorie and macro suggestions based on goal type
function updateGoalSuggestions() {
    const goalType = document.getElementById('goal_type').value;
    const suggestedCalories = <?php echo $suggested_calories; ?>;
    
    let targetCalories, protein, carbs, fat;
    
    switch(goalType) {
        case 'weight_loss':
            targetCalories = suggestedCalories - 500;
            protein = Math.round(targetCalories * 0.3 / 4); // 30% of calories, 4 cal/g
            carbs = Math.round(targetCalories * 0.4 / 4);   // 40% of calories, 4 cal/g
            fat = Math.round(targetCalories * 0.3 / 9);     // 30% of calories, 9 cal/g
            break;
        case 'weight_gain':
            targetCalories = suggestedCalories + 500;
            protein = Math.round(targetCalories * 0.25 / 4);
            carbs = Math.round(targetCalories * 0.5 / 4);
            fat = Math.round(targetCalories * 0.25 / 9);
            break;
        case 'muscle_gain':
            targetCalories = suggestedCalories + 250;
            protein = Math.round(targetCalories * 0.4 / 4);
            carbs = Math.round(targetCalories * 0.4 / 4);
            fat = Math.round(targetCalories * 0.2 / 9);
            break;
        case 'balanced_diet':
            targetCalories = suggestedCalories;
            protein = Math.round(targetCalories * 0.3 / 4);
            carbs = Math.round(targetCalories * 0.4 / 4);
            fat = Math.round(targetCalories * 0.3 / 9);
            break;
        default: // maintenance
            targetCalories = suggestedCalories;
            protein = 50;
            carbs = 250;
            fat = 70;
    }
    
    // Update form fields
    document.getElementById('target_calories').value = targetCalories;
    document.getElementById('target_protein').value = protein;
    document.getElementById('target_carbs').value = carbs;
    document.getElementById('target_fat').value = fat;
    document.getElementById('suggested-calories').textContent = targetCalories;
}

// Initialize goal suggestions
updateGoalSuggestions();
</script>

<?php include 'includes/footer.php'; ?>