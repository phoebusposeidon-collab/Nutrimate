<?php
require_once 'includes/config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle reminder actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_reminder'])) {
        $reminder_type = sanitize($_POST['reminder_type']);
        $reminder_time = sanitize($_POST['reminder_time']);
        $message = sanitize($_POST['message']);
        $days = $_POST['days'] ?? [];
        
        if (empty($reminder_time)) {
            $error = "Please set a reminder time!";
        } elseif (empty($days)) {
            $error = "Please select at least one day!";
        } else {
            $days_string = implode(',', $days);
            
            $query = "INSERT INTO reminders (user_id, reminder_type, reminder_time, message, days_of_week) 
                      VALUES ('$user_id', '$reminder_type', '$reminder_time', '$message', '$days_string')";
            
            if (mysqli_query($conn, $query)) {
                $success = "Reminder added successfully!";
            } else {
                $error = "Failed to add reminder: " . mysqli_error($conn);
            }
        }
    } elseif (isset($_POST['toggle_reminder'])) {
        $reminder_id = (int)$_POST['reminder_id'];
        $is_active = (int)$_POST['is_active'];
        
        $query = "UPDATE reminders SET is_active = $is_active WHERE id = $reminder_id AND user_id = $user_id";
        
        if (mysqli_query($conn, $query)) {
            $success = "Reminder " . ($is_active ? "enabled" : "disabled") . "!";
        }
    } elseif (isset($_POST['delete_reminder'])) {
        $reminder_id = (int)$_POST['reminder_id'];
        
        $query = "DELETE FROM reminders WHERE id = $reminder_id AND user_id = $user_id";
        
        if (mysqli_query($conn, $query)) {
            $success = "Reminder deleted!";
        }
    }
}

// Get user's reminders
$reminders_query = "SELECT * FROM reminders WHERE user_id = $user_id ORDER BY reminder_time";
$reminders_result = mysqli_query($conn, $reminders_query);

$title = 'Reminders - NutriMate';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="h3 mb-0">
            <i class="bi bi-bell"></i> Reminders
        </h1>
        <p class="text-muted">Set reminders for meals, water, and other healthy habits</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>

