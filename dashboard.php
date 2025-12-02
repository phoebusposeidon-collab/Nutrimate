<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Get user info
$user_query = "SELECT * FROM users WHERE id = $user_id";
$user_result = mysqli_query($conn, $user_query);
$user = mysqli_fetch_assoc($user_result);

// Get today's meals
$meal_query = "SELECT m.*, 
               SUM(f.calories * mf.quantity) as total_calories,
               SUM(f.protein * mf.quantity) as total_protein,
               SUM(f.carbs * mf.quantity) as total_carbs,
               SUM(f.fat * mf.quantity) as total_fat
               FROM meals m
               LEFT JOIN meal_foods mf ON m.id = mf.meal_id
               LEFT JOIN foods f ON mf.food_id = f.id
               WHERE m.user_id = $user_id AND m.meal_date = '$today'
               GROUP BY m.id
               ORDER BY m.meal_time ASC";
$meal_result = mysqli_query($conn, $meal_query);

// Calculate today's totals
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

// Get active goal
$goal_query = "SELECT * FROM goals WHERE user_id = $user_id AND is_active = 1 LIMIT 1";
$goal_result = mysqli_query($conn, $goal_query);
$goal = mysqli_fetch_assoc($goal_result);

// Get water intake for today
$water_query = "SELECT SUM(amount_ml) as total_water FROM water_intake 
                WHERE user_id = $user_id AND intake_date = '$today'";
$water_result = mysqli_query($conn, $water_query);
$water_data = mysqli_fetch_assoc($water_result);
$water_today = $water_data['total_water'] ?? 0;

// Get weekly summary
$weekly_query = "SELECT 
    meal_date,
    SUM(f.calories * mf.quantity) as daily_calories
    FROM meals m
    JOIN meal_foods mf ON m.id = mf.meal_id
    JOIN foods f ON mf.food_id = f.id
    WHERE m.user_id = $user_id 
    AND m.meal_date >= DATE_SUB('$today', INTERVAL 6 DAY)
    GROUP BY m.meal_date
    ORDER BY m.meal_date ASC";
$weekly_result = mysqli_query($conn, $weekly_query);

$weekly_labels = [];
$weekly_calories = [];
while ($row = mysqli_fetch_assoc($weekly_result)) {
    $weekly_labels[] = date('D', strtotime($row['meal_date']));
    $weekly_calories[] = $row['daily_calories'] ?? 0;
}

// Fill missing days
$full_week_labels = [];
$full_week_calories = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_label = date('D', strtotime($date));
    $full_week_labels[] = $day_label;
    
    $found = false;
    mysqli_data_seek($weekly_result, 0);
    while ($row = mysqli_fetch_assoc($weekly_result)) {
        if ($row['meal_date'] == $date) {
            $full_week_calories[] = $row['daily_calories'];
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $full_week_calories[] = 0;
    }
}

$title = 'Dashboard - NutriMate';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3 mb-0">Welcome back, <?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?>!</h1>
        <p class="text-muted"><?php echo date('l, F j, Y'); ?></p>
    </div>
    <div class="col-md-4 text-end">
        <a href="add_meal.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Meal
        </a>
        <a href="foods.php" class="btn btn-outline-secondary">
            <i class="bi bi-basket"></i> Browse Foods
        </a>
    </div>
</div>

