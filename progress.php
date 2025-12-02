<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$today = date('Y-m-d');

// Date range for reports
$start_date = isset($_GET['start_date']) ? sanitize($_GET['start_date']) : date('Y-m-d', strtotime('-7 days'));
$end_date = isset($_GET['end_date']) ? sanitize($_GET['end_date']) : $today;

// Validate dates
if (strtotime($start_date) > strtotime($end_date)) {
    $start_date = date('Y-m-d', strtotime('-7 days'));
    $end_date = $today;
}

// Get daily nutrition data for the date range
$daily_query = "SELECT 
    m.meal_date,
    SUM(f.calories * mf.quantity) as total_calories,
    SUM(f.protein * mf.quantity) as total_protein,
    SUM(f.carbs * mf.quantity) as total_carbs,
    SUM(f.fat * mf.quantity) as total_fat,
    COUNT(DISTINCT m.id) as meal_count
    FROM meals m
    JOIN meal_foods mf ON m.id = mf.meal_id
    JOIN foods f ON mf.food_id = f.id
    WHERE m.user_id = $user_id 
    AND m.meal_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY m.meal_date
    ORDER BY m.meal_date";

$daily_result = mysqli_query($conn, $daily_query);

// Prepare chart data
$chart_labels = [];
$chart_calories = [];
$chart_protein = [];
$chart_carbs = [];
$chart_fat = [];

// Fill in missing dates
$current_date = $start_date;
while (strtotime($current_date) <= strtotime($end_date)) {
    $chart_labels[] = date('M j', strtotime($current_date));
    $chart_calories[] = 0;
    $chart_protein[] = 0;
    $chart_carbs[] = 0;
    $chart_fat[] = 0;
    
    // Check if we have data for this date
    mysqli_data_seek($daily_result, 0);
    while ($row = mysqli_fetch_assoc($daily_result)) {
        if ($row['meal_date'] == $current_date) {
            $last_key = count($chart_calories) - 1;
            $chart_calories[$last_key] = (float)$row['total_calories'];
            $chart_protein[$last_key] = (float)$row['total_protein'];
            $chart_carbs[$last_key] = (float)$row['total_carbs'];
            $chart_fat[$last_key] = (float)$row['total_fat'];
            break;
        }
    }
    
    $current_date = date('Y-m-d', strtotime($current_date . ' +1 day'));
}

// Get goal for comparison
$goal_query = "SELECT target_calories, target_protein, target_carbs, target_fat 
               FROM goals 
               WHERE user_id = $user_id AND is_active = 1 
               LIMIT 1";
$goal_result = mysqli_query($conn, $goal_query);
$goal = mysqli_fetch_assoc($goal_result);

// Calculate averages
$avg_calories = count($chart_calories) > 0 ? array_sum($chart_calories) / count($chart_calories) : 0;
$avg_protein = count($chart_protein) > 0 ? array_sum($chart_protein) / count($chart_protein) : 0;
$avg_carbs = count($chart_carbs) > 0 ? array_sum($chart_carbs) / count($chart_carbs) : 0;
$avg_fat = count($chart_fat) > 0 ? array_sum($chart_fat) / count($chart_fat) : 0;

// Get most consumed foods
$top_foods_query = "SELECT 
    f.name,
    SUM(mf.quantity) as total_quantity,
    SUM(f.calories * mf.quantity) as total_calories,
    COUNT(DISTINCT m.id) as times_consumed
    FROM meals m
    JOIN meal_foods mf ON m.id = mf.meal_id
    JOIN foods f ON mf.food_id = f.id
    WHERE m.user_id = $user_id 
    AND m.meal_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY f.id
    ORDER BY total_quantity DESC
    LIMIT 10";

$top_foods_result = mysqli_query($conn, $top_foods_query);

$title = 'Progress Reports - NutriMate';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3 mb-0">
            <i class="bi bi-graph-up"></i> Progress Reports
        </h1>
        <p class="text-muted">Track your nutrition progress over time</p>
    </div>
    <div class="col-md-4 text-end">
        <button class="btn btn-outline-primary" onclick="printReport()">
            <i class="bi bi-printer"></i> Print Report
        </button>
    </div>
