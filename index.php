<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user role
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['name'];

// Redirect based on role
if ($user_role == 'admin') {
    header("Location: admin/dashboard.php");
    exit();
} elseif ($user_role == 'operator') {
    header("Location: operator/dashboard.php");
    exit();
} elseif ($user_role == 'section_head') {
    header("Location: section_head/dashboard.php");
    exit();
} else {
    // Invalid role
    session_destroy();
    header("Location: login.php?error=invalid_role");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Produksi PT AHEB</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="flex items-center justify-center h-screen">
        <div class="text-center">
            <h1 class="text-2xl font-bold mb-4">Redirecting...</h1>
            <p>If you are not redirected automatically, please click the appropriate link below:</p>
            <div class="mt-4 space-y-2">
                <a href="admin/dashboard.php" class="block text-blue-600 hover:underline">Admin Dashboard</a>
                <a href="operator/dashboard.php" class="block text-blue-600 hover:underline">Operator Dashboard</a>
                <a href="section_head/dashboard.php" class="block text-blue-600 hover:underline">Section Head Dashboard</a>
            </div>
        </div>
    </div>
</body>
</html>
