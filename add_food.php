<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $calories = (float)$_POST['calories'];
    $protein = (float)$_POST['protein'];
    $carbs = (float)$_POST['carbs'];
    $fat = (float)$_POST['fat'];
    $fiber = (float)$_POST['fiber'];
    $sugar = (float)$_POST['sugar'];
    $serving_size = trim($_POST['serving_size'] ?? '');
    $category = trim($_POST['category'] ?? '');
    
    // Validation
    if (empty($name)) {
        $error = "Food name is required!";
    } elseif ($calories <= 0) {
        $error = "Calories must be greater than 0!";
    } elseif ($protein < 0 || $carbs < 0 || $fat < 0 || $fiber < 0 || $sugar < 0) {
        $error = "Nutrition values cannot be negative!";
    } else {
        // Check if food already exists (case-insensitive)
        $check_query = "SELECT id FROM foods WHERE LOWER(name) = LOWER('$name') AND created_by = $user_id";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "You already have a food item with that name!";
        } else {
            // Insert the food
            $query = "INSERT INTO foods (name, description, calories, protein, carbs, fat, fiber, sugar, serving_size, category, created_by) 
                      VALUES ('$name', '$description', '$calories', '$protein', '$carbs', '$fat', '$fiber', '$sugar', '$serving_size', '$category', '$user_id')";
            
            if (mysqli_query($conn, $query)) {
                $success = "Food added successfully!";
                
                // Clear form on success
                $_POST = [];
            } else {
                $error = "Failed to add food: " . mysqli_error($conn);
            }
        }
    }
}

