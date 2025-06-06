<?php
// Start the session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'connection.php'; // Include database connection

// Check if admin is logged in, if not, redirect to admin login page
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("location: D_Login.php");
    exit();
}

$queue_location = 'college_to_bridge'; // Define the queue location for this page (changed from 'college')

// --- Handle AJAX Requests for Approve/Cancel ---
// Check if it's a POST request and contains JSON data (indicating an AJAX call)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
    header('Content-Type: application/json'); // Respond with JSON

    $data = json_decode(file_get_contents('php://input'), true);

    $action = $data['action'] ?? null;
    $bt_id = $data['bt_id'] ?? null;
    $currentCrossClicks = $data['cross_click_count'] ?? 0; // Get current click count from AJAX

    if ($action === null || $bt_id === null) {
        echo json_encode(["status" => "error", "message" => "Missing action or BT ID."]);
        $conn->close();
        exit();
    }

    if ($action === 'approve') {
        // Remove data from queue table
        $sql = "DELETE FROM queue WHERE student_id = ? AND direction = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            echo json_encode(["status" => "error", "message" => "Prepare failed: " . $conn->error]);
            $conn->close();
            exit();
        }

        $stmt->bind_param("ss", $bt_id, $queue_location);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(["status" => "success", "message" => "Ride successfully approved and removed from queue."]);
            } else {
                echo json_encode(["status" => "info", "message" => "Person not found in queue or already processed."]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Execute failed: " . $stmt->error]);
        }
        $stmt->close();

    } elseif ($action === 'cancel') {
        if ($currentCrossClicks == 0) { // First cancel click: Increment count and re-queue
            // Start transaction for atomicity
            $conn->begin_transaction();
            try {
                // 1. Delete from current position
                $sql_delete = "DELETE FROM queue WHERE student_id = ? AND direction = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                if ($stmt_delete === false) {
                    throw new Exception('Prepare delete failed: ' . $conn->error);
                }
                $stmt_delete->bind_param("ss", $bt_id, $queue_location);
                $stmt_delete->execute();
                $stmt_delete->close();

                // Fetch student name for re-insertion
                $student_name = '';
                $stmt_get_name = $conn->prepare("SELECT NAME FROM student WHERE BT_ID = ? LIMIT 1");
                if ($stmt_get_name) {
                    $stmt_get_name->bind_param("s", $bt_id);
                    $stmt_get_name->execute();
                    $result_get_name = $stmt_get_name->get_result();
                    if ($row_name = $result_get_name->fetch_assoc()) {
                        $student_name = $row_name['NAME'];
                    }
                    $stmt_get_name->close();
                }

                if (empty($student_name)) {
                    throw new Exception('Could not find student name for re-queue.');
                }

                // 2. Re-insert at the end with cross_click_count = 1
                $sql_insert = "INSERT INTO queue (student_id, student_name, direction, status, cross_click_count) VALUES (?, ?, ?, 'pending', 1)";
                $stmt_insert = $conn->prepare($sql_insert);
                if ($stmt_insert === false) {
                    throw new Exception('Prepare insert failed: ' . $conn->error);
                }
                $stmt_insert->bind_param("sss", $bt_id, $student_name, $queue_location);
                $stmt_insert->execute();
                $stmt_insert->close();

                $conn->commit();
                echo json_encode(["status" => "success", "message" => "Person re-queued to the end for final cancellation."]);

            } catch (Exception $e) {
                $conn->rollback();
                echo json_encode(["status" => "error", "message" => "Transaction failed: " . $e->getMessage()]);
            }

        } else { // Second cancel click: Permanent removal
            $sql_delete_permanent = "DELETE FROM queue WHERE student_id = ? AND direction = ?";
            $stmt_delete_permanent = $conn->prepare($sql_delete_permanent);
            if ($stmt_delete_permanent === false) {
                echo json_encode(["status" => "error", "message" => "Prepare failed (permanent delete): " . $conn->error]);
                $conn->close();
                exit();
            }
            $stmt_delete_permanent->bind_param("ss", $bt_id, $queue_location);
            if ($stmt_delete_permanent->execute()) {
                if ($stmt_delete_permanent->affected_rows > 0) {
                    echo json_encode(["status" => "success", "message" => "Person permanently removed from queue."]);
                } else {
                    echo json_encode(["status" => "info", "message" => "Person not found in queue or already removed."]);
                }
            } else {
                echo json_encode(["status" => "error", "message" => "Execute failed: " . $stmt_delete_permanent->error]);
            }
            $stmt_delete_permanent->close();
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Unknown action."]);
    }

    $conn->close();
    exit(); // Stop script execution after AJAX response
}

