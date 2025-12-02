<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get current user data
$query = "SELECT * FROM users WHERE id = $user_id";
$result = mysqli_query($conn, $query);
$user = mysqli_fetch_assoc($result);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitize($_POST['full_name']);
    $age = (int)$_POST['age'];
    $weight = (float)$_POST['weight'];
    $height = (float)$_POST['height'];
    $gender = sanitize($_POST['gender']);
    $activity_level = sanitize($_POST['activity_level']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Start building update query
    $update_fields = [];
    
    if (!empty($full_name)) $update_fields[] = "full_name = '$full_name'";
    if (!empty($age)) $update_fields[] = "age = $age";
    if (!empty($weight)) $update_fields[] = "weight = $weight";
    if (!empty($height)) $update_fields[] = "height = $height";
    if (!empty($gender)) $update_fields[] = "gender = '$gender'";
    if (!empty($activity_level)) $update_fields[] = "activity_level = '$activity_level'";
    
    // Handle password change
    if (!empty($current_password) && !empty($new_password) && !empty($confirm_password)) {
        if (password_verify($current_password, $user['password'])) {
            if ($new_password === $confirm_password) {
                if (strlen($new_password) >= 8) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $update_fields[] = "password = '$hashed_password'";
                    $success = "Password updated successfully!";
                } else {
                    $error = "New password must be at least 8 characters!";
                }
            } else {
                $error = "New passwords don't match!";
            }
        } else {
            $error = "Current password is incorrect!";
        }
    } elseif (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
        $error = "Please fill all password fields to change password!";
    }
    
    // Update profile if no errors
    if (empty($error) && !empty($update_fields)) {
        $update_query = "UPDATE users SET " . implode(', ', $update_fields) . " WHERE id = $user_id";
        
        if (mysqli_query($conn, $update_query)) {
            if (empty($success)) {
                $success = "Profile updated successfully!";
            }
            // Refresh user data
            $result = mysqli_query($conn, $query);
            $user = mysqli_fetch_assoc($result);
        } else {
            $error = "Failed to update profile: " . mysqli_error($conn);
        }
    }
}

// Calculate stats if user has complete profile
$bmr = null;
$tdee = null;
$bmi = null;

if ($user['weight'] && $user['height']) {
    // Calculate BMI
    $height_m = $user['height'] / 100; // cm to meters
    $bmi = $user['weight'] / ($height_m * $height_m);
    
    // Calculate BMR and TDEE if we have all required data
    if ($user['age'] && $user['gender'] && $user['activity_level']) {
        $bmr = calculateBMR($user['weight'], $user['height'], $user['age'], $user['gender']);
        $tdee = calculateTDEE($bmr, $user['activity_level']);
    }
}

