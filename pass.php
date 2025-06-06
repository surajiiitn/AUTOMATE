<?php

// Define the example 8-digit (or more) password
$password = "suraj123"; // This is just an example.

// Generate the hashed password
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

echo "Example Plaintext Password: " . $password . "\n";
echo "Generated Hashed Password: " . $hashed_password . "\n";

?>