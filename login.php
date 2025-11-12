<?php
$page_title = "Login";
require_once 'includes/header.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Validation
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!validateEmail($email)) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    }
    
    // If no validation errors, attempt login
    if (empty($errors)) {
        $database = new Database();
        $db = $database->getConnection();
        
        try {
            $stmt = $db->prepare("SELECT id, full_name, email, password_hash, is_active FROM donors WHERE email = ?");
            $stmt->execute([$email]);
            $donor = $stmt->fetch();
            
            if ($donor && verifyPassword($password, $donor['password_hash'])) {
                if ($donor['is_active']) {
                    // Login successful
                    $_SESSION['donor_id'] = $donor['id'];
                    $_SESSION['donor_name'] = $donor['full_name'];
                    $_SESSION['donor_email'] = $donor['email'];
                    
                    // Log the login
                    logActivity("Donor logged in: " . $donor['email'], $donor['id']);
                    
                    showSuccess('Welcome back, ' . $donor['full_name'] . '!');
                    redirect('dashboard.php');
                } else {
                    $errors['general'] = 'Your account has been deactivated. Please contact support.';
                }
            } else {
                $errors['general'] = 'Invalid email or password';
                logActivity("Failed login attempt for: " . $email);
            }
        } catch(PDOException $e) {
            $errors['general'] = 'Login failed. Please try again.';
            logActivity("Login error for " . $email . ": " . $e->getMessage());
        }
    }
}
?>

<section class="section">
    <div class="container">
        <div class="row">
            <div class="col-4" style="margin: 0 auto;">
                <div class="card">
                    <div class="card-header">
                        <h2 style="color: white; margin: 0; text-align: center;">
                            <i class="fas fa-sign-in-alt"></i> Donor Login
                        </h2>
                    </div>
                    
                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $errors['general']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" data-validate="true">
                        <div class="form-group">
                            <label for="email" class="form-label">Email Address</label>
                            <input type="email" id="email" name="email" class="form-control" 
                                   value="<?php echo htmlspecialchars($email); ?>" required>
                            <?php if (!empty($errors['email'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" class="form-control" required>
                            <?php if (!empty($errors['password'])): ?>
                                <div class="invalid-feedback"><?php echo $errors['password']; ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center" style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e9ecef;">
                        <p>Don't have an account? <a href="register.php" style="color: var(--bright-orange); font-weight: 600;">Register as a donor</a></p>
                        <p><a href="forgot-password.php" style="color: var(--dark-gray);">Forgot your password?</a></p>
                    </div>
                </div>
                
                <!-- Quick Access for Visitors -->
                <div class="card" style="margin-top: 2rem;">
                    <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">
                        <i class="fas fa-users"></i> Quick Access
                    </h4>
                    <div class="text-center">
                        <a href="blood-inventory.php" class="btn btn-secondary" style="margin: 0.5rem;">
                            <i class="fas fa-list"></i> View Blood Inventory
                        </a>
                        <a href="blood-requests.php" class="btn btn-secondary" style="margin: 0.5rem;">
                            <i class="fas fa-clipboard-list"></i> View Blood Requests
                        </a>
                        <a href="request-blood.php" class="btn btn-primary" style="margin: 0.5rem;">
                            <i class="fas fa-hand-holding-medical"></i> Request Blood
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
