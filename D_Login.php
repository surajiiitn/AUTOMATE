<?php
// Start the session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'connection.php'; // Include database connection

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['pass'];

    if (empty($email) || empty($password)) {
        $error_message = "Please enter both email and password.";
    } else {
        // Prepare statement for admin login
        $stmt = $conn->prepare("SELECT id, PASSWORD FROM admin WHERE EMAIL = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $admin_user = $result->fetch_assoc();
            // Verify hashed password
            if (password_verify($password, $admin_user['PASSWORD'])) {
                // Password is correct, set admin session variables
                $_SESSION['admin_loggedin'] = true;
                $_SESSION['admin_id'] = $admin_user['id'];
                $_SESSION['admin_email'] = $email;

                // Redirect to admin home page
                header("location: D_Home.php");
                exit();
            } else {
                $error_message = "Invalid email or password.";
            }
        } else {
            $error_message = "Invalid email or password.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="Login.css">
</head>
<body>
    <div class="container">
        <form action="D_Login.php" method="POST">
            <table>
                <tr>
                    <td>
                        <div style="text-align: center;">
                            <img src="116.jpg" alt="" width="175px" style="border-radius: 50%;">
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="mb-3">
                            <label for="adminEmailInput" class="form-label">Email address</label>
                            <input type="email" class="form-control" id="adminEmailInput" placeholder="admin@example.com" name="email" required>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <label for="adminPasswordInput" class="form-label">Password</label>
                        <input type="password" id="adminPasswordInput" class="form-control" aria-describedby="passwordHelpBlock" name="pass" required>
                    </td>
                </tr>
                <tr>
                    <td colspan="2">
                        <div class="d-grid gap-2 col-6 mx-auto">
                            <button class="btn btn-success" type="submit">Login</button>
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
                        <p style="text-align: center;">
                            <a href="#" onclick="alert('Please contact your system administrator to reset the admin password.')">Forgot password?</a>
                        </p>
                    </td>
                </tr>
            </table>
        </form>
    </div>
    <script src="D_Login.js"></script>
</body>
</html>