<?php
$page_title = "Become a Donor";
require_once 'includes/header.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('dashboard.php');
}

$errors = [];
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();
    
    // Sanitize and validate input
    $form_data = [
        'full_name' => sanitizeInput($_POST['full_name'] ?? ''),
        'blood_type' => sanitizeInput($_POST['blood_type'] ?? ''),
        'date_of_birth' => sanitizeInput($_POST['date_of_birth'] ?? ''),
        'gender' => sanitizeInput($_POST['gender'] ?? ''),
        'phone_number' => sanitizeInput($_POST['phone_number'] ?? ''),
        'email' => sanitizeInput($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirm_password' => $_POST['confirm_password'] ?? '',
        'permanent_address' => sanitizeInput($_POST['permanent_address'] ?? ''),
        'current_city' => sanitizeInput($_POST['current_city'] ?? ''),
        'last_donation_date' => sanitizeInput($_POST['last_donation_date'] ?? ''),
        'emergency_contact_name' => sanitizeInput($_POST['emergency_contact_name'] ?? ''),
        'emergency_contact_phone' => sanitizeInput($_POST['emergency_contact_phone'] ?? ''),
        'medical_history' => sanitizeInput($_POST['medical_history'] ?? ''),
        'weight' => floatval($_POST['weight'] ?? 0),
        'terms_accepted' => isset($_POST['terms_accepted'])
    ];
    
    // Validation
    if (empty($form_data['full_name'])) {
        $errors['full_name'] = 'Full name is required';
    }
    
    if (empty($form_data['blood_type'])) {
        $errors['blood_type'] = 'Blood type is required';
    }
    
    if (empty($form_data['date_of_birth'])) {
        $errors['date_of_birth'] = 'Date of birth is required';
    } else {
        $age = calculateAge($form_data['date_of_birth']);
        if ($age < MIN_AGE || $age > MAX_AGE) {
            $errors['date_of_birth'] = 'Age must be between ' . MIN_AGE . ' and ' . MAX_AGE . ' years';
        }
    }
    
    if (empty($form_data['gender'])) {
        $errors['gender'] = 'Gender is required';
    }
    
    if (empty($form_data['phone_number'])) {
        $errors['phone_number'] = 'Phone number is required';
    } elseif (!validatePhone($form_data['phone_number'])) {
        $errors['phone_number'] = 'Please enter a valid Bangladesh phone number';
    }
    
    if (empty($form_data['email'])) {
        $errors['email'] = 'Email is required';
    } elseif (!validateEmail($form_data['email'])) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    if (empty($form_data['password'])) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($form_data['password']) < PASSWORD_MIN_LENGTH) {
        $errors['password'] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long';
    }
    
    if ($form_data['password'] !== $form_data['confirm_password']) {
        $errors['confirm_password'] = 'Passwords do not match';
    }
    
    if (empty($form_data['permanent_address'])) {
        $errors['permanent_address'] = 'Permanent address is required';
    }
    
    if (empty($form_data['current_city'])) {
        $errors['current_city'] = 'Current city is required';
    }
    
    if (empty($form_data['emergency_contact_name'])) {
        $errors['emergency_contact_name'] = 'Emergency contact name is required';
    }
    
    if (empty($form_data['emergency_contact_phone'])) {
        $errors['emergency_contact_phone'] = 'Emergency contact phone is required';
    } elseif (!validatePhone($form_data['emergency_contact_phone'])) {
        $errors['emergency_contact_phone'] = 'Please enter a valid phone number';
    }
    
    if ($form_data['weight'] < MIN_WEIGHT) {
        $errors['weight'] = 'Weight must be at least ' . MIN_WEIGHT . ' kg';
    }
    
    if (!$form_data['terms_accepted']) {
        $errors['terms_accepted'] = 'You must accept the terms and conditions';
    }
    
    // Check for duplicate email and phone
    if (empty($errors['email'])) {
        try {
            $stmt = $db->prepare("SELECT id FROM donors WHERE email = ?");
            $stmt->execute([$form_data['email']]);
            if ($stmt->fetch()) {
                $errors['email'] = 'This email is already registered';
            }
        } catch(PDOException $e) {
            $errors['email'] = 'Error checking email availability';
        }
    }
    
    if (empty($errors['phone_number'])) {
        try {
            $stmt = $db->prepare("SELECT id FROM donors WHERE phone_number = ?");
            $stmt->execute([$form_data['phone_number']]);
            if ($stmt->fetch()) {
                $errors['phone_number'] = 'This phone number is already registered';
            }
        } catch(PDOException $e) {
            $errors['phone_number'] = 'Error checking phone availability';
        }
    }
    
    // If no errors, register the donor
    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO donors (
                    full_name, blood_type, date_of_birth, gender, phone_number, email, 
                    password_hash, permanent_address, current_city, last_donation_date,
                    emergency_contact_name, emergency_contact_phone, medical_history, weight
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $password_hash = hashPassword($form_data['password']);
            $last_donation_date = !empty($form_data['last_donation_date']) ? $form_data['last_donation_date'] : null;
            
            $stmt->execute([
                $form_data['full_name'],
                $form_data['blood_type'],
                $form_data['date_of_birth'],
                $form_data['gender'],
                $form_data['phone_number'],
                $form_data['email'],
                $password_hash,
                $form_data['permanent_address'],
                $form_data['current_city'],
                $last_donation_date,
                $form_data['emergency_contact_name'],
                $form_data['emergency_contact_phone'],
                $form_data['medical_history'],
                $form_data['weight']
            ]);
            
            // Log the registration
            logActivity("New donor registered: " . $form_data['email'], $db->lastInsertId());
            
            showSuccess('Registration successful! You can now log in to your account.');
            redirect('login.php');
            
        } catch(PDOException $e) {
            $errors['general'] = 'Registration failed. Please try again.';
            logActivity("Registration failed for " . $form_data['email'] . ": " . $e->getMessage());
        }
    }
}
?>

