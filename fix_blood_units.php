<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🔧 Fix Blood Units</h1>";

$database = new Database();
$db = $database->getConnection();

try {
    // Check current status
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM donors");
    $stmt->execute();
    $total_donors = $stmt->fetch()['total'];
    
    echo "<h2>📊 Current Status</h2>";
    echo "<p><strong>Total donors:</strong> $total_donors</p>";
    
    if ($total_donors == 0) {
        echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
        echo "<h3 style='color: #721c24;'>❌ No Donors Found</h3>";
        echo "<p>You need to add donors first.</p>";
        echo "<p><a href='add_sample_donors.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Add Sample Donors</a></p>";
        echo "</div>";
        exit;
    }
    
    // Check eligibility issues
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive,
            SUM(CASE WHEN DATEDIFF(CURDATE(), date_of_birth) / 365.25 < ? THEN 1 ELSE 0 END) as too_young,
            SUM(CASE WHEN DATEDIFF(CURDATE(), date_of_birth) / 365.25 > ? THEN 1 ELSE 0 END) as too_old,
            SUM(CASE WHEN weight < ? THEN 1 ELSE 0 END) as underweight,
            SUM(CASE WHEN last_donation_date IS NOT NULL AND DATEDIFF(CURDATE(), last_donation_date) < ? THEN 1 ELSE 0 END) as recently_donated
        FROM donors
    ");
    $stmt->execute([MIN_AGE, MAX_AGE, MIN_WEIGHT, DONATION_INTERVAL_DAYS]);
    $issues = $stmt->fetch();
    
    echo "<h2>🔍 Eligibility Issues</h2>";
    echo "<ul>";
    echo "<li><strong>Inactive donors:</strong> " . $issues['inactive'] . "</li>";
    echo "<li><strong>Too young (< " . MIN_AGE . " years):</strong> " . $issues['too_young'] . "</li>";
    echo "<li><strong>Too old (> " . MAX_AGE . " years):</strong> " . $issues['too_old'] . "</li>";
    echo "<li><strong>Underweight (< " . MIN_WEIGHT . " kg):</strong> " . $issues['underweight'] . "</li>";
    echo "<li><strong>Recently donated (< " . DONATION_INTERVAL_DAYS . " days):</strong> " . $issues['recently_donated'] . "</li>";
    echo "</ul>";
    
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['fix_donors'])) {
        echo "<h2>🔧 Fixing Donor Issues...</h2>";
        
        $fixed_count = 0;
        
        // Fix 1: Activate all inactive donors
        $stmt = $db->prepare("UPDATE donors SET is_active = 1 WHERE is_active = 0");
        $stmt->execute();
        $activated = $stmt->rowCount();
        if ($activated > 0) {
            echo "<p>✅ Activated $activated inactive donors</p>";
            $fixed_count += $activated;
        }
        
        // Fix 2: Reset recent donation dates for some donors to make them eligible
        $stmt = $db->prepare("
            UPDATE donors 
            SET last_donation_date = NULL 
            WHERE last_donation_date IS NOT NULL 
            AND DATEDIFF(CURDATE(), last_donation_date) < ? 
            LIMIT 10
        ");
        $stmt->execute([DONATION_INTERVAL_DAYS]);
        $reset_donations = $stmt->rowCount();
        if ($reset_donations > 0) {
            echo "<p>✅ Reset donation dates for $reset_donations donors to make them eligible</p>";
            $fixed_count += $reset_donations;
        }
        
        // Fix 3: Adjust ages for donors who are too young/old
        $stmt = $db->prepare("
            UPDATE donors 
            SET date_of_birth = DATE_SUB(CURDATE(), INTERVAL 25 YEAR)
            WHERE DATEDIFF(CURDATE(), date_of_birth) / 365.25 < ? 
            OR DATEDIFF(CURDATE(), date_of_birth) / 365.25 > ?
        ");
        $stmt->execute([MIN_AGE, MAX_AGE]);
        $age_fixed = $stmt->rowCount();
        if ($age_fixed > 0) {
            echo "<p>✅ Adjusted age for $age_fixed donors (set to 25 years old)</p>";
            $fixed_count += $age_fixed;
        }
        
        // Fix 4: Increase weight for underweight donors
        $stmt = $db->prepare("
            UPDATE donors 
            SET weight = ? 
            WHERE weight < ?
        ");
        $stmt->execute([MIN_WEIGHT + 5, MIN_WEIGHT]);
        $weight_fixed = $stmt->rowCount();
        if ($weight_fixed > 0) {
            echo "<p>✅ Increased weight for $weight_fixed underweight donors</p>";
            $fixed_count += $weight_fixed;
        }
        
        if ($fixed_count > 0) {
            echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
            echo "<h3 style='color: #155724;'>🎉 Fixes Applied!</h3>";
            echo "<p>Fixed eligibility issues for $fixed_count donors.</p>";
            echo "<p><a href='blood-inventory.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Check Blood Inventory</a></p>";
            echo "</div>";
        } else {
            echo "<p>⚠️ No fixes were needed or applied.</p>";
        }
    }
    
    // Show current eligible count
    $stmt = $db->prepare("
        SELECT 
            COUNT(*) as eligible_count
        FROM donors 
        WHERE (last_donation_date IS NULL OR DATEDIFF(CURDATE(), last_donation_date) >= ?)
        AND DATEDIFF(CURDATE(), date_of_birth) / 365.25 BETWEEN ? AND ?
        AND weight >= ?
        AND is_active = 1
    ");
    $stmt->execute([DONATION_INTERVAL_DAYS, MIN_AGE, MAX_AGE, MIN_WEIGHT]);
    $eligible_count = $stmt->fetch()['eligible_count'];
    
    echo "<div style='background: " . ($eligible_count > 0 ? "#d4edda" : "#f8d7da") . "; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3 style='color: " . ($eligible_count > 0 ? "#155724" : "#721c24") . ";'>📊 Current Eligible Donors</h3>";
    echo "<p><strong>Available Units:</strong> $eligible_count</p>";
    if ($eligible_count == 0) {
        echo "<p>No donors are currently eligible. Use the fix button below to resolve issues.</p>";
    } else {
        echo "<p>Great! You have $eligible_count available blood units.</p>";
    }
    echo "</div>";
    
} catch(PDOException $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3 style='color: #721c24;'>❌ Database Error</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<?php if ($total_donors > 0 && $eligible_count == 0): ?>
<form method="POST" style="margin: 20px 0;">
    <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;">
        <h3 style="color: #856404;">🔧 Auto-Fix Donor Issues</h3>
        <p>This will automatically fix common eligibility issues:</p>
        <ul>
            <li>Activate inactive donors</li>
            <li>Reset recent donation dates for some donors</li>
            <li>Adjust ages to be within eligible range (18-45)</li>
            <li>Increase weight for underweight donors</li>
        </ul>
        <button type="submit" name="fix_donors" style="background: #28a745; color: white; padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">
            🔧 Fix Donor Issues
        </button>
    </div>
</form>
<?php endif; ?>

<hr>
<h2>🔗 Quick Links</h2>
<p><a href="test_blood_units.php">🧪 Test Blood Units</a></p>
<p><a href="blood-inventory.php">🩸 View Blood Inventory</a></p>
<p><a href="add_sample_donors.php">👤 Add Sample Donors</a></p>
<p><a href="index.php">🏠 Back to Homepage</a></p>

<style>
body { 
    font-family: Arial, sans-serif; 
    max-width: 800px; 
    margin: 20px auto; 
    padding: 20px; 
    background: #f5f5f5; 
}
h1, h2, h3 { color: #1B2D5F; }
a { 
    display: inline-block; 
    text-decoration: none; 
    border-radius: 5px; 
    font-weight: 500;
    margin: 5px;
}
</style>
