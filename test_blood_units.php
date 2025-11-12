<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🩸 Blood Units Test</h1>";

$database = new Database();
$db = $database->getConnection();

try {
    // Check if donors exist
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM donors");
    $stmt->execute();
    $total_donors = $stmt->fetch()['total'];
    
    echo "<h2>📊 Database Status</h2>";
    echo "<p><strong>Total donors in database:</strong> $total_donors</p>";
    
    if ($total_donors == 0) {
        echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3 style='color: #856404;'>⚠️ No Donors Found!</h3>";
        echo "<p>The blood inventory shows 0 units because there are no donors in the database.</p>";
        echo "<p><a href='add_sample_donors.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Add Sample Donors</a></p>";
        echo "</div>";
        exit;
    }
    
    // Check blood type distribution
    echo "<h2>🩸 Blood Type Distribution</h2>";
    $stmt = $db->prepare("SELECT blood_type, COUNT(*) as count FROM donors GROUP BY blood_type ORDER BY blood_type");
    $stmt->execute();
    $blood_types = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>Blood Type</th><th>Total Donors</th></tr>";
    foreach ($blood_types as $type) {
        echo "<tr><td>" . $type['blood_type'] . "</td><td>" . $type['count'] . "</td></tr>";
    }
    echo "</table>";
    
    // Check eligibility calculation
    echo "<h2>✅ Eligibility Calculation Test</h2>";
    $stmt = $db->prepare("
        SELECT 
            blood_type,
            COUNT(*) as total_donors,
            SUM(CASE 
                WHEN (last_donation_date IS NULL OR DATEDIFF(CURDATE(), last_donation_date) >= ?)
                AND DATEDIFF(CURDATE(), date_of_birth) / 365.25 BETWEEN ? AND ?
                AND weight >= ?
                AND is_active = 1
                THEN 1 ELSE 0 
            END) as eligible_donors,
            SUM(CASE 
                WHEN last_donation_date IS NOT NULL 
                AND DATEDIFF(CURDATE(), last_donation_date) < ?
                AND is_active = 1
                THEN 1 ELSE 0 
            END) as waiting_donors
        FROM donors
        GROUP BY blood_type 
        ORDER BY blood_type
    ");
    
    $stmt->execute([DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT, DONATION_INTERVAL_DAYS]);
    $eligibility_results = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
    echo "<tr><th>Blood Type</th><th>Total Donors</th><th>Eligible (Available Units)</th><th>Waiting</th><th>Ineligible</th></tr>";
    
    $total_available_units = 0;
    
    foreach ($eligibility_results as $result) {
        $ineligible = $result['total_donors'] - $result['eligible_donors'] - $result['waiting_donors'];
        $total_available_units += $result['eligible_donors'];
        
        echo "<tr>";
        echo "<td><strong>" . $result['blood_type'] . "</strong></td>";
        echo "<td>" . $result['total_donors'] . "</td>";
        echo "<td style='background: #d4edda; font-weight: bold;'>" . $result['eligible_donors'] . "</td>";
        echo "<td style='background: #fff3cd;'>" . $result['waiting_donors'] . "</td>";
        echo "<td style='background: #f8d7da;'>" . $ineligible . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3 style='color: #155724;'>📊 Summary</h3>";
    echo "<p><strong>Total Available Units:</strong> $total_available_units</p>";
    echo "</div>";
    
    // Check individual donor details
    echo "<h2>👥 Sample Donor Details</h2>";
    $stmt = $db->prepare("
        SELECT 
            full_name,
            blood_type,
            DATEDIFF(CURDATE(), date_of_birth) / 365.25 as age,
            weight,
            last_donation_date,
            CASE 
                WHEN last_donation_date IS NULL THEN 'Never donated'
                ELSE CONCAT(DATEDIFF(CURDATE(), last_donation_date), ' days ago')
            END as last_donation_info,
            is_active,
            CASE 
                WHEN (last_donation_date IS NULL OR DATEDIFF(CURDATE(), last_donation_date) >= ?)
                AND DATEDIFF(CURDATE(), date_of_birth) / 365.25 BETWEEN ? AND ?
                AND weight >= ?
                AND is_active = 1
                THEN 'Eligible'
                WHEN last_donation_date IS NOT NULL 
                AND DATEDIFF(CURDATE(), last_donation_date) < ?
                AND is_active = 1
                THEN 'Waiting'
                ELSE 'Ineligible'
            END as status
        FROM donors
        ORDER BY blood_type, full_name
        LIMIT 10
    ");
    
    $stmt->execute([DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT, DONATION_INTERVAL_DAYS]);
    $sample_donors = $stmt->fetchAll();
    
    if (!empty($sample_donors)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0; font-size: 0.9rem;'>";
        echo "<tr><th>Name</th><th>Blood Type</th><th>Age</th><th>Weight</th><th>Last Donation</th><th>Active</th><th>Status</th></tr>";
        foreach ($sample_donors as $donor) {
            $status_color = '';
            switch($donor['status']) {
                case 'Eligible': $status_color = 'background: #d4edda; color: #155724;'; break;
                case 'Waiting': $status_color = 'background: #fff3cd; color: #856404;'; break;
                default: $status_color = 'background: #f8d7da; color: #721c24;';
            }
            
            echo "<tr>";
            echo "<td>" . htmlspecialchars($donor['full_name']) . "</td>";
            echo "<td><strong>" . $donor['blood_type'] . "</strong></td>";
            echo "<td>" . round($donor['age'], 1) . "</td>";
            echo "<td>" . $donor['weight'] . " kg</td>";
            echo "<td>" . $donor['last_donation_info'] . "</td>";
            echo "<td>" . ($donor['is_active'] ? 'Yes' : 'No') . "</td>";
            echo "<td style='$status_color'><strong>" . $donor['status'] . "</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Check configuration
    echo "<h2>⚙️ Configuration Check</h2>";
    echo "<ul>";
    echo "<li><strong>MIN_AGE:</strong> " . MIN_AGE . " years</li>";
    echo "<li><strong>MAX_AGE:</strong> " . MAX_AGE . " years</li>";
    echo "<li><strong>MIN_WEIGHT:</strong> " . MIN_WEIGHT . " kg</li>";
    echo "<li><strong>DONATION_INTERVAL_DAYS:</strong> " . DONATION_INTERVAL_DAYS . " days</li>";
    echo "</ul>";
    
    if ($total_available_units > 0) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3 style='color: #155724;'>✅ Blood Units Should Be Working!</h3>";
        echo "<p>The system found $total_available_units available units. If the blood inventory page shows 0, there might be a display issue.</p>";
        echo "<p><a href='blood-inventory.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Check Blood Inventory</a></p>";
        echo "</div>";
    } else {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3 style='color: #721c24;'>❌ No Available Units</h3>";
        echo "<p>All donors are either waiting or ineligible. This could be because:</p>";
        echo "<ul>";
        echo "<li>All donors donated recently (within " . DONATION_INTERVAL_DAYS . " days)</li>";
        echo "<li>Donors don't meet age criteria (" . MIN_AGE . "-" . MAX_AGE . " years)</li>";
        echo "<li>Donors don't meet weight criteria (minimum " . MIN_WEIGHT . " kg)</li>";
        echo "<li>Donors are marked as inactive</li>";
        echo "</ul>";
        echo "<p><a href='add_sample_donors.php' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Add Eligible Sample Donors</a></p>";
        echo "</div>";
    }
    
} catch(PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3 style='color: #721c24;'>❌ Database Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    max-width: 1000px; 
    margin: 20px auto; 
    padding: 20px; 
    background: #f5f5f5; 
}
h1, h2, h3 { color: #1B2D5F; }
table { background: white; margin: 10px 0; }
th { background: #1B2D5F; color: white; padding: 8px; }
td { padding: 8px; }
a { 
    display: inline-block; 
    text-decoration: none; 
    border-radius: 5px; 
    font-weight: 500;
    margin: 5px;
}
</style>
