<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Kelola Produk - PT AHEB";

$success_message = '';
$error_message = '';

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        $success_message = "Produk berhasil dihapus";
        logActivity($_SESSION['user_id'], 'delete', "Deleted product ID: $id");
    } else {
        $error_message = "Gagal menghapus produk: " . $conn->error;
    }
    $stmt->close();
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        // Add new product
        $product_name = sanitizeInput($_POST['product_name']);
        $product_code = sanitizeInput($_POST['product_code']);
        $description = sanitizeInput($_POST['description']);
        
        if (empty($product_name) || empty($product_code)) {
            $error_message = "Nama produk dan kode produk harus diisi";
        } else {
            $stmt = $conn->prepare("INSERT INTO products (product_name, product_code, description, created_by) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $product_name, $product_code, $description, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success_message = "Produk berhasil ditambahkan";
                logActivity($_SESSION['user_id'], 'create', "Added new product: $product_name ($product_code)");
            } else {
                $error_message = "Gagal menambahkan produk: " . $conn->error;
            }
            $stmt->close();
        }
    } elseif ($action === 'toggle_status') {
        // Toggle product status
        $product_id = $_POST['product_id'];
        $new_status = $_POST['new_status'];
        
        $stmt = $conn->prepare("UPDATE products SET is_active = ?, updated_by = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("iii", $new_status, $_SESSION['user_id'], $product_id);
        
        if ($stmt->execute()) {
            $status_text = $new_status ? 'diaktifkan' : 'dinonaktifkan';
            $success_message = "Produk berhasil $status_text";
            logActivity($_SESSION['user_id'], 'update', "Product status changed to: " . ($new_status ? 'active' : 'inactive'));
        } else {
            $error_message = "Gagal mengubah status produk";
        }
        $stmt->close();
    } elseif ($action === 'delete') {
        // Delete product
        $product_id = $_POST['product_id'];
        
        // Get product name first for logging
        $stmt = $conn->prepare("SELECT product_name FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();
        
        if ($product) {
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $product_id);
            
            if ($stmt->execute()) {
                $success_message = "Produk '{$product['product_name']}' berhasil dihapus";
                logActivity($_SESSION['user_id'], 'delete', "Deleted product: {$product['product_name']}");
            } else {
                $error_message = "Gagal menghapus produk";
            }
            $stmt->close();
        } else {
            $error_message = "Produk tidak ditemukan";
        }
    }
}

// Filter parameters
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Build query with filters
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(p.product_name LIKE ? OR p.product_code LIKE ? OR p.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'sss';
}

if ($status_filter !== '') {
    $where_conditions[] = "p.is_active = ?";
    $params[] = $status_filter;
    $param_types .= 'i';
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = 'WHERE ' . implode(' AND ', $where_conditions);
}

// Get total count for pagination
$count_query = "SELECT COUNT(*) as total FROM products p $where_clause";
if (!empty($params)) {
    $count_stmt = $conn->prepare($count_query);
    $count_stmt->bind_param($param_types, ...$params);
    $count_stmt->execute();
    $total_records = $count_stmt->get_result()->fetch_assoc()['total'];
    $count_stmt->close();
} else {
    $total_records = $conn->query($count_query)->fetch_assoc()['total'];
}

$total_pages = ceil($total_records / $limit);