$title = 'Profile - NutriMate';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3 mb-0">
            <i class="bi bi-person-circle"></i> Profile Settings
        </h1>
        <p class="text-muted">Manage your account and personal information</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="row">
    <!-- Profile Form -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person"></i> Personal Information</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" class="form-control" id="username" 
                                   value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                            <small class="text-muted">Username cannot be changed</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" 
                                   value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                            <small class="text-muted">Email cannot be changed</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="full_name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="age" class="form-label">Age</label>
                            <input type="number" class="form-control" id="age" name="age" 
                                   value="<?php echo $user['age'] ?? ''; ?>" min="1" max="120">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="gender" class="form-label">Gender</label>
                            <select class="form-select" id="gender" name="gender">
                                <option value="">Select...</option>
                                <option value="male" <?php echo ($user['gender'] ?? '') == 'male' ? 'selected' : ''; ?>>Male</option>
                                <option value="female" <?php echo ($user['gender'] ?? '') == 'female' ? 'selected' : ''; ?>>Female</option>
                                <option value="other" <?php echo ($user['gender'] ?? '') == 'other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="weight" class="form-label">Weight (kg)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="weight" name="weight" 
                                       value="<?php echo $user['weight'] ?? ''; ?>" min="20" max="300" step="0.1">
                                <span class="input-group-text">kg</span>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="height" class="form-label">Height (cm)</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="height" name="height" 
                                       value="<?php echo $user['height'] ?? ''; ?>" min="100" max="250" step="0.1">
                                <span class="input-group-text">cm</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="activity_level" class="form-label">Activity Level</label>
                        <select class="form-select" id="activity_level" name="activity_level">
                            <option value="">Select...</option>
                            <option value="sedentary" <?php echo ($user['activity_level'] ?? '') == 'sedentary' ? 'selected' : ''; ?>>Sedentary (little or no exercise)</option>
                            <option value="light" <?php echo ($user['activity_level'] ?? '') == 'light' ? 'selected' : ''; ?>>Light (exercise 1-3 days/week)</option>
                            <option value="moderate" <?php echo ($user['activity_level'] ?? '') == 'moderate' ? 'selected' : ''; ?>>Moderate (exercise 3-5 days/week)</option>
                            <option value="active" <?php echo ($user['activity_level'] ?? '') == 'active' ? 'selected' : ''; ?>>Active (exercise 6-7 days/week)</option>
                            <option value="very_active" <?php echo ($user['activity_level'] ?? '') == 'very_active' ? 'selected' : ''; ?>>Very Active (hard exercise daily)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Account Created</label>
                        <p class="form-control-static">
                            <?php echo date('F j, Y', strtotime($user['created_at'])); ?>
                        </p>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="bi bi-save"></i> Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-key"></i> Change Password</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="current_password" name="current_password">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('current_password')">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="new_password" name="new_password" minlength="8">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('new_password')">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <small class="text-muted">Minimum 8 characters</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('confirm_password')">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="update_profile" class="btn btn-warning">
                            <i class="bi bi-key"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Stats and Information -->
    <div class="col-md-4">
        <!-- User Stats -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Your Stats</h5>
            </div>
            <div class="card-body">
                <?php if ($bmi): ?>
                <div class="text-center mb-4">
                    <div class="display-4">
                        <?php echo number_format($bmi, 1); ?>
                    </div>
                    <div class="h6">BMI</div>
                    <small class="text-muted">
                        <?php
                        if ($bmi < 18.5) echo "Underweight";
                        elseif ($bmi < 25) echo "Normal weight";
                        elseif ($bmi < 30) echo "Overweight";
                        else echo "Obese";
                        ?>
                    </small>
                </div>
                <?php endif; ?>
                
                <div class="list-group list-group-flush">
                    <?php if ($bmr && $tdee): ?>
                    <div class="list-group-item d-flex justify-content-between">
                        <span>BMR</span>
                        <strong><?php echo round($bmr); ?> cal/day</strong>
                    </div>
                    <div class="list-group-item d-flex justify-content-between">
                        <span>TDEE</span>
                        <strong><?php echo round($tdee); ?> cal/day</strong>
                    </div>
                    <?php endif; ?>
                    
                    <?php
                    // Get user statistics
                    $stats_query = "SELECT 
                        COUNT(DISTINCT m.id) as total_meals,
                        COUNT(DISTINCT m.meal_date) as total_days,
                        MIN(m.meal_date) as first_log
                        FROM meals m
                        WHERE m.user_id = $user_id";
                    $stats_result = mysqli_query($conn, $stats_query);
                    $stats = mysqli_fetch_assoc($stats_result);
                    ?>
                    
                    <div class="list-group-item d-flex justify-content-between">
                        <span>Total Meals Logged</span>
                        <strong><?php echo $stats['total_meals'] ?? 0; ?></strong>
                    </div>
                    <div class="list-group-item d-flex justify-content-between">
                        <span>Days Tracked</span>
                        <strong><?php echo $stats['total_days'] ?? 0; ?></strong>
                    </div>
                    <?php if ($stats['first_log']): ?>
                    <div class="list-group-item d-flex justify-content-between">
                        <span>Tracking Since</span>
                        <strong><?php echo date('M j, Y', strtotime($stats['first_log'])); ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- BMI Chart -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-bar-chart"></i> BMI Categories</h5>
            </div>
            <div class="card-body">
                <div class="progress" style="height: 20px;">
                    <div class="progress-bar bg-danger" style="width: 15%;">Underweight</div>
                    <div class="progress-bar bg-success" style="width: 25%;">Normal</div>
                    <div class="progress-bar bg-warning" style="width: 25%;">Overweight</div>
                    <div class="progress-bar bg-danger" style="width: 35%;">Obese</div>
                </div>
                <small class="text-muted d-block mt-2 text-center">
                    <18.5 | 18.5-25 | 25-30 | >30
                </small>
                
                <?php if ($bmi): ?>
                <div class="text-center mt-3">
                    <div class="position-relative" style="height: 20px; background: #f8f9fa; border-radius: 10px;">
                        <div style="position: absolute; left: <?php echo min($bmi / 40 * 100, 100); ?>%; transform: translateX(-50%);">
                            <i class="bi bi-arrow-up text-primary" style="font-size: 20px;"></i>
                        </div>
                    </div>
                    <small class="text-muted">Your position</small>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Account Actions -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-gear"></i> Account Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="dashboard.php" class="btn btn-outline-primary">
                        <i class="bi bi-speedometer2"></i> Go to Dashboard
                    </a>
                    <a href="progress.php" class="btn btn-outline-success">
                        <i class="bi bi-graph-up"></i> View Progress
                    </a>
                    <button class="btn btn-outline-danger" onclick="showDeleteConfirmation()">
                        <i class="bi bi-trash"></i> Delete Account
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Toggle password visibility
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const button = input.parentNode.querySelector('button');
    const icon = button.querySelector('i');
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

// Delete account confirmation
function showDeleteConfirmation() {
    if (confirm('⚠️ WARNING: This will permanently delete your account and all your data!\n\nAre you absolutely sure?')) {
        if (confirm('This action cannot be undone. All your meals, goals, and data will be lost.\n\nType DELETE to confirm:')) {
            const confirmation = prompt('Please type DELETE to confirm account deletion:');
            if (confirmation === 'DELETE') {
                window.location.href = 'delete_account.php';
            } else {
                alert('Account deletion cancelled.');
            }
        }
    }
}

// Auto-calculate BMI when weight or height changes
document.getElementById('weight').addEventListener('input', updateBMIPreview);
document.getElementById('height').addEventListener('input', updateBMIPreview);

function updateBMIPreview() {
    const weight = parseFloat(document.getElementById('weight').value);
    const height = parseFloat(document.getElementById('height').value);
    
    if (weight && height && height > 0) {
        const height_m = height / 100;
        const bmi = weight / (height_m * height_m);
        
        // You could update a preview element here
        // For example: document.getElementById('bmi-preview').textContent = bmi.toFixed(1);
    }
}
</script>

<?php include 'includes/footer.php'; ?>