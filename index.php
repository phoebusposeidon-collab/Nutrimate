<?php
require_once __DIR__ . '/includes/config.php';
redirectIfLoggedIn();

$error = '';
$success = '';

// Handle registration
if (isset($_POST['register'])) {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = sanitize($_POST['full_name']);
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords don't match!";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters!";
    } else {
        // Check if user exists
        $check_query = "SELECT id FROM users WHERE username = '$username' OR email = '$email'";
        $check_result = mysqli_query($conn, $check_query);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = "Username or email already exists!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $query = "INSERT INTO users (username, email, password, full_name, created_at) 
                      VALUES ('$username', '$email', '$hashed_password', '$full_name', NOW())";
            
            if (mysqli_query($conn, $query)) {
                $success = "Registration successful! Please login.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}

// Handle login
if (isset($_POST['login'])) {
    $username = sanitize($_POST['login_username']);
    $password = $_POST['login_password'];
    
    $query = "SELECT id, username, password FROM users WHERE username = '$username'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header('Location: dashboard.php');
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "User not found!";
    }
}
?>

<?php 
$title = 'NutriMate - Login/Register';
include 'includes/header.php'; 
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="text-center mb-5">
                <h1 class="display-4 text-primary">
                    <i class="bi bi-apple"></i> NutriMate
                </h1>
                <p class="lead">Your Daily Meal & Nutrition Tracker</p>
                <p class="text-muted">Track meals, monitor nutrition, and achieve your health goals</p>
            </div>
            
            <div class="row">
                <!-- Registration Form -->
                <div class="col-md-6">
                    <div class="card shadow">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0"><i class="bi bi-person-plus"></i> Create Account</h4>
                        </div>
                        <div class="card-body">
                            <?php if ($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <?php if ($error && isset($_POST['register'])): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="full_name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="full_name" name="full_name" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required minlength="8">
                                </div>
                                
                                <div class="mb-3">
                                    <label for="confirm_password" class="form-label">Confirm Password</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                </div>
                                
                                <button type="submit" name="register" class="btn btn-primary w-100">
                                    <i class="bi bi-person-plus"></i> Register
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Login Form -->
                <div class="col-md-6">
                    <div class="card shadow">
                        <div class="card-header bg-success text-white">
                            <h4 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Login</h4>
                        </div>
                        <div class="card-body">
                            <?php if ($error && isset($_POST['login'])): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="login_username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="login_username" name="login_username" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="login_password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <input type="password" class="form-control" id="login_password" name="login_password" required>
                                        <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('login_password')">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="remember_me">
                                    <label class="form-check-label" for="remember_me">Remember me</label>
                                </div>
                                
                                <button type="submit" name="login" class="btn btn-success w-100">
                                    <i class="bi bi-box-arrow-in-right"></i> Login
                                </button>
                            </form>
                            
                            <hr>
                            
                            <div class="text-center">
                                <h5>Demo Account</h5>
                                <p class="text-muted">
                                    <strong>Username:</strong> demo<br>
                                    <strong>Password:</strong> demo123
                                </p>
                                <button class="btn btn-outline-primary btn-sm" onclick="fillDemo()">
                                    Fill Demo Credentials
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Features Overview -->
                    <div class="card shadow mt-4">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-star"></i> Why Choose NutriMate?</h5>
                            <ul class="list-unstyled">
                                <li><i class="bi bi-check-circle text-success"></i> Track meals & calories</li>
                                <li><i class="bi bi-check-circle text-success"></i> Monitor nutrition intake</li>
                                <li><i class="bi bi-check-circle text-success"></i> Set personal goals</li>
                                <li><i class="bi bi-check-circle text-success"></i> View progress reports</li>
                                <li><i class="bi bi-check-circle text-success"></i> Get meal reminders</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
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

function fillDemo() {
    document.getElementById('login_username').value = 'demo';
    document.getElementById('login_password').value = 'demo123';
}
</script>

<?php include 'includes/footer.php'; ?>