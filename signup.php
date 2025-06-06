<?php
// Start the session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'connection.php';

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $name = trim($_POST["username"]);
    $pass = $_POST["pass"]; // Raw password from form
    $phonenumber = trim($_POST["phone"]);
    $email = trim($_POST["email"]);
    $btId = trim($_POST["BTID"]);

    // Basic server-side validation
    if (empty($name) || empty($pass) || empty($phonenumber) || empty($email) || empty($btId)) {
        $error_message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Invalid email format.";
    } elseif (strlen($pass) < 6) { // Example: minimum password length
        $error_message = "Password must be at least 6 characters long.";
    } elseif (!preg_match('/^\d{10}$/', $phonenumber)) { // Example: 10 digit phone number
        $error_message = "Phone number must be 10 digits.";
    } else {
        // Hash the password BEFORE storing it in the database
        $hashed_password = password_hash($pass, PASSWORD_DEFAULT);

        // Use prepared statements to prevent SQL Injection
        // Check if email or BT_ID already exists
        $check_stmt = $conn->prepare("SELECT id FROM student WHERE EMAIL = ? OR BT_ID = ? LIMIT 1");
        if ($check_stmt) {
            $check_stmt->bind_param("ss", $email, $btId);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result->num_rows > 0) {
                $error_message = "Email or BT ID already registered.";
            } else {
                // Insert new user
                $insert_stmt = $conn->prepare("INSERT INTO student (NAME, PHONE, PASSWORD, EMAIL, BT_ID) VALUES (?, ?, ?, ?, ?)");
                if ($insert_stmt) {
                    $insert_stmt->bind_param("sssss", $name, $phonenumber, $hashed_password, $email, $btId);

                    if ($insert_stmt->execute()) {
                        $_SESSION['loggedin'] = true;
                        $_SESSION['user_id'] = $btId; // Store BT_ID in session
                        $_SESSION['user_email'] = $email;
                        header("location: home.php");
                        exit();
                    } else {
                        $error_message = "Error: " . $insert_stmt->error;
                    }
                    $insert_stmt->close();
                } else {
                    $error_message = "Database error preparing insert statement: " . $conn->error;
                }
            }
            $check_stmt->close();
        } else {
            $error_message = "Database error preparing check statement: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="signup.css">
</head>
<body>
    
    <div class="container">
        <form action="signup.php" method="POST">
            <table>
                <tr>
                    <td>
                        <div style="text-align: center;">
                             <img src="116.jpg" alt="" width="175px">
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="mb-3">
                            <label for="username" class="form-label">Name</label>
                            <input type="text" class="form-control" id="username" placeholder="Enter Your Name" name="username" required>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="mb-3">
                            <label for="phone" class="form-label">Mobile Number</label>
                            <input type="text" maxlength="10" class="form-control" id="phone" placeholder="Enter Mobile Number" name="phone" required>
                        </div>
                    </td>
                </tr>
                 <tr>
                    <td>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email address</label>
                            <input type="email" class="form-control" id="email" placeholder="name@example.com" name="email" required>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="mb-3">
                            <label for="btId" class="form-label">BT ID</label>
                            <input type="text" maxlength="10" class="form-control" id="btId" placeholder="Enter Your BT ID" name="BTID" required>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td><label for="password" class="form-label">Set Password</label>
                        <input type="password" id="password" class="form-control" name="pass" required>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <div class="d-grid gap-2 col-6 mx-auto">
                            <button class="btn btn-success" type="submit">Register</button>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <?php if ($error_message): ?>
                            <p style="color: red; text-align: center;"><?php echo $error_message; ?></p>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td>
                        <p style="text-align: center;"><b>Already Registered? <a href="Login.php">Login</a></b></p>
                    </td>
                </tr>
            </table>
        </form>
    </div>
</body>
</html>