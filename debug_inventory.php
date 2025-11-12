<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🩸 Blood Inventory Debug</h1>";

$database = new Database();
$db = $database->getConnection();

// Test 1: Check if donors table exists and has data
echo "<h2>📊 Database Check</h2>";
try {
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM donors");
    $stmt->execute();
    $total_donors = $stmt->fetch()['total'];
    echo "<p>✅ Total donors in database: <strong>$total_donors</strong></p>";
    
    if ($total_donors == 0) {
        echo "<p style='color: red;'>❌ No donors found! You need to register some donors first.</p>";
        echo "<p><a href='register.php'>Register a Donor</a></p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking donors: " . $e->getMessage() . "</p>";
}

// Test 2: Check active donors
echo "<h2>👥 Active Donors Check</h2>";
try {
    $stmt = $db->prepare("SELECT COUNT(*) as active FROM donors WHERE is_active = 1");
    $stmt->execute();
    $active_donors = $stmt->fetch()['active'];
    echo "<p>✅ Active donors: <strong>$active_donors</strong></p>";
    
    $stmt = $db->prepare("SELECT COUNT(*) as inactive FROM donors WHERE is_active = 0");
    $stmt->execute();
    $inactive_donors = $stmt->fetch()['inactive'];
    echo "<p>⚠️ Inactive donors: <strong>$inactive_donors</strong></p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking active status: " . $e->getMessage() . "</p>";
}

// Test 3: Check blood type distribution
echo "<h2>🩸 Blood Type Distribution</h2>";
try {
    $stmt = $db->prepare("SELECT blood_type, COUNT(*) as count FROM donors WHERE is_active = 1 GROUP BY blood_type ORDER BY blood_type");
    $stmt->execute();
    $blood_types = $stmt->fetchAll();
    
    if (!empty($blood_types)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr><th>Blood Type</th><th>Count</th></tr>";
        foreach ($blood_types as $type) {
            echo "<tr><td>" . $type['blood_type'] . "</td><td>" . $type['count'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No blood type data found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking blood types: " . $e->getMessage() . "</p>";
}

// Test 4: Check cities
echo "<h2>🏙️ Cities Check</h2>";
try {
    $stmt = $db->prepare("SELECT DISTINCT current_city, COUNT(*) as count FROM donors WHERE is_active = 1 GROUP BY current_city ORDER BY current_city");
    $stmt->execute();
    $cities = $stmt->fetchAll();
    
    if (!empty($cities)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0;'>";
        echo "<tr><th>City</th><th>Donors</th></tr>";
        foreach ($cities as $city) {
            echo "<tr><td>" . htmlspecialchars($city['current_city']) . "</td><td>" . $city['count'] . "</td></tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No city data found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking cities: " . $e->getMessage() . "</p>";
}

// Test 5: Check eligibility calculation
echo "<h2>✅ Eligibility Check</h2>";
try {
    $stmt = $db->prepare("
        SELECT 
            d.full_name,
            d.blood_type,
            d.date_of_birth,
            d.weight,
            d.last_donation_date,
            DATEDIFF(CURDATE(), d.date_of_birth) / 365.25 as age,
            CASE 
                WHEN d.last_donation_date IS NULL THEN 'Never donated'
                ELSE CONCAT(DATEDIFF(CURDATE(), d.last_donation_date), ' days ago')
            END as last_donation_info,
            CASE 
                WHEN (d.last_donation_date IS NULL OR DATEDIFF(CURDATE(), d.last_donation_date) >= ?)
                AND DATEDIFF(CURDATE(), d.date_of_birth) / 365.25 BETWEEN ? AND ?
                AND d.weight >= ?
                THEN 'Eligible'
                WHEN d.last_donation_date IS NOT NULL 
                AND DATEDIFF(CURDATE(), d.last_donation_date) < ?
                THEN 'Waiting'
                ELSE 'Ineligible'
            END as status
        FROM donors d
        WHERE d.is_active = 1
        ORDER BY d.full_name
        LIMIT 10
    ");
    
    $stmt->execute([DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT, DONATION_INTERVAL_DAYS]);
    $sample_donors = $stmt->fetchAll();
    
    if (!empty($sample_donors)) {
        echo "<p>Sample of donors with eligibility status:</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0; font-size: 0.9rem;'>";
        echo "<tr><th>Name</th><th>Blood Type</th><th>Age</th><th>Weight</th><th>Last Donation</th><th>Status</th></tr>";
        foreach ($sample_donors as $donor) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($donor['full_name']) . "</td>";
            echo "<td>" . $donor['blood_type'] . "</td>";
            echo "<td>" . round($donor['age'], 1) . "</td>";
            echo "<td>" . $donor['weight'] . " kg</td>";
            echo "<td>" . $donor['last_donation_info'] . "</td>";
            echo "<td><strong>" . $donor['status'] . "</strong></td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No sample donors found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking eligibility: " . $e->getMessage() . "</p>";
}

// Test 6: Check constants
echo "<h2>⚙️ Configuration Check</h2>";
echo "<ul>";
echo "<li><strong>MIN_AGE:</strong> " . (defined('MIN_AGE') ? MIN_AGE : 'Not defined') . "</li>";
echo "<li><strong>MAX_AGE:</strong> " . (defined('MAX_AGE') ? MAX_AGE : 'Not defined') . "</li>";
echo "<li><strong>MIN_WEIGHT:</strong> " . (defined('MIN_WEIGHT') ? MIN_WEIGHT : 'Not defined') . "</li>";
echo "<li><strong>DONATION_INTERVAL_DAYS:</strong> " . (defined('DONATION_INTERVAL_DAYS') ? DONATION_INTERVAL_DAYS : 'Not defined') . "</li>";
echo "</ul>";

// Test 7: Test the actual query from blood-inventory.php
echo "<h2>🔍 Blood Inventory Query Test</h2>";
try {
    $where_conditions = ["d.is_active = 1"];
    $params = [];
    $where_clause = implode(" AND ", $where_conditions);
    
    $stmt = $db->prepare("
        SELECT 
            d.*,
            CASE 
                WHEN (d.last_donation_date IS NULL OR DATEDIFF(CURDATE(), d.last_donation_date) >= ?)
                AND DATEDIFF(CURDATE(), d.date_of_birth) / 365.25 BETWEEN ? AND ?
                AND d.weight >= ?
                THEN 'Eligible'
                WHEN d.last_donation_date IS NOT NULL 
                AND DATEDIFF(CURDATE(), d.last_donation_date) < ?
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
        LIMIT 5
    ");
    
    $query_params = [
        DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT, 
        DONATION_INTERVAL_DAYS, DONATION_INTERVAL_DAYS
    ];
    
    $stmt->execute($query_params);
    $test_donors = $stmt->fetchAll();
    
    echo "<p>✅ Query executed successfully. Found " . count($test_donors) . " donors.</p>";
    
    if (!empty($test_donors)) {
        echo "<p>First 5 results:</p>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 10px 0; font-size: 0.9rem;'>";
        echo "<tr><th>Name</th><th>Blood Type</th><th>City</th><th>Status</th><th>Days Until Eligible</th></tr>";
        foreach ($test_donors as $donor) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($donor['full_name']) . "</td>";
            echo "<td>" . $donor['blood_type'] . "</td>";
            echo "<td>" . htmlspecialchars($donor['current_city']) . "</td>";
            echo "<td><strong>" . $donor['status'] . "</strong></td>";
            echo "<td>" . $donor['days_until_eligible'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Query failed: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h2>🚀 Next Steps</h2>";
echo "<p><a href='blood-inventory.php'>🩸 View Blood Inventory</a></p>";
echo "<p><a href='register.php'>👤 Register New Donor</a></p>";
echo "<p><a href='index.php'>🏠 Back to Homepage</a></p>";
?>

<style>
body { 
    font-family: Arial, sans-serif; 
    max-width: 1000px; 
    margin: 20px auto; 
    padding: 20px; 
    background: #f5f5f5; 
}
h1, h2 { color: #1B2D5F; }
table { background: white; }
th { background: #1B2D5F; color: white; padding: 8px; }
td { padding: 8px; }
a { 
    background: #1B2D5F; 
    color: white; 
    padding: 8px 15px; 
    text-decoration: none; 
    border-radius: 5px; 
    display: inline-block; 
    margin: 5px; 
}
a:hover { background: #FF9F1C; }
</style>
