<?php
// reply_inquiry.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inquiry_id    = isset($_POST['inquiry_id']) ? (int) $_POST['inquiry_id'] : 0;
    $user_id       = (int) $_SESSION['user_id']; // buyer OR seller
    $reply_message = isset($_POST['reply_message']) ? trim($_POST['reply_message']) : '';

    if ($inquiry_id <= 0 || $reply_message === '') {
        $_SESSION['flash_error'] = "Please enter a message.";
        header("Location: dashboard.php");
        exit;
    }

    // Optional: verify inquiry exists & the current user is related to it (seller of the vehicle or the buyer who asked)
    $sqlCheck = "
        SELECT 1
        FROM inquiries i
        JOIN vehicles v ON i.vehicle_id = v.id
        WHERE i.id = ? AND (i.user_id = ? OR v.user_id = ?)
        LIMIT 1
    ";
    if ($stmt = $conn->prepare($sqlCheck)) {
        $stmt->bind_param("iii", $inquiry_id, $user_id, $user_id);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows === 0) {
            $stmt->close();
            $_SESSION['flash_error'] = "You are not allowed to reply to this inquiry.";
            header("Location: dashboard.php");
            exit;
        }
        $stmt->close();
    }

    // Insert reply
    $sql = "INSERT INTO inquiry_replies (inquiry_id, user_id, reply_message, created_at) VALUES (?, ?, ?, NOW())";
    if ($stmt = $conn->prepare($sql)) {
        $stmt->bind_param("iis", $inquiry_id, $user_id, $reply_message);
        if ($stmt->execute()) {
            $_SESSION['flash_success'] = "Reply sent!";
        } else {
            $_SESSION['flash_error'] = "Failed to send reply. Please try again.";
        }
        $stmt->close();
    } else {
        $_SESSION['flash_error'] = "Internal error. Please try again.";
    }
}

header("Location: dashboard.php");
exit;
