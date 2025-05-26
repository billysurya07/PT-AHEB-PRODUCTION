<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has section_head role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_head') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Data Produksi - PT AHEB";

// Get production data with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$query = "SELECT p.*, u.name as operator_name 
          FROM production p
          LEFT JOIN users u ON p.created_by = u.id";

// Apply filters if provided
$where_clauses = [];
$params = [];
$types = "";

if (isset($_GET['date_filter']) && !empty($_GET['date_filter'])) {
    $where_clauses[] = "p.date = ?";
    $params[] = $_GET['date_filter'];
    $types .= "s";
}

if (isset($_GET['line_filter']) && !empty($_GET['line_filter'])) {
    $where_clauses[] = "p.production_line = ?";
    $params[] = $_GET['line_filter'];
    $types .= "s";
}

if (isset($_GET['operator_filter']) && !empty($_GET['operator_filter'])) {
    $where_clauses[] = "p.created_by = ?";
    $params[] = $_GET['operator_filter'];
    $types .= "i";
}

if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}

$query .= " ORDER BY p.date DESC, p.id DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$productions = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM production p";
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

// Get operators for filter dropdown
$stmt = $conn->prepare("SELECT id, name FROM users WHERE role = 'operator' ORDER BY name");
$stmt->execute();
$result = $stmt->get_result();
$operators = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Data Produksi</h1>
        
        <div class="flex items-center">
            <form method="GET" action="production.php" class="flex flex-wrap items-center gap-2">
                <input type="date" name="date_filter" 
                       class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       value="<?php echo isset($_GET['date_filter']) ? $_GET['date_filter'] : ''; ?>">
                
                <select name="line_filter" class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <option value="">Semua Line</option>
                    <option value="Line 1" <?php echo (isset($_GET['line_filter']) && $_GET['line_filter'] === 'Line 1') ? 'selected' : ''; ?>>Line 1</option>
                    <option value="Line 2" <?php echo (isset($_GET['line_filter']) && $_GET['line_filter'] === 'Line 2') ? 'selected' : ''; ?>>Line 2</option>
                    <option value="Line 3" <?php echo (isset($_GET['line_filter']) && $_GET['line_filter'] === 'Line 3') ? 'selected' : ''; ?>>Line 3</option>
                    <option value="Line 4" <?php echo (isset($_GET['line_filter']) && $_GET['line_filter'] === 'Line 4') ? 'selected' : ''; ?>>Line 4</option>
                    <option value="Line 5" <?php echo (isset($_GET['line_filter']) && $_GET['line_filter'] === 'Line 5') ? 'selected' : ''; ?>>Line 5</option>
                </select>
                
                <select name="operator_filter" class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <option value="">Semua Operator</option>
                    <?php foreach ($operators as $operator): ?>
                        <option value="<?php echo $operator['id']; ?>" <?php echo (isset($_GET['operator_filter']) && $_GET['operator_filter'] == $operator['id']) ? 'selected' : ''; ?>>
                            <?php echo $operator['name']; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Filter
                </button>
                
                <?php if (isset($_GET['date_filter']) || isset($_GET['line_filter']) || isset($_GET['operator_filter'])): ?>
                    <a href="production.php" class="text-blue-500 hover:text-blue-700">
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
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Operator</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Line Produksi</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah Barang</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Pallet</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No. Container</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($productions) > 0): ?>
                    <?php foreach ($productions as $production): ?>
                        <tr>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo formatDateID($production['date']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['operator_name']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['production_line']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($production['quantity']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['pallet_number']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $production['container_number']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200">
                                <a href="edit-production.php?id=<?php echo $production['id']; ?>" class="text-blue-500 hover:text-blue-700 mr-2">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-4 py-2 border-b border-gray-200 text-center">Tidak ada data produksi</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
        <div class="flex justify-center mt-6">
            <nav>
                <ul class="flex">
                    <?php if ($page > 1): ?>
                        <li>
                            <a href="?page=<?php echo $page - 1; ?><?php echo isset($_GET['date_filter']) ? '&date_filter=' . $_GET['date_filter'] : ''; ?><?php echo isset($_GET['line_filter']) ? '&line_filter=' . $_GET['line_filter'] : ''; ?><?php echo isset($_GET['operator_filter']) ? '&operator_filter=' . $_GET['operator_filter'] : ''; ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 text-gray-500 hover:bg-gray-50 rounded-l-md">
                                &laquo; Prev
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li>
                            <a href="?page=<?php echo $i; ?><?php echo isset($_GET['date_filter']) ? '&date_filter=' . $_GET['date_filter'] : ''; ?><?php echo isset($_GET['line_filter']) ? '&line_filter=' . $_GET['line_filter'] : ''; ?><?php echo isset($_GET['operator_filter']) ? '&operator_filter=' . $_GET['operator_filter'] : ''; ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 <?php echo $i === $page ? 'text-blue-600 bg-blue-50' : 'text-gray-500 hover:bg-gray-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li>
                            <a href="?page=<?php echo $page + 1; ?><?php echo isset($_GET['date_filter']) ? '&date_filter=' . $_GET['date_filter'] : ''; ?><?php echo isset($_GET['line_filter']) ? '&line_filter=' . $_GET['line_filter'] : ''; ?><?php echo isset($_GET['operator_filter']) ? '&operator_filter=' . $_GET['operator_filter'] : ''; ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 text-gray-500 hover:bg-gray-50 rounded-r-md">
                                Next &raquo;
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