// Get products data with pagination
$query = "SELECT p.*, u.name as created_by_name 
          FROM products p 
          LEFT JOIN users u ON p.created_by = u.id 
          $where_clause 
          ORDER BY p.product_name 
          LIMIT $limit OFFSET $offset";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($param_types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $result = $conn->query($query);
    $products = $result->fetch_all(MYSQLI_ASSOC);
}

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Kelola Produk</h1>
    
    <?php if (!empty($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Tambah Produk Baru</h2>
        
        <form method="POST" action="products.php" class="mb-6">
            <input type="hidden" name="action" value="add">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label for="product_name" class="block text-gray-700 text-sm font-bold mb-2">Nama Produk</label>
                    <input type="text" id="product_name" name="product_name" 
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                           required>
                </div>
                
                <div>
                    <label for="product_code" class="block text-gray-700 text-sm font-bold mb-2">Kode Produk</label>
                    <input type="text" id="product_code" name="product_code" 
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                           required>
                </div>
            </div>
            
            <div class="mb-4">
                <label for="description" class="block text-gray-700 text-sm font-bold mb-2">Deskripsi</label>
                <textarea id="description" name="description" rows="3"
                          class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"></textarea>
            </div>
            
            <div>
                <button type="submit" 
                        class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    <i class="fas fa-plus mr-2"></i> Tambah Produk
                </button>
            </div>
        </form>
    </div>
    
    <!-- Filter Section -->
    <div class="bg-gray-50 rounded-lg p-4 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-3">Filter Data</h3>
        <form method="GET" action="products.php" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Pencarian</label>
                <input type="text" name="search" value="<?php echo $search; ?>" placeholder="Cari nama/kode produk..." 
                       class="shadow border rounded w-full py-2 px-3 text-gray-700 focus:outline-none focus:shadow-outline">
            </div>
            <div>
                <label class="block text-gray-700 text-sm font-bold mb-2">Status</label>
                <select name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700 focus:outline-none focus:shadow-outline">
                    <option value="">Semua Status</option>
                    <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Nonaktif</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded">
                    <i class="fas fa-search mr-1"></i> Filter
                </button>
                <a href="products.php" class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded">
                    <i class="fas fa-refresh mr-1"></i> Reset
                </a>
            </div>
        </form>
    </div>
    
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold text-gray-800">Daftar Produk</h2>
        <div class="text-sm text-gray-600">
            Total: <?php echo $total_records; ?> produk | Halaman <?php echo $page; ?> dari <?php echo $total_pages; ?>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">No</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kode</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama Produk</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deskripsi</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dibuat Oleh</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dibuat</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($products) > 0): ?>
                    <?php foreach ($products as $index => $product): ?>
                        <tr>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $offset + $index + 1; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200 font-mono"><?php echo $product['product_code']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $product['product_name']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $product['description']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200">
                                <?php if ($product['is_active']): ?>
                                    <span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs">Aktif</span>
                                <?php else: ?>
                                    <span class="px-2 py-1 bg-red-100 text-red-800 rounded-full text-xs">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $product['created_by_name']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200 text-xs">
                                <div class="text-gray-500"><?php echo date('d/m/Y H:i', strtotime($product['created_at'])); ?></div>
                            </td>
                            <td class="px-4 py-2 border-b border-gray-200">
                                <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="text-blue-500 hover:text-blue-700 mr-2">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form method="POST" action="products.php" class="inline mr-2">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="new_status" value="<?php echo $product['is_active'] ? 0 : 1; ?>">
                                    <button type="submit" class="<?php echo $product['is_active'] ? 'text-orange-500 hover:text-orange-700' : 'text-green-500 hover:text-green-700'; ?>">
                                        <i class="fas fa-<?php echo $product['is_active'] ? 'ban' : 'check'; ?>"></i>
                                        <?php echo $product['is_active'] ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                    </button>
                                </form>
                                <form method="POST" action="products.php" class="inline" onsubmit="return confirmDelete('<?php echo htmlspecialchars($product['product_name']); ?>')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" class="text-red-500 hover:text-red-700">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="px-4 py-2 border-b border-gray-200 text-center">Belum ada produk</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <div class="flex justify-center mt-6">
            <nav class="flex space-x-2">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>&search=<?php echo $search; ?>&status=<?php echo $status_filter; ?>" 
                       class="px-3 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <a href="?page=<?php echo $i; ?>&search=<?php echo $search; ?>&status=<?php echo $status_filter; ?>" 
                       class="px-3 py-2 <?php echo $i == $page ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> rounded">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page+1; ?>&search=<?php echo $search; ?>&status=<?php echo $status_filter; ?>" 
                       class="px-3 py-2 bg-gray-200 text-gray-700 rounded hover:bg-gray-300">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    <?php endif; ?>
</div>

<script>
function confirmDelete(productName) {
    return confirm('Apakah Anda yakin ingin menghapus produk "' + productName + '"?');
}
</script>

<?php include '../includes/footer.php'; ?>
