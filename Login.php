=<?php
// Start the session at the very beginning
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'connection.php'; // Include database connection

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'] ?? '';
    $password_input = $_POST['pass'] ?? ''; // Renamed to avoid confusion with hashed password

    // Validate inputs
    if (empty($email) || empty($password_input)) {
        $error_message = "Please enter both email and password.";
    } else {
        // Use prepared statements to prevent SQL injection
        // First, retrieve the hashed password and BT_ID for the given email
        $sql = "SELECT BT_ID, PASSWORD FROM student WHERE EMAIL = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                // User found, fetch BT_ID and hashed password
                $user = $result->fetch_assoc();
                $hashed_password_from_db = $user['PASSWORD'];
                $user_bt_id = $user['BT_ID'];

                // Verify the password using password_verify()
                if (password_verify($password_input, $hashed_password_from_db)) {
                    // Password is correct, set session variables
                    $_SESSION['loggedin'] = true;
                    $_SESSION['user_id'] = $user_bt_id; // Store BT_ID
                    $_SESSION['user_email'] = $email;

                    // Redirect to a dashboard or home page
                    header("location: home.php");
                    exit();
                } else {
                    // Password does not match
                    $error_message = "Invalid email or password.";
                }
            } else {
                // No user found with that email
                $error_message = "Invalid email or password.";
            }
            $stmt->close();
        } else {
            $error_message = "Database error: Could not prepare statement.";
            error_log("Login prepare failed: " . $conn->error);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="Login.css">
</head>
<body>
     <div class="container">
        <form action="Login.php" method="POST">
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
                            <label for="email" class="form-label">Email address</label>
                            <input type="email" class="form-control" id="email" placeholder="name@example.com" name="email" required>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td> <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" class="form-control" name="pass" required>
                    </td>
                </tr>
                
                <tr>
                    <td colspan="2" style="color: red; text-align: center;"><?php echo $login_error; ?></td>
                </tr>
                
                <tr>
                    <td colspan="2">  <div class="d-grid gap-2 col-6 mx-auto">
                            <button class="btn btn-success" type="submit">Login</button>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td><p style="text-align: center;">
                        <a href="#" onclick="forgotPassword()">Forget password ?</a>
                    </p></td>
                </tr>
                <tr>
                    <td>
                        <p style="text-align: center;"><b>Don't have an account?<a href="signup.php">Register</a></b></p>
                    </td>
                </tr>
            </table>
        </form>
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger mt-3" role="alert">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