$title = 'Add Custom Food - NutriMate';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3 mb-0">
            <i class="bi bi-plus-circle"></i> Add Custom Food
        </h1>
        <p class="text-muted">Add your own food items to the database</p>
    </div>
    <div class="col-md-4 text-end">
        <a href="foods.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Foods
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
    <!-- Add Food Form -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-basket"></i> Food Details</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" id="foodForm">
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="name" class="form-label">Food Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="category" class="form-label">Category</label>
                            <select class="form-select" id="category" name="category">
                                <option value="">Select Category</option>
                                <option value="Fruits" <?php echo ($_POST['category'] ?? '') == 'Fruits' ? 'selected' : ''; ?>>Fruits</option>
                                <option value="Vegetables" <?php echo ($_POST['category'] ?? '') == 'Vegetables' ? 'selected' : ''; ?>>Vegetables</option>
                                <option value="Protein" <?php echo ($_POST['category'] ?? '') == 'Protein' ? 'selected' : ''; ?>>Protein</option>
                                <option value="Grains" <?php echo ($_POST['category'] ?? '') == 'Grains' ? 'selected' : ''; ?>>Grains</option>
                                <option value="Dairy" <?php echo ($_POST['category'] ?? '') == 'Dairy' ? 'selected' : ''; ?>>Dairy</option>
                                <option value="Nuts & Seeds" <?php echo ($_POST['category'] ?? '') == 'Nuts & Seeds' ? 'selected' : ''; ?>>Nuts & Seeds</option>
                                <option value="Fats & Oils" <?php echo ($_POST['category'] ?? '') == 'Fats & Oils' ? 'selected' : ''; ?>>Fats & Oils</option>
                                <option value="Snacks" <?php echo ($_POST['category'] ?? '') == 'Snacks' ? 'selected' : ''; ?>>Snacks</option>
                                <option value="Beverages" <?php echo ($_POST['category'] ?? '') == 'Beverages' ? 'selected' : ''; ?>>Beverages</option>
                                <option value="Other" <?php echo ($_POST['category'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description (Optional)</label>
                        <textarea class="form-control" id="description" name="description" rows="2"
                                  placeholder="Brief description of the food..."><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="serving_size" class="form-label">Serving Size</label>
                        <input type="text" class="form-control" id="serving_size" name="serving_size"
                               value="<?php echo htmlspecialchars($_POST['serving_size'] ?? '100g'); ?>"
                               placeholder="e.g., 100g, 1 cup, 1 piece">
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="mb-3"><i class="bi bi-bar-chart"></i> Nutrition Information</h5>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="calories" class="form-label">Calories *</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="calories" name="calories" 
                                       value="<?php echo htmlspecialchars($_POST['calories'] ?? '100'); ?>" 
                                       min="0" step="0.1" required>
                                <span class="input-group-text">cal</span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="protein" class="form-label">Protein</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="protein" name="protein" 
                                       value="<?php echo htmlspecialchars($_POST['protein'] ?? '0'); ?>" 
                                       min="0" step="0.1">
                                <span class="input-group-text">g</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="carbs" class="form-label">Carbohydrates</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="carbs" name="carbs" 
                                       value="<?php echo htmlspecialchars($_POST['carbs'] ?? '0'); ?>" 
                                       min="0" step="0.1">
                                <span class="input-group-text">g</span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="fat" class="form-label">Fat</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="fat" name="fat" 
                                       value="<?php echo htmlspecialchars($_POST['fat'] ?? '0'); ?>" 
                                       min="0" step="0.1">
                                <span class="input-group-text">g</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fiber" class="form-label">Fiber</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="fiber" name="fiber" 
                                       value="<?php echo htmlspecialchars($_POST['fiber'] ?? '0'); ?>" 
                                       min="0" step="0.1">
                                <span class="input-group-text">g</span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="sugar" class="form-label">Sugar</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="sugar" name="sugar" 
                                       value="<?php echo htmlspecialchars($_POST['sugar'] ?? '0'); ?>" 
                                       min="0" step="0.1">
                                <span class="input-group-text">g</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-save"></i> Save Food
                        </button>
                        <button type="button" class="btn btn-outline-secondary" onclick="clearForm()">
                            <i class="bi bi-eraser"></i> Clear Form
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Nutrition Calculator & Examples -->
    <div class="col-md-4">
        <!-- Nutrition Calculator -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-calculator"></i> Quick Calculator</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Calculate from recipe (per serving):</label>
                    <div class="input-group mb-2">
                        <input type="number" class="form-control" id="calc-protein" placeholder="Protein (g)">
                        <span class="input-group-text">g protein × 4</span>
                    </div>
                    <div class="input-group mb-2">
                        <input type="number" class="form-control" id="calc-carbs" placeholder="Carbs (g)">
                        <span class="input-group-text">g carbs × 4</span>
                    </div>
                    <div class="input-group mb-3">
                        <input type="number" class="form-control" id="calc-fat" placeholder="Fat (g)">
                        <span class="input-group-text">g fat × 9</span>
                    </div>
                    <button class="btn btn-outline-primary w-100" onclick="calculateCalories()">
                        Calculate Calories
                    </button>
                </div>
                
                <div class="alert alert-info" id="calc-result" style="display: none;">
                    <strong>Result:</strong>
                    <div id="calc-details"></div>
                </div>
            </div>
        </div>
        
        <!-- Common Food Examples -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightbulb"></i> Common Examples</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <button type="button" class="list-group-item list-group-item-action" onclick="fillExample('apple')">
                        <div class="d-flex justify-content-between">
                            <span>Apple</span>
                            <small class="text-muted">95 cal</small>
                        </div>
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" onclick="fillExample('chicken')">
                        <div class="d-flex justify-content-between">
                            <span>Chicken Breast</span>
                            <small class="text-muted">165 cal</small>
                        </div>
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" onclick="fillExample('rice')">
                        <div class="d-flex justify-content-between">
                            <span>White Rice</span>
                            <small class="text-muted">205 cal</small>
                        </div>
                    </button>
                    <button type="button" class="list-group-item list-group-item-action" onclick="fillExample('egg')">
                        <div class="d-flex justify-content-between">
                            <span>Egg</span>
                            <small class="text-muted">72 cal</small>
                        </div>
                    </button>
                </div>
                
                <div class="mt-3">
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i>
                        Click examples to pre-fill form with common values.
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Clear form
function clearForm() {
    if (confirm('Clear all form fields?')) {
        document.getElementById('foodForm').reset();
        document.getElementById('calc-result').style.display = 'none';
    }
}

// Calculate calories from macros
function calculateCalories() {
    const protein = parseFloat(document.getElementById('calc-protein').value) || 0;
    const carbs = parseFloat(document.getElementById('calc-carbs').value) || 0;
    const fat = parseFloat(document.getElementById('calc-fat').value) || 0;
    
    const proteinCals = protein * 4;
    const carbsCals = carbs * 4;
    const fatCals = fat * 9;
    const totalCals = proteinCals + carbsCals + fatCals;
    
    if (totalCals > 0) {
        document.getElementById('calc-details').innerHTML = `
            <div>Protein: ${protein}g × 4 = ${proteinCals} cal</div>
            <div>Carbs: ${carbs}g × 4 = ${carbsCals} cal</div>
            <div>Fat: ${fat}g × 9 = ${fatCals} cal</div>
            <div><strong>Total: ${totalCals} calories</strong></div>
        `;
        document.getElementById('calc-result').style.display = 'block';
        
        // Auto-fill the main form
        document.getElementById('calories').value = totalCals.toFixed(1);
        document.getElementById('protein').value = protein;
        document.getElementById('carbs').value = carbs;
        document.getElementById('fat').value = fat;
    } else {
        alert('Please enter at least one macro nutrient value.');
    }
}

// Fill form with example data
function fillExample(type) {
    const examples = {
        'apple': {
            name: 'Apple',
            category: 'Fruits',
            serving_size: '1 medium (182g)',
            calories: 95,
            protein: 0.5,
            carbs: 25,
            fat: 0.3,
            fiber: 4.4,
            sugar: 19,
            description: 'Fresh apple with skin'
        },
        'chicken': {
            name: 'Chicken Breast',
            category: 'Protein',
            serving_size: '100g',
            calories: 165,
            protein: 31,
            carbs: 0,
            fat: 3.6,
            fiber: 0,
            sugar: 0,
            description: 'Cooked, skinless chicken breast'
        },
        'rice': {
            name: 'White Rice',
            category: 'Grains',
            serving_size: '1 cup cooked (158g)',
            calories: 205,
            protein: 4.3,
            carbs: 45,
            fat: 0.4,
            fiber: 0.6,
            sugar: 0.1,
            description: 'Cooked white rice'
        },
        'egg': {
            name: 'Egg',
            category: 'Protein',
            serving_size: '1 large (50g)',
            calories: 72,
            protein: 6.3,
            carbs: 0.4,
            fat: 4.8,
            fiber: 0,
            sugar: 0.2,
            description: 'Whole chicken egg, raw'
        }
    };
    
    const example = examples[type];
    if (!example) return;
    
    // Fill form fields
    document.getElementById('name').value = example.name;
    document.getElementById('category').value = example.category;
    document.getElementById('serving_size').value = example.serving_size;
    document.getElementById('calories').value = example.calories;
    document.getElementById('protein').value = example.protein;
    document.getElementById('carbs').value = example.carbs;
    document.getElementById('fat').value = example.fat;
    document.getElementById('fiber').value = example.fiber;
    document.getElementById('sugar').value = example.sugar;
    document.getElementById('description').value = example.description;
    
    // Show confirmation
    alert(`Pre-filled with ${example.name} example. Adjust values as needed.`);
}

// Auto-calculate calories when macros change
document.getElementById('protein').addEventListener('input', estimateCaloriesFromMacros);
document.getElementById('carbs').addEventListener('input', estimateCaloriesFromMacros);
document.getElementById('fat').addEventListener('input', estimateCaloriesFromMacros);

function estimateCaloriesFromMacros() {
    const protein = parseFloat(document.getElementById('protein').value) || 0;
    const carbs = parseFloat(document.getElementById('carbs').value) || 0;
    const fat = parseFloat(document.getElementById('fat').value) || 0;
    
    const estimatedCals = (protein * 4) + (carbs * 4) + (fat * 9);
    
    // Only auto-update if calories field is empty or hasn't been manually changed recently
    const currentCals = parseFloat(document.getElementById('calories').value) || 0;
    if (estimatedCals > 0 && currentCals === 0) {
        document.getElementById('calories').value = estimatedCals.toFixed(1);
    }
}

// Form validation
document.getElementById('foodForm').addEventListener('submit', function(event) {
    const calories = parseFloat(document.getElementById('calories').value);
    const protein = parseFloat(document.getElementById('protein').value) || 0;
    const carbs = parseFloat(document.getElementById('carbs').value) || 0;
    const fat = parseFloat(document.getElementById('fat').value) || 0;
    const fiber = parseFloat(document.getElementById('fiber').value) || 0;
    const sugar = parseFloat(document.getElementById('sugar').value) || 0;
    
    // Check for negative values
    if (protein < 0 || carbs < 0 || fat < 0 || fiber < 0 || sugar < 0) {
        alert('Nutrition values cannot be negative!');
        event.preventDefault();
        return;
    }
    
    // Check if calories match macros (within reasonable range)
    const calculatedCals = (protein * 4) + (carbs * 4) + (fat * 9);
    const difference = Math.abs(calculatedCals - calories);
    
    if (difference > 50 && calculatedCals > 0) {
        if (!confirm(`Calories (${calories}) don't match the sum of macros (${calculatedCals.toFixed(1)}). Continue anyway?`)) {
            event.preventDefault();
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>