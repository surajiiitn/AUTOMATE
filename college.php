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

$user_bt_id = $_SESSION['user_id']; // Use BT_ID from session
$queue_location = 'college_to_bridge'; // Fixed location for this page
$is_in_queue = false;
$error_message = '';
$success_message = '';

// Check if user is already in this specific queue
$stmt = $conn->prepare("SELECT id FROM queue WHERE student_id = ? AND direction = ? AND status = 'pending' LIMIT 1");
if ($stmt) {
    $stmt->bind_param("ss", $user_bt_id, $queue_location); // Changed to 'ss' for string BT_ID
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $is_in_queue = true;
    }
    $stmt->close();
} else {
    error_log("Failed to prepare statement for queue check: " . $conn->error);
    $error_message = "An error occurred while checking queue status.";
}

// Function to get queue data
function getQueueData($conn, $queue_location) {
    $queueData = [];
    $stmt = $conn->prepare("
        SELECT q.student_id, s.NAME AS student_name, q.cross_click_count, q.timestamp
        FROM queue q
        JOIN student s ON q.student_id = s.BT_ID
        WHERE q.direction = ? AND q.status = 'pending'
        ORDER BY q.timestamp ASC
    ");
    if ($stmt) {
        $stmt->bind_param("s", $queue_location);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $queueData[] = $row;
        }
        $stmt->close();
    } else {
        error_log("Failed to prepare statement for queue data: " . $conn->error);
    }
    return $queueData;
}

// Handle Join/Leave action via AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json'); // Respond with JSON

    $action = $_POST['action'];

    // Check if user is in ANY pending queue to prevent joining multiple queues
    $stmt_check_any_queue = $conn->prepare("SELECT id FROM queue WHERE student_id = ? AND status = 'pending' LIMIT 1");
    if ($stmt_check_any_queue) {
        $stmt_check_any_queue->bind_param("s", $user_bt_id); // Changed to 's' for string BT_ID
        $stmt_check_any_queue->execute();
        $result_check_any_queue = $stmt_check_any_queue->get_result();
        $in_any_queue = ($result_check_any_queue->num_rows > 0);
        $stmt_check_any_queue->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error during queue check.']);
        exit();
    }

    if ($action === 'join') {
        if ($in_any_queue) {
            echo json_encode(['status' => 'error', 'message' => 'You are already in another queue. Please leave it first.']);
            exit();
        }

        // Fetch student name using BT_ID from the student table
        $student_name = '';
        $stmt_get_name = $conn->prepare("SELECT NAME FROM student WHERE BT_ID = ? LIMIT 1");
        if ($stmt_get_name) {
            $stmt_get_name->bind_param("s", $user_bt_id); // Changed to 's' for string BT_ID
            $stmt_get_name->execute();
            $result_get_name = $stmt_get_name->get_result();
            if ($row_name = $result_get_name->fetch_assoc()) {
                $student_name = $row_name['NAME'];
            }
            $stmt_get_name->close();
        }

        if (empty($student_name)) {
            echo json_encode(['status' => 'error', 'message' => 'Could not find student details.']);
            exit();
        }

        $stmt = $conn->prepare("INSERT INTO queue (student_id, student_name, direction, status, cross_click_count) VALUES (?, ?, ?, 'pending', 0)");
        if ($stmt) {
            $stmt->bind_param("sss", $user_bt_id, $student_name, $queue_location); // Changed to 'sss' for string BT_ID
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Joined queue successfully!', 'isInQueue' => true]);
                exit();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to join queue: ' . $stmt->error]);
                exit();
            }
            $stmt->close();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error preparing join statement: ' . $conn->error]);
            exit();
        }
    } elseif ($action === 'leave') {
        $stmt = $conn->prepare("DELETE FROM queue WHERE student_id = ? AND direction = ? AND status = 'pending'");
        if ($stmt) {
            $stmt->bind_param("ss", $user_bt_id, $queue_location); // Changed to 'ss' for string BT_ID
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode(['status' => 'success', 'message' => 'Left queue successfully!', 'isInQueue' => false]);
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'You were not in this queue.']);
                }
                exit();
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to leave queue: ' . $stmt->error]);
                exit();
            }
            $stmt->close();
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error preparing leave statement: ' . $conn->error]);
            exit();
        }
    }
}

