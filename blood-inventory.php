<?php
$page_title = "Blood Inventory";
require_once 'includes/header.php';

// Get database connection
$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$city_filter = sanitizeInput($_GET['city'] ?? '');
$blood_type_filter = sanitizeInput($_GET['blood_type'] ?? '');

try {
    // Get all cities for filter dropdown with donor counts
    $stmt = $db->prepare("
        SELECT 
            current_city, 
            COUNT(*) as donor_count 
        FROM donors 
        WHERE is_active = 1 AND current_city IS NOT NULL AND current_city != '' 
        GROUP BY current_city 
        ORDER BY current_city
    ");
    $stmt->execute();
    $cities = $stmt->fetchAll();
    
    // Build query with filters
    $where_conditions = ["d.is_active = 1"];
    $params = [];
    
    if (!empty($city_filter)) {
        $where_conditions[] = "d.current_city = ?";
        $params[] = $city_filter;
    }
    
    if (!empty($blood_type_filter)) {
        $where_conditions[] = "d.blood_type = ?";
        $params[] = $blood_type_filter;
    }
    
    $where_clause = implode(" AND ", $where_conditions);
    
    // Get donors with eligibility status
    $stmt = $db->prepare("
        SELECT 
            d.*,
            CASE 
                WHEN (d.last_donation_date IS NULL OR DATEDIFF(CURDATE(), d.last_donation_date) >= ?)
                AND DATEDIFF(CURDATE(), d.date_of_birth) / 365.25 BETWEEN ? AND ?
                AND d.weight >= ?
                AND d.is_active = 1
                THEN 'Eligible'
                WHEN d.last_donation_date IS NOT NULL 
                AND DATEDIFF(CURDATE(), d.last_donation_date) < ?
                AND d.is_active = 1
                THEN 'Waiting'
                ELSE 'Ineligible'
            END as status,
            CASE 
                WHEN d.last_donation_date IS NOT NULL 
                THEN GREATEST(0, ? - DATEDIFF(CURDATE(), d.last_donation_date))
                ELSE 0
            END as days_until_eligible
        FROM donors d
        WHERE $where_clause
        ORDER BY d.blood_type, d.current_city, d.full_name
    ");
    
    $donor_query_params = array_merge([
        DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT, 
        DONATION_INTERVAL_DAYS, DONATION_INTERVAL_DAYS
    ], $params);
    
    $stmt->execute($donor_query_params);
    $donors = $stmt->fetchAll();
    
    // Get summary statistics
    $stmt = $db->prepare("
        SELECT 
            d.blood_type,
            COUNT(*) as total_donors,
            SUM(CASE 
                WHEN (d.last_donation_date IS NULL OR DATEDIFF(CURDATE(), d.last_donation_date) >= ?)
                AND DATEDIFF(CURDATE(), d.date_of_birth) / 365.25 BETWEEN ? AND ?
                AND d.weight >= ?
                AND d.is_active = 1
                THEN 1 ELSE 0 
            END) as eligible_donors,
            SUM(CASE 
                WHEN d.last_donation_date IS NOT NULL 
                AND DATEDIFF(CURDATE(), d.last_donation_date) < ?
                AND d.is_active = 1
                THEN 1 ELSE 0 
            END) as waiting_donors
        FROM donors d
        WHERE $where_clause
        GROUP BY d.blood_type 
        ORDER BY d.blood_type
    ");
    
    $summary_query_params = array_merge([
        DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT, 
        DONATION_INTERVAL_DAYS
    ], $params);
    
    $stmt->execute($summary_query_params);
    $blood_summary = $stmt->fetchAll();
    
} catch(PDOException $e) {
    $donors = [];
    $blood_summary = [];
    $cities = [];
    showError('Error loading blood inventory data: ' . $e->getMessage());
    logActivity("Blood inventory error: " . $e->getMessage());
}
?>

<section class="section">
    <div class="container">
        <!-- Page Header -->
        <div class="text-center mb-4">
            <h2 class="section-title">Blood Inventory</h2>
            <p>Find available blood donors in your area</p>
            
            <?php
            // Calculate total available units
            $total_available_units = 0;
            $total_registered_donors = 0;
            $total_waiting_donors = 0;
            
            foreach ($blood_summary as $summary) {
                $total_available_units += $summary['eligible_donors'];
                $total_registered_donors += $summary['total_donors'];
                $total_waiting_donors += $summary['waiting_donors'];
            }
            ?>
            
            <!-- Overall Statistics -->
            <div class="row mb-4">
                <div class="col-3">
                    <div class="stat-card" style="
                        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
                        color: var(--navy-blue);
                        border: 2px solid #e9ecef;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
                    ">
                        <div class="stat-icon" style="
                            background: var(--navy-blue);
                            color: white;
                        ">
                            <i class="fas fa-tint"></i>
                        </div>
                        <div class="stat-number" style="color: var(--navy-blue); font-weight: 700;">
                            <?php echo $total_available_units; ?>
                        </div>
                        <div class="stat-label" style="color: #6c757d; font-weight: 500;">
                            Total Available Units
                        </div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="stat-card" style="
                        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
                        color: var(--navy-blue);
                        border: 2px solid #e9ecef;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
                    ">
                        <div class="stat-icon" style="
                            background: #6c757d;
                            color: white;
                        ">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-number" style="color: var(--navy-blue); font-weight: 700;">
                            <?php echo $total_registered_donors; ?>
                        </div>
                        <div class="stat-label" style="color: #6c757d; font-weight: 500;">
                            Total Registered Donors
                        </div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="stat-card" style="
                        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
                        color: var(--navy-blue);
                        border: 2px solid #e9ecef;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
                    ">
                        <div class="stat-icon" style="
                            background: #495057;
                            color: white;
                        ">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-number" style="color: var(--navy-blue); font-weight: 700;">
                            <?php echo $total_waiting_donors; ?>
                        </div>
                        <div class="stat-label" style="color: #6c757d; font-weight: 500;">
                            Donors Waiting
                        </div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="stat-card" style="
                        background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
                        color: var(--navy-blue);
                        border: 2px solid #e9ecef;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
                    ">
                        <div class="stat-icon" style="
                            background: #343a40;
                            color: white;
                        ">
                            <i class="fas fa-list"></i>
                        </div>
                        <div class="stat-number" style="color: var(--navy-blue); font-weight: 700;">
                            8
                        </div>
                        <div class="stat-label" style="color: #6c757d; font-weight: 500;">
                            Blood Types Available
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if (isset($_GET['debug'])): ?>
                <div class="alert alert-info">
                    <strong>Debug Info:</strong> 
                    Total donors: <?php echo count($donors); ?> | 
                    Cities: <?php echo count($cities); ?> | 
                    Blood types: <?php echo count($blood_summary); ?>
                    <br><a href="debug_inventory.php">🔍 Full Debug Report</a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Filters -->
        <div class="card mb-4">
            <div style="padding: 1.5rem;">
                <form method="GET" class="row">
                    <div class="col-4">
                        <label for="city" class="form-label">Filter by City</label>
                        <select id="city" name="city" class="form-control">
                            <option value="">All Cities</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?php echo htmlspecialchars($city); ?>" 
                                        <?php echo $city_filter == $city ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($city); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4">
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
                    <div class="col-4" style="display: flex; align-items: end;">
                        <button type="submit" class="btn btn-primary" style="margin-right: 1rem;">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="blood-inventory.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Clear
                        </a>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Blood Units Availability Overview -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 style="color: white; margin: 0;">
                    <i class="fas fa-tint"></i> Blood Units Availability
                    <?php if ($city_filter): ?>
                        - <?php echo htmlspecialchars($city_filter); ?>
                    <?php endif; ?>
                </h3>
            </div>
            
            <?php
            // Create a complete blood type array with all types
            $all_blood_types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
            $blood_data = [];
            
            // Initialize all blood types with zero
            foreach ($all_blood_types as $type) {
                $blood_data[$type] = [
                    'blood_type' => $type,
                    'total_donors' => 0,
                    'eligible_donors' => 0,
                    'waiting_donors' => 0
                ];
            }
            
            // Fill with actual data
            foreach ($blood_summary as $summary) {
                $blood_data[$summary['blood_type']] = $summary;
            }
            ?>
            
            <div class="row" style="padding: 1.5rem;">
                <?php foreach ($blood_data as $type => $summary): ?>
                    <?php
                    $available = $summary['eligible_donors'];
                    
                    // Determine card styling based on availability - Formal Colors
                    if ($available == 0) {
                        $card_bg = 'linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%)';
                        $border_color = '#6c757d';
                        $text_color = '#6c757d';
                        $number_color = '#495057';
                        $status_class = 'badge-secondary';
                        $status_text = 'Not Available';
                        $blood_type_bg = '#6c757d';
                    } elseif ($available >= 10) {
                        $card_bg = 'linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%)';
                        $border_color = '#28a745';
                        $text_color = '#495057';
                        $number_color = '#28a745';
                        $status_class = 'badge-success';
                        $status_text = 'Good Stock';
                        $blood_type_bg = '#28a745';
                    } elseif ($available >= 5) {
                        $card_bg = 'linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%)';
                        $border_color = '#6c757d';
                        $text_color = '#495057';
                        $number_color = '#6c757d';
                        $status_class = 'badge-secondary';
                        $status_text = 'Low Stock';
                        $blood_type_bg = '#6c757d';
                    } else {
                        $card_bg = 'linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%)';
                        $border_color = '#495057';
                        $text_color = '#495057';
                        $number_color = '#495057';
                        $status_class = 'badge-secondary';
                        $status_text = 'Critical Stock';
                        $blood_type_bg = '#495057';
                    }
                    ?>
                    <div class="col-3 mb-3">
                        <div class="card" style="
                            text-align: center; 
                            padding: 1.5rem; 
                            background: <?php echo $card_bg; ?>;
                            border: 3px solid <?php echo $border_color; ?>;
                            border-radius: var(--border-radius-lg);
                            box-shadow: var(--shadow-lg);
                            transition: var(--transition);
                            position: relative;
                            overflow: hidden;
                        " onmouseover="this.style.transform='translateY(-8px)'" onmouseout="this.style.transform='translateY(0)'">
                            
                            <!-- Decorative top border -->
                            <div style="
                                position: absolute;
                                top: 0;
                                left: 0;
                                right: 0;
                                height: 4px;
                                background: <?php echo $border_color; ?>;
                            "></div>
                            
                            <!-- Blood type circle -->
                            <div style="
                                width: 60px;
                                height: 60px;
                                border-radius: 50%;
                                background: <?php echo $blood_type_bg; ?>;
                                color: white;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                margin: 0 auto 1rem;
                                font-size: 1.2rem;
                                font-weight: bold;
                                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                                border: 3px solid white;
                            ">
                                <?php echo $summary['blood_type']; ?>
                            </div>
                            
                            <!-- Available units number -->
                            <h2 style="
                                color: <?php echo $number_color; ?>; 
                                margin-bottom: 0.5rem; 
                                font-size: 2.5rem; 
                                font-weight: bold;
                                text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
                            ">
                                <?php echo $summary['eligible_donors']; ?>
                            </h2>
                            
                            <!-- Available Units label -->
                            <p style="
                                margin-bottom: 1rem; 
                                font-weight: 700; 
                                color: var(--navy-blue);
                                font-size: 1rem;
                                text-transform: uppercase;
                                letter-spacing: 0.5px;
                            ">Available Units</p>
                            
                            <!-- Donor info -->
                            <?php if ($summary['total_donors'] > 0): ?>
                                <div style="
                                    background: #f8f9fa;
                                    padding: 0.75rem;
                                    border-radius: var(--border-radius);
                                    margin-bottom: 1rem;
                                    border: 1px solid #e9ecef;
                                ">
                                    <small style="color: #495057; font-weight: 500;">
                                        <i class="fas fa-users"></i> <?php echo $summary['total_donors']; ?> total donors
                                        <?php if ($summary['waiting_donors'] > 0): ?>
                                            <br><i class="fas fa-clock"></i> <?php echo $summary['waiting_donors']; ?> waiting
                                        <?php endif; ?>
                                    </small>
                                </div>
                            <?php else: ?>
                                <div style="
                                    background: #f8f9fa;
                                    padding: 0.75rem;
                                    border-radius: var(--border-radius);
                                    margin-bottom: 1rem;
                                    border: 1px solid #e9ecef;
                                ">
                                    <small style="color: #6c757d; font-weight: 500;">
                                        <i class="fas fa-user-plus"></i> No donors registered
                                    </small>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Status badge -->
                            <div>
                                <span class="badge <?php echo $status_class; ?>" style="
                                    font-size: 0.85rem;
                                    padding: 0.5rem 1rem;
                                    border-radius: 20px;
                                    font-weight: 600;
                                    text-transform: uppercase;
                                    letter-spacing: 0.5px;
                                    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
                                ">
                                    <?php if ($available == 0): ?>
                                        <i class="fas fa-times-circle"></i>
                                    <?php elseif ($available >= 10): ?>
                                        <i class="fas fa-check-circle"></i>
                                    <?php elseif ($available >= 5): ?>
                                        <i class="fas fa-exclamation-triangle"></i>
                                    <?php else: ?>
                                        <i class="fas fa-exclamation-circle"></i>
                                    <?php endif; ?>
                                    <?php echo $status_text; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Detailed Blood Type Summary -->
        <?php if (!empty($blood_summary)): ?>
        <div class="card mb-4">
            <div class="card-header">
                <h3 style="color: white; margin: 0;">
                    <i class="fas fa-chart-bar"></i> Detailed Blood Type Summary
                    <?php if ($city_filter): ?>
                        - <?php echo htmlspecialchars($city_filter); ?>
                    <?php endif; ?>
                </h3>
            </div>
            
            <div class="row" style="padding: 1rem;">
                <?php foreach ($blood_summary as $summary): ?>
                    <div class="col-3 mb-3">
                        <div class="card" style="text-align: center; padding: 1rem;">
                            <div class="blood-type" style="margin: 0 auto 1rem;">
                                <?php echo $summary['blood_type']; ?>
                            </div>
                            <h4 style="color: var(--navy-blue); margin-bottom: 0.5rem;">
                                <?php echo $summary['eligible_donors']; ?>
                            </h4>
                            <p style="margin-bottom: 0.5rem; font-weight: 600; color: var(--bright-orange);">Available Units</p>
                            <small class="text-muted">
                                <?php echo $summary['total_donors']; ?> total donors, 
                                <?php echo $summary['waiting_donors']; ?> waiting
                            </small>
                            
                            <?php
                            $available = $summary['eligible_donors'];
                            $status_class = '';
                            $status_text = '';
                            
                            if ($available >= 10) {
                                $status_class = 'badge-success';
                                $status_text = 'Good Stock';
                            } elseif ($available >= 5) {
                                $status_class = 'badge-warning';
                                $status_text = 'Low Stock';
                            } else {
                                $status_class = 'badge-danger';
                                $status_text = 'Critical';
                            }
                            ?>
                            <div style="margin-top: 0.5rem;">
                                <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Eligible Donors List -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 style="color: white; margin: 0;">
                    <i class="fas fa-users"></i> Eligible Donors
                    <span style="float: right; font-size: 1rem; opacity: 0.9;">
                        <?php 
                        $eligible_donors = array_filter($donors, function($donor) {
                            return $donor['status'] == 'Eligible';
                        });
                        echo count($eligible_donors); 
                        ?> eligible donors found
                    </span>
                </h3>
            </div>
            
            <!-- Search and Filter Section -->
            <div style="padding: 1.5rem; border-bottom: 1px solid #e9ecef; background: #f8f9fa;">
                <div class="row">
                    <div class="col-6">
                        <label style="font-weight: 600; margin-bottom: 0.5rem; color: var(--navy-blue);">
                            <i class="fas fa-search"></i> Search Donors
                        </label>
                        <input type="text" id="donorSearch" class="form-control" 
                               placeholder="Search by name, phone, or blood type..." 
                               style="border: 2px solid #e9ecef; border-radius: var(--border-radius);">
                    </div>
                    <div class="col-3">
                        <label style="font-weight: 600; margin-bottom: 0.5rem; color: var(--navy-blue);">
                            <i class="fas fa-map-marker-alt"></i> Filter by City
                        </label>
                        <select id="cityFilter" class="form-control" 
                                style="border: 2px solid #e9ecef; border-radius: var(--border-radius);">
                            <option value="">All Cities</option>
                            <?php foreach ($cities as $city): ?>
                                <option value="<?php echo htmlspecialchars($city['current_city']); ?>"
                                        <?php echo ($city_filter == $city['current_city']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($city['current_city']); ?>
                                    (<?php echo $city['donor_count']; ?> donors)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-3">
                        <label style="font-weight: 600; margin-bottom: 0.5rem; color: var(--navy-blue);">
                            <i class="fas fa-tint"></i> Filter by Blood Type
                        </label>
                        <select id="bloodTypeFilter" class="form-control" 
                                style="border: 2px solid #e9ecef; border-radius: var(--border-radius);">
                            <option value="">All Blood Types</option>
                            <?php 
                            $blood_types = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                            foreach ($blood_types as $type): 
                            ?>
                                <option value="<?php echo $type; ?>"
                                        <?php echo ($blood_type_filter == $type) ? 'selected' : ''; ?>>
                                    <?php echo $type; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($eligible_donors)): ?>
                <div class="table-responsive">
                    <table class="table" id="donorsTable">
                        <thead style="background: var(--navy-blue); color: white;">
                            <tr>
                                <th>Donor</th>
                                <th>Blood Type</th>
                                <th>City</th>
                                <th>Age</th>
                                <th>Weight</th>
                                <th>Last Donation</th>
                                <th>Status</th>
                                <th>Contact</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($donors as $donor): ?>
                                <?php if ($donor['status'] == 'Eligible'): ?>
                                <tr class="donor-row" 
                                    data-name="<?php echo strtolower($donor['full_name']); ?>"
                                    data-city="<?php echo strtolower($donor['current_city']); ?>"
                                    data-blood="<?php echo $donor['blood_type']; ?>"
                                    data-phone="<?php echo $donor['phone_number']; ?>">
                                    <td>
                                        <div style="display: flex; align-items: center;">
                                            <div style="width: 45px; height: 45px; border-radius: 50%; background: var(--navy-blue); color: white; display: flex; align-items: center; justify-content: center; margin-right: 1rem; font-weight: bold; font-size: 1.1rem;">
                                                <?php echo strtoupper(substr($donor['full_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <strong style="color: var(--navy-blue); font-size: 1rem;">
                                                    <?php echo htmlspecialchars($donor['full_name']); ?>
                                                </strong><br>
                                                <small class="text-muted">
                                                    <i class="fas fa-<?php echo ($donor['gender'] == 'Male') ? 'mars' : 'venus'; ?>"></i>
                                                    <?php echo htmlspecialchars($donor['gender']); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="blood-type" style="width: 40px; height: 40px; line-height: 40px; font-size: 1rem; font-weight: bold;">
                                            <?php echo $donor['blood_type']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <i class="fas fa-map-marker-alt" style="color: var(--bright-orange); margin-right: 0.5rem;"></i>
                                        <?php echo htmlspecialchars($donor['current_city']); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo calculateAge($donor['date_of_birth']); ?></strong> years
                                    </td>
                                    <td>
                                        <strong><?php echo $donor['weight']; ?></strong> kg
                                    </td>
                                    <td>
                                        <?php if ($donor['last_donation_date']): ?>
                                            <small><?php echo formatDate($donor['last_donation_date']); ?></small>
                                        <?php else: ?>
                                            <span class="badge badge-info">First Time</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge badge-success" style="font-size: 0.9rem; padding: 0.5rem 1rem;">
                                            <i class="fas fa-check-circle"></i> Eligible
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 0.5rem;">
                                            <a href="tel:<?php echo $donor['phone_number']; ?>" 
                                               class="btn btn-primary" 
                                               style="padding: 0.5rem 1rem; font-size: 0.9rem; border-radius: var(--border-radius);">
                                                <i class="fas fa-phone"></i> Call
                                            </a>
                                            <a href="sms:<?php echo $donor['phone_number']; ?>" 
                                               class="btn btn-secondary" 
                                               style="padding: 0.5rem 1rem; font-size: 0.9rem; border-radius: var(--border-radius);">
                                                <i class="fas fa-sms"></i> SMS
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center" style="padding: 3rem;">
                    <i class="fas fa-user-times" style="font-size: 4rem; color: var(--dark-gray); margin-bottom: 1rem;"></i>
                    <h4>No Eligible Donors Found</h4>
                    <?php if (!empty($city_filter) || !empty($blood_type_filter)): ?>
                        <p>No eligible donors match your current filter criteria.</p>
                        <a href="blood-inventory.php" class="btn btn-primary">
                            <i class="fas fa-refresh"></i> View All Donors
                        </a>
                    <?php else: ?>
                        <p>No donors are currently eligible for donation.</p>
                        <div style="margin-top: 1rem;">
                            <a href="register.php" class="btn btn-primary">
                                <i class="fas fa-user-plus"></i> Become a Donor
                            </a>
                            <a href="fix_blood_units.php" class="btn btn-secondary">
                                <i class="fas fa-tools"></i> Fix Issues
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Information Panel -->
        <div class="row" style="margin-top: 2rem;">
            <div class="col-6">
                <div class="card">
                    <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">
                        <i class="fas fa-info-circle"></i> How to Use This Page
                    </h4>
                    <ul>
                        <li><strong>Eligible:</strong> Donor can donate blood now</li>
                        <li><strong>Waiting:</strong> Donor must wait before next donation</li>
                        <li><strong>Ineligible:</strong> Donor doesn't meet current criteria</li>
                        <li>Use filters to find donors in specific cities or blood types</li>
                        <li>Contact eligible donors directly for urgent needs</li>
                    </ul>
                </div>
            </div>
            <div class="col-6">
                <div class="card">
                    <h4 style="color: var(--navy-blue); margin-bottom: 1rem;">
                        <i class="fas fa-heart"></i> Need Blood?
                    </h4>
                    <p>If you need blood for a patient, you can:</p>
                    <ul>
                        <li>Contact eligible donors directly from this list</li>
                        <li>Submit a formal blood request to notify all eligible donors</li>
                        <li>Contact KUES Blood Bank for assistance</li>
                    </ul>
                    <div style="margin-top: 1rem;">
                        <a href="request-blood.php" class="btn btn-primary">
                            <i class="fas fa-hand-holding-medical"></i> Request Blood
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('donorSearch');
    const cityFilter = document.getElementById('cityFilter');
    const bloodTypeFilter = document.getElementById('bloodTypeFilter');
    const donorRows = document.querySelectorAll('.donor-row');
    
    function filterDonors() {
        const searchTerm = searchInput.value.toLowerCase();
        const selectedCity = cityFilter.value.toLowerCase();
        const selectedBloodType = bloodTypeFilter.value;
        
        let visibleCount = 0;
        
        donorRows.forEach(row => {
            const name = row.dataset.name;
            const city = row.dataset.city;
            const bloodType = row.dataset.blood;
            const phone = row.dataset.phone;
            
            const matchesSearch = !searchTerm || 
                name.includes(searchTerm) || 
                phone.includes(searchTerm) || 
                bloodType.toLowerCase().includes(searchTerm);
                
            const matchesCity = !selectedCity || city === selectedCity;
            const matchesBloodType = !selectedBloodType || bloodType === selectedBloodType;
            
            if (matchesSearch && matchesCity && matchesBloodType) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        
        // Update counter
        const counter = document.querySelector('.card-header span');
        if (counter) {
            counter.textContent = `${visibleCount} eligible donors found`;
        }
        
        // Show/hide no results message
        const tbody = document.querySelector('#donorsTable tbody');
        const noResultsRow = document.getElementById('noResultsRow');
        
        if (visibleCount === 0 && donorRows.length > 0) {
            if (!noResultsRow) {
                const newRow = document.createElement('tr');
                newRow.id = 'noResultsRow';
                newRow.innerHTML = `
                    <td colspan="8" class="text-center" style="padding: 2rem;">
                        <i class="fas fa-search" style="font-size: 2rem; color: #6c757d; margin-bottom: 1rem;"></i>
                        <h5>No donors match your search criteria</h5>
                        <p class="text-muted">Try adjusting your search terms or filters</p>
                    </td>
                `;
                tbody.appendChild(newRow);
            }
        } else if (noResultsRow) {
            noResultsRow.remove();
        }
    }
    
    // Add event listeners
    searchInput.addEventListener('input', filterDonors);
    cityFilter.addEventListener('change', filterDonors);
    bloodTypeFilter.addEventListener('change', filterDonors);
    
    // Handle URL parameters for city filter
    const urlParams = new URLSearchParams(window.location.search);
    const cityParam = urlParams.get('city');
    const bloodTypeParam = urlParams.get('blood_type');
    
    if (cityParam && cityFilter) {
        cityFilter.value = cityParam;
        filterDonors();
    }
    
    if (bloodTypeParam && bloodTypeFilter) {
        bloodTypeFilter.value = bloodTypeParam;
        filterDonors();
    }
    
    // Add click-to-filter functionality for blood type cards
    document.querySelectorAll('.blood-type').forEach(card => {
        card.style.cursor = 'pointer';
        card.addEventListener('click', function() {
            const bloodType = this.textContent.trim();
            if (bloodTypeFilter) {
                bloodTypeFilter.value = bloodType;
                filterDonors();
                
                // Scroll to donors list
                document.querySelector('#donorsTable').scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });
    
    // Add hover effect for blood type cards
    document.querySelectorAll('.blood-type').forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
            this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.2)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
            this.style.boxShadow = '';
        });
    });
});
</script>

<?php require_once 'includes/footer.php'; ?>