</div>

<!-- Date Range Selector -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-4">
                <label for="start_date" class="form-label">Start Date</label>
                <input type="date" class="form-control" id="start_date" name="start_date" 
                       value="<?php echo $start_date; ?>" max="<?php echo $end_date; ?>">
            </div>
            <div class="col-md-4">
                <label for="end_date" class="form-label">End Date</label>
                <input type="date" class="form-control" id="end_date" name="end_date" 
                       value="<?php echo $end_date; ?>" min="<?php echo $start_date; ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-filter"></i> Update Range
                    </button>
                </div>
            </div>
        </form>
        
        <div class="mt-3">
            <div class="btn-group" role="group">
                <a href="?start_date=<?php echo date('Y-m-d', strtotime('-7 days')); ?>&end_date=<?php echo $today; ?>" 
                   class="btn btn-sm btn-outline-secondary <?php echo (strtotime($end_date) - strtotime($start_date)) == 6*86400 ? 'active' : ''; ?>">
                    Last 7 Days
                </a>
                <a href="?start_date=<?php echo date('Y-m-d', strtotime('-30 days')); ?>&end_date=<?php echo $today; ?>" 
                   class="btn btn-sm btn-outline-secondary <?php echo (strtotime($end_date) - strtotime($start_date)) == 29*86400 ? 'active' : ''; ?>">
                    Last 30 Days
                </a>
                <a href="?start_date=<?php echo date('Y-m-d', strtotime('-90 days')); ?>&end_date=<?php echo $today; ?>" 
                   class="btn btn-sm btn-outline-secondary <?php echo (strtotime($end_date) - strtotime($start_date)) == 89*86400 ? 'active' : ''; ?>">
                    Last 90 Days
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Summary Stats -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Avg Daily Calories</h6>
                <h2 class="mb-0"><?php echo round($avg_calories); ?></h2>
                <small class="text-muted">
                    <?php if ($goal): ?>
                        vs <?php echo $goal['target_calories']; ?> goal
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Avg Daily Protein</h6>
                <h2 class="mb-0"><?php echo round($avg_protein, 1); ?>g</h2>
                <small class="text-muted">
                    <?php if ($goal): ?>
                        vs <?php echo $goal['target_protein']; ?>g goal
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Avg Daily Carbs</h6>
                <h2 class="mb-0"><?php echo round($avg_carbs, 1); ?>g</h2>
                <small class="text-muted">
                    <?php if ($goal): ?>
                        vs <?php echo $goal['target_carbs']; ?>g goal
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card">
            <div class="card-body text-center">
                <h6 class="text-muted">Avg Daily Fat</h6>
                <h2 class="mb-0"><?php echo round($avg_fat, 1); ?>g</h2>
                <small class="text-muted">
                    <?php if ($goal): ?>
                        vs <?php echo $goal['target_fat']; ?>g goal
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Daily Calorie Intake</h5>
            </div>
            <div class="card-body">
                <canvas id="calorieChart" height="250"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Macronutrient Distribution</h5>
            </div>
            <div class="card-body">
                <canvas id="macroChart" height="250"></canvas>
                <div class="mt-3 text-center">
                    <?php
                    $total_macros = $avg_protein + $avg_carbs + $avg_fat;
                    if ($total_macros > 0):
                    ?>
                        <small class="text-muted">
                            Protein: <?php echo round(($avg_protein / $total_macros) * 100); ?>% |
                            Carbs: <?php echo round(($avg_carbs / $total_macros) * 100); ?>% |
                            Fat: <?php echo round(($avg_fat / $total_macros) * 100); ?>%
                        </small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detailed Data -->
