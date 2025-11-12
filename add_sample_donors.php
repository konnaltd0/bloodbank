<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

echo "<h1>🩸 Add Sample Donors</h1>";

$database = new Database();
$db = $database->getConnection();

// Check if donors already exist
try {
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM donors");
    $stmt->execute();
    $total_donors = $stmt->fetch()['total'];
    
    echo "<p>Current donors in database: <strong>$total_donors</strong></p>";
    
    if ($total_donors > 0) {
        echo "<p style='color: orange;'>⚠️ Donors already exist. Do you want to add more sample donors?</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error checking existing donors: " . $e->getMessage() . "</p>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_samples'])) {
    echo "<h2>📝 Adding Sample Donors...</h2>";
    
    $sample_donors = [
        [
            'full_name' => 'Ahmed Rahman',
            'blood_type' => 'A+',
            'date_of_birth' => '1995-03-15',
            'gender' => 'Male',
            'phone_number' => '01712345001',
            'email' => 'ahmed.rahman@email.com',
            'permanent_address' => 'House 12, Road 5, Dhanmondi, Dhaka',
            'current_city' => 'Khulna',
            'emergency_contact_name' => 'Fatima Rahman',
            'emergency_contact_phone' => '01812345001',
            'weight' => 70.5,
            'last_donation_date' => null
        ],
        [
            'full_name' => 'Fatima Khatun',
            'blood_type' => 'B+',
            'date_of_birth' => '1998-07-22',
            'gender' => 'Female',
            'phone_number' => '01712345002',
            'email' => 'fatima.khatun@email.com',
            'permanent_address' => 'Village: Rupsha, Upazila: Rupsha, Khulna',
            'current_city' => 'Khulna',
            'emergency_contact_name' => 'Abdul Khatun',
            'emergency_contact_phone' => '01812345002',
            'weight' => 55.0,
            'last_donation_date' => '2024-08-15'
        ],
        [
            'full_name' => 'Mohammad Ali',
            'blood_type' => 'O+',
            'date_of_birth' => '1992-11-08',
            'gender' => 'Male',
            'phone_number' => '01712345003',
            'email' => 'mohammad.ali@email.com',
            'permanent_address' => 'Sonadanga, Khulna',
            'current_city' => 'Khulna',
            'emergency_contact_name' => 'Rashida Ali',
            'emergency_contact_phone' => '01812345003',
            'weight' => 75.0,
            'last_donation_date' => null
        ],
        [
            'full_name' => 'Rashida Begum',
            'blood_type' => 'AB+',
            'date_of_birth' => '1996-05-12',
            'gender' => 'Female',
            'phone_number' => '01712345004',
            'email' => 'rashida.begum@email.com',
            'permanent_address' => 'Boyra, Khulna',
            'current_city' => 'Dhaka',
            'emergency_contact_name' => 'Karim Begum',
            'emergency_contact_phone' => '01812345004',
            'weight' => 52.5,
            'last_donation_date' => '2024-10-01'
        ],
        [
            'full_name' => 'Karim Uddin',
            'blood_type' => 'O-',
            'date_of_birth' => '1990-12-25',
            'gender' => 'Male',
            'phone_number' => '01712345005',
            'email' => 'karim.uddin@email.com',
            'permanent_address' => 'Daulatpur, Khulna',
            'current_city' => 'Khulna',
            'emergency_contact_name' => 'Salma Uddin',
            'emergency_contact_phone' => '01812345005',
            'weight' => 68.0,
            'last_donation_date' => null
        ],
        [
            'full_name' => 'Salma Akter',
            'blood_type' => 'A-',
            'date_of_birth' => '1999-02-14',
            'gender' => 'Female',
            'phone_number' => '01712345006',
            'email' => 'salma.akter@email.com',
            'permanent_address' => 'Khalishpur, Khulna',
            'current_city' => 'Chittagong',
            'emergency_contact_name' => 'Nasir Akter',
            'emergency_contact_phone' => '01812345006',
            'weight' => 58.5,
            'last_donation_date' => '2024-09-20'
        ],
        [
            'full_name' => 'Nasir Ahmed',
            'blood_type' => 'B-',
            'date_of_birth' => '1994-09-30',
            'gender' => 'Male',
            'phone_number' => '01712345007',
            'email' => 'nasir.ahmed@email.com',
            'permanent_address' => 'Labanchara, Khulna',
            'current_city' => 'Khulna',
            'emergency_contact_name' => 'Ruma Ahmed',
            'emergency_contact_phone' => '01812345007',
            'weight' => 72.0,
            'last_donation_date' => null
        ],
        [
            'full_name' => 'Ruma Khatun',
            'blood_type' => 'AB-',
            'date_of_birth' => '1997-06-18',
            'gender' => 'Female',
            'phone_number' => '01712345008',
            'email' => 'ruma.khatun@email.com',
            'permanent_address' => 'Shiromoni, Khulna',
            'current_city' => 'Sylhet',
            'emergency_contact_name' => 'Ibrahim Khatun',
            'emergency_contact_phone' => '01812345008',
            'weight' => 54.0,
            'last_donation_date' => '2024-07-10'
        ]
    ];
    
    $added_count = 0;
    $error_count = 0;
    
    foreach ($sample_donors as $donor) {
        try {
            // Check if donor already exists
            $stmt = $db->prepare("SELECT id FROM donors WHERE email = ? OR phone_number = ?");
            $stmt->execute([$donor['email'], $donor['phone_number']]);
            if ($stmt->fetch()) {
                echo "<p style='color: orange;'>⚠️ Skipped " . htmlspecialchars($donor['full_name']) . " (already exists)</p>";
                continue;
            }
            
            // Generate password hash
            $password_hash = password_hash('donor123', PASSWORD_DEFAULT);
            
            // Insert donor
            $stmt = $db->prepare("
                INSERT INTO donors (
                    full_name, blood_type, date_of_birth, gender, phone_number, email, 
                    password_hash, permanent_address, current_city, emergency_contact_name, 
                    emergency_contact_phone, weight, last_donation_date, is_active
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
            ");
            
            $stmt->execute([
                $donor['full_name'],
                $donor['blood_type'],
                $donor['date_of_birth'],
                $donor['gender'],
                $donor['phone_number'],
                $donor['email'],
                $password_hash,
                $donor['permanent_address'],
                $donor['current_city'],
                $donor['emergency_contact_name'],
                $donor['emergency_contact_phone'],
                $donor['weight'],
                $donor['last_donation_date']
            ]);
            
            echo "<p style='color: green;'>✅ Added " . htmlspecialchars($donor['full_name']) . " (" . $donor['blood_type'] . ")</p>";
            $added_count++;
            
        } catch (Exception $e) {
            echo "<p style='color: red;'>❌ Error adding " . htmlspecialchars($donor['full_name']) . ": " . $e->getMessage() . "</p>";
            $error_count++;
        }
    }
    
    echo "<hr>";
    echo "<h3>📊 Summary</h3>";
    echo "<p><strong>Added:</strong> $added_count donors</p>";
    echo "<p><strong>Errors:</strong> $error_count</p>";
    
    if ($added_count > 0) {
        echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<h4 style='color: #155724; margin: 0 0 10px 0;'>🎉 Sample Donors Added!</h4>";
        echo "<p style='margin: 5px 0;'>Default password for all sample donors: <strong>donor123</strong></p>";
        echo "<p style='margin: 15px 0 5px 0;'><a href='blood-inventory.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🩸 View Blood Inventory</a></p>";
        echo "</div>";
    }
}
?>

<form method="POST" style="margin: 20px 0;">
    <h2>🚀 Add Sample Donors</h2>
    <p>This will add 8 sample donors with different blood types and cities for testing.</p>
    
    <div style="background: #fff3cd; padding: 15px; border-radius: 5px; margin: 15px 0;">
        <h4 style="color: #856404;">📋 Sample Donors Include:</h4>
        <ul style="margin: 10px 0;">
            <li><strong>Blood Types:</strong> A+, A-, B+, B-, AB+, AB-, O+, O-</li>
            <li><strong>Cities:</strong> Khulna, Dhaka, Chittagong, Sylhet</li>
            <li><strong>Ages:</strong> 25-34 years (all eligible)</li>
            <li><strong>Status:</strong> Mix of eligible and waiting donors</li>
            <li><strong>Password:</strong> donor123 (for all sample donors)</li>
        </ul>
    </div>
    
    <button type="submit" name="add_samples" class="btn btn-primary" style="background: #1B2D5F; color: white; padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px;">
        <i class="fas fa-plus"></i> Add Sample Donors
    </button>
    
    <a href="blood-inventory.php" style="background: #6c757d; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; margin-left: 10px;">
        <i class="fas fa-list"></i> View Current Inventory
    </a>
</form>

<hr>
<h2>🔗 Quick Links</h2>
<p><a href="debug_inventory.php">🔍 Debug Blood Inventory</a></p>
<p><a href="register.php">👤 Register New Donor</a></p>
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
.btn { 
    display: inline-block; 
    text-decoration: none; 
    border-radius: 5px; 
    font-weight: 500;
}
a:not(.btn) { 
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