<section class="section">
    <div class="container">
        <div class="row">
            <div class="col-8" style="margin: 0 auto;">
                <div class="card">
                    <div class="card-header">
                        <h2 style="color: white; margin: 0;">
                            <i class="fas fa-user-plus"></i> Become a Blood Donor
                        </h2>
                    </div>
                    
                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $errors['general']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" data-validate="true">
                        <div class="row">
                            <!-- Personal Information -->
                            <div class="col-6">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                    <i class="fas fa-user"></i> Personal Information
                                </h4>
                                
                                <div class="form-group">
                                    <label for="full_name" class="form-label">Full Name *</label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['full_name'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['full_name'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['full_name']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="blood_type" class="form-label">Blood Type *</label>
                                            <select id="blood_type" name="blood_type" class="form-control" required>
                                                <option value="">Select Blood Type</option>
                                                <?php
                                                $blood_types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                                                foreach ($blood_types as $type) {
                                                    $selected = ($form_data['blood_type'] ?? '') == $type ? 'selected' : '';
                                                    echo "<option value=\"$type\" $selected>$type</option>";
                                                }
                                                ?>
                                            </select>
                                            <?php if (!empty($errors['blood_type'])): ?>
                                                <div class="invalid-feedback"><?php echo $errors['blood_type']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="weight" class="form-label">Weight (kg) *</label>
                                            <input type="number" id="weight" name="weight" class="form-control" 
                                                   min="30" max="200" step="0.1" 
                                                   value="<?php echo $form_data['weight'] ?? ''; ?>" required>
                                            <?php if (!empty($errors['weight'])): ?>
                                                <div class="invalid-feedback"><?php echo $errors['weight']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="date_of_birth" class="form-label">Date of Birth *</label>
                                            <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" 
                                                   value="<?php echo $form_data['date_of_birth'] ?? ''; ?>" required>
                                            <?php if (!empty($errors['date_of_birth'])): ?>
                                                <div class="invalid-feedback"><?php echo $errors['date_of_birth']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="gender" class="form-label">Gender *</label>
                                            <select id="gender" name="gender" class="form-control" required>
                                                <option value="">Select Gender</option>
                                                <option value="Male" <?php echo ($form_data['gender'] ?? '') == 'Male' ? 'selected' : ''; ?>>Male</option>
                                                <option value="Female" <?php echo ($form_data['gender'] ?? '') == 'Female' ? 'selected' : ''; ?>>Female</option>
                                                <option value="Other" <?php echo ($form_data['gender'] ?? '') == 'Other' ? 'selected' : ''; ?>>Other</option>
                                            </select>
                                            <?php if (!empty($errors['gender'])): ?>
                                                <div class="invalid-feedback"><?php echo $errors['gender']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="last_donation_date" class="form-label">Last Donation Date (if applicable)</label>
                                    <input type="date" id="last_donation_date" name="last_donation_date" class="form-control" 
                                           value="<?php echo $form_data['last_donation_date'] ?? ''; ?>">
                                    <small class="text-muted">Leave blank if you've never donated before</small>
                                </div>
                            </div>
                            
                            <!-- Contact Information -->
                            <div class="col-6">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                    <i class="fas fa-phone"></i> Contact Information
                                </h4>
                                
                                <div class="form-group">
                                    <label for="phone_number" class="form-label">Phone Number *</label>
                                    <input type="tel" id="phone_number" name="phone_number" class="form-control" 
                                           placeholder="01XXXXXXXXX" value="<?php echo htmlspecialchars($form_data['phone_number'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['phone_number'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['phone_number']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input type="email" id="email" name="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['email'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['email']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="permanent_address" class="form-label">Permanent Address *</label>
                                    <textarea id="permanent_address" name="permanent_address" class="form-control" 
                                              rows="3" required><?php echo htmlspecialchars($form_data['permanent_address'] ?? ''); ?></textarea>
                                    <?php if (!empty($errors['permanent_address'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['permanent_address']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="current_city" class="form-label">Current City *</label>
                                    <input type="text" id="current_city" name="current_city" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['current_city'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['current_city'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['current_city']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <!-- Emergency Contact -->
                            <div class="col-6">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                    <i class="fas fa-exclamation-triangle"></i> Emergency Contact
                                </h4>
                                
                                <div class="form-group">
                                    <label for="emergency_contact_name" class="form-label">Emergency Contact Name *</label>
                                    <input type="text" id="emergency_contact_name" name="emergency_contact_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['emergency_contact_name'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['emergency_contact_name'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['emergency_contact_name']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="emergency_contact_phone" class="form-label">Emergency Contact Phone *</label>
                                    <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone" class="form-control" 
                                           placeholder="01XXXXXXXXX" value="<?php echo htmlspecialchars($form_data['emergency_contact_phone'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['emergency_contact_phone'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['emergency_contact_phone']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Account Security -->
                            <div class="col-6">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                    <i class="fas fa-lock"></i> Account Security
                                </h4>
                                
                                <div class="form-group">
                                    <label for="password" class="form-label">Password *</label>
                                    <input type="password" id="password" name="password" class="form-control" required>
                                    <small class="text-muted">Minimum 8 characters</small>
                                    <?php if (!empty($errors['password'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['password']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                    <?php if (!empty($errors['confirm_password'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['confirm_password']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Medical History -->
                        <div class="form-group">
                            <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                <i class="fas fa-notes-medical"></i> Medical History
                            </h4>
                            <label for="medical_history" class="form-label">Medical History & Current Medications</label>
                            <textarea id="medical_history" name="medical_history" class="form-control" rows="4" 
                                      placeholder="Please list any medical conditions, allergies, or medications you are currently taking..."><?php echo htmlspecialchars($form_data['medical_history'] ?? ''); ?></textarea>
                            <small class="text-muted">This information helps ensure safe blood donation</small>
                        </div>
                        
                        <!-- Terms and Conditions -->
                        <div class="form-group">
                            <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 10px; border-left: 4px solid var(--bright-orange);">
                                <h5 style="color: var(--navy-blue); margin-bottom: 1rem;">
                                    <i class="fas fa-info-circle"></i> Blood Donation Requirements
                                </h5>
                                <ul style="margin-bottom: 1rem; color: #555;">
                                    <li>Must be between 18-45 years of age</li>
                                    <li>Must weigh at least 50 kg</li>
                                    <li>Must wait 90 days between donations</li>
                                    <li>Must be in good health</li>
                                    <li>Must not have donated blood in the last 90 days</li>
                                </ul>
                                
                                <div style="margin-top: 1rem;">
                                    <label style="display: flex; align-items: center; cursor: pointer;">
                                        <input type="checkbox" name="terms_accepted" value="1" 
                                               <?php echo ($form_data['terms_accepted'] ?? false) ? 'checked' : ''; ?>
                                               style="margin-right: 0.5rem; transform: scale(1.2);">
                                        <span>I understand and accept the blood donation requirements and agree to provide accurate information. I consent to being contacted for blood donation requests.</span>
                                    </label>
                                    <?php if (!empty($errors['terms_accepted'])): ?>
                                        <div class="invalid-feedback" style="display: block;"><?php echo $errors['terms_accepted']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="text-center" style="margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem; font-size: 1.1rem;">
                                <i class="fas fa-user-plus"></i> Register as Donor
                            </button>
                        </div>
                    </form>
                    
                    <div class="text-center" style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e9ecef;">
                        <p>Already have an account? <a href="login.php" style="color: var(--bright-orange); font-weight: 600;">Login here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
