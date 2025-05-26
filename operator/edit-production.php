<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has operator role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'operator') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Edit Produksi - PT AHEB";

$success_message = '';
$error_message = '';

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: production.php");
    exit();
}

$id = (int)$_GET['id'];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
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
            // Get current values for logging changes
            $stmt = $conn->prepare("SELECT * FROM production WHERE id = ? AND created_by = ?");
            $stmt->bind_param("ii", $id, $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $old_data = $result->fetch_assoc();
            $stmt->close();
            
            if (!$old_data) {
                $error_message = "Data tidak ditemukan atau Anda tidak memiliki izin untuk mengedit data ini";
            } else {
                // Update record
                $stmt = $conn->prepare("UPDATE production SET production_line = ?, product_name = ?, quantity = ?, pallet_number = ?, 
                                       container_number = ?, status = ?, input_time = ?, updated_at = NOW(), updated_by = ? WHERE id = ? AND created_by = ?");
                $stmt->bind_param("ssissssiii", $production_line, $product['product_name'], $quantity, $pallet_number, $container_number, $status, $input_time, $_SESSION['user_id'], $id, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $success_message = "Data produksi berhasil diperbarui";
                    
                    // Log changes
                    if ($old_data['production_line'] != $production_line) {
                        logDataChange($_SESSION['user_id'], 'production', $id, 'production_line', $old_data['production_line'], $production_line);
                    }
                    if ($old_data['product_name'] != $product['product_name']) {
                        logDataChange($_SESSION['user_id'], 'production', $id, 'product_name', $old_data['product_name'], $product['product_name']);
                    }
                    if ($old_data['quantity'] != $quantity) {
                        logDataChange($_SESSION['user_id'], 'production', $id, 'quantity', $old_data['quantity'], $quantity);
                    }
                    if ($old_data['pallet_number'] != $pallet_number) {
                        logDataChange($_SESSION['user_id'], 'production', $id, 'pallet_number', $old_data['pallet_number'], $pallet_number);
                    }
                    if ($old_data['container_number'] != $container_number) {
                        logDataChange($_SESSION['user_id'], 'production', $id, 'container_number', $old_data['container_number'], $container_number);
                    }
                    if ($old_data['status'] != $status) {
                        logDataChange($_SESSION['user_id'], 'production', $id, 'status', $old_data['status'], $status);
                    }
                    if ($old_data['input_time'] != $input_time) {
                        logDataChange($_SESSION['user_id'], 'production', $id, 'input_time', $old_data['input_time'], $input_time);
                    }
                    
                    logActivity($_SESSION['user_id'], 'update', "Updated production ID: $id");
                } else {
                    $error_message = "Gagal memperbarui data: " . $conn->error;
                }
                
                $stmt->close();
            }
        }
    }
}

// Get production data
$stmt = $conn->prepare("SELECT * FROM production WHERE id = ? AND created_by = ?");
$stmt->bind_param("ii", $id, $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: production.php?error=not_found");
    exit();
}

$production = $result->fetch_assoc();
$stmt->close();

