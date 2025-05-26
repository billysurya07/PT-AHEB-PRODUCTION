<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has section_head role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_head') {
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

$id = $_GET['id'];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $production_line = sanitizeInput($_POST['production_line']);
    $quantity = sanitizeInput($_POST['quantity']);
    $pallet_number = sanitizeInput($_POST['pallet_number']);
    $container_number = sanitizeInput($_POST['container_number']);
    
    // Validate inputs
    if (!is_numeric($quantity) || $quantity <= 0) {
        $error_message = "Jumlah barang harus berupa angka positif";
    } elseif (empty($production_line) || empty($pallet_number) || empty($container_number)) {
        $error_message = "Semua field harus diisi";
    } else {
        // Get current values for logging changes
        $stmt = $conn->prepare("SELECT * FROM production WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $old_data = $result->fetch_assoc();
        $stmt->close();
        
        // Update record
        $stmt = $conn->prepare("UPDATE production SET production_line = ?, quantity = ?, pallet_number = ?, 
                               container_number = ?, updated_at = NOW(), updated_by = ? WHERE id = ?");
        $stmt->bind_param("sisiii", $production_line, $quantity, $pallet_number, $container_number, $_SESSION['user_id'], $id);
        
        if ($stmt->execute()) {
            $success_message = "Data produksi berhasil diperbarui";
            
            // Log changes
            if ($old_data['production_line'] != $production_line) {
                logDataChange($_SESSION['user_id'], 'production', $id, 'production_line', $old_data['production_line'], $production_line);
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
            
            logActivity($_SESSION['user_id'], 'update', "Updated production ID: $id");
        } else {
            $error_message = "Gagal memperbarui data: " . $conn->error;
        }
        
        $stmt->close();
    }
}

// Get production data
$stmt = $conn->prepare("SELECT p.*, u.name as operator_name 
                       FROM production p
                       LEFT JOIN users u ON p.created_by = u.id
                       WHERE p.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: production.php");
    exit();
}

$production = $result->fetch_assoc();
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex items-center mb-6">
        <a href="production.php" class="text-blue-500 hover:text-blue-700 mr-4">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        <h1 class="text-2xl font-bold text-gray-800">Edit Produksi</h1>
    </div>
    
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
    
    <div class="mb-6 bg-blue-50 p-4 rounded-lg border border-blue-200">
        <p class="text-blue-800">
            <strong>Info:</strong> Data ini diinput oleh <?php echo $production['operator_name']; ?> pada tanggal <?php echo date('d/m/Y H:i', strtotime($production['created_at'])); ?>.
            <?php if ($production['updated_at']): ?>
                Terakhir diperbarui pada <?php echo date('d/m/Y H:i', strtotime($production['updated_at'])); ?>.
            <?php endif; ?>
        </p>
    </div>
    
    <form method="POST" action="edit-production.php?id=<?php echo $id; ?>" class="mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label for="date" class="block text-gray-700 text-sm font-bold mb-2">Tanggal</label>
                <input type="date" id="date" name="date" value="<?php echo $production['date']; ?>" 
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline bg-gray-100"
                       readonly>
            </div>
            
            <div>
                <label for="production_line" class="block text-gray-700 text-sm font-bold mb-2">Line Produksi</label>
                <select id="production_line" name="production_line" 
                        class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                        required>
                    <option value="">Pilih Line Produksi</option>
                    <option value="Line 1" <?php echo ($production['production_line'] === 'Line 1') ? 'selected' : ''; ?>>Line 1</option>
                    <option value="Line 2" <?php echo ($production['production_line'] === 'Line 2') ? 'selected' : ''; ?>>Line 2</option>
                    <option value="Line 3" <?php echo ($production['production_line'] === 'Line 3') ? 'selected' : ''; ?>>Line 3</option>
                    <option value="Line 4" <?php echo ($production['production_line'] === 'Line 4') ? 'selected' : ''; ?>>Line 4</option>
                    <option value="Line 5" <?php echo ($production['production_line'] === 'Line 5') ? 'selected' : ''; ?>>Line 5</option>
                </select>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div>
                <label for="quantity" class="block text-gray-700 text-sm font-bold mb-2">Jumlah Barang Jadi</label>
                <input type="number" id="quantity" name="quantity" min="1" value="<?php echo $production['quantity']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="pallet_number" class="block text-gray-700 text-sm font-bold mb-2">Nomor Pallet</label>
                <input type="text" id="pallet_number" name="pallet_number" value="<?php echo $production['pallet_number']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="container_number" class="block text-gray-700 text-sm font-bold mb-2">Nomor Container</label>
                <input type="text" id="container_number" name="container_number" value="<?php echo $production['container_number']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
        </div>
        
        <div>
            <button type="submit" 
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
