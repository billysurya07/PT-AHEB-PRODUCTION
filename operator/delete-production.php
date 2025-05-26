<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Debug logging
error_log("Delete production accessed - Method: " . $_SERVER['REQUEST_METHOD']);
error_log("GET params: " . print_r($_GET, true));
error_log("POST params: " . print_r($_POST, true));

// Check if user is logged in and has operator role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'operator') {
    error_log("Unauthorized access attempt");
    header("Location: ../login.php");
    exit();
}

// Handle both GET and POST requests
$id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // POST request from form
    if (!isset($_POST['id']) || !isset($_POST['action']) || $_POST['action'] !== 'delete') {
        error_log("Invalid POST request - missing id or action");
        header("Location: production.php?error=invalid_request");
        exit();
    }
    $id = (int)$_POST['id'];
    error_log("POST delete request for ID: " . $id);
} else {
    // GET request (fallback)
    if (!isset($_GET['id']) || empty($_GET['id']) || !is_numeric($_GET['id'])) {
        error_log("Invalid GET request - invalid ID: " . ($_GET['id'] ?? 'null'));
        header("Location: production.php?error=invalid_id");
        exit();
    }
    $id = (int)$_GET['id'];
    error_log("GET delete request for ID: " . $id);
}

// Validate ID
if ($id <= 0) {
    error_log("Invalid ID value: " . $id);
    header("Location: production.php?error=invalid_id");
    exit();
}

try {
    // Start transaction for data integrity
    $conn->begin_transaction();
    
    // Get production data to verify ownership and existence
    $stmt = $conn->prepare("SELECT * FROM production WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $stmt->close();
        $conn->rollback();
        error_log("Production not found for ID: " . $id);
        header("Location: production.php?error=not_found");
        exit();
    }
    
    $production = $result->fetch_assoc();
    $stmt->close();
    
    // Check if this record belongs to the current user
    if ($production['created_by'] != $_SESSION['user_id']) {
        $conn->rollback();
        error_log("Unauthorized delete attempt - User: " . $_SESSION['user_id'] . ", Owner: " . $production['created_by']);
        header("Location: production.php?error=unauthorized");
        exit();
    }
    
    // Delete the record
    $stmt = $conn->prepare("DELETE FROM production WHERE id = ? AND created_by = ?");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        // Log the deletion
        logActivity($_SESSION['user_id'], 'delete', "Deleted production ID: $id, Line: {$production['production_line']}, Product: {$production['product_name']}, Date: {$production['date']}");
        
        $stmt->close();
        $conn->commit();
        
        error_log("Successfully deleted production ID: " . $id);
        header("Location: production.php?success=deleted");
        exit();
    } else {
        $stmt->close();
        $conn->rollback();
        error_log("Failed to delete production ID: " . $id . " - Affected rows: " . $stmt->affected_rows);
        header("Location: production.php?error=delete_failed");
        exit();
    }
    
} catch (Exception $e) {
    // Rollback transaction on error
    $conn->rollback();
    
    // Log error for debugging
    error_log("Delete production exception: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    header("Location: production.php?error=system_error");
    exit();
}
?>