<!-- Stats Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card text-white bg-primary">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-fire"></i> Calories Today</h6>
                <h2 class="mb-0"><?php echo number_format($today_totals['calories'] ?? 0); ?></h2>
                <small>
                    <?php if ($goal): ?>
                        of <?php echo $goal['target_calories']; ?> goal
                        (<?php echo $goal['target_calories'] > 0 ? round(($today_totals['calories'] / $goal['target_calories']) * 100) : 0; ?>%)
                    <?php else: ?>
                        <a href="goals.php">Set a goal</a>
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-info">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-droplet"></i> Water Today</h6>
                <h2 class="mb-0"><?php echo number_format($water_today); ?> ml</h2>
                <small>of 2000 ml goal (<?php echo round(($water_today / 2000) * 100); ?>%)</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-success">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-egg-fried"></i> Meals Today</h6>
                <h2 class="mb-0"><?php echo mysqli_num_rows($meal_result); ?></h2>
                <small>Breakfast, Lunch, Dinner, Snacks</small>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card text-white bg-warning">
            <div class="card-body">
                <h6 class="card-title"><i class="bi bi-bullseye"></i> Active Goal</h6>
                <h2 class="mb-0">
                    <?php 
                    if ($goal) {
                        echo ucfirst(str_replace('_', ' ', $goal['goal_type']));
                    } else {
                        echo 'None';
                    }
                    ?>
                </h2>
                <small>
                    <?php if ($goal): ?>
                        <?php echo $goal['target_calories']; ?> calories/day
                    <?php else: ?>
                        <a href="goals.php" class="text-white">Set a goal</a>
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Today's Meals -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-egg-fried"></i> Today's Meals</h5>
                <a href="add_meal.php" class="btn btn-sm btn-primary">Add Meal</a>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($meal_result) > 0): ?>
                    <div class="list-group">
                        <?php while ($meal = mysqli_fetch_assoc($meal_result)): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <span class="badge <?php echo $meal['meal_type'] . '-badge'; ?>">
                                            <?php echo ucfirst($meal['meal_type']); ?>
                                        </span>
                                        <?php if ($meal['meal_time']): ?>
                                            <small class="text-muted ms-2">
                                                <?php echo date('g:i A', strtotime($meal['meal_time'])); ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <strong><?php echo number_format($meal['total_calories'] ?? 0); ?> cal</strong>
                                    </div>
                                </div>
                                <?php if ($meal['notes']): ?>
                                    <p class="mb-0 mt-2"><small><?php echo htmlspecialchars($meal['notes']); ?></small></p>
                                <?php endif; ?>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-egg-fried display-4 text-muted"></i>
                        <p class="mt-3">No meals logged today.</p>
                        <a href="add_meal.php" class="btn btn-primary">Log Your First Meal</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Nutrition Summary -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Today's Nutrition</h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-3">
                        <div class="nutrition-label">
                            <h6>Protein</h6>
                            <h4><?php echo number_format($today_totals['protein'] ?? 0, 1); ?>g</h4>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="nutrition-label bg-success">
                            <h6>Carbs</h6>
                            <h4><?php echo number_format($today_totals['carbs'] ?? 0, 1); ?>g</h4>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="nutrition-label bg-warning">
                            <h6>Fat</h6>
                            <h4><?php echo number_format($today_totals['fat'] ?? 0, 1); ?>g</h4>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="nutrition-label bg-info">
                            <h6>Calories</h6>
                            <h4><?php echo number_format($today_totals['calories'] ?? 0); ?></h4>
                        </div>
                    </div>
                </div>
                
                <!-- Calorie Progress -->
                <?php if ($goal): ?>
                <div class="mt-4">
                    <h6>Calorie Progress</h6>
                    <div class="progress calorie-progress" style="height: 20px;">
                        <div class="progress-bar" role="progressbar" 
                             style="width: <?php echo min(($today_totals['calories'] / $goal['target_calories']) * 100, 100); ?>%">
                            <?php echo round(($today_totals['calories'] / $goal['target_calories']) * 100); ?>%
                        </div>
                    </div>
                    <small class="text-muted">
                        <?php echo number_format($today_totals['calories'] ?? 0); ?> / <?php echo $goal['target_calories']; ?> calories
                    </small>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Charts and Water Tracking -->
    <div class="col-md-6">
        <!-- Weekly Calories Chart -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Weekly Calorie Intake</h5>
            </div>
            <div class="card-body">
                <canvas id="weeklyChart" height="200"></canvas>
            </div>
        </div>
        
        <!-- Water Tracking -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-droplet"></i> Water Intake Tracker</h5>
            </div>
            <div class="card-body">
                <div class="text-center mb-4">
                    <div class="water-glass mx-auto mb-3">
                        <div class="water-fill" style="height: <?php echo ($water_today / 2000) * 100; ?>%"></div>
                    </div>
                    <h3><?php echo number_format($water_today); ?> / 2000 ml</h3>
                    <p class="text-muted"><?php echo round(($water_today / 2000) * 100); ?>% of daily goal</p>
                </div>
                
                <div class="row">
                    <div class="col-3">
                        <button class="btn btn-outline-info w-100" onclick="addWater(250)">
                            +250 ml
                        </button>
                    </div>
                    <div class="col-3">
                        <button class="btn btn-outline-info w-100" onclick="addWater(500)">
                            +500 ml
                        </button>
                    </div>
                    <div class="col-3">
                        <button class="btn btn-outline-info w-100" onclick="addWater(1000)">
                            +1000 ml
                        </button>
                    </div>
                    <div class="col-3">
                        <button class="btn btn-outline-danger w-100" onclick="resetWater()">
                            Reset
                        </button>
                    </div>
                </div>
                
                <form method="POST" action="save_water.php" class="mt-3" id="waterForm">
                    <input type="hidden" name="amount_ml" id="waterAmount" value="<?php echo $water_today; ?>">
                    <button type="submit" class="btn btn-info w-100">
                        <i class="bi bi-save"></i> Save Water Intake
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-6">
                        <a href="add_meal.php?type=breakfast" class="btn btn-outline-primary w-100">
                            <i class="bi bi-sun"></i> Breakfast
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="add_meal.php?type=lunch" class="btn btn-outline-success w-100">
                            <i class="bi bi-sun"></i> Lunch
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="add_meal.php?type=dinner" class="btn btn-outline-warning w-100">
                            <i class="bi bi-moon"></i> Dinner
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="add_meal.php?type=snack" class="btn btn-outline-info w-100">
                            <i class="bi bi-cup"></i> Snack
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize weekly chart
const weeklyCtx = document.getElementById('weeklyChart');
new Chart(weeklyCtx, {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($full_week_labels); ?>,
        datasets: [{
            label: 'Calories',
            data: <?php echo json_encode($full_week_calories); ?>,
            backgroundColor: 'rgba(40, 167, 69, 0.7)',
            borderColor: 'rgba(40, 167, 69, 1)',
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true,
                title: {
                    display: true,
                    text: 'Calories'
                }
            }
        }
    }
});

// Water tracking functions
function addWater(amount) {
    const current = parseInt(document.getElementById('waterAmount').value);
    const newAmount = current + amount;
    document.getElementById('waterAmount').value = newAmount;
    
    // Update display
    document.querySelector('.water-fill').style.height = (newAmount / 2000) * 100 + '%';
    document.querySelector('.water-glass + h3').textContent = newAmount + ' / 2000 ml';
    document.querySelector('.water-glass + h3 + p').textContent = 
        Math.round((newAmount / 2000) * 100) + '% of daily goal';
}

function resetWater() {
    if (confirm('Reset water intake to 0?')) {
        document.getElementById('waterAmount').value = 0;
        document.querySelector('.water-fill').style.height = '0%';
        document.querySelector('.water-glass + h3').textContent = '0 / 2000 ml';
        document.querySelector('.water-glass + h3 + p').textContent = '0% of daily goal';
    }
}
</script>

<?php include 'includes/footer.php'; ?>