// --- Fetch Queue Data for Initial Page Load (GET Request) ---
$queueUsers = [];
$fetch_error = null;

// Join with the student table to get the name and cross_click_count
$sql = "SELECT q.student_id, s.NAME, q.cross_click_count
        FROM queue q
        JOIN student s ON q.student_id = s.BT_ID
        WHERE q.direction = ? AND q.status = 'pending'
        ORDER BY q.timestamp ASC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    $fetch_error = "Prepare failed: " . $conn->error;
    error_log($fetch_error);
} else {
    $stmt->bind_param("s", $queue_location);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $queueUsers[] = $row;
        }
    } else {
        $fetch_error = "Error fetching queue data: " . $stmt->error;
        error_log($fetch_error);
    }
    $stmt->close();
}
$conn->close(); // Close connection after fetching data for initial render
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - College to Bridge Queue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <style>
      .corner-button {
          position: absolute;
          top: 20px; /* Adjust as needed */
          left: 20px; /* Adjust as needed */
          z-index: 1000; /* Ensure it's on top */
      }
      .message-container {
        margin-top: 20px;
        padding: 10px;
        border-radius: 5px;
        text-align: center;
        font-weight: bold;
      }
      .message-success {
        background-color: #d4edda;
        color: #155724;
        border: 1px solid #c3e6cb;
      }
      .message-error {
        background-color: #f8d7da;
        color: #721c24;
        border: 1px solid #f5c6cb;
      }
      .message-info {
        background-color: #d1ecf1;
        color: #0c5460;
        border: 1px solid #bee5eb;
      }
    </style>
