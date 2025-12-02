<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Get search parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';

// Build query
$query = "SELECT * FROM foods WHERE 1=1";

if (!empty($search)) {
    $query .= " AND (name LIKE '%$search%' OR category LIKE '%$search%')";
}

if (!empty($category) && $category !== 'all') {
    $query .= " AND category = '$category'";
}

$query .= " ORDER BY category, name";
$result = mysqli_query($conn, $query);

// Get distinct categories for filter
$category_query = "SELECT DISTINCT category FROM foods WHERE category IS NOT NULL ORDER BY category";
$category_result = mysqli_query($conn, $category_query);

$title = 'Food Database - NutriMate';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3 mb-0">
            <i class="bi bi-basket"></i> Food Database
        </h1>
        <p class="text-muted">Browse and search our nutrition database</p>
    </div>
    <div class="col-md-4 text-end">
        <a href="add_food.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Custom Food
        </a>
    </div>
</div>

<!-- Search and Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-6">
                <input type="text" class="form-control" name="search" 
                       placeholder="Search foods by name or category..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>
            <div class="col-md-4">
                <select class="form-select" name="category">
                    <option value="all" <?php echo $category === 'all' || empty($category) ? 'selected' : ''; ?>>All Categories</option>
                    <?php while ($cat = mysqli_fetch_assoc($category_result)): ?>
                        <option value="<?php echo htmlspecialchars($cat['category']); ?>"
                                <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['category']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Search
                </button>
            </div>
        </form>
        
        <?php if (!empty($search) || !empty($category)): ?>
            <div class="mt-3">
                <a href="foods.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear Filters
                </a>
                <small class="text-muted ms-2">
                    Showing results for: 
                    <?php if (!empty($search)) echo "Search: '$search' "; ?>
                    <?php if (!empty($category) && $category !== 'all') echo "Category: '$category'"; ?>
                </small>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Food Grid -->
<?php if (mysqli_num_rows($result) > 0): ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="food-grid">
        <?php while ($food = mysqli_fetch_assoc($result)): ?>
            <div class="col">
                <div class="card h-100 food-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="card-title mb-0"><?php echo htmlspecialchars($food['name']); ?></h5>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($food['category']); ?></span>
                        </div>
                        
                        <p class="text-muted small mb-3">
                            <i class="bi bi-rulers"></i> Serving: <?php echo htmlspecialchars($food['serving_size']); ?>
                        </p>
                        
                        <div class="nutrition-info">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Calories:</span>
                                <strong><?php echo $food['calories']; ?> cal</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Protein:</span>
                                <strong><?php echo $food['protein']; ?>g</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Carbs:</span>
                                <strong><?php echo $food['carbs']; ?>g</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Fat:</span>
                                <strong><?php echo $food['fat']; ?>g</strong>
                            </div>
                            <?php if ($food['fiber'] > 0): ?>
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Fiber:</span>
                                    <strong><?php echo $food['fiber']; ?>g</strong>
                                </div>
                            <?php endif; ?>
                            <?php if ($food['sugar'] > 0): ?>
                                <div class="d-flex justify-content-between">
                                    <span>Sugar:</span>
                                    <strong><?php echo $food['sugar']; ?>g</strong>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <?php if ($food['description']): ?>
                            <p class="small text-muted mt-3 mb-2">
                                <i class="bi bi-info-circle"></i> <?php echo htmlspecialchars($food['description']); ?>
                            </p>
                        <?php endif; ?>
                        
                        <div class="mt-3 d-grid">
                            <a href="add_meal.php?add_food=<?php echo $food['id']; ?>" 
                               class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-plus-circle"></i> Add to Meal
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
    
    <!-- Stats -->
    <div class="card mt-4">
        <div class="card-body">
            <div class="row text-center">
                <div class="col-md-3">
                    <h5 class="mb-0"><?php echo mysqli_num_rows($result); ?></h5>
                    <small class="text-muted">Total Foods</small>
                </div>
                <div class="col-md-3">
                    <h5 class="mb-0">
                        <?php 
                        $avg_cal_query = "SELECT AVG(calories) as avg_cal FROM foods";
                        $avg_cal_result = mysqli_query($conn, $avg_cal_query);
                        $avg_cal = mysqli_fetch_assoc($avg_cal_result);
                        echo round($avg_cal['avg_cal'], 1);
                        ?>
                    </h5>
                    <small class="text-muted">Avg Calories</small>
                </div>
                <div class="col-md-3">
                    <h5 class="mb-0">
                        <?php
                        $categories_query = "SELECT COUNT(DISTINCT category) as cat_count FROM foods";
                        $categories_result = mysqli_query($conn, $categories_query);
                        $cat_count = mysqli_fetch_assoc($categories_result);
                        echo $cat_count['cat_count'];
                        ?>
                    </h5>
                    <small class="text-muted">Categories</small>
                </div>
                <div class="col-md-3">
                    <h5 class="mb-0">
                        <?php
                        $user_foods_query = "SELECT COUNT(*) as user_foods FROM foods WHERE created_by = $user_id";
                        $user_foods_result = mysqli_query($conn, $user_foods_query);
                        $user_foods = mysqli_fetch_assoc($user_foods_result);
                        echo $user_foods['user_foods'];
                        ?>
                    </h5>
                    <small class="text-muted">Your Foods</small>
                </div>
            </div>
        </div>
    </div>
    
<?php else: ?>
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-basket display-4 text-muted"></i>
            <h4 class="mt-3">No foods found</h4>
            <p class="text-muted">
                <?php if (!empty($search) || !empty($category)): ?>
                    Try adjusting your search criteria or 
                    <a href="foods.php">clear filters</a>.
                <?php else: ?>
                    The food database is empty.
                <?php endif; ?>
            </p>
            <a href="add_food.php" class="btn btn-primary mt-2">
                <i class="bi bi-plus-circle"></i> Add Your First Food
            </a>
        </div>
    </div>
<?php endif; ?>

<script>
// Quick add functionality
document.addEventListener('DOMContentLoaded', function() {
    // Add click event to all "Add to Meal" buttons
    document.querySelectorAll('.food-card .btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get food details from card
            const card = this.closest('.food-card');
            const foodName = card.querySelector('.card-title').textContent;
            
            // Show confirmation
            if (confirm(`Add "${foodName}" to a meal?`)) {
                // Redirect to add meal page
                const url = this.getAttribute('href');
                window.location.href = url;
            }
        });
    });
    
    // Make cards interactive
    document.querySelectorAll('.food-card').forEach(card => {
        card.addEventListener('click', function(e) {
            // Don't trigger if clicking on buttons or links
            if (!e.target.closest('a') && !e.target.closest('button')) {
                this.classList.toggle('card-hover');
            }
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>