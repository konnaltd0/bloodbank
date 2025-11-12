<?php
$page_title = "Respond to Blood Request";
require_once 'includes/header.php';

// Require login
requireLogin();

// Get database connection
$database = new Database();
$db = $database->getConnection();

$request_id = intval($_GET['id'] ?? 0);
$action = sanitizeInput($_GET['action'] ?? '');

if (!$request_id) {
    showError('Invalid request ID.');
    redirect('blood-requests.php');
}

try {
    // Get blood request details
    $stmt = $db->prepare("SELECT * FROM blood_requests WHERE id = ?");
    $stmt->execute([$request_id]);
    $request = $stmt->fetch();
    
    if (!$request) {
        showError('Blood request not found.');
        redirect('blood-requests.php');
    }
    
    // Check if request is still active
    if (!in_array($request['status'], ['Pending', 'Partially Fulfilled'])) {
        showError('This blood request is no longer active.');
        redirect('blood-requests.php');
    }
    
    // Get donor information
    $stmt = $db->prepare("SELECT * FROM donors WHERE id = ?");
    $stmt->execute([$_SESSION['donor_id']]);
    $donor = $stmt->fetch();
    
    // Check if donor has already responded
    $stmt = $db->prepare("SELECT * FROM donation_responses WHERE request_id = ? AND donor_id = ?");
    $stmt->execute([$request_id, $_SESSION['donor_id']]);
    $existing_response = $stmt->fetch();
    
    // Check donor eligibility
    $eligibility = isDonorEligible($donor['date_of_birth'], $donor['weight'], $donor['last_donation_date']);
    
    // Check if donor's blood type is compatible
    $compatible_blood_types = getEligibleDonors($request['blood_group']);
    $is_compatible = in_array($donor['blood_type'], $compatible_blood_types);
    
} catch(PDOException $e) {
    showError('Error loading request details.');
    logActivity("Respond request error: " . $e->getMessage());
    redirect('blood-requests.php');
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $response = sanitizeInput($_POST['response'] ?? '');
    $units_committed = intval($_POST['units_committed'] ?? 1);
    
    if (!in_array($response, ['Accepted', 'Declined'])) {
        showError('Invalid response.');
    } elseif ($response == 'Accepted' && !$eligibility['eligible']) {
        showError('You are not currently eligible to donate blood.');
    } elseif ($response == 'Accepted' && !$is_compatible) {
        showError('Your blood type is not compatible with this request.');
    } elseif ($response == 'Accepted' && ($units_committed < 1 || $units_committed > $request['units_needed'])) {
        showError('Invalid number of units committed.');
    } else {
        try {
            if ($existing_response) {
                // Update existing response
                $stmt = $db->prepare("
                    UPDATE donation_responses 
                    SET response = ?, units_committed = ?, response_date = CURRENT_TIMESTAMP 
                    WHERE request_id = ? AND donor_id = ?
                ");
                $stmt->execute([$response, $units_committed, $request_id, $_SESSION['donor_id']]);
            } else {
                // Insert new response
                $stmt = $db->prepare("
                    INSERT INTO donation_responses (request_id, donor_id, response, units_committed) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$request_id, $_SESSION['donor_id'], $response, $units_committed]);
            }
            
            // Update blood request status if needed
            if ($response == 'Accepted') {
                $stmt = $db->prepare("
                    SELECT SUM(units_committed) as total_committed 
                    FROM donation_responses 
                    WHERE request_id = ? AND response = 'Accepted'
                ");
                $stmt->execute([$request_id]);
                $total_committed = $stmt->fetch()['total_committed'] ?? 0;
                
                $new_status = '';
                if ($total_committed >= $request['units_needed']) {
                    $new_status = 'Fulfilled';
                } else {
                    $new_status = 'Partially Fulfilled';
                }
                
                $stmt = $db->prepare("
                    UPDATE blood_requests 
                    SET status = ?, units_fulfilled = ? 
                    WHERE id = ?
                ");
                $stmt->execute([$new_status, $total_committed, $request_id]);
                
                // If accepted, update donor's last donation date (assuming they will donate)
                $stmt = $db->prepare("UPDATE donors SET last_donation_date = ? WHERE id = ?");
                $stmt->execute([$request['blood_giving_date'], $_SESSION['donor_id']]);
                
                // Send confirmation email
                require_once 'includes/email-notifications.php';
                sendDonationConfirmation($_SESSION['donor_id'], $request_id);
            }
            
            // Log the response
            logActivity("Donor responded to blood request #$request_id: $response", $_SESSION['donor_id']);
            
            $message = $response == 'Accepted' ? 
                'Thank you for accepting this blood request! The patient will contact you soon.' : 
                'Thank you for your response. We understand you cannot donate at this time.';
            
            showSuccess($message);
            redirect('dashboard.php');
            
        } catch(PDOException $e) {
            showError('Error saving your response. Please try again.');
            logActivity("Response save error: " . $e->getMessage());
        }
    }
}

// Handle quick actions from email links
if ($action && !$existing_response) {
    if ($action == 'accept' && $eligibility['eligible'] && $is_compatible) {
        // Auto-accept with 1 unit
        $_POST['response'] = 'Accepted';
        $_POST['units_committed'] = 1;
        $_SERVER['REQUEST_METHOD'] = 'POST';
    } elseif ($action == 'decline') {
        // Auto-decline
        $_POST['response'] = 'Declined';
        $_POST['units_committed'] = 0;
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }
}
?>

<section class="section">
    <div class="container">
        <div class="row">
            <div class="col-8" style="margin: 0 auto;">
                <!-- Request Details -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h2 style="color: white; margin: 0;">
                            <i class="fas fa-hand-holding-medical"></i> Blood Request Details
                        </h2>
                    </div>
                    
                    <div class="row">
                        <div class="col-8">
                            <div style="padding: 1rem;">
                                <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">
                                    Request #<?php echo str_pad($request['id'], 6, '0', STR_PAD_LEFT); ?>
                                </h4>
                                
                                <div class="row">
                                    <div class="col-6">
                                        <p><strong>Patient:</strong> <?php echo htmlspecialchars($request['patient_name']); ?></p>
                                        <p><strong>Hospital:</strong> <?php echo htmlspecialchars($request['hospital_name']); ?></p>
                                        <p><strong>Contact:</strong> <?php echo htmlspecialchars($request['contact_number']); ?></p>
                                        <p><strong>Date Needed:</strong> <?php echo formatDate($request['blood_giving_date']); ?></p>
                                        <p><strong>Time:</strong> <?php echo formatTime($request['blood_giving_time']); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <p><strong>Blood Group:</strong> 
                                            <span class="blood-type" style="width: 40px; height: 40px; line-height: 40px; font-size: 1rem; margin-left: 0.5rem;">
                                                <?php echo $request['blood_group']; ?>
                                            </span>
                                        </p>
                                        <p><strong>Units Needed:</strong> <?php echo $request['units_needed']; ?></p>
                                        <p><strong>Units Fulfilled:</strong> <?php echo $request['units_fulfilled']; ?></p>
                                        <p><strong>Urgency:</strong> 
                                            <?php
                                            $urgency_class = '';
                                            switch($request['urgency_level']) {
                                                case 'Critical': $urgency_class = 'badge-danger'; break;
                                                case 'High': $urgency_class = 'badge-warning'; break;
                                                case 'Medium': $urgency_class = 'badge-info'; break;
                                                default: $urgency_class = 'badge-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $urgency_class; ?>">
                                                <?php echo $request['urgency_level']; ?>
                                            </span>
                                        </p>
                                        <p><strong>Status:</strong> 
                                            <?php
                                            $status_class = '';
                                            switch($request['status']) {
                                                case 'Pending': $status_class = 'badge-warning'; break;
                                                case 'Partially Fulfilled': $status_class = 'badge-info'; break;
                                                case 'Fulfilled': $status_class = 'badge-success'; break;
                                                default: $status_class = 'badge-secondary';
                                            }
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>">
                                                <?php echo $request['status']; ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>
                                
                                <?php if (!empty($request['additional_notes'])): ?>
                                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 5px; margin-top: 1rem;">
                                        <strong>Additional Notes:</strong><br>
                                        <?php echo nl2br(htmlspecialchars($request['additional_notes'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="col-4">
                            <div style="background: var(--light-gray); padding: 1.5rem; border-radius: 0 0 15px 0;">
                                <h5 style="color: var(--navy-blue); margin-bottom: 1rem;">Your Compatibility</h5>
                                
                                <div style="margin-bottom: 1rem;">
                                    <strong>Your Blood Type:</strong> 
                                    <span class="blood-type" style="width: 35px; height: 35px; line-height: 35px; font-size: 0.9rem; margin-left: 0.5rem;">
                                        <?php echo $donor['blood_type']; ?>
                                    </span>
                                </div>
                                
                                <div style="margin-bottom: 1rem;">
                                    <strong>Compatibility:</strong><br>
                                    <?php if ($is_compatible): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check"></i> Compatible
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">
                                            <i class="fas fa-times"></i> Not Compatible
                                        </span>
                                    <?php endif; ?>
                                </div>
                                
                                <div style="margin-bottom: 1rem;">
                                    <strong>Eligibility:</strong><br>
                                    <?php if ($eligibility['eligible']): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check-circle"></i> Eligible
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">
                                            <i class="fas fa-exclamation-triangle"></i> Not Eligible
                                        </span>
                                        <br><small class="text-muted"><?php echo $eligibility['reason']; ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Response Form -->
                <?php if ($existing_response): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3 style="color: white; margin: 0;">
                                <i class="fas fa-reply"></i> Your Response
                            </h3>
                        </div>
                        
                        <div style="text-align: center; padding: 2rem;">
                            <div style="font-size: 4rem; margin-bottom: 1rem;">
                                <?php if ($existing_response['response'] == 'Accepted'): ?>
                                    <i class="fas fa-heart" style="color: var(--success-green);"></i>
                                <?php else: ?>
                                    <i class="fas fa-times-circle" style="color: var(--dark-gray);"></i>
                                <?php endif; ?>
                            </div>
                            
                            <h4>You have <?php echo strtolower($existing_response['response']); ?> this request</h4>
                            
                            <?php if ($existing_response['response'] == 'Accepted'): ?>
                                <p>You committed to donate <strong><?php echo $existing_response['units_committed']; ?> unit(s)</strong></p>
                                <p>Response date: <?php echo formatDate($existing_response['response_date']); ?></p>
                                
                                <div class="alert alert-success" style="margin-top: 2rem;">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Next Steps:</strong> The patient's contact person will reach out to you to coordinate the donation. Please be available on the provided contact number.
                                </div>
                            <?php else: ?>
                                <p>Response date: <?php echo formatDate($existing_response['response_date']); ?></p>
                                <p>Thank you for letting us know. We understand you cannot donate at this time.</p>
                            <?php endif; ?>
                            
                            <div style="margin-top: 2rem;">
                                <a href="dashboard.php" class="btn btn-primary">
                                    <i class="fas fa-tachometer-alt"></i> Back to Dashboard
                                </a>
                                <a href="blood-requests.php" class="btn btn-secondary">
                                    <i class="fas fa-list"></i> View Other Requests
                                </a>
                            </div>
                        </div>
                    </div>
                    
                <?php elseif (!$eligibility['eligible'] || !$is_compatible): ?>
                    <div class="card">
                        <div style="text-align: center; padding: 3rem;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 4rem; color: var(--warning-orange); margin-bottom: 1rem;"></i>
                            <h4>Unable to Respond</h4>
                            
                            <?php if (!$is_compatible): ?>
                                <p>Your blood type (<?php echo $donor['blood_type']; ?>) is not compatible with this request (<?php echo $request['blood_group']; ?>).</p>
                            <?php elseif (!$eligibility['eligible']): ?>
                                <p><?php echo $eligibility['reason']; ?></p>
                            <?php endif; ?>
                            
                            <div style="margin-top: 2rem;">
                                <a href="dashboard.php" class="btn btn-primary">
                                    <i class="fas fa-tachometer-alt"></i> Back to Dashboard
                                </a>
                                <a href="blood-requests.php" class="btn btn-secondary">
                                    <i class="fas fa-list"></i> View Other Requests
                                </a>
                            </div>
                        </div>
                    </div>
                    
                <?php else: ?>
                    <div class="card">
                        <div class="card-header">
                            <h3 style="color: white; margin: 0;">
                                <i class="fas fa-reply"></i> Your Response
                            </h3>
                        </div>
                        
                        <form method="POST">
                            <div style="padding: 2rem;">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Important:</strong> By accepting this request, you commit to donating blood on the specified date and time. The patient's contact person will reach out to you directly.
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">Will you be able to donate blood for this request?</label>
                                    <div style="margin-top: 1rem;">
                                        <label style="display: block; margin-bottom: 1rem; cursor: pointer;">
                                            <input type="radio" name="response" value="Accepted" required style="margin-right: 0.5rem;">
                                            <span style="color: var(--success-green); font-weight: bold;">
                                                <i class="fas fa-heart"></i> Yes, I can donate
                                            </span>
                                        </label>
                                        <label style="display: block; cursor: pointer;">
                                            <input type="radio" name="response" value="Declined" required style="margin-right: 0.5rem;">
                                            <span style="color: var(--dark-gray);">
                                                <i class="fas fa-times"></i> No, I cannot donate at this time
                                            </span>
                                        </label>
                                    </div>
                                </div>
                                
                                <div class="form-group" id="units-group" style="display: none;">
                                    <label for="units_committed" class="form-label">How many units can you donate?</label>
                                    <select id="units_committed" name="units_committed" class="form-control" style="max-width: 200px;">
                                        <?php for ($i = 1; $i <= min(3, $request['units_needed'] - $request['units_fulfilled']); $i++): ?>
                                            <option value="<?php echo $i; ?>"><?php echo $i; ?> unit<?php echo $i > 1 ? 's' : ''; ?></option>
                                        <?php endfor; ?>
                                    </select>
                                    <small class="text-muted">Most people can safely donate 1 unit of blood</small>
                                </div>
                                
                                <div style="text-align: center; margin-top: 2rem;">
                                    <button type="submit" class="btn btn-primary" style="padding: 1rem 3rem;">
                                        <i class="fas fa-paper-plane"></i> Submit Response
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const responseRadios = document.querySelectorAll('input[name="response"]');
    const unitsGroup = document.getElementById('units-group');
    
    responseRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'Accepted') {
                unitsGroup.style.display = 'block';
                document.getElementById('units_committed').required = true;
            } else {
                unitsGroup.style.display = 'none';
                document.getElementById('units_committed').required = false;
            }
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
