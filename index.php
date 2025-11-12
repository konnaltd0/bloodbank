<?php
$page_title = "Home";
require_once 'includes/header.php';

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get statistics
try {
    // Total active donors
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM donors WHERE is_active = 1");
    $stmt->execute();
    $total_donors = $stmt->fetch()['total'];
    
    // Eligible donors (can donate now)
    $stmt = $db->prepare("
        SELECT COUNT(*) as total FROM donors 
        WHERE is_active = 1 
        AND (last_donation_date IS NULL OR DATEDIFF(CURDATE(), last_donation_date) >= ?)
        AND DATEDIFF(CURDATE(), date_of_birth) / 365.25 BETWEEN ? AND ?
        AND weight >= ?
    ");
    $stmt->execute([DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT]);
    $eligible_donors = $stmt->fetch()['total'];
    
    // Pending blood requests
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM blood_requests WHERE status = 'Pending'");
    $stmt->execute();
    $pending_requests = $stmt->fetch()['total'];
    
    // Recent blood requests (last 7 days)
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM blood_requests WHERE request_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $stmt->execute();
    $recent_requests = $stmt->fetch()['total'];
    
    // Get recent blood requests for display
    $stmt = $db->prepare("
        SELECT br.*, 
               CASE 
                   WHEN br.urgency_level = 'Critical' THEN 1
                   WHEN br.urgency_level = 'High' THEN 2
                   WHEN br.urgency_level = 'Medium' THEN 3
                   ELSE 4
               END as urgency_order
        FROM blood_requests br 
        WHERE br.status IN ('Pending', 'Partially Fulfilled')
        ORDER BY urgency_order ASC, br.request_date DESC 
        LIMIT 5
    ");
    $stmt->execute();
    $recent_blood_requests = $stmt->fetchAll();
    
    // Get blood inventory summary
    $stmt = $db->prepare("
        SELECT 
            blood_type,
            COUNT(*) as total_donors,
            SUM(CASE 
                WHEN (last_donation_date IS NULL OR DATEDIFF(CURDATE(), last_donation_date) >= ?)
                AND DATEDIFF(CURDATE(), date_of_birth) / 365.25 BETWEEN ? AND ?
                AND weight >= ?
                THEN 1 ELSE 0 
            END) as eligible_donors
        FROM donors 
        WHERE is_active = 1 
        GROUP BY blood_type 
        ORDER BY blood_type
    ");
    $stmt->execute([DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT]);
    $blood_inventory = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $total_donors = 0;
    $eligible_donors = 0;
    $pending_requests = 0;
    $recent_requests = 0;
    $recent_blood_requests = [];
    $blood_inventory = [];
}
?>

<!-- Hero Section -->
<section class="hero">
    <div class="hero-content">
        <h1>Khulna University Economics Society</h1>
        <p>Blood Bank - Saving Lives Through Community Support</p>
        <div style="margin-top: 2rem;">
            <a href="register.php" class="btn btn-primary" style="margin-right: 1rem;">
                <i class="fas fa-user-plus"></i> Become a Donor
            </a>
            <a href="request-blood.php" class="btn btn-outline">
                <i class="fas fa-hand-holding-medical"></i> Request Blood
            </a>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="section">
    <div class="container">
        <h2 class="section-title">Blood Bank Statistics</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_donors; ?></div>
                <div class="stat-label">
                    <i class="fas fa-users"></i> Total Donors
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $eligible_donors; ?></div>
                <div class="stat-label">
                    <i class="fas fa-user-check"></i> Eligible Donors
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $pending_requests; ?></div>
                <div class="stat-label">
                    <i class="fas fa-clock"></i> Pending Requests
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $recent_requests; ?></div>
                <div class="stat-label">
                    <i class="fas fa-calendar-week"></i> This Week's Requests
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="section">
    <div class="container">
        <div class="row">
            <!-- Recent Blood Requests -->
            <div class="col-8">
                <div class="card">
                    <div class="card-header">
                        <h3 style="color: white; margin: 0;">
                            <i class="fas fa-exclamation-triangle"></i> Urgent Blood Requests
                        </h3>
                    </div>
                    
                    <?php if (!empty($recent_blood_requests)): ?>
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
                                    <?php foreach ($recent_blood_requests as $request): ?>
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
                                                <?php if (isLoggedIn()): ?>
                                                    <a href="respond-request.php?id=<?php echo $request['id']; ?>" class="btn btn-success" style="padding: 0.25rem 0.75rem; font-size: 0.875rem;">
                                                        <i class="fas fa-hand-holding-heart"></i> Respond
                                                    </a>
                                                <?php else: ?>
                                                    <a href="login.php" class="btn btn-secondary" style="padding: 0.25rem 0.75rem; font-size: 0.875rem;">
                                                        Login to Respond
                                                    </a>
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
                            <h4>No Urgent Requests</h4>
                            <p>Great news! There are currently no urgent blood requests.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Blood Inventory Summary -->
            <div class="col-4">
                <div class="card">
                    <div class="card-header">
                        <h3 style="color: white; margin: 0;">
                            <i class="fas fa-tint"></i> Blood Inventory
                        </h3>
                    </div>
                    
                    <?php if (!empty($blood_inventory)): ?>
                        <div class="blood-inventory-summary">
                            <?php foreach ($blood_inventory as $blood): ?>
                                <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.75rem 0; border-bottom: 1px solid #e9ecef;">
                                    <div style="display: flex; align-items: center;">
                                        <span class="blood-type" style="width: 40px; height: 40px; line-height: 40px; font-size: 0.9rem; margin-right: 1rem;">
                                            <?php echo $blood['blood_type']; ?>
                                        </span>
                                        <div>
                                            <strong><?php echo $blood['blood_type']; ?></strong><br>
                                            <small class="text-muted">Total: <?php echo $blood['total_donors']; ?></small>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <?php
                                        $available = $blood['eligible_donors'];
                                        $status_class = '';
                                        $status_text = '';
                                        
                                        if ($available >= 10) {
                                            $status_class = 'badge-success';
                                            $status_text = 'Good';
                                        } elseif ($available >= 5) {
                                            $status_class = 'badge-warning';
                                            $status_text = 'Low';
                                        } else {
                                            $status_class = 'badge-danger';
                                            $status_text = 'Critical';
                                        }
                                        ?>
                                        <div style="font-size: 1.2rem; font-weight: bold; color: var(--navy-blue);">
                                            <?php echo $available; ?>
                                        </div>
                                        <span class="badge <?php echo $status_class; ?>" style="font-size: 0.75rem;">
                                            <?php echo $status_text; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="text-center mt-3">
                            <a href="blood-inventory.php" class="btn btn-primary">
                                <i class="fas fa-list"></i> View Full Inventory
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center" style="padding: 2rem;">
                            <i class="fas fa-database" style="font-size: 3rem; color: var(--dark-gray); margin-bottom: 1rem;"></i>
                            <h4>No Data Available</h4>
                            <p>Blood inventory data will appear here once donors register.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Section -->
<section class="section" style="background: linear-gradient(135deg, var(--lime-green) 0%, #8bc34a 100%); color: var(--navy-blue);">
    <div class="container text-center">
        <h2>Be a Hero - Donate Blood Today!</h2>
        <p style="font-size: 1.2rem; margin-bottom: 2rem; color: var(--navy-blue);">
            Your donation can save up to three lives. Join our community of heroes and make a difference.
        </p>
        <div>
            <a href="register.php" class="btn btn-secondary" style="margin-right: 1rem;">
                <i class="fas fa-user-plus"></i> Register as Donor
            </a>
            <a href="blood-requests.php" class="btn" style="background: var(--navy-blue); color: white;">
                <i class="fas fa-search"></i> Find Blood Requests
            </a>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
