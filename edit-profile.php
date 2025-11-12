<?php
$page_title = "Edit Profile";
require_once 'includes/header.php';

// Require login
requireLogin();

// Get database connection
$database = new Database();
$db = $database->getConnection();

$errors = [];
$success = false;

try {
    // Get current donor information
    $stmt = $db->prepare("SELECT * FROM donors WHERE id = ?");
    $stmt->execute([$_SESSION['donor_id']]);
    $donor = $stmt->fetch();
    
    if (!$donor) {
        showError('Donor not found.');
        redirect('dashboard.php');
    }
    
} catch(PDOException $e) {
    showError('Error loading profile data.');
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize and validate input
    $form_data = [
        'full_name' => sanitizeInput($_POST['full_name'] ?? ''),
        'phone_number' => sanitizeInput($_POST['phone_number'] ?? ''),
        'permanent_address' => sanitizeInput($_POST['permanent_address'] ?? ''),
        'current_city' => sanitizeInput($_POST['current_city'] ?? ''),
        'emergency_contact_name' => sanitizeInput($_POST['emergency_contact_name'] ?? ''),
        'emergency_contact_phone' => sanitizeInput($_POST['emergency_contact_phone'] ?? ''),
        'medical_history' => sanitizeInput($_POST['medical_history'] ?? ''),
        'weight' => floatval($_POST['weight'] ?? 0)
    ];
    
    // Validation
    if (empty($form_data['full_name'])) {
        $errors['full_name'] = 'Full name is required';
    }
    
    if (empty($form_data['phone_number'])) {
        $errors['phone_number'] = 'Phone number is required';
    } elseif (!validatePhone($form_data['phone_number'])) {
        $errors['phone_number'] = 'Please enter a valid Bangladesh phone number';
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
    
    // Check for duplicate phone (excluding current user)
    if (empty($errors['phone_number']) && $form_data['phone_number'] != $donor['phone_number']) {
        try {
            $stmt = $db->prepare("SELECT id FROM donors WHERE phone_number = ? AND id != ?");
            $stmt->execute([$form_data['phone_number'], $_SESSION['donor_id']]);
            if ($stmt->fetch()) {
                $errors['phone_number'] = 'This phone number is already registered';
            }
        } catch(PDOException $e) {
            $errors['phone_number'] = 'Error checking phone availability';
        }
    }
    
    // If no errors, update the profile
    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                UPDATE donors SET 
                    full_name = ?, phone_number = ?, permanent_address = ?, 
                    current_city = ?, emergency_contact_name = ?, emergency_contact_phone = ?, 
                    medical_history = ?, weight = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?
            ");
            
            $stmt->execute([
                $form_data['full_name'],
                $form_data['phone_number'],
                $form_data['permanent_address'],
                $form_data['current_city'],
                $form_data['emergency_contact_name'],
                $form_data['emergency_contact_phone'],
                $form_data['medical_history'],
                $form_data['weight'],
                $_SESSION['donor_id']
            ]);
            
            // Update session data
            $_SESSION['donor_name'] = $form_data['full_name'];
            
            // Log the update
            logActivity("Profile updated", $_SESSION['donor_id']);
            
            showSuccess('Profile updated successfully!');
            $success = true;
            
            // Refresh donor data
            $stmt = $db->prepare("SELECT * FROM donors WHERE id = ?");
            $stmt->execute([$_SESSION['donor_id']]);
            $donor = $stmt->fetch();
            
        } catch(PDOException $e) {
            $errors['general'] = 'Failed to update profile. Please try again.';
            logActivity("Profile update failed for donor " . $_SESSION['donor_id'] . ": " . $e->getMessage());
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
                            <i class="fas fa-user-edit"></i> Edit Profile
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
                                           value="<?php echo htmlspecialchars($donor['full_name']); ?>" required>
                                    <?php if (!empty($errors['full_name'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['full_name']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="weight" class="form-label">Weight (kg) *</label>
                                    <input type="number" id="weight" name="weight" class="form-control" 
                                           min="30" max="200" step="0.1" 
                                           value="<?php echo $donor['weight']; ?>" required>
                                    <?php if (!empty($errors['weight'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['weight']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Read-only fields -->
                                <div class="form-group">
                                    <label class="form-label">Blood Type</label>
                                    <div style="display: flex; align-items: center;">
                                        <span class="blood-type" style="width: 40px; height: 40px; line-height: 40px; font-size: 1rem; margin-right: 1rem;">
                                            <?php echo $donor['blood_type']; ?>
                                        </span>
                                        <span style="color: var(--dark-gray);">Cannot be changed</span>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Date of Birth</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo formatDate($donor['date_of_birth']); ?> (Age: <?php echo calculateAge($donor['date_of_birth']); ?>)" 
                                           readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($donor['email']); ?>" 
                                           readonly style="background-color: #f8f9fa;">
                                    <small class="text-muted">Contact support to change email address</small>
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
                                           placeholder="01XXXXXXXXX" value="<?php echo htmlspecialchars($donor['phone_number']); ?>" required>
                                    <?php if (!empty($errors['phone_number'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['phone_number']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="permanent_address" class="form-label">Permanent Address *</label>
                                    <textarea id="permanent_address" name="permanent_address" class="form-control" 
                                              rows="3" required><?php echo htmlspecialchars($donor['permanent_address']); ?></textarea>
                                    <?php if (!empty($errors['permanent_address'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['permanent_address']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="current_city" class="form-label">Current City *</label>
                                    <input type="text" id="current_city" name="current_city" class="form-control" 
                                           value="<?php echo htmlspecialchars($donor['current_city']); ?>" required>
                                    <?php if (!empty($errors['current_city'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['current_city']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Emergency Contact -->
                        <div class="row">
                            <div class="col-6">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                    <i class="fas fa-exclamation-triangle"></i> Emergency Contact
                                </h4>
                                
                                <div class="form-group">
                                    <label for="emergency_contact_name" class="form-label">Emergency Contact Name *</label>
                                    <input type="text" id="emergency_contact_name" name="emergency_contact_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($donor['emergency_contact_name']); ?>" required>
                                    <?php if (!empty($errors['emergency_contact_name'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['emergency_contact_name']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label for="emergency_contact_phone" class="form-label">Emergency Contact Phone *</label>
                                    <input type="tel" id="emergency_contact_phone" name="emergency_contact_phone" class="form-control" 
                                           placeholder="01XXXXXXXXX" value="<?php echo htmlspecialchars($donor['emergency_contact_phone']); ?>" required>
                                    <?php if (!empty($errors['emergency_contact_phone'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['emergency_contact_phone']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="col-6">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                    <i class="fas fa-info-circle"></i> Account Information
                                </h4>
                                
                                <div class="form-group">
                                    <label class="form-label">Registration Date</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo formatDate($donor['registration_date']); ?>" 
                                           readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Last Donation Date</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo $donor['last_donation_date'] ? formatDate($donor['last_donation_date']) : 'Never'; ?>" 
                                           readonly style="background-color: #f8f9fa;">
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Account Status</label>
                                    <div>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check-circle"></i> Active
                                        </span>
                                    </div>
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
                                      placeholder="Please list any medical conditions, allergies, or medications you are currently taking..."><?php echo htmlspecialchars($donor['medical_history']); ?></textarea>
                            <small class="text-muted">This information helps ensure safe blood donation</small>
                        </div>
                        
                        <div class="text-center" style="margin-top: 2rem;">
                            <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem; font-size: 1.1rem;">
                                <i class="fas fa-save"></i> Update Profile
                            </button>
                            <a href="dashboard.php" class="btn btn-secondary" style="padding: 1rem 3rem; font-size: 1.1rem; margin-left: 1rem;">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Change Password Section -->
                <div class="card" style="margin-top: 2rem;">
                    <div class="card-header">
                        <h3 style="color: white; margin: 0;">
                            <i class="fas fa-lock"></i> Security Settings
                        </h3>
                    </div>
                    
                    <div style="padding: 2rem;">
                        <h5 style="color: var(--navy-blue); margin-bottom: 1rem;">Change Password</h5>
                        <p>For security reasons, password changes require additional verification.</p>
                        <a href="change-password.php" class="btn btn-secondary">
                            <i class="fas fa-key"></i> Change Password
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
