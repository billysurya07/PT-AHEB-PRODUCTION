<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has operator role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Input Produksi - PT AHEB";

$success_message = '';
$error_message = '';

// Handle success/error messages from URL parameters
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'deleted':
            $success_message = "Data produksi berhasil dihapus";
            break;
        case 'status_updated':
            $success_message = "Status produksi berhasil diperbarui";
            break;
    }
} elseif (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id':
            $error_message = "ID produksi tidak valid";
            break;
        case 'not_found':
            $error_message = "Data produksi tidak ditemukan";
            break;
        case 'unauthorized':
            $error_message = "Anda tidak memiliki izin untuk mengakses data ini";
            break;
        case 'delete_failed':
            $error_message = "Gagal menghapus data produksi";
            break;
        case 'invalid_data':
            $error_message = "Data yang dikirim tidak valid";
            break;
        case 'invalid_status':
            $error_message = "Status yang dipilih tidak valid";
            break;
        case 'update_failed':
            $error_message = "Gagal memperbarui status produksi";
            break;
        case 'system_error':
            $error_message = "Terjadi kesalahan sistem. Silakan coba lagi atau hubungi administrator";
            break;
        case 'invalid_request':
            $error_message = "Permintaan tidak valid";
            break;
    }
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $date = sanitizeInput($_POST['date']);
    $production_line = sanitizeInput($_POST['production_line']);
    $product_id = sanitizeInput($_POST['product_id']);
    $quantity = sanitizeInput($_POST['quantity']);
    $pallet_number = sanitizeInput($_POST['pallet_number']);
    $container_number = sanitizeInput($_POST['container_number']);
    $status = sanitizeInput($_POST['status']);
    $input_time = sanitizeInput($_POST['input_time']);
    
    // Validate inputs
    if (!is_numeric($quantity) || $quantity <= 0) {
        $error_message = "Jumlah barang harus berupa angka positif";
    } elseif (empty($production_line) || empty($product_id) || empty($pallet_number) || empty($container_number) || empty($status) || empty($input_time)) {
        $error_message = "Semua field harus diisi";
    } else {
        // Get product name
        $stmt = $conn->prepare("SELECT product_name FROM products WHERE id = ? AND is_active = 1");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        $stmt->close();
        
        if (!$product) {
            $error_message = "Produk tidak valid atau tidak aktif";
        } else {
            // Insert new record
            $stmt = $conn->prepare("INSERT INTO production (date, production_line, product_name, quantity, pallet_number, container_number, status, input_time, created_by, created_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssissssi", $date, $production_line, $product['product_name'], $quantity, $pallet_number, $container_number, $status, $input_time, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $success_message = "Data produksi berhasil disimpan";
                logActivity($_SESSION['user_id'], 'create', "Added production data for date: $date, line: $production_line, product: {$product['product_name']}");
            } else {
                $error_message = "Gagal menyimpan data: " . $conn->error;
            }
            
            $stmt->close();
        }
    }
}

