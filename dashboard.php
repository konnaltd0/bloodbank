<?php
$page_title = "Dashboard";
require_once 'includes/header.php';

// Require login
requireLogin();

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get donor information
try {
    $stmt = $db->prepare("SELECT * FROM donors WHERE id = ?");
    $stmt->execute([$_SESSION['donor_id']]);
    $donor = $stmt->fetch();
    
    if (!$donor) {
        showError('Donor not found.');
        redirect('login.php');
    }
    
    // Get donor eligibility status
    $eligibility = isDonorEligible($donor['date_of_birth'], $donor['weight'], $donor['last_donation_date']);
    $status = getDonorStatus($donor['date_of_birth'], $donor['weight'], $donor['last_donation_date']);
    
    // Get donation history
    $stmt = $db->prepare("
        SELECT dh.*, br.patient_name, br.hospital_name 
        FROM donation_history dh 
        LEFT JOIN blood_requests br ON dh.request_id = br.id 
        WHERE dh.donor_id = ? 
        ORDER BY dh.donation_date DESC 
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['donor_id']]);
    $donation_history = $stmt->fetchAll();
    
    // Get pending blood requests that match donor's blood type
    $compatible_blood_types = getEligibleDonors($donor['blood_type']);
    $placeholders = str_repeat('?,', count($compatible_blood_types) - 1) . '?';
    
    $stmt = $db->prepare("
        SELECT br.*, 
               CASE 
                   WHEN br.urgency_level = 'Critical' THEN 1
                   WHEN br.urgency_level = 'High' THEN 2
                   WHEN br.urgency_level = 'Medium' THEN 3
                   ELSE 4
               END as urgency_order,
               dr.response as my_response
        FROM blood_requests br 
        LEFT JOIN donation_responses dr ON br.id = dr.request_id AND dr.donor_id = ?
        WHERE br.blood_group IN ($placeholders) 
        AND br.status IN ('Pending', 'Partially Fulfilled')
        ORDER BY urgency_order ASC, br.request_date DESC 
        LIMIT 5
    ");
    $params = array_merge([$_SESSION['donor_id']], $compatible_blood_types);
    $stmt->execute($params);
    $matching_requests = $stmt->fetchAll();
    
    // Get response statistics
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total_responses,
            SUM(CASE WHEN response = 'Accepted' THEN 1 ELSE 0 END) as accepted_responses
        FROM donation_responses 
        WHERE donor_id = ?
    ");
    $stmt->execute([$_SESSION['donor_id']]);
    $response_stats = $stmt->fetch();
    
} catch(PDOException $e) {
    showError('Error loading dashboard data.');
    logActivity("Dashboard error for donor " . $_SESSION['donor_id'] . ": " . $e->getMessage());
    $donor = null;
    $donation_history = [];
    $matching_requests = [];
    $response_stats = ['total_responses' => 0, 'accepted_responses' => 0];
}
?>