</head>
<body>
  

    <div style="width: 100%; background-color: rgb(155, 194, 84); border: 1px solid rgb(155, 194, 84); height: 80px; display: flex; justify-content: center; align-items: center;">
        <h1 style="color:white;font-family: 'Times New Roman', Times, serif;">Queue</h1>
    </div>
    <table class="table">
        <thead>
          <tr>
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
      <div id="messageContainer" class="message-container" style="display: none;"></div>
      <table class="table table-striped">
        <thead>
          <tr>
            <th scope="col">#</th>
            <th scope="col">Name</th>
            <th scope="col">BT ID</th>
            <th scope="col">Approve</th>
            <th scope="col">Cancel</th>
          </tr>
        </thead>
        <tbody id="queueTableBody">
          <?php if ($fetch_error): ?>
            <tr><td colspan="5" class="text-center message-error"><?php echo htmlspecialchars($fetch_error); ?></td></tr>
          <?php elseif (empty($queueUsers)): ?>
            <tr><td colspan="5" class="text-center message-info">No one in the queue.</td></tr>
          <?php else: ?>
            <?php foreach ($queueUsers as $index => $person): ?>
              <tr data-bt-id="<?php echo htmlspecialchars($person['student_id']); ?>">
                <th scope="row"><?php echo $index + 1; ?></th>
                <td><?php echo htmlspecialchars($person['NAME']); ?></td>
                <td><?php echo htmlspecialchars($person['student_id']); ?></td>
                <td>
                    <button type="button" class="btn btn-success approve-btn">
                        <img src="check.png" alt="Approve" style="height: 25px;width: 25px;">

                    </button>
                </td>
                <td>
                    <button type="button" class="btn btn-danger cancel-btn" data-cross-clicks="<?php echo (int)$person['cross_click_count']; ?>">
                        <img src="cancel.png" alt="cancel" style="height: 25px;width: 25px;">

                        
                        <?php if ((int)$person['cross_click_count'] > 0): ?>
                            &nbsp;
                        <?php endif; ?>
                    </button>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const queueLocation = 'college_to_bridge'; // Define the queue location for this page
        const messageContainer = document.getElementById('messageContainer');
        const queueTableBody = document.getElementById('queueTableBody');

        // Function to display messages
        function displayMessage(message, type) {
            messageContainer.textContent = message;
            messageContainer.className = 'message-container'; // Reset classes
            if (type === 'success') {
                messageContainer.classList.add('message-success');
            } else if (type === 'error') {
                messageContainer.classList.add('message-error');
            } else if (type === 'info') {
                messageContainer.classList.add('message-info');
            }
            messageContainer.style.display = 'block';

            // Optional: Hide message after a few seconds
            setTimeout(() => {
                messageContainer.style.display = 'none';
            }, 5000);
        }

        // Attach event listeners to the buttons after the DOM is loaded
        document.addEventListener('DOMContentLoaded', () => {
            // Event delegation for approve/cancel buttons
            queueTableBody.addEventListener('click', function(event) {
                if (event.target.closest('.approve-btn')) {
                    const button = event.target.closest('.approve-btn');
                    const row = button.closest('tr');
                    const btId = row.getAttribute('data-bt-id');
                    // Use custom confirmation instead of alert
                    showCustomConfirm(`Approve ride for BT ID: ${btId}?`, () => {
                        handleActionButtonClick('approve', btId, 0); // cross_click_count not relevant for approve
                    });
                } else if (event.target.closest('.cancel-btn')) {
                    const button = event.target.closest('.cancel-btn');
                    const row = button.closest('tr');
                    const btId = row.getAttribute('data-bt-id');
                    const currentCrossClicks = parseInt(button.getAttribute('data-cross-clicks'), 10);

                    let confirmMsg = `Cancel ride for BT ID: ${btId}? (First click: Re-queue)`;
                    if (currentCrossClicks > 0) {
                        confirmMsg = `Permanently remove BT ID: ${btId} from queue? (Second click)`;
                    }

                    // Use custom confirmation instead of alert
                    showCustomConfirm(confirmMsg, () => {
                        handleActionButtonClick('cancel', btId, currentCrossClicks);
                    });
                }
            });

            // Navigation button
            const bridgeToCollegeBtn = document.getElementById("bridgeToCollegeBtn");
            if (bridgeToCollegeBtn) {
                bridgeToCollegeBtn.addEventListener("click", function() {
                    window.location.href = "D_bridge.php";
                });
            }
        });

        async function handleActionButtonClick(action, btId, currentCrossClicks) {
            displayMessage('Processing...', 'info'); // Show processing message

            try {
                const response = await fetch('D_college.php', { // Send AJAX request to the same PHP file
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        action: action,
                        bt_id: btId,
                        queue_location: queueLocation,
                        cross_click_count: currentCrossClicks // Send current click count for cancel logic
                    })
                });
                const result = await response.json();

                if (result.status === 'success') {
                    displayMessage(result.message, 'success');
                    // Reload the page to reflect changes in the queue
                    setTimeout(() => {
                        location.reload();
                    }, 1000); // Give time for message to be seen
                } else {
                    displayMessage(result.message, 'error');
                }
            } catch (error) {
                console.error(`Error handling ${action} action:`, error);
                displayMessage(`Failed to perform ${action} action. An unexpected error occurred.`, 'error');
            }
        }

        // Custom confirmation dialog (replaces window.confirm)
        function showCustomConfirm(message, onConfirm) {
            const confirmBox = document.createElement('div');
            confirmBox.style.cssText = `
                position: fixed;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background-color: white;
                padding: 25px;
                border-radius: 8px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.3);
                z-index: 1001;
                text-align: center;
                max-width: 300px;
                font-family: sans-serif;
            `;
            confirmBox.innerHTML = `
                <p>${message}</p>
                <button id="customConfirmYes" style="background-color: #4CAF50; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; margin-right: 10px;">Yes</button>
                <button id="customConfirmNo" style="background-color: #f44336; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;">No</button>
            `;
            document.body.appendChild(confirmBox);

            document.getElementById('customConfirmYes').onclick = () => {
                onConfirm();
                confirmBox.remove();
            };
            document.getElementById('customConfirmNo').onclick = () => {
                confirmBox.remove();
            };
        }
    </script>
</body>
</html>
