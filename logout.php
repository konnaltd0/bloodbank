<?php
require_once 'includes/functions.php';
startSession();

// Log the logout
if (isLoggedIn()) {
    logActivity("Donor logged out: " . $_SESSION['donor_email'], $_SESSION['donor_id']);
}

// Destroy session
session_destroy();

// Show success message and redirect
showSuccess('You have been logged out successfully.');
redirect('index.php');
?>