<section class="section">
    <div class="container">
        <!-- Welcome Header -->
        <div class="card" style="background: linear-gradient(135deg, var(--navy-blue) 0%, #2a4a8a 100%); color: white; margin-bottom: 2rem;">
            <div style="padding: 2rem;">
                <div class="row">
                    <div class="col-8">
                        <h2 style="color: white; margin-bottom: 0.5rem;">
                            <i class="fas fa-tachometer-alt"></i> Welcome back, <?php echo htmlspecialchars($donor['full_name']); ?>!
                        </h2>
                        <p style="color: rgba(255,255,255,0.9); margin-bottom: 1rem;">
                            Thank you for being part of the KUES Blood Bank community.
                        </p>
                        <div style="display: flex; gap: 1rem;">
                            <?php
                            $status_color = '';
                            $status_icon = '';
                            switch($status) {
                                case 'Eligible':
                                    $status_color = 'var(--lime-green)';
                                    $status_icon = 'fas fa-check-circle';
                                    break;
                                case 'Waiting':
                                    $status_color = 'var(--warning-orange)';
                                    $status_icon = 'fas fa-clock';
                                    break;
                                default:
                                    $status_color = 'var(--danger-red)';
                                    $status_icon = 'fas fa-times-circle';
                            }
                            ?>
                            <span style="background: <?php echo $status_color; ?>; color: var(--navy-blue); padding: 0.5rem 1rem; border-radius: 20px; font-weight: bold;">
                                <i class="<?php echo $status_icon; ?>"></i> <?php echo $status; ?>
                            </span>
                            <span style="background: rgba(255,255,255,0.2); padding: 0.5rem 1rem; border-radius: 20px;">
                                <i class="fas fa-tint"></i> <?php echo $donor['blood_type']; ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-4 text-right">
                        <div style="font-size: 3rem; opacity: 0.3;">
                            <i class="fas fa-heartbeat"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid" style="margin-bottom: 3rem;">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($donation_history); ?></div>
                <div class="stat-label">
                    <i class="fas fa-hand-holding-heart"></i> Total Donations
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $response_stats['total_responses']; ?></div>
                <div class="stat-label">
                    <i class="fas fa-reply"></i> Total Responses
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $response_stats['accepted_responses']; ?></div>
                <div class="stat-label">
                    <i class="fas fa-check"></i> Accepted Requests
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number">
                    <?php 
                    if ($donor['last_donation_date']) {
                        $days_since = (new DateTime())->diff(new DateTime($donor['last_donation_date']))->days;
                        echo $days_since;
                    } else {
                        echo 'Never';
                    }
                    ?>
                </div>
                <div class="stat-label">
                    <i class="fas fa-calendar"></i> Days Since Last Donation
                </div>
            </div>
        </div>
        
        <div class="row">
            <!-- Profile Information -->
            <div class="col-4">
                <div class="card">
                    <div class="card-header">
                        <h3 style="color: white; margin: 0;">
                            <i class="fas fa-user"></i> Profile Information
                        </h3>
                    </div>
                    
                    <div style="text-align: center; margin-bottom: 2rem;">
                        <div class="blood-type" style="width: 80px; height: 80px; line-height: 80px; font-size: 1.5rem; margin: 0 auto 1rem;">
                            <?php echo $donor['blood_type']; ?>
                        </div>
                        <h4><?php echo htmlspecialchars($donor['full_name']); ?></h4>
                        <p class="text-muted"><?php echo htmlspecialchars($donor['email']); ?></p>
                    </div>
                    
                    <div style="border-top: 1px solid #e9ecef; padding-top: 1rem;">
                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($donor['phone_number']); ?></p>
                        <p><strong>City:</strong> <?php echo htmlspecialchars($donor['current_city']); ?></p>
                        <p><strong>Age:</strong> <?php echo calculateAge($donor['date_of_birth']); ?> years</p>
                        <p><strong>Weight:</strong> <?php echo $donor['weight']; ?> kg</p>
                        <p><strong>Gender:</strong> <?php echo htmlspecialchars($donor['gender']); ?></p>
                        <?php if ($donor['last_donation_date']): ?>
                            <p><strong>Last Donation:</strong> <?php echo formatDate($donor['last_donation_date']); ?></p>
                        <?php endif; ?>
                    </div>
                    
                    <div style="text-align: center; margin-top: 2rem;">
                        <a href="edit-profile.php" class="btn btn-primary">
                            <i class="fas fa-edit"></i> Edit Profile
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Matching Blood Requests -->
            <div class="col-8">
                <div class="card">
                    <div class="card-header">
                        <h3 style="color: white; margin: 0;">
                            <i class="fas fa-exclamation-triangle"></i> Blood Requests for You
                        </h3>
                    </div>
                    
                    <?php if (!empty($matching_requests)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Patient</th>
                                        <th>Blood Group</th>
                                        <th>Units</th>
                                        <th>Hospital</th>
                                        <th>Urgency</th>
                                        <th>Date Needed</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($matching_requests as $request): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($request['patient_name']); ?></td>
                                            <td>
                                                <span class="blood-type" style="width: 35px; height: 35px; line-height: 35px; font-size: 0.9rem;">
                                                    <?php echo $request['blood_group']; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $request['units_needed']; ?></td>
                                            <td><?php echo htmlspecialchars($request['hospital_name']); ?></td>
                                            <td>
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
                                            </td>
                                            <td><?php echo formatDate($request['blood_giving_date']); ?></td>
                                            <td>
                                                <?php if ($request['my_response']): ?>
                                                    <span class="badge <?php echo $request['my_response'] == 'Accepted' ? 'badge-success' : 'badge-secondary'; ?>">
                                                        <?php echo $request['my_response']; ?>
                                                    </span>
                                                <?php elseif ($eligibility['eligible']): ?>
                                                    <a href="respond-request.php?id=<?php echo $request['id']; ?>" class="btn btn-success" style="padding: 0.25rem 0.75rem; font-size: 0.875rem;">
                                                        <i class="fas fa-hand-holding-heart"></i> Respond
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary" data-tooltip="<?php echo $eligibility['reason']; ?>">
                                                        Not Eligible
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-center mt-3">
                            <a href="blood-requests.php" class="btn btn-primary">
                                <i class="fas fa-list"></i> View All Requests
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center" style="padding: 2rem;">
                            <i class="fas fa-check-circle" style="font-size: 3rem; color: var(--lime-green); margin-bottom: 1rem;"></i>
                            <h4>No Matching Requests</h4>
                            <p>There are currently no blood requests that match your blood type.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Donation History -->
        <?php if (!empty($donation_history)): ?>
        <div class="card" style="margin-top: 2rem;">
            <div class="card-header">
                <h3 style="color: white; margin: 0;">
                    <i class="fas fa-history"></i> Donation History
                </h3>
            </div>
            
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Patient</th>
                            <th>Hospital</th>
                            <th>Units</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($donation_history as $donation): ?>
                            <tr>
                                <td><?php echo formatDate($donation['donation_date']); ?></td>
                                <td><?php echo $donation['patient_name'] ? htmlspecialchars($donation['patient_name']) : 'Direct Donation'; ?></td>
                                <td><?php echo htmlspecialchars($donation['hospital_name']); ?></td>
                                <td><?php echo $donation['units_donated']; ?></td>
                                <td><?php echo htmlspecialchars($donation['notes']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Eligibility Status -->
        <div class="card" style="margin-top: 2rem;">
            <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">
                <i class="fas fa-info-circle"></i> Donation Eligibility Status
            </h4>
            
            <div style="background: <?php echo $eligibility['eligible'] ? '#d4edda' : '#f8d7da'; ?>; padding: 1.5rem; border-radius: 10px; border-left: 4px solid <?php echo $eligibility['eligible'] ? 'var(--success-green)' : 'var(--danger-red)'; ?>;">
                <h5 style="color: <?php echo $eligibility['eligible'] ? '#155724' : '#721c24'; ?>; margin-bottom: 1rem;">
                    <i class="<?php echo $eligibility['eligible'] ? 'fas fa-check-circle' : 'fas fa-times-circle'; ?>"></i> 
                    <?php echo $eligibility['eligible'] ? 'Eligible to Donate' : 'Not Eligible to Donate'; ?>
                </h5>
                <p style="color: <?php echo $eligibility['eligible'] ? '#155724' : '#721c24'; ?>; margin-bottom: 0;">
                    <?php echo $eligibility['reason']; ?>
                </p>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
