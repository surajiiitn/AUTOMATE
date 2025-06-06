<?php
// Start the session at the very beginning of every PHP file that uses sessions
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Disable displaying errors on the production server for security
ini_set('display_errors', 'Off');
error_reporting(E_ALL); // Log all errors for debugging (check server logs)

// Database credentials - REPLACE WITH YOUR ACTUAL HOSTINGER CREDENTIALS
$servername = "localhost"; // Usually 'localhost' for internal DB connections
$username = "root"; // e.g., u123456789_automate_user
$password = ""; // The strong password you generated for the DB user
$dbname = "data"; // e.g., u123456789_automate_db

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // Log the error for debugging, but don't display it to the user
    error_log("Database Connection Failed: " . $conn->connect_error);
    die("<h1>Sorry, a critical error occurred. Please try again later.</h1>"); // Generic message for users
}

// Set character set for proper data handling
$conn->set_charset("utf8mb4");

?>