<div class="row">
    <!-- Add Reminder Form -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Add New Reminder</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="reminder_type" class="form-label">Reminder Type</label>
                        <select class="form-select" id="reminder_type" name="reminder_type" required>
                            <option value="meal">Meal Time</option>
                            <option value="water">Drink Water</option>
                            <option value="exercise">Exercise</option>
                            <option value="sleep">Sleep/Bedtime</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="reminder_time" class="form-label">Time</label>
                        <input type="time" class="form-control" id="reminder_time" name="reminder_time" 
                               value="<?php echo date('H:00'); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Days of Week</label><br>
                        <div class="btn-group" role="group">
                            <?php
                            $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
                            $day_values = ['1', '2', '3', '4', '5', '6', '7'];
                            foreach ($days as $index => $day):
                            ?>
                                <input type="checkbox" class="btn-check" id="day<?php echo $index; ?>" 
                                       name="days[]" value="<?php echo $day_values[$index]; ?>" 
                                       autocomplete="off">
                                <label class="btn btn-outline-primary" for="day<?php echo $index; ?>">
                                    <?php echo $day; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="selectAllDays()">Select All</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="clearAllDays()">Clear All</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="selectWeekdays()">Weekdays</button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="message" class="form-label">Message (Optional)</label>
                        <textarea class="form-control" id="message" name="message" rows="2" 
                                  placeholder="Custom message for this reminder..."></textarea>
                        <small class="text-muted">Leave empty for default message</small>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="add_reminder" class="btn btn-primary">
                            <i class="bi bi-bell-plus"></i> Add Reminder
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Reminder Tips -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-lightbulb"></i> Tips for Effective Reminders</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Space meals 3-4 hours apart</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Drink water every 2 hours</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Set consistent meal times</li>
                    <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Remind yourself to log meals</li>
                    <li><i class="bi bi-check-circle text-success"></i> Set bedtime reminder for better sleep</li>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Current Reminders -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-list-check"></i> Your Reminders</h5>
                <span class="badge bg-primary">
                    <?php echo mysqli_num_rows($reminders_result); ?> active
                </span>
            </div>
            <div class="card-body">
                <?php if (mysqli_num_rows($reminders_result) > 0): ?>
                    <div class="list-group">
                        <?php while ($reminder = mysqli_fetch_assoc($reminders_result)): 
                            $days_array = explode(',', $reminder['days_of_week']);
                            $day_names = [];
                            foreach ($days_array as $day) {
                                $day_names[] = date('D', strtotime("Sunday +$day days"));
                            }
                        ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="d-flex align-items-center mb-1">
                                            <?php
                                            $icons = [
                                                'meal' => 'bi-egg-fried',
                                                'water' => 'bi-droplet',
                                                'exercise' => 'bi-heart-pulse',
                                                'sleep' => 'bi-moon'
                                            ];
                                            $colors = [
                                                'meal' => 'primary',
                                                'water' => 'info',
                                                'exercise' => 'success',
                                                'sleep' => 'warning'
                                            ];
                                            ?>
                                            <span class="badge bg-<?php echo $colors[$reminder['reminder_type']]; ?> me-2">
                                                <i class="bi <?php echo $icons[$reminder['reminder_type']]; ?>"></i>
                                                <?php echo ucfirst($reminder['reminder_type']); ?>
                                            </span>
                                            <h6 class="mb-0"><?php echo date('g:i A', strtotime($reminder['reminder_time'])); ?></h6>
                                        </div>
                                        <p class="mb-1 small">
                                            <?php if ($reminder['message']): ?>
                                                <?php echo htmlspecialchars($reminder['message']); ?>
                                            <?php else: ?>
                                                <span class="text-muted"><?php echo getDefaultMessage($reminder['reminder_type']); ?></span>
                                            <?php endif; ?>
                                        </p>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar-week"></i>
                                            <?php echo implode(', ', $day_names); ?>
                                        </small>
                                    </div>
                                    <div class="btn-group">
                                        <!-- Toggle Active/Inactive -->
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="reminder_id" value="<?php echo $reminder['id']; ?>">
                                            <input type="hidden" name="is_active" value="<?php echo $reminder['is_active'] ? '0' : '1'; ?>">
                                            <button type="submit" name="toggle_reminder" 
                                                    class="btn btn-sm <?php echo $reminder['is_active'] ? 'btn-success' : 'btn-outline-secondary'; ?>"
                                                    title="<?php echo $reminder['is_active'] ? 'Active' : 'Inactive'; ?>">
                                                <i class="bi <?php echo $reminder['is_active'] ? 'bi-bell' : 'bi-bell-slash'; ?>"></i>
                                            </button>
                                        </form>
                                        
                                        <!-- Delete -->
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="reminder_id" value="<?php echo $reminder['id']; ?>">
                                            <button type="submit" name="delete_reminder" 
                                                    class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('Delete this reminder?')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-5">
                        <i class="bi bi-bell-slash display-4 text-muted"></i>
                        <h4 class="mt-3">No Reminders Set</h4>
                        <p class="text-muted">Add your first reminder to stay on track!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Upcoming Reminders Today -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock"></i> Today's Schedule</h5>
            </div>
            <div class="card-body">
                <?php
                $today_day = date('N'); // 1 (Monday) through 7 (Sunday)
                $current_time = date('H:i');
                
                $today_query = "SELECT * FROM reminders 
                               WHERE user_id = $user_id 
                               AND is_active = 1
                               AND FIND_IN_SET('$today_day', days_of_week) > 0
                               ORDER BY reminder_time";
                $today_result = mysqli_query($conn, $today_query);
                
                if (mysqli_num_rows($today_result) > 0):
                ?>
                    <div class="timeline">
                        <?php while ($reminder = mysqli_fetch_assoc($today_result)): 
                            $is_passed = strtotime($reminder['reminder_time']) < strtotime($current_time);
                        ?>
                            <div class="timeline-item <?php echo $is_passed ? 'text-muted' : ''; ?>">
                                <div class="timeline-time">
                                    <?php echo date('g:i A', strtotime($reminder['reminder_time'])); ?>
                                    <?php if (!$is_passed): ?>
                                        <small class="text-success">
                                            (in <?php echo round((strtotime($reminder['reminder_time']) - time()) / 60); ?> min)
                                        </small>
                                    <?php endif; ?>
                                </div>
                                <div class="timeline-content">
                                    <i class="bi 
                                        <?php echo $reminder['reminder_type'] == 'meal' ? 'bi-egg-fried' : ''; ?>
                                        <?php echo $reminder['reminder_type'] == 'water' ? 'bi-droplet' : ''; ?>
                                        <?php echo $reminder['reminder_type'] == 'exercise' ? 'bi-heart-pulse' : ''; ?>
                                        <?php echo $reminder['reminder_type'] == 'sleep' ? 'bi-moon' : ''; ?>
                                    "></i>
                                    <?php echo $reminder['message'] ?: getDefaultMessage($reminder['reminder_type']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    
                    <style>
                    .timeline {
                        border-left: 2px solid #dee2e6;
                        margin-left: 10px;
                        padding-left: 20px;
                    }
                    .timeline-item {
                        margin-bottom: 15px;
                        position: relative;
                    }
                    .timeline-item:before {
                        content: '';
                        position: absolute;
                        left: -26px;
                        top: 5px;
                        width: 10px;
                        height: 10px;
                        border-radius: 50%;
                        background: #28a745;
                    }
                    .timeline-item.text-muted:before {
                        background: #6c757d;
                    }
                    .timeline-time {
                        font-size: 0.85rem;
                        color: #6c757d;
                    }
                    .timeline-content {
                        margin-top: 2px;
                    }
                    </style>
                <?php else: ?>
                    <p class="text-muted text-center py-3">No reminders scheduled for today.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
// Day selection helper functions
function selectAllDays() {
    document.querySelectorAll('input[name="days[]"]').forEach(checkbox => {
        checkbox.checked = true;
        checkbox.parentElement.classList.add('active');
    });
}

function clearAllDays() {
    document.querySelectorAll('input[name="days[]"]').forEach(checkbox => {
        checkbox.checked = false;
        checkbox.parentElement.classList.remove('active');
    });
}

function selectWeekdays() {
    clearAllDays();
    document.querySelectorAll('input[name="days[]"]').forEach((checkbox, index) => {
        if (index < 5) { // Monday to Friday (0-4)
            checkbox.checked = true;
            checkbox.parentElement.classList.add('active');
        }
    });
}

// Update button styles when checkboxes change
document.querySelectorAll('input[name="days[]"]').forEach(checkbox => {
    checkbox.addEventListener('change', function() {
        if (this.checked) {
            this.parentElement.classList.add('active');
        } else {
            this.parentElement.classList.remove('active');
        }
    });
});

// Set default message based on type
document.getElementById('reminder_type').addEventListener('change', function() {
    const type = this.value;
    const messageField = document.getElementById('message');
    const defaultMessages = {
        'meal': "Time for a meal! Don't forget to log it.",
        'water': "Stay hydrated! Drink a glass of water.",
        'exercise': "Time to move! Get some exercise.",
        'sleep': "Time to wind down. Prepare for bed."
    };
    
    if (!messageField.value || messageField.value === getDefaultMessage(type)) {
        messageField.value = defaultMessages[type];
        messageField.placeholder = defaultMessages[type];
    }
});

function getDefaultMessage(type) {
    const messages = {
        'meal': "Time for a meal! Don't forget to log it.",
        'water': "Stay hydrated! Drink a glass of water.",
        'exercise': "Time to move! Get some exercise.",
        'sleep': "Time to wind down. Prepare for bed."
    };
    return messages[type] || "Reminder time!";
}

// Initialize default message
document.getElementById('reminder_type').dispatchEvent(new Event('change'));
</script>

<?php include 'includes/footer.php'; ?>