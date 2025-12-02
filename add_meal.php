<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get meal type from URL if specified
$meal_type = isset($_GET['type']) ? sanitize($_GET['type']) : 'breakfast';
$meal_types = ['breakfast', 'lunch', 'dinner', 'snack'];

// Validate meal type
if (!in_array($meal_type, $meal_types)) {
    $meal_type = 'breakfast';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_meal'])) {
    $meal_type = sanitize($_POST['meal_type']);
    $meal_date = sanitize($_POST['meal_date']);
    $meal_time = sanitize($_POST['meal_time']);
    $notes = sanitize($_POST['notes']);
    $foods = $_POST['foods'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    
    if (empty($meal_date)) {
        $error = "Please select a date!";
    } elseif (empty($foods)) {
        $error = "Please add at least one food item!";
    } else {
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
            // Insert meal
            $meal_query = "INSERT INTO meals (user_id, meal_type, meal_date, meal_time, notes) 
                           VALUES ('$user_id', '$meal_type', '$meal_date', '$meal_time', '$notes')";
            
            if (mysqli_query($conn, $meal_query)) {
                $meal_id = mysqli_insert_id($conn);
                
                // Insert meal foods
                $total_calories = 0;
                for ($i = 0; $i < count($foods); $i++) {
                    $food_id = (int)$foods[$i];
                    $quantity = (float)$quantities[$i];
                    
                    if ($food_id > 0 && $quantity > 0) {
                        $meal_food_query = "INSERT INTO meal_foods (meal_id, food_id, quantity) 
                                            VALUES ('$meal_id', '$food_id', '$quantity')";
                        mysqli_query($conn, $meal_food_query);
                        
                        // Get food calories for total
                        $cal_query = "SELECT calories FROM foods WHERE id = '$food_id'";
                        $cal_result = mysqli_query($conn, $cal_query);
                        $cal_data = mysqli_fetch_assoc($cal_result);
                        $total_calories += $cal_data['calories'] * $quantity;
                    }
                }
                
                mysqli_commit($conn);
                $success = "Meal logged successfully! Total: " . round($total_calories) . " calories";
                
                // Clear form data
                $meal_type = 'breakfast';
                $meal_date = date('Y-m-d');
                $meal_time = date('H:i');
                $notes = '';
            } else {
                throw new Exception("Failed to save meal!");
            }
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}

// Get foods for selection
$food_query = "SELECT * FROM foods ORDER BY category, name";
$food_result = mysqli_query($conn, $food_query);

$title = 'Add Meal - NutriMate';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3 mb-0">
            <i class="bi bi-plus-circle"></i> Add Meal
        </h1>
        <p class="text-muted">Log what you ate for <?php echo ucfirst($meal_type); ?></p>
    </div>
    <div class="col-md-4 text-end">
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="row">
    <!-- Meal Form -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-pencil"></i> Meal Details</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="meal_type" class="form-label">Meal Type</label>
                        <select class="form-select" id="meal_type" name="meal_type" required>
                            <option value="breakfast" <?php echo $meal_type == 'breakfast' ? 'selected' : ''; ?>>Breakfast</option>
                            <option value="lunch" <?php echo $meal_type == 'lunch' ? 'selected' : ''; ?>>Lunch</option>
                            <option value="dinner" <?php echo $meal_type == 'dinner' ? 'selected' : ''; ?>>Dinner</option>
                            <option value="snack" <?php echo $meal_type == 'snack' ? 'selected' : ''; ?>>Snack</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="meal_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="meal_date" name="meal_date" 
                                   value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="meal_time" class="form-label">Time</label>
                            <input type="time" class="form-control" id="meal_time" name="meal_time" 
                                   value="<?php echo date('H:i'); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes (Optional)</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" 
                                  placeholder="Any additional notes about this meal..."><?php echo htmlspecialchars($notes ?? ''); ?></textarea>
                    </div>
                    
                    <!-- Selected Foods (will be populated by JavaScript) -->
                    <div class="mb-3">
                        <label class="form-label">Selected Foods</label>
                        <div id="selected-foods-container">
                            <div class="alert alert-info" id="no-foods-alert">
                                <i class="bi bi-info-circle"></i> No foods selected yet. Search and add foods below.
                            </div>
                            <div id="selected-foods-list"></div>
                        </div>
                    </div>
                    
                    <!-- Hidden inputs for selected foods -->
                    <div id="foods-inputs"></div>
                    
                    <div class="d-grid">
                        <button type="submit" name="save_meal" class="btn btn-primary btn-lg">
                            <i class="bi bi-save"></i> Save Meal
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Nutrition Summary -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Nutrition Summary</h5>
            </div>
            <div class="card-body">
                <div class="row text-center" id="nutrition-summary">
                    <div class="col-6 mb-3">
                        <div class="p-3 border rounded">
                            <h6 class="text-muted">Total Calories</h6>
                            <h3 class="mb-0" id="total-calories">0</h3>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="p-3 border rounded">
                            <h6 class="text-muted">Total Protein</h6>
                            <h3 class="mb-0" id="total-protein">0g</h3>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 border rounded">
                            <h6 class="text-muted">Total Carbs</h6>
                            <h3 class="mb-0" id="total-carbs">0g</h3>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 border rounded">
                            <h6 class="text-muted">Total Fat</h6>
                            <h3 class="mb-0" id="total-fat">0g</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Food Search and Selection -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-search"></i> Search and Add Foods</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="food-search" 
                           placeholder="Search for foods (by name or category)">
                </div>
                
                <div class="mb-3">
                    <div class="btn-group w-100" role="group">
                        <button type="button" class="btn btn-outline-secondary active" data-filter="all">All</button>
                        <button type="button" class="btn btn-outline-secondary" data-filter="Fruits">Fruits</button>
                        <button type="button" class="btn btn-outline-secondary" data-filter="Vegetables">Vegetables</button>
                        <button type="button" class="btn btn-outline-secondary" data-filter="Protein">Protein</button>
                        <button type="button" class="btn btn-outline-secondary" data-filter="Grains">Grains</button>
                    </div>
                </div>
                
                <div class="food-list" style="max-height: 500px; overflow-y: auto;">
                    <div class="row" id="food-grid">
                        <?php while ($food = mysqli_fetch_assoc($food_result)): ?>
                            <div class="col-md-6 mb-3 food-card" 
                                 data-name="<?php echo strtolower($food['name']); ?>"
                                 data-category="<?php echo $food['category']; ?>"
                                 data-calories="<?php echo $food['calories']; ?>"
                                 data-protein="<?php echo $food['protein']; ?>"
                                 data-carbs="<?php echo $food['carbs']; ?>"
                                 data-fat="<?php echo $food['fat']; ?>">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($food['name']); ?></h6>
                                                <small class="text-muted">
                                                    <?php echo $food['serving_size']; ?>
                                                    <span class="badge bg-secondary"><?php echo $food['category']; ?></span>
                                                </small>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary add-food-btn" 
                                                    data-food-id="<?php echo $food['id']; ?>"
                                                    data-food-name="<?php echo htmlspecialchars($food['name']); ?>">
                                                <i class="bi bi-plus"></i> Add
                                            </button>
                                        </div>
                                        <div class="mt-2">
                                            <small>
                                                <strong><?php echo $food['calories']; ?> cal</strong> | 
                                                P: <?php echo $food['protein']; ?>g | 
                                                C: <?php echo $food['carbs']; ?>g | 
                                                F: <?php echo $food['fat']; ?>g
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <?php if (mysqli_num_rows($food_result) == 0): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-basket display-4 text-muted"></i>
                            <p class="mt-3">No foods found in database.</p>
                            <a href="add_food.php" class="btn btn-primary">Add Custom Food</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Recently Added Foods (Optional) -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Your Recent Foods</h5>
            </div>
            <div class="card-body">
                <?php
                $recent_query = "SELECT f.name, f.calories, mf.quantity, m.meal_type, m.meal_date 
                                FROM meal_foods mf
                                JOIN foods f ON mf.food_id = f.id
                                JOIN meals m ON mf.meal_id = m.id
                                WHERE m.user_id = $user_id
                                ORDER BY m.created_at DESC
                                LIMIT 5";
                $recent_result = mysqli_query($conn, $recent_query);
                
                if (mysqli_num_rows($recent_result) > 0):
                ?>
                    <div class="list-group list-group-flush">
                        <?php while ($recent = mysqli_fetch_assoc($recent_result)): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <small class="text-muted">
                                        <?php echo date('M j', strtotime($recent['meal_date'])); ?> • 
                                        <?php echo ucfirst($recent['meal_type']); ?>
                                    </small><br>
                                    <?php echo htmlspecialchars($recent['name']); ?>
                                </div>
                                <div class="text-end">
                                    <strong><?php echo $recent['calories'] * $recent['quantity']; ?> cal</strong><br>
                                    <small><?php echo $recent['quantity']; ?> serving(s)</small>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted text-center py-3">No recent foods found.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Food selection management
let selectedFoods = [];

// DOM elements
const foodSearch = document.getElementById('food-search');
const foodFilterButtons = document.querySelectorAll('[data-filter]');
const foodGrid = document.getElementById('food-grid');
const selectedFoodsList = document.getElementById('selected-foods-list');
const noFoodsAlert = document.getElementById('no-foods-alert');
const foodsInputs = document.getElementById('foods-inputs');
const totalCaloriesEl = document.getElementById('total-calories');
const totalProteinEl = document.getElementById('total-protein');
const totalCarbsEl = document.getElementById('total-carbs');
const totalFatEl = document.getElementById('total-fat');

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners to all "Add" buttons
    document.querySelectorAll('.add-food-btn').forEach(button => {
        button.addEventListener('click', function() {
            const foodId = this.dataset.foodId;
            const foodName = this.dataset.foodName;
            const foodCard = this.closest('.food-card');
            
            addFoodToMeal(foodId, foodName, foodCard);
        });
    });
    
    // Search functionality
    foodSearch.addEventListener('input', function() {
        filterFoods();
    });
    
    // Filter buttons
    foodFilterButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Update active button
            foodFilterButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            filterFoods();
        });
    });
});

