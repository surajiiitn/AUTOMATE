<?php
// Start the session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in, if not, redirect to admin login page
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("location: D_Login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="home.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="title-bar">
                <div style="padding-top: 25px;">
                    <h1 style="color:white;">&nbspAutoMate</h1>
                </div>
                <div style="text-align: right;width: 100%;">
                    <img src="116.jpg" alt="Admin Profile" style="border-radius: 50%;width: 80px;" class="align-middle">
                </div>
            </div>
        </div>
        <div class="content">
            <div class="section">
                <a href="D_college.php" style="color:black;text-decoration: none;">
                    <table style="width:100%;">
                        <tr>
                            <td><span class="section-title" style="text-align: left;font-size: x-large;color:   rgba(0,0,0,0.7);font-family: 'Times New Roman', Times, serif;">Queue</span></td>
                            <td><div style="text-align: right;width: 100%;">
                                <img src="Queue.png" alt="Queue" style="width: 65px;height:65px;" class="align-middle">
                            </div></td>
                        </tr>
                    </table>
                </a>
            </div>
            
            <div class="section">
                <a href="schedule.php" style="color:black;text-decoration: none;"> <table style="width:100%;">
                        <tr>
                            <td><span class="section-title" style="text-align: left;font-size: x-large;color:   rgba(0,0,0,0.7);font-family: 'Times New Roman', Times, serif;">Schedule</span></td>
                            <td><div style="text-align: right;width: 100%;">
                                <img src="schedule.png" alt="Schedule" style="width: 65px;height:65px;" class="align-middle">
                            </div></td>
                        </tr>
                    </table>
                </a>
            </div>
            <div class="section">
                <a href="D_logout.php" style="color:black;text-decoration: none;">
                    <table style="width:100%;">
                        <tr>
                            <td><span class="section-title" style="text-align: left;font-size: x-large;color:   rgba(0,0,0,0.7);font-family: 'Times New Roman', Times, serif;">Logout</span></td>
                            <td><div style="text-align: right;width: 100%;">
                                <img src="logout.png" alt="Logout" style="width: 60px;height:60px;" class="align-middle"> </div></td>
                        </tr>
                    </table>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
