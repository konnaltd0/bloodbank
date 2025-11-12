<?php
$page_title = "Request Blood";
require_once 'includes/header.php';

$errors = [];
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();
    
    // Sanitize and validate input
    $form_data = [
        'patient_name' => sanitizeInput($_POST['patient_name'] ?? ''),
        'blood_group' => sanitizeInput($_POST['blood_group'] ?? ''),
        'units_needed' => intval($_POST['units_needed'] ?? 0),
        'hospital_name' => sanitizeInput($_POST['hospital_name'] ?? ''),
        'blood_giving_date' => sanitizeInput($_POST['blood_giving_date'] ?? ''),
        'blood_giving_time' => sanitizeInput($_POST['blood_giving_time'] ?? ''),
        'contact_number' => sanitizeInput($_POST['contact_number'] ?? ''),
        'urgency_level' => sanitizeInput($_POST['urgency_level'] ?? ''),
        'additional_notes' => sanitizeInput($_POST['additional_notes'] ?? '')
    ];
    
    // Validation
    if (empty($form_data['patient_name'])) {
        $errors['patient_name'] = 'Patient name is required';
    }
    
    if (empty($form_data['blood_group'])) {
        $errors['blood_group'] = 'Blood group is required';
    }
    
    if ($form_data['units_needed'] < 1 || $form_data['units_needed'] > 10) {
        $errors['units_needed'] = 'Units needed must be between 1 and 10';
    }
    
    if (empty($form_data['hospital_name'])) {
        $errors['hospital_name'] = 'Hospital/clinic name is required';
    }
    
    if (empty($form_data['blood_giving_date'])) {
        $errors['blood_giving_date'] = 'Blood giving date is required';
    } else {
        $giving_date = new DateTime($form_data['blood_giving_date']);
        $today = new DateTime();
        if ($giving_date < $today) {
            $errors['blood_giving_date'] = 'Blood giving date cannot be in the past';
        }
    }
    
    if (empty($form_data['blood_giving_time'])) {
        $errors['blood_giving_time'] = 'Blood giving time is required';
    }
    
    if (empty($form_data['contact_number'])) {
        $errors['contact_number'] = 'Contact number is required';
    } elseif (!validatePhone($form_data['contact_number'])) {
        $errors['contact_number'] = 'Please enter a valid Bangladesh phone number';
    }
    
    if (empty($form_data['urgency_level'])) {
        $errors['urgency_level'] = 'Urgency level is required';
    }
    
    // If no errors, create the blood request
    if (empty($errors)) {
        try {
            $stmt = $db->prepare("
                INSERT INTO blood_requests (
                    patient_name, blood_group, units_needed, hospital_name, 
                    blood_giving_date, blood_giving_time, contact_number, 
                    urgency_level, additional_notes
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $form_data['patient_name'],
                $form_data['blood_group'],
                $form_data['units_needed'],
                $form_data['hospital_name'],
                $form_data['blood_giving_date'],
                $form_data['blood_giving_time'],
                $form_data['contact_number'],
                $form_data['urgency_level'],
                $form_data['additional_notes']
            ]);
            
            $request_id = $db->lastInsertId();
            
            // Send email notifications to eligible donors
            require_once 'includes/email-notifications.php';
            $notification_result = sendBloodRequestNotifications($request_id, $form_data['blood_group']);
            
            // Log the request
            logActivity("New blood request created: " . $form_data['patient_name'] . " needs " . $form_data['blood_group'], null);
            
            $success_message = 'Blood request submitted successfully! ';
            if ($notification_result['sent'] > 0) {
                $success_message .= $notification_result['sent'] . ' donors have been notified.';
            } else {
                $success_message .= 'We will notify eligible donors as soon as possible.';
            }
            
            showSuccess($success_message);
            redirect('blood-requests.php');
            
        } catch(PDOException $e) {
            $errors['general'] = 'Failed to submit blood request. Please try again.';
            logActivity("Blood request submission failed: " . $e->getMessage());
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
                            <i class="fas fa-hand-holding-medical"></i> Request Blood
                        </h2>
                    </div>
                    
                    <?php if (!empty($errors['general'])): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle"></i> <?php echo $errors['general']; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Important:</strong> Please provide accurate information. This request will be sent to eligible donors who can help save a life.
                    </div>
                    
                    <form method="POST" data-validate="true">
                        <div class="row">
                            <!-- Patient Information -->
                            <div class="col-6">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                    <i class="fas fa-user-injured"></i> Patient Information
                                </h4>
                                
                                <div class="form-group">
                                    <label for="patient_name" class="form-label">Patient Name *</label>
                                    <input type="text" id="patient_name" name="patient_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['patient_name'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['patient_name'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['patient_name']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="blood_group" class="form-label">Blood Group *</label>
                                            <select id="blood_group" name="blood_group" class="form-control" required>
                                                <option value="">Select Blood Group</option>
                                                <?php
                                                $blood_types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                                                foreach ($blood_types as $type) {
                                                    $selected = ($form_data['blood_group'] ?? '') == $type ? 'selected' : '';
                                                    echo "<option value=\"$type\" $selected>$type</option>";
                                                }
                                                ?>
                                            </select>
                                            <?php if (!empty($errors['blood_group'])): ?>
                                                <div class="invalid-feedback"><?php echo $errors['blood_group']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="units_needed" class="form-label">Units Needed *</label>
                                            <select id="units_needed" name="units_needed" class="form-control" required>
                                                <option value="">Select Units</option>
                                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                                    <option value="<?php echo $i; ?>" <?php echo ($form_data['units_needed'] ?? 0) == $i ? 'selected' : ''; ?>>
                                                        <?php echo $i; ?> Unit<?php echo $i > 1 ? 's' : ''; ?>
                                                    </option>
                                                <?php endfor; ?>
                                            </select>
                                            <?php if (!empty($errors['units_needed'])): ?>
                                                <div class="invalid-feedback"><?php echo $errors['units_needed']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="urgency_level" class="form-label">Urgency Level *</label>
                                    <select id="urgency_level" name="urgency_level" class="form-control" required>
                                        <option value="">Select Urgency Level</option>
                                        <option value="Low" <?php echo ($form_data['urgency_level'] ?? '') == 'Low' ? 'selected' : ''; ?>>Low - Within a week</option>
                                        <option value="Medium" <?php echo ($form_data['urgency_level'] ?? '') == 'Medium' ? 'selected' : ''; ?>>Medium - Within 2-3 days</option>
                                        <option value="High" <?php echo ($form_data['urgency_level'] ?? '') == 'High' ? 'selected' : ''; ?>>High - Within 24 hours</option>
                                        <option value="Critical" <?php echo ($form_data['urgency_level'] ?? '') == 'Critical' ? 'selected' : ''; ?>>Critical - Immediate</option>
                                    </select>
                                    <?php if (!empty($errors['urgency_level'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['urgency_level']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Hospital & Contact Information -->
                            <div class="col-6">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                    <i class="fas fa-hospital"></i> Hospital & Contact
                                </h4>
                                
                                <div class="form-group">
                                    <label for="hospital_name" class="form-label">Hospital/Clinic Name *</label>
                                    <input type="text" id="hospital_name" name="hospital_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($form_data['hospital_name'] ?? ''); ?>" required>
                                    <?php if (!empty($errors['hospital_name'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['hospital_name']; ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="blood_giving_date" class="form-label">Date Needed *</label>
                                            <input type="date" id="blood_giving_date" name="blood_giving_date" class="form-control" 
                                                   min="<?php echo date('Y-m-d'); ?>" 
                                                   value="<?php echo $form_data['blood_giving_date'] ?? ''; ?>" required>
                                            <?php if (!empty($errors['blood_giving_date'])): ?>
                                                <div class="invalid-feedback"><?php echo $errors['blood_giving_date']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label for="blood_giving_time" class="form-label">Time Needed *</label>
                                            <input type="time" id="blood_giving_time" name="blood_giving_time" class="form-control" 
                                                   value="<?php echo $form_data['blood_giving_time'] ?? ''; ?>" required>
                                            <?php if (!empty($errors['blood_giving_time'])): ?>
                                                <div class="invalid-feedback"><?php echo $errors['blood_giving_time']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label for="contact_number" class="form-label">Contact Number *</label>
                                    <input type="tel" id="contact_number" name="contact_number" class="form-control" 
                                           placeholder="01XXXXXXXXX" value="<?php echo htmlspecialchars($form_data['contact_number'] ?? ''); ?>" required>
                                    <small class="text-muted">Donors will contact you on this number</small>
                                    <?php if (!empty($errors['contact_number'])): ?>
                                        <div class="invalid-feedback"><?php echo $errors['contact_number']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Additional Information -->
                        <div class="form-group">
                            <h4 style="color: var(--navy-blue); margin-bottom: 1.5rem; border-bottom: 2px solid var(--bright-orange); padding-bottom: 0.5rem;">
                                <i class="fas fa-notes-medical"></i> Additional Information
                            </h4>
                            <label for="additional_notes" class="form-label">Additional Notes</label>
                            <textarea id="additional_notes" name="additional_notes" class="form-control" rows="4" 
                                      placeholder="Any additional information that might help donors (e.g., specific requirements, location details, etc.)"><?php echo htmlspecialchars($form_data['additional_notes'] ?? ''); ?></textarea>
                        </div>
                        
                        <!-- Important Notice -->
                        <div style="background: #fff3cd; padding: 1.5rem; border-radius: 10px; border-left: 4px solid var(--warning-orange); margin: 2rem 0;">
                            <h5 style="color: #856404; margin-bottom: 1rem;">
                                <i class="fas fa-exclamation-triangle"></i> Important Notice
                            </h5>
                            <ul style="margin-bottom: 0; color: #856404;">
                                <li>This request will be sent to all eligible donors with matching blood types</li>
                                <li>Donors will contact you directly on the provided phone number</li>
                                <li>Please ensure all information is accurate and up-to-date</li>
                                <li>For emergency cases, also contact the hospital's blood bank directly</li>
                                <li>This is a free service provided by KUES Blood Bank</li>
                            </ul>
                        </div>
                        
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem; font-size: 1.1rem;">
                                <i class="fas fa-paper-plane"></i> Submit Blood Request
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
