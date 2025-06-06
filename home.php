<?php
// Start the session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if the user is logged in, if not, redirect to login page
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true || !isset($_SESSION['user_id'])) {
    header("location: Login.php");
    exit();
}

include 'connection.php'; // Include database connection

$user_bt_id = $_SESSION['user_id'];
$user_email = $_SESSION['user_email'];

// Fetch user's queue status
$current_queue_status = "Not in queue";
$stmt = $conn->prepare("SELECT direction FROM queue WHERE student_id = ? AND status = 'pending' LIMIT 1");
if ($stmt) {
    $stmt->bind_param("s", $user_bt_id); // Changed to 's' for string BT_ID
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($row['direction'] == 'college_to_bridge') {
            $current_queue_status = "In College to Bridge Queue";
        } elseif ($row['direction'] == 'bridge_to_college') {
            $current_queue_status = "In Bridge to College Queue";
        }
    }
    $stmt->close();
} else {
    error_log("Failed to prepare statement for fetching queue status: " . $conn->error);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="home.css">
    <style>
        /* Add styling for the status box */
        .status-box {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 1.1em;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="title-bar">
                <div style="padding-top: 25px;">
                    <h1 style="color:white;">&nbspAutoMate</h1>
                </div>
                <div style="text-align: right;width: 100%;">
                    <img src="116.jpg" alt="Profile" style="border-radius: 50%;width: 80px;" class="align-middle">
                </div>
            </div>
        </div>
        <div class="content">
            <div class="status-box">
                <p><strong>Your Current Queue Status:</strong> <?php echo htmlspecialchars($current_queue_status); ?></p>
            </div>

            <div class="section">
                <a href="college.php" style="color:black;text-decoration: none;">
                    <table style="width:100%;">
                        <tr>
                            <td><span class="section-title" style="text-align: left;font-size: x-large;color:   rgba(0,0,0,0.7);font-family: 'Times New Roman', Times, serif;">Queue</span></td>
                            <td><div style="text-align: right;width: 100%;" >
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
                            <td><div style="text-align: right;width: 100%;" >
                                <img src="schedule.png" alt="Schedule" style="width: 65px;height:65px;" class="align-middle">
                            </div></td>
                        </tr>
                    </table>
                </a>
            </div>
            <div class="section">
                <a href="complain.php" style="color:black;text-decoration: none;"> <table style="width:100%;">
                        <tr>
                            <td><span class="section-title" style="text-align: left;font-size: x-large;color:   rgba(0,0,0,0.7);font-family: 'Times New Roman', Times, serif;">Complain</span></td>
                            <td><div style="text-align: right;width: 100%;" >
                                <img src="complain.png" alt="Complain" style="width: 60px;height:60px;" class="align-middle">
                            </div></td>
                        </tr>
                    </table>
                </a>
            </div>
            <div class="section">
                <a href="logout.php" style="color:black;text-decoration: none;">
                    <table style="width:100%;">
                        <tr>
                            <td><span class="section-title" style="text-align: left;font-size: x-large;color:   rgba(0,0,0,0.7);font-family: 'Times New Roman', Times, serif;">Logout</span></td>
                            <td><div style="text-align: right;width: 100%;" >
                                <img src="logout.png" alt="Logout" style="width: 60px;height:60px;" class="align-middle"> </div></td>
                        </tr>
                    </table>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