// Fetch current queue data for display
$current_queue = getQueueData($conn, $queue_location);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>College Queue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
</head>
<body>
    <div style="width: 100%; background-color: rgb(155, 194, 84); border: 1px solid rgb(155, 194, 84); height: 80px; display: flex; justify-content: center; align-items: center;">
        <h1 style="color:white;font-family: 'Times New Roman', Times, serif;">Queue</h1>
    </div>
    <table class="table">
        <thead>
          <tr >
            <div class="d-grid gap-2 col-6 mx-auto">
              <th scope="col"><div class="d-grid gap-2">
                <button class="btn btn-success" type="button" disabled>College to Bridge</button>
              </div>
            </th>
            <th scope="col"><div class="d-grid gap-2">
              <button class="btn btn-outline-success" type="button" id="bridgeToCollegeBtn">Bridge to College</button>
            </div>
          </th>
            </div>
          </tr>
        </thead>
      </table>
      <table class="table">
        <thead>
          <tr>
            <th scope="col">#</th>
            <th scope="col">Name</th>
            <th scope="col">BT ID</th>
            <th scope="col">Cross Click Count</th>
          </tr>
        </thead>
        <tbody>
            <?php
            if (!empty($current_queue)) {
                $count = 1;
                foreach ($current_queue as $entry) {
                    echo "<tr>";
                    echo "<th scope='row'>" . $count++ . "</th>";
                    echo "<td>" . htmlspecialchars($entry['student_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($entry['student_id']) . "</td>"; // Display student_id (BT_ID)
                    echo "<td>" . htmlspecialchars($entry['cross_click_count']) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='4' class='text-center'>No one in the queue.</td></tr>";
            }
            ?>
        </tbody>
      </table>
    
    <div class="fixed-bottom">
        <div class="d-grid gap-2" style="padding: 10px;">
            <button class="btn" type="button" id="myButton"></button>
        </div>
    </div>

    <script>
        const myButton = document.getElementById("myButton");
        const bridgeToCollegeBtn = document.getElementById("bridgeToCollegeBtn");

        let isInQueue = <?php echo json_encode($is_in_queue); ?>; // PHP variable to JS

        function updateButtonAppearance() {
            if (isInQueue) {
                myButton.textContent = "Leave";
                myButton.style.backgroundColor = "rgba(237, 68, 16, 0.817)";
                myButton.style.color = "white";
            } else {
                myButton.textContent = "Join";
                myButton.style.backgroundColor = "rgb(155, 194, 84)";
                myButton.style.color = "white";
            }
        }

        updateButtonAppearance();

        myButton.addEventListener("click", function() {
            const action = isInQueue ? 'leave' : 'join';

            fetch('college.php', { // Send AJAX request to the same PHP file
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=' + action // Send the action as part of the request body
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json(); // Expect JSON response
            })
            .then(data => {
                if (data.status === 'success') {
                    isInQueue = data.isInQueue; // Update state based on server response
                    updateButtonAppearance(); // Update button UI
                    // Use custom modal or message box instead of alert
                    displayCustomMessage(data.message, 'success');
                    location.reload(); // Reload page to update queue list
                } else {
                    // Use custom modal or message box instead of alert
                    displayCustomMessage('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Use custom modal or message box instead of alert
                displayCustomMessage('An unexpected error occurred: ' + error.message, 'error');
            });
        });

        bridgeToCollegeBtn.addEventListener("click", function() {
            window.location.href = "bridge.php"; // Navigate to bridge.php
        });

        // Custom message display function (replace alert)
        function displayCustomMessage(message, type) {
            const messageDiv = document.createElement('div');
            messageDiv.textContent = message;
            messageDiv.style.cssText = `
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                padding: 20px;
                border-radius: 8px;
                z-index: 1000;
                color: white;
                font-weight: bold;
                text-align: center;
                box-shadow: 0 4px 8px rgba(0,0,0,0.2);
            `;
            if (type === 'success') {
                messageDiv.style.backgroundColor = 'rgb(155, 194, 84)';
            } else if (type === 'error') {
                messageDiv.style.backgroundColor = 'rgba(237, 68, 16, 0.817)';
            }
            document.body.appendChild(messageDiv);

            setTimeout(() => {
                messageDiv.remove();
            }, 3000); // Message disappears after 3 seconds
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
