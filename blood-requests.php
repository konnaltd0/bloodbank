<?php
$page_title = "Blood Requests";
require_once 'includes/header.php';

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$status_filter = sanitizeInput($_GET['status'] ?? '');
$blood_type_filter = sanitizeInput($_GET['blood_type'] ?? '');
$urgency_filter = sanitizeInput($_GET['urgency'] ?? '');

try {
    // Build query with filters
    $where_conditions = [];
    $params = [];
    
    if (!empty($status_filter)) {
        $where_conditions[] = "br.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($blood_type_filter)) {
        $where_conditions[] = "br.blood_group = ?";
        $params[] = $blood_type_filter;
    }
    
    if (!empty($urgency_filter)) {
        $where_conditions[] = "br.urgency_level = ?";
        $params[] = $urgency_filter;
    }
    
    $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";
    
    // Get blood requests with response counts
    $stmt = $db->prepare("
        SELECT 
            br.*,
            COUNT(dr.id) as total_responses,
            SUM(CASE WHEN dr.response = 'Accepted' THEN 1 ELSE 0 END) as accepted_responses,
            CASE 
                WHEN br.urgency_level = 'Critical' THEN 1
                WHEN br.urgency_level = 'High' THEN 2
                WHEN br.urgency_level = 'Medium' THEN 3
                ELSE 4
            END as urgency_order
        FROM blood_requests br
        LEFT JOIN donation_responses dr ON br.id = dr.request_id
        $where_clause
        GROUP BY br.id
        ORDER BY urgency_order ASC, br.request_date DESC
    ");
    
    $stmt->execute($params);
    $blood_requests = $stmt->fetchAll();
    
    // Get summary statistics
    $stmt = $db->prepare("
        SELECT 
            status,
            COUNT(*) as count
        FROM blood_requests 
        GROUP BY status
    ");
    $stmt->execute();
    $status_summary = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $stmt = $db->prepare("
        SELECT 
            urgency_level,
            COUNT(*) as count
        FROM blood_requests 
        WHERE status IN ('Pending', 'Partially Fulfilled')
        GROUP BY urgency_level
    ");
    $stmt->execute();
    $urgency_summary = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
} catch(PDOException $e) {
    $blood_requests = [];
    $status_summary = [];
    $urgency_summary = [];
    showError('Error loading blood requests data.');
    logActivity("Blood requests error: " . $e->getMessage());
}
?>

<section class="section">
    <div class="container">
        <!-- Page Header -->
        <div class="text-center mb-4">
            <h2 class="section-title">Blood Requests</h2>
            <p>View and respond to blood donation requests</p>
        </div>
        
        <!-- Summary Statistics -->
        <div class="stats-grid mb-4">
            <div class="stat-card">
                <div class="stat-number"><?php echo $status_summary['Pending'] ?? 0; ?></div>
                <div class="stat-label">
                    <i class="fas fa-clock"></i> Pending Requests
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $status_summary['Partially Fulfilled'] ?? 0; ?></div>
                <div class="stat-label">
                    <i class="fas fa-hourglass-half"></i> Partially Fulfilled
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $status_summary['Fulfilled'] ?? 0; ?></div>
                <div class="stat-label">
                    <i class="fas fa-check-circle"></i> Fulfilled
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $urgency_summary['Critical'] ?? 0; ?></div>
                <div class="stat-label">
                    <i class="fas fa-exclamation-triangle"></i> Critical Cases
                </div>
            </div>
        </div>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div style="padding: 1.5rem;">
                <form method="GET" class="row">
                    <div class="col-3">
                        <label for="status" class="form-label">Filter by Status</label>
                        <select id="status" name="status" class="form-control">
                            <option value="">All Statuses</option>
                            <option value="Pending" <?php echo $status_filter == 'Pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="Partially Fulfilled" <?php echo $status_filter == 'Partially Fulfilled' ? 'selected' : ''; ?>>Partially Fulfilled</option>
                            <option value="Fulfilled" <?php echo $status_filter == 'Fulfilled' ? 'selected' : ''; ?>>Fulfilled</option>
                            <option value="Expired" <?php echo $status_filter == 'Expired' ? 'selected' : ''; ?>>Expired</option>
                        </select>
                    </div>
                    <div class="col-3">
                        <label for="blood_type" class="form-label">Filter by Blood Type</label>
                        <select id="blood_type" name="blood_type" class="form-control">
                            <option value="">All Blood Types</option>
                            <?php
                            $blood_types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                            foreach ($blood_types as $type) {
                                $selected = $blood_type_filter == $type ? 'selected' : '';
                                echo "<option value=\"$type\" $selected>$type</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-3">
                        <label for="urgency" class="form-label">Filter by Urgency</label>
                        <select id="urgency" name="urgency" class="form-control">
                            <option value="">All Urgency Levels</option>
                            <option value="Critical" <?php echo $urgency_filter == 'Critical' ? 'selected' : ''; ?>>Critical</option>
                            <option value="High" <?php echo $urgency_filter == 'High' ? 'selected' : ''; ?>>High</option>
                            <option value="Medium" <?php echo $urgency_filter == 'Medium' ? 'selected' : ''; ?>>Medium</option>
                            <option value="Low" <?php echo $urgency_filter == 'Low' ? 'selected' : ''; ?>>Low</option>
                        </select>
                    </div>
                    <div class="col-3" style="display: flex; align-items: end;">
                        <button type="submit" class="btn btn-primary" style="margin-right: 1rem;">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="blood-requests.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Blood Requests List -->
        <div class="card">
            <div class="card-header">
                <h3 style="color: white; margin: 0;">
                    <i class="fas fa-list"></i> Blood Requests
                    <span style="float: right; font-size: 1rem; opacity: 0.9;">
                        <?php echo count($blood_requests); ?> requests found
                    </span>
                </h3>
            </div>
            
            <?php if (!empty($blood_requests)): ?>
                <!-- Search Box -->
                <div style="padding: 1rem; border-bottom: 1px solid #e9ecef;">
                    <input type="text" class="form-control" placeholder="Search by patient name, hospital, or contact..." 
                           data-search="tbody tr" style="max-width: 400px;">
                </div>
                
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Patient</th>
                                <th>Blood Group</th>
                                <th>Units</th>
                                <th>Hospital</th>
                                <th>Date Needed</th>
                                <th>Urgency</th>
                                <th>Status</th>
                                <th>Responses</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($blood_requests as $request): ?>
                                <tr>
                                    <td>
                                        <strong>#<?php echo str_pad($request['id'], 6, '0', STR_PAD_LEFT); ?></strong><br>
                                        <small class="text-muted"><?php echo formatDate($request['request_date']); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($request['patient_name']); ?></strong><br>
                                        <small class="text-muted">
                                            <i class="fas fa-phone"></i> <?php echo htmlspecialchars($request['contact_number']); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <span class="blood-type" style="width: 35px; height: 35px; line-height: 35px; font-size: 0.9rem;">
                                            <?php echo $request['blood_group']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo $request['units_needed']; ?></strong><br>
                                        <?php if ($request['units_fulfilled'] > 0): ?>
                                            <small class="text-success">
                                                <?php echo $request['units_fulfilled']; ?> fulfilled
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($request['hospital_name']); ?></td>
                                    <td>
                                        <?php echo formatDate($request['blood_giving_date']); ?><br>
                                        <small class="text-muted"><?php echo formatTime($request['blood_giving_time']); ?></small>
                                    </td>
                                    <td>
                                        <?php
                                        $urgency_class = '';
                                        $urgency_icon = '';
                                        switch($request['urgency_level']) {
                                            case 'Critical': 
                                                $urgency_class = 'badge-danger'; 
                                                $urgency_icon = 'fas fa-exclamation-triangle';
                                                break;
                                            case 'High': 
                                                $urgency_class = 'badge-warning'; 
                                                $urgency_icon = 'fas fa-exclamation-circle';
                                                break;
                                            case 'Medium': 
                                                $urgency_class = 'badge-info'; 
                                                $urgency_icon = 'fas fa-info-circle';
                                                break;
                                            default: 
                                                $urgency_class = 'badge-secondary';
                                                $urgency_icon = 'fas fa-clock';
                                        }
                                        ?>
                                        <span class="badge <?php echo $urgency_class; ?>">
                                            <i class="<?php echo $urgency_icon; ?>"></i> <?php echo $request['urgency_level']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = '';
                                        $status_icon = '';
                                        switch($request['status']) {
                                            case 'Pending': 
                                                $status_class = 'badge-warning'; 
                                                $status_icon = 'fas fa-clock';
                                                break;
                                            case 'Partially Fulfilled': 
                                                $status_class = 'badge-info'; 
                                                $status_icon = 'fas fa-hourglass-half';
                                                break;
                                            case 'Fulfilled': 
                                                $status_class = 'badge-success'; 
                                                $status_icon = 'fas fa-check-circle';
                                                break;
                                            default: 
                                                $status_class = 'badge-secondary';
                                                $status_icon = 'fas fa-times-circle';
                                        }
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>">
                                            <i class="<?php echo $status_icon; ?>"></i> <?php echo $request['status']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <strong><?php echo $request['accepted_responses']; ?></strong> accepted<br>
                                        <small class="text-muted"><?php echo $request['total_responses']; ?> total</small>
                                    </td>
                                    <td>
                                        <?php if (isLoggedIn() && in_array($request['status'], ['Pending', 'Partially Fulfilled'])): ?>
                                            <a href="respond-request.php?id=<?php echo $request['id']; ?>" class="btn btn-success" style="padding: 0.25rem 0.75rem; font-size: 0.875rem;">
                                                <i class="fas fa-hand-holding-heart"></i> Respond
                                            </a>
                                        <?php elseif (!isLoggedIn()): ?>
                                            <a href="login.php" class="btn btn-secondary" style="padding: 0.25rem 0.75rem; font-size: 0.875rem;">
                                                Login to Respond
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Completed</span>
                                        <?php endif; ?>
                                        
                                        <?php if (!empty($request['additional_notes'])): ?>
                                            <br><small>
                                                <a href="#" onclick="alert('<?php echo htmlspecialchars(addslashes($request['additional_notes'])); ?>')" style="color: var(--bright-orange);">
                                                    <i class="fas fa-info-circle"></i> Notes
                                                </a>
                                            </small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center" style="padding: 3rem;">
                    <i class="fas fa-clipboard-list" style="font-size: 4rem; color: var(--dark-gray); margin-bottom: 1rem;"></i>
                    <h4>No Blood Requests Found</h4>
                    <p>No blood requests match your current filter criteria.</p>
                    <div style="margin-top: 2rem;">
                        <a href="blood-requests.php" class="btn btn-primary" style="margin-right: 1rem;">
                            <i class="fas fa-refresh"></i> View All Requests
                        </a>
                        <a href="request-blood.php" class="btn btn-secondary">
                            <i class="fas fa-plus"></i> Submit New Request
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Information Panel -->
        <div class="row" style="margin-top: 2rem;">
            <div class="col-6">
                <div class="card">
                    <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">
                        <i class="fas fa-info-circle"></i> Request Status Guide
                    </h4>
                    <ul>
                        <li><strong>Pending:</strong> Waiting for donor responses</li>
                        <li><strong>Partially Fulfilled:</strong> Some units committed, more needed</li>
                        <li><strong>Fulfilled:</strong> All required units committed</li>
                        <li><strong>Expired:</strong> Request date has passed</li>
                    </ul>
                </div>
            </div>
            <div class="col-6">
                <div class="card">
                    <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">
                        <i class="fas fa-heart"></i> How to Help
                    </h4>
                    <p>As a registered donor, you can:</p>
                    <ul>
                        <li>Respond to blood requests that match your blood type</li>
                        <li>Check your eligibility status in your dashboard</li>
                        <li>Contact patients directly for urgent cases</li>
                        <li>Share requests with other potential donors</li>
                    </ul>
                    <div style="margin-top: 1rem;">
                        <?php if (!isLoggedIn()): ?>
                            <a href="register.php" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i> Become a Donor
                            </a>
                        <?php else: ?>
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="fas fa-tachometer-alt"></i> My Dashboard
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
