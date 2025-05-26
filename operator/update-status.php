<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has operator role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit();
}

// Check if required data is provided
if (!isset($_POST['id']) || !isset($_POST['status'])) {
    header("Location: production.php?error=invalid_data");
    exit();
}

$id = (int)$_POST['id'];
$new_status = sanitizeInput($_POST['status']);

// Validate status
$valid_statuses = ['pending', 'in_progress', 'completed', 'shipped'];
if (!in_array($new_status, $valid_statuses)) {
    header("Location: production.php?error=invalid_status");
    exit();
}

// Get production data to verify ownership
$stmt = $conn->prepare("SELECT * FROM production WHERE id = ? AND created_by = ?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: production.php?error=not_found");
    exit();
}

$production = $result->fetch_assoc();
$old_status = $production['status'];
$stmt->close();

// Update status
$stmt = $conn->prepare("UPDATE production SET status = ?, updated_at = NOW(), updated_by = ? WHERE id = ? AND created_by = ?");
$stmt->bind_param("siii", $new_status, $_SESSION['user_id'], $id, $_SESSION['user_id']);

if ($stmt->execute()) {
    // Log the status change
    logDataChange($_SESSION['user_id'], 'production', $id, 'status', $old_status, $new_status);
    logActivity($_SESSION['user_id'], 'update', "Updated production status ID: $id from '$old_status' to '$new_status'");
    
    header("Location: production.php?success=status_updated");
} else {
    header("Location: production.php?error=update_failed");
}

$stmt->close();
exit();
?>