// Get active products from admin input
$stmt = $conn->prepare("SELECT id, product_name, product_code FROM products WHERE is_active = 1 ORDER BY product_name");
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get production data with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$stmt = $conn->prepare("SELECT * FROM production WHERE created_by = ? ORDER BY date DESC, id DESC LIMIT ? OFFSET ?");
$stmt->bind_param("iii", $_SESSION['user_id'], $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$productions = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total count for pagination
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM production WHERE created_by = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$total_records = $result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Input Produksi</h1>
    
    <?php if (!empty($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-check-circle mr-2"></i><?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
            <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6 border border-gray-200">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-plus-circle mr-2 text-blue-500"></i>Input Data Produksi Baru
        </h2>
        
        <form method="POST" action="production.php" class="mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label for="date" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-calendar mr-1"></i>Tanggal Produksi
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fas fa-calendar text-gray-400"></i>
                        </div>
                        <input type="date" id="date" name="date" value="<?php echo date('Y-m-d'); ?>" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 pl-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                               required>
                    </div>
                </div>
                
                <div>
                    <label for="input_time" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-clock mr-1"></i>Waktu Input
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fas fa-clock text-gray-400"></i>
                        </div>
                        <input type="time" id="input_time" name="input_time" value="<?php echo date('H:i'); ?>" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 pl-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                               required>
                    </div>
                </div>
                
                <div>
                    <label for="production_line" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-industry mr-1"></i>Line Produksi
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fas fa-industry text-gray-400"></i>
                        </div>
                        <select id="production_line" name="production_line" 
                                class="shadow appearance-none border rounded w-full py-2 px-3 pl-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                                required>
                            <option value="">Pilih Line Produksi</option>
                            <option value="Line 1">Line 1</option>
                            <option value="Line 2">Line 2</option>
                            <option value="Line 3">Line 3</option>
                            <option value="Line 4">Line 4</option>
                            <option value="Line 5">Line 5</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label for="product_id" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-cube mr-1"></i>Nama Produk (Dari Admin)
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fas fa-cube text-gray-400"></i>
                        </div>
                        <select id="product_id" name="product_id" 
                                class="shadow appearance-none border rounded w-full py-2 px-3 pl-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                                required>
                            <option value="">Pilih Nama Produk</option>
                            <?php if (count($products) > 0): ?>
                                <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['id']; ?>">
                                        <?php echo $product['product_name'] . ' (' . $product['product_code'] . ')'; ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <option value="" disabled>Tidak ada produk aktif (Hubungi Admin)</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <?php if (count($products) === 0): ?>
                        <p class="text-sm text-red-600 mt-1">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            Belum ada produk yang tersedia. Silakan hubungi admin untuk menambahkan produk.
                        </p>
                    <?php endif; ?>
                </div>
                
                <div>
                    <label for="quantity" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-box mr-1"></i>Jumlah Barang Jadi
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fas fa-box text-gray-400"></i>
                        </div>
                        <input type="number" id="quantity" name="quantity" min="1" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 pl-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                               placeholder="Masukkan jumlah barang"
                               required>
                    </div>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label for="status" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-flag mr-1"></i>Status Produksi
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fas fa-flag text-gray-400"></i>
                        </div>
                        <select id="status" name="status" 
                                class="shadow appearance-none border rounded w-full py-2 px-3 pl-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                                required>
                            <option value="">Pilih Status</option>
                            <option value="pending">Pending</option>
                            <option value="in_progress">Dalam Proses</option>
                            <option value="completed">Selesai</option>
                            <option value="shipped">Dikirim</option>
                        </select>
                    </div>
                </div>
                
                <div>
                    <label for="pallet_number" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-pallet mr-1"></i>Nomor Pallet
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fas fa-pallet text-gray-400"></i>
                        </div>
                        <input type="text" id="pallet_number" name="pallet_number" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 pl-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                               placeholder="Contoh: PLT-001"
                               required>
                    </div>
                </div>
                
                <div>
                    <label for="container_number" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-truck mr-1"></i>Nomor Container
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                            <i class="fas fa-truck text-gray-400"></i>
                        </div>
                        <input type="text" id="container_number" name="container_number" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 pl-10 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                               placeholder="Contoh: CNT-001"
                               required>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center justify-between">
                <button type="submit" 
                        class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded focus:outline-none focus:shadow-outline transition-colors duration-200 flex items-center">
                    <i class="fas fa-save mr-2"></i> Simpan Data Produksi
                </button>
                
                <div class="text-sm text-gray-600">
                    <i class="fas fa-info-circle mr-1"></i>
                    Pastikan semua data sudah benar sebelum menyimpan
                </div>
            </div>
        </form>
    </div>
    
    <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-semibold text-gray-800">
            <i class="fas fa-list mr-2 text-blue-500"></i>Data Produksi Anda
        </h2>
        <div class="text-sm text-gray-600">
            Total: <?php echo $total_records; ?> data produksi
        </div>
    </div>
    
    <div class="overflow-x-auto bg-white rounded-lg shadow border border-gray-200">
        <table class="min-w-full">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 border-b border-gray-200 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <i class="fas fa-calendar mr-1"></i>Tanggal
                    </th>
                    <th class="px-4 py-3 border-b border-gray-200 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <i class="fas fa-clock mr-1"></i>Waktu
                    </th>
                    <th class="px-4 py-3 border-b border-gray-200 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <i class="fas fa-industry mr-1"></i>Line
                    </th>
                    <th class="px-4 py-3 border-b border-gray-200 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <i class="fas fa-cube mr-1"></i>Produk
                    </th>
                    <th class="px-4 py-3 border-b border-gray-200 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <i class="fas fa-box mr-1"></i>Jumlah
                    </th>
                    <th class="px-4 py-3 border-b border-gray-200 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <i class="fas fa-flag mr-1"></i>Status
                    </th>
                    <th class="px-4 py-3 border-b border-gray-200 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                        <i class="fas fa-cogs mr-1"></i>Aksi
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                <?php if (count($productions) > 0): ?>
                    <?php foreach ($productions as $production): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo formatDateID($production['date']); ?>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    <?php echo $production['input_time'] ? date('H:i', strtotime($production['input_time'])) : '-'; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo $production['production_line']; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo $production['product_name'] ?? 'Produk Default'; ?>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo number_format($production['quantity']); ?> pcs
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <?php
                                $status_colors = [
                                    'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                    'in_progress' => 'bg-blue-100 text-blue-800 border-blue-200',
                                    'completed' => 'bg-green-100 text-green-800 border-green-200',
                                    'shipped' => 'bg-purple-100 text-purple-800 border-purple-200'
                                ];
                                $status_labels = [
                                    'pending' => 'Pending',
                                    'in_progress' => 'Dalam Proses',
                                    'completed' => 'Selesai',
                                    'shipped' => 'Dikirim'
                                ];
                                $status_icons = [
                                    'pending' => 'fas fa-clock',
                                    'in_progress' => 'fas fa-spinner',
                                    'completed' => 'fas fa-check-circle',
                                    'shipped' => 'fas fa-shipping-fast'
                                ];
                                $status = $production['status'] ?? 'pending';
                                ?>
                                <div class="flex items-center space-x-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border <?php echo $status_colors[$status]; ?>">
                                        <i class="<?php echo $status_icons[$status]; ?> mr-1"></i>
                                        <?php echo $status_labels[$status]; ?>
                                    </span>
                                    
                                    <!-- Status Change Dropdown -->
                                    <div class="relative inline-block text-left">
                                        <button type="button" 
                                                class="inline-flex items-center p-1 border border-transparent rounded-full text-gray-400 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                                                onclick="toggleStatusDropdown(<?php echo $production['id']; ?>)">
                                            <i class="fas fa-edit text-xs"></i>
                                        </button>
                                        
                                        <div id="status-dropdown-<?php echo $production['id']; ?>" 
                                             class="hidden absolute right-0 z-10 mt-2 w-48 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5">
                                            <div class="py-1">
                                                <form method="POST" action="update-status.php" class="block">
                                                    <input type="hidden" name="id" value="<?php echo $production['id']; ?>">
                                                    <button type="submit" name="status" value="pending" 
                                                            class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-yellow-50 hover:text-yellow-800">
                                                        <i class="fas fa-clock mr-2 text-yellow-600"></i> Pending
                                                    </button>
                                                    <button type="submit" name="status" value="in_progress" 
                                                            class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-800">
                                                        <i class="fas fa-spinner mr-2 text-blue-600"></i> Dalam Proses
                                                    </button>
                                                    <button type="submit" name="status" value="completed" 
                                                            class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-green-50 hover:text-green-800">
                                                        <i class="fas fa-check-circle mr-2 text-green-600"></i> Selesai
                                                    </button>
                                                    <button type="submit" name="status" value="shipped" 
                                                            class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-purple-50 hover:text-purple-800">
                                                        <i class="fas fa-shipping-fast mr-2 text-purple-600"></i> Dikirim
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap text-sm font-medium">
                                <div class="flex items-center space-x-2">
                                    <a href="print-label.php?id=<?php echo $production['id']; ?>" 
                                       target="_blank" 
                                       class="inline-flex items-center px-3 py-1 border border-transparent text-xs leading-4 font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors duration-200"
                                       title="Cetak Label">
                                        <i class="fas fa-print mr-1"></i> Label
                                    </a>
                                    
                                    <a href="edit-production.php?id=<?php echo $production['id']; ?>" 
                                       class="inline-flex items-center px-3 py-1 border border-transparent text-xs leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200"
                                       title="Edit Data">
                                        <i class="fas fa-edit mr-1"></i> Edit
                                    </a>
                                    
                                    <button onclick="deleteProductionDirect(<?php echo $production['id']; ?>)" 
                                            data-id="<?php echo $production['id']; ?>"
                                            class="inline-flex items-center px-3 py-1 border border-transparent text-xs leading-4 font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors duration-200"
                                            title="Hapus Data">
                                        <i class="fas fa-trash mr-1"></i> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center">
                            <div class="flex flex-col items-center justify-center text-gray-500">
                                <i class="fas fa-inbox text-4xl mb-4"></i>
                                <p class="text-lg font-medium">Belum ada data produksi</p>
                                <p class="text-sm">Mulai dengan menambahkan data produksi baru di atas</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($total_pages > 1): ?>
        <div class="flex justify-center mt-6">
            <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px" aria-label="Pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>" 
                       class="relative inline-flex items-center px-2 py-2 rounded-l-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                        <i class="fas fa-chevron-left"></i>
                        <span class="ml-1">Prev</span>
                    </a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?php echo $i; ?>" 
                       class="relative inline-flex items-center px-4 py-2 border border-gray-300 bg-white text-sm font-medium <?php echo $i === $page ? 'text-blue-600 bg-blue-50 border-blue-500' : 'text-gray-700 hover:bg-gray-50'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>" 
                       class="relative inline-flex items-center px-2 py-2 rounded-r-md border border-gray-300 bg-white text-sm font-medium text-gray-500 hover:bg-gray-50">
                        <span class="mr-1">Next</span>
                        <i class="fas fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    <?php endif; ?>
</div>

<script>
function confirmDelete(id) {
    if (confirm('Apakah Anda yakin ingin menghapus data produksi ini?\n\nData yang sudah dihapus tidak dapat dikembalikan.')) {
        // Show loading state
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menghapus...';
        button.disabled = true;
        
        // Create a form for POST request
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = './delete-production.php'; // Explicit relative path
        form.style.display = 'none';
        
        // Add ID input
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;
        form.appendChild(idInput);
        
        // Add action input
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        form.appendChild(actionInput);
        
        // Submit form
        document.body.appendChild(form);
        
        // Add error handling
        form.addEventListener('submit', function(e) {
            console.log('Form submitting to:', form.action);
            console.log('Form data:', new FormData(form));
        });
        
        try {
            form.submit();
        } catch (error) {
            console.error('Form submission error:', error);
            // Fallback to GET method
            window.location.href = './delete-production.php?id=' + id;
        }
    }
}

function toggleStatusDropdown(id) {
    // Close all other dropdowns
    const allDropdowns = document.querySelectorAll('[id^="status-dropdown-"]');
    allDropdowns.forEach(dropdown => {
        if (dropdown.id !== `status-dropdown-${id}`) {
            dropdown.classList.add('hidden');
        }
    });
    
    // Toggle current dropdown
    const dropdown = document.getElementById(`status-dropdown-${id}`);
    if (dropdown) {
        dropdown.classList.toggle('hidden');
    }
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('[onclick^="toggleStatusDropdown"]') && 
        !event.target.closest('[id^="status-dropdown-"]')) {
        const allDropdowns = document.querySelectorAll('[id^="status-dropdown-"]');
        allDropdowns.forEach(dropdown => {
            dropdown.classList.add('hidden');
        });
    }
});

// Auto-fill current time when page loads
document.addEventListener('DOMContentLoaded', function() {
    const timeInput = document.getElementById('input_time');
    if (timeInput && !timeInput.value) {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        timeInput.value = `${hours}:${minutes}`;
    }
    
    // Debug: Log current page URL
    console.log('Current page URL:', window.location.href);
    console.log('Current page pathname:', window.location.pathname);
});

// Alternative delete function using direct GET request
function deleteProductionDirect(id) {
    if (confirm('Apakah Anda yakin ingin menghapus data produksi ini?\n\nData yang sudah dihapus tidak dapat dikembalikan.')) {
        // Show loading state
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menghapus...';
        button.disabled = true;
        
        // Direct GET request
        const deleteUrl = './delete-production.php?id=' + encodeURIComponent(id);
        console.log('Redirecting to:', deleteUrl);
        
        window.location.href = deleteUrl;
    }
}
</script>

<?php include '../includes/footer.php'; ?>
