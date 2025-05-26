<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has section_head role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_head') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Log Perubahan - PT AHEB";

// Get change logs with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 15;
$offset = ($page - 1) * $limit;

$query = "SELECT cl.*, u.name as user_name, u.role as user_role 
          FROM change_logs cl 
          JOIN users u ON cl.user_id = u.id";

// Apply filters if provided
$where_clauses = [];
$params = [];
$types = "";

if (isset($_GET['date_filter']) && !empty($_GET['date_filter'])) {
    $where_clauses[] = "DATE(cl.changed_at) = ?";
    $params[] = $_GET['date_filter'];
    $types .= "s";
}

if (isset($_GET['table_filter']) && !empty($_GET['table_filter'])) {
    $where_clauses[] = "cl.table_name = ?";
    $params[] = $_GET['table_filter'];
    $types .= "s";
}

if (isset($_GET['user_filter']) && !empty($_GET['user_filter'])) {
    $where_clauses[] = "cl.user_id = ?";
    $params[] = $_GET['user_filter'];
    $types .= "i";
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY cl.changed_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$changes = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM change_logs cl";
if (!empty($where_clauses)) {
    $count_query .= " WHERE " . implode(" AND ", $where_clauses);
}

$stmt = $conn->prepare($count_query);
if (!empty($params) && count($params) > 2) {
    // Remove the limit and offset parameters
    $count_params = array_slice($params, 0, -2);
    $count_types = substr($types, 0, -2);
    $stmt->bind_param($count_types, ...$count_params);
}
$stmt->execute();
$result = $stmt->get_result();
$total_records = $result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);
$stmt->close();

// Get users for filter dropdown
$stmt = $conn->prepare("SELECT id, name, role FROM users ORDER BY role, name");
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Log Perubahan Data</h1>
        
        <div class="flex items-center">
            <form method="GET" action="change-logs.php" class="flex flex-wrap items-center gap-2">
                <input type="date" name="date_filter" 
                       class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       value="<?php echo isset($_GET['date_filter']) ? $_GET['date_filter'] : ''; ?>">
                
                <select name="table_filter" class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <option value="">Semua Tabel</option>
                    <option value="raw_materials" <?php echo (isset($_GET['table_filter']) && $_GET['table_filter'] === 'raw_materials') ? 'selected' : ''; ?>>Bahan Baku</option>
                    <option value="production" <?php echo (isset($_GET['table_filter']) && $_GET['table_filter'] === 'production') ? 'selected' : ''; ?>>Produksi</option>
                </select>
                
                <select name="user_filter" class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <option value="">Semua Pengguna</option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo (isset($_GET['user_filter']) && $_GET['user_filter'] == $user['id']) ? 'selected' : ''; ?>>
                            <?php echo $user['name'] . ' (' . ucfirst($user['role']) . ')'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Filter
                </button>
                
                <?php if (isset($_GET['date_filter']) || isset($_GET['table_filter']) || isset($_GET['user_filter'])): ?>
                    <a href="change-logs.php" class="text-blue-500 hover:text-blue-700">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