// Add food to meal
function addFoodToMeal(foodId, foodName, foodCard) {
    // Check if food already added
    const existingIndex = selectedFoods.findIndex(food => food.id == foodId);
    
    if (existingIndex >= 0) {
        // Increase quantity
        selectedFoods[existingIndex].quantity += 1;
    } else {
        // Add new food
        selectedFoods.push({
            id: foodId,
            name: foodName,
            quantity: 1,
            calories: parseFloat(foodCard.dataset.calories),
            protein: parseFloat(foodCard.dataset.protein),
            carbs: parseFloat(foodCard.dataset.carbs),
            fat: parseFloat(foodCard.dataset.fat)
        });
    }
    
    updateSelectedFoodsDisplay();
    updateNutritionSummary();
}

// Update selected foods display
function updateSelectedFoodsDisplay() {
    if (selectedFoods.length === 0) {
        noFoodsAlert.style.display = 'block';
        selectedFoodsList.innerHTML = '';
        return;
    }
    
    noFoodsAlert.style.display = 'none';
    
    let html = '';
    let inputsHtml = '';
    
    selectedFoods.forEach((food, index) => {
        // Display item
        html += `
            <div class="card mb-2" id="selected-food-${index}">
                <div class="card-body py-2">
                    <div class="row align-items-center">
                        <div class="col-md-4">
                            <strong>${food.name}</strong>
                        </div>
                        <div class="col-md-3">
                            <input type="number" class="form-control form-control-sm quantity-input" 
                                   value="${food.quantity}" min="0.1" step="0.1" 
                                   data-index="${index}" style="width: 80px;">
                        </div>
                        <div class="col-md-3">
                            <small>${(food.calories * food.quantity).toFixed(1)} cal</small>
                        </div>
                        <div class="col-md-2 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger" 
                                    onclick="removeFood(${index})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        // Hidden inputs for form submission
        inputsHtml += `
            <input type="hidden" name="foods[]" value="${food.id}">
            <input type="hidden" name="quantities[]" value="${food.quantity}">
        `;
    });
    
    selectedFoodsList.innerHTML = html;
    foodsInputs.innerHTML = inputsHtml;
    
    // Add event listeners to quantity inputs
    document.querySelectorAll('.quantity-input').forEach(input => {
        input.addEventListener('change', function() {
            const index = this.dataset.index;
            const newQuantity = parseFloat(this.value);
            
            if (newQuantity > 0) {
                selectedFoods[index].quantity = newQuantity;
                updateSelectedFoodsDisplay();
                updateNutritionSummary();
            }
        });
    });
}

// Remove food from selection
function removeFood(index) {
    selectedFoods.splice(index, 1);
    updateSelectedFoodsDisplay();
    updateNutritionSummary();
}

// Update nutrition summary
function updateNutritionSummary() {
    let totalCalories = 0;
    let totalProtein = 0;
    let totalCarbs = 0;
    let totalFat = 0;
    
    selectedFoods.forEach(food => {
        totalCalories += food.calories * food.quantity;
        totalProtein += food.protein * food.quantity;
        totalCarbs += food.carbs * food.quantity;
        totalFat += food.fat * food.quantity;
    });
    
    totalCaloriesEl.textContent = Math.round(totalCalories);
    totalProteinEl.textContent = totalProtein.toFixed(1) + 'g';
    totalCarbsEl.textContent = totalCarbs.toFixed(1) + 'g';
    totalFatEl.textContent = totalFat.toFixed(1) + 'g';
}

// Filter foods based on search and category
function filterFoods() {
    const searchTerm = foodSearch.value.toLowerCase();
    const activeFilter = document.querySelector('[data-filter].active').dataset.filter;
    
    document.querySelectorAll('.food-card').forEach(card => {
        const foodName = card.dataset.name.toLowerCase();
        const foodCategory = card.dataset.category;
        
        const matchesSearch = foodName.includes(searchTerm);
        const matchesFilter = activeFilter === 'all' || foodCategory === activeFilter;
        
        if (matchesSearch && matchesFilter) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>