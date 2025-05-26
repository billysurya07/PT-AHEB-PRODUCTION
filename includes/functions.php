<?php
// Function to sanitize input data
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Function to log user activity
function logActivity($user_id, $action, $description) {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address, created_at) VALUES (?, ?, ?, ?, NOW())");
    $ip_address = $_SERVER['REMOTE_ADDR'];
    $stmt->bind_param("isss", $user_id, $action, $description, $ip_address);
    $stmt->execute();
    $stmt->close();
}

// Function to log data changes
function logDataChange($user_id, $table, $record_id, $field, $old_value, $new_value) {
    global $conn;
    
    $stmt = $conn->prepare("INSERT INTO change_logs (user_id, table_name, record_id, field_name, old_value, new_value, changed_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param("isisss", $user_id, $table, $record_id, $field, $old_value, $new_value);
    $stmt->execute();
    $stmt->close();
}

// Function to check if user has permission
function hasPermission($user_role, $required_role) {
    $role_hierarchy = [
        'section_head' => 3,
        'admin' => 2,
        'operator' => 1
    ];
    
    // If exact role match
    if ($user_role === $required_role) {
        return true;
    }
    
    // If section_head (can access all)
    if ($user_role === 'section_head') {
        return true;
    }
    
    // Otherwise, check hierarchy
    return isset($role_hierarchy[$user_role]) && isset($role_hierarchy[$required_role]) && 
           $role_hierarchy[$user_role] >= $role_hierarchy[$required_role];
}

// Function to format date to Indonesian format
function formatDateID($date) {
    $timestamp = strtotime($date);
    $months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $day = date('d', $timestamp);
    $month = $months[date('n', $timestamp) - 1];
    $year = date('Y', $timestamp);
    
    return "$day $month $year";
}
?>