// Get active products for dropdown
$stmt = $conn->prepare("SELECT id, product_name, product_code FROM products WHERE is_active = 1 ORDER BY product_name");
$stmt->execute();
$result = $stmt->get_result();
$products = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get current product ID based on product name
$current_product_id = null;
foreach ($products as $product) {
    if ($product['product_name'] === $production['product_name']) {
        $current_product_id = $product['id'];
        break;
    }
}

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex items-center mb-6">
        <a href="production.php" class="text-blue-500 hover:text-blue-700 mr-4 flex items-center">
            <i class="fas fa-arrow-left mr-2"></i> Kembali ke Daftar Produksi
        </a>
        <h1 class="text-2xl font-bold text-gray-800">Edit Data Produksi</h1>
    </div>
    
    <?php if (!empty($success_message)): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4 flex items-center">
            <i class="fas fa-check-circle mr-2"></i>
            <?php echo $success_message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error_message)): ?>
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4 flex items-center">
            <i class="fas fa-exclamation-circle mr-2"></i>
            <?php echo $error_message; ?>
        </div>
    <?php endif; ?>
    
    <!-- Info Box -->
    <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
        <div class="flex items-center">
            <i class="fas fa-info-circle text-blue-500 mr-3"></i>
            <div>
                <p class="text-blue-800 font-medium">Informasi Data Produksi</p>
                <p class="text-blue-700 text-sm">
                    Data ini dibuat pada: <strong><?php echo date('d/m/Y H:i', strtotime($production['created_at'])); ?></strong>
                    <?php if ($production['updated_at']): ?>
                        | Terakhir diperbarui: <strong><?php echo date('d/m/Y H:i', strtotime($production['updated_at'])); ?></strong>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>
    
    <form method="POST" action="edit-production.php?id=<?php echo $id; ?>" class="space-y-6">
        <!-- Date and Time Section -->
        <div class="bg-gray-50 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-calendar-clock mr-2 text-blue-500"></i>
                Tanggal dan Waktu
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="date" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-calendar mr-1"></i>Tanggal Produksi
                    </label>
                    <input type="date" id="date" name="date" value="<?php echo $production['date']; ?>" 
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline bg-gray-100"
                           readonly>
                    <p class="text-xs text-gray-500 mt-1">Tanggal tidak dapat diubah</p>
                </div>
                
                <div>
                    <label for="input_time" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-clock mr-1"></i>Waktu Input
                    </label>
                    <input type="time" id="input_time" name="input_time" value="<?php echo $production['input_time']; ?>" 
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                           required>
                </div>
            </div>
        </div>
        
        <!-- Production Details Section -->
        <div class="bg-gray-50 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-industry mr-2 text-blue-500"></i>
                Detail Produksi
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="production_line" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-industry mr-1"></i>Line Produksi
                    </label>
                    <select id="production_line" name="production_line" 
                            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                            required>
                        <option value="">Pilih Line Produksi</option>
                        <option value="Line 1" <?php echo ($production['production_line'] === 'Line 1') ? 'selected' : ''; ?>>Line 1</option>
                        <option value="Line 2" <?php echo ($production['production_line'] === 'Line 2') ? 'selected' : ''; ?>>Line 2</option>
                        <option value="Line 3" <?php echo ($production['production_line'] === 'Line 3') ? 'selected' : ''; ?>>Line 3</option>
                        <option value="Line 4" <?php echo ($production['production_line'] === 'Line 4') ? 'selected' : ''; ?>>Line 4</option>
                        <option value="Line 5" <?php echo ($production['production_line'] === 'Line 5') ? 'selected' : ''; ?>>Line 5</option>
                    </select>
                </div>
                
                <div>
                    <label for="product_id" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-cube mr-1"></i>Nama Produk
                    </label>
                    <select id="product_id" name="product_id" 
                            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                            required>
                        <option value="">Pilih Nama Produk</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?php echo $product['id']; ?>" 
                                    <?php echo ($product['id'] == $current_product_id) ? 'selected' : ''; ?>>
                                <?php echo $product['product_name'] . ' (' . $product['product_code'] . ')'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">Saat ini: <strong><?php echo $production['product_name']; ?></strong></p>
                </div>
            </div>
        </div>
        
        <!-- Quantity and Status Section -->
        <div class="bg-gray-50 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-box mr-2 text-blue-500"></i>
                Jumlah dan Status
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="quantity" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-box mr-1"></i>Jumlah Barang Jadi
                    </label>
                    <input type="number" id="quantity" name="quantity" min="1" value="<?php echo $production['quantity']; ?>"
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                           required>
                </div>
                
                <div>
                    <label for="status" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-flag mr-1"></i>Status Produksi
                    </label>
                    <select id="status" name="status" 
                            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                            required>
                        <option value="">Pilih Status</option>
                        <option value="pending" <?php echo ($production['status'] === 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="in_progress" <?php echo ($production['status'] === 'in_progress') ? 'selected' : ''; ?>>Dalam Proses</option>
                        <option value="completed" <?php echo ($production['status'] === 'completed') ? 'selected' : ''; ?>>Selesai</option>
                        <option value="shipped" <?php echo ($production['status'] === 'shipped') ? 'selected' : ''; ?>>Dikirim</option>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Pallet and Container Section -->
        <div class="bg-gray-50 rounded-lg p-4">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-truck mr-2 text-blue-500"></i>
                Informasi Pengiriman
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="pallet_number" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-pallet mr-1"></i>Nomor Pallet
                    </label>
                    <input type="text" id="pallet_number" name="pallet_number" value="<?php echo $production['pallet_number']; ?>"
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                           required>
                </div>
                
                <div>
                    <label for="container_number" class="block text-gray-700 text-sm font-bold mb-2">
                        <i class="fas fa-truck mr-1"></i>Nomor Container
                    </label>
                    <input type="text" id="container_number" name="container_number" value="<?php echo $production['container_number']; ?>"
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:border-blue-500"
                           required>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="flex items-center justify-between pt-6 border-t border-gray-200">
            <a href="production.php" 
               class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded focus:outline-none focus:shadow-outline transition-colors duration-200 flex items-center">
                <i class="fas fa-times mr-2"></i> Batal
            </a>
            
            <button type="submit" 
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-6 rounded focus:outline-none focus:shadow-outline transition-colors duration-200 flex items-center">
                <i class="fas fa-save mr-2"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<script>
// Auto-save draft functionality (optional)
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const inputs = form.querySelectorAll('input, select');
    
    // Add change listeners for better UX
    inputs.forEach(input => {
        input.addEventListener('change', function() {
            this.classList.add('border-green-300');
            setTimeout(() => {
                this.classList.remove('border-green-300');
            }, 1000);
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