<div class="row">
    <!-- Most Consumed Foods -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-trophy"></i> Most Consumed Foods</h5>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($top_foods_result) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Food</th>
                                    <th>Times</th>
                                    <th>Total Quantity</th>
                                    <th>Calories</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($food = mysqli_fetch_assoc($top_foods_result)): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($food['name']); ?></td>
                                        <td><?php echo $food['times_consumed']; ?></td>
                                        <td><?php echo round($food['total_quantity'], 1); ?></td>
                                        <td><?php echo round($food['total_calories']); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-3">No food data for this period.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Daily Breakdown -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calendar-week"></i> Daily Breakdown</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Calories</th>
                                <th>Protein</th>
                                <th>Carbs</th>
                                <th>Fat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            // Reset daily result pointer
                            mysqli_data_seek($daily_result, 0);
                            while ($daily = mysqli_fetch_assoc($daily_result)):
                            ?>
                                <tr>
                                    <td><?php echo date('M j', strtotime($daily['meal_date'])); ?></td>
                                    <td><?php echo round($daily['total_calories']); ?></td>
                                    <td><?php echo round($daily['total_protein'], 1); ?>g</td>
                                    <td><?php echo round($daily['total_carbs'], 1); ?>g</td>
                                    <td><?php echo round($daily['total_fat'], 1); ?>g</td>
                                </tr>
                            <?php endwhile; ?>
                            
                            <?php if (mysqli_num_rows($daily_result) == 0): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted">
                                        No data for this period.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Export Options -->
                <div class="mt-3">
                    <button class="btn btn-sm btn-outline-secondary" onclick="exportData('csv')">
                        <i class="bi bi-download"></i> Export CSV
                    </button>
                    <button class="btn btn-sm btn-outline-secondary" onclick="exportData('json')">
                        <i class="bi bi-download"></i> Export JSON
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Initialize charts
document.addEventListener('DOMContentLoaded', function() {
    // Calorie Chart
    const calorieCtx = document.getElementById('calorieChart');
    new Chart(calorieCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($chart_labels); ?>,
            datasets: [{
                label: 'Calories',
                data: <?php echo json_encode($chart_calories); ?>,
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                fill: true,
                tension: 0.4
            }<?php if ($goal): ?>, {
                label: 'Goal',
                data: Array(<?php echo count($chart_labels); ?>).fill(<?php echo $goal['target_calories']; ?>),
                borderColor: '#dc3545',
                borderDash: [5, 5],
                fill: false
            }<?php endif; ?>]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                }
            },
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
    
    // Macro Chart
    const macroCtx = document.getElementById('macroChart');
    new Chart(macroCtx, {
        type: 'doughnut',
        data: {
            labels: ['Protein', 'Carbs', 'Fat'],
            datasets: [{
                data: [
                    <?php echo round($avg_protein, 1); ?>,
                    <?php echo round($avg_carbs, 1); ?>,
                    <?php echo round($avg_fat, 1); ?>
                ],
                backgroundColor: [
                    '#007bff',
                    '#28a745',
                    '#ffc107'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                }
            }
        }
    });
});

// Export data
function exportData(format) {
    const data = {
        start_date: '<?php echo $start_date; ?>',
        end_date: '<?php echo $end_date; ?>',
        daily_data: [
            <?php
            mysqli_data_seek($daily_result, 0);
            $first = true;
            while ($daily = mysqli_fetch_assoc($daily_result)) {
                if (!$first) echo ',';
                echo json_encode($daily);
                $first = false;
            }
            ?>
        ]
    };
    
    if (format === 'csv') {
        // Convert to CSV
        let csv = 'Date,Calories,Protein (g),Carbs (g),Fat (g)\n';
        <?php
        mysqli_data_seek($daily_result, 0);
        while ($daily = mysqli_fetch_assoc($daily_result)) {
            echo "csv += '" . $daily['meal_date'] . "," . 
                 round($daily['total_calories']) . "," . 
                 round($daily['total_protein'], 1) . "," . 
                 round($daily['total_carbs'], 1) . "," . 
                 round($daily['total_fat'], 1) . "\\n';\n";
        }
        ?>
        
        // Download CSV
        const blob = new Blob([csv], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'nutrimate-report-<?php echo $start_date; ?>-to-<?php echo $end_date; ?>.csv';
        a.click();
    } else {
        // Download JSON
        const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'nutrimate-report-<?php echo $start_date; ?>-to-<?php echo $end_date; ?>.json';
        a.click();
    }
}

// Print report
function printReport() {
    window.print();
}
</script>

<?php include 'includes/footer.php'; ?>