<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has section_head role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_head') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Edit Bahan Baku - PT AHEB";

$success_message = '';
$error_message = '';

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: raw-materials.php");
    exit();
}

$id = $_GET['id'];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $bottles = sanitizeInput($_POST['bottles']);
    $bottle_caps = sanitizeInput($_POST['bottle_caps']);
    $jet_print_ink = sanitizeInput($_POST['jet_print_ink']);
    $label_additive = sanitizeInput($_POST['label_additive']);
    $label_glue = sanitizeInput($_POST['label_glue']);
    $wrap_plastic = sanitizeInput($_POST['wrap_plastic']);
    $carton_glue = sanitizeInput($_POST['carton_glue']);
    
    // Validate numeric inputs
    if (!is_numeric($bottles) || !is_numeric($bottle_caps) || !is_numeric($jet_print_ink) || 
        !is_numeric($label_additive) || !is_numeric($label_glue) || !is_numeric($wrap_plastic) || 
        !is_numeric($carton_glue)) {
        $error_message = "Semua input jumlah harus berupa angka";
    } else {
        // Get current values for logging changes
        $stmt = $conn->prepare("SELECT * FROM raw_materials WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $old_data = $result->fetch_assoc();
        $stmt->close();
        
        // Update record
        $stmt = $conn->prepare("UPDATE raw_materials SET bottles = ?, bottle_caps = ?, jet_print_ink = ?, 
                               label_additive = ?, label_glue = ?, wrap_plastic = ?, carton_glue = ?, 
                               updated_at = NOW(), updated_by = ? WHERE id = ?");
        $stmt->bind_param("iiiiiiiii", $bottles, $bottle_caps, $jet_print_ink, $label_additive, 
                         $label_glue, $wrap_plastic, $carton_glue, $_SESSION['user_id'], $id);
        
        if ($stmt->execute()) {
            $success_message = "Data bahan baku berhasil diperbarui";
            
            // Log changes
            if ($old_data['bottles'] != $bottles) {
                logDataChange($_SESSION['user_id'], 'raw_materials', $id, 'bottles', $old_data['bottles'], $bottles);
            }
            if ($old_data['bottle_caps'] != $bottle_caps) {
                logDataChange($_SESSION['user_id'], 'raw_materials', $id, 'bottle_caps', $old_data['bottle_caps'], $bottle_caps);
            }
            if ($old_data['jet_print_ink'] != $jet_print_ink) {
                logDataChange($_SESSION['user_id'], 'raw_materials', $id, 'jet_print_ink', $old_data['jet_print_ink'], $jet_print_ink);
            }
            if ($old_data['label_additive'] != $label_additive) {
                logDataChange($_SESSION['user_id'], 'raw_materials', $id, 'label_additive', $old_data['label_additive'], $label_additive);
            }
            if ($old_data['label_glue'] != $label_glue) {
                logDataChange($_SESSION['user_id'], 'raw_materials', $id, 'label_glue', $old_data['label_glue'], $label_glue);
            }
            if ($old_data['wrap_plastic'] != $wrap_plastic) {
                logDataChange($_SESSION['user_id'], 'raw_materials', $id, 'wrap_plastic', $old_data['wrap_plastic'], $wrap_plastic);
            }
            if ($old_data['carton_glue'] != $carton_glue) {
                logDataChange($_SESSION['user_id'], 'raw_materials', $id, 'carton_glue', $old_data['carton_glue'], $carton_glue);
            }
            
            logActivity($_SESSION['user_id'], 'update', "Updated raw materials ID: $id");
        } else {
            $error_message = "Gagal memperbarui data: " . $conn->error;
        }
        
        $stmt->close();
    }
}

// Get raw material data
$stmt = $conn->prepare("SELECT rm.*, u.name as created_by_name 
                       FROM raw_materials rm
                       LEFT JOIN users u ON rm.created_by = u.id
                       WHERE rm.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: raw-materials.php");
    exit();
}

$material = $result->fetch_assoc();
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex items-center mb-6">
        <a href="raw-materials.php" class="text-blue-500 hover:text-blue-700 mr-4">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        <h1 class="text-2xl font-bold text-gray-800">Edit Bahan Baku</h1>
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
            <strong>Info:</strong> Data ini diinput oleh <?php echo $material['created_by_name']; ?> pada tanggal <?php echo date('d/m/Y H:i', strtotime($material['created_at'])); ?>.
            <?php if ($material['updated_at']): ?>
                Terakhir diperbarui pada <?php echo date('d/m/Y H:i', strtotime($material['updated_at'])); ?>.
            <?php endif; ?>
        </p>
    </div>
    
    <form method="POST" action="edit-raw-material.php?id=<?php echo $id; ?>" class="mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label for="date" class="block text-gray-700 text-sm font-bold mb-2">Tanggal</label>
                <input type="date" id="date" name="date" value="<?php echo $material['date']; ?>" 
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline bg-gray-100"
                       readonly>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
            <div>
                <label for="bottles" class="block text-gray-700 text-sm font-bold mb-2">Botol</label>
                <input type="number" id="bottles" name="bottles" min="0" value="<?php echo $material['bottles']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="bottle_caps" class="block text-gray-700 text-sm font-bold mb-2">Tutup Botol</label>
                <input type="number" id="bottle_caps" name="bottle_caps" min="0" value="<?php echo $material['bottle_caps']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="jet_print_ink" class="block text-gray-700 text-sm font-bold mb-2">Tinta Jet Print</label>
                <input type="number" id="jet_print_ink" name="jet_print_ink" min="0" value="<?php echo $material['jet_print_ink']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="label_additive" class="block text-gray-700 text-sm font-bold mb-2">Additive Label</label>
                <input type="number" id="label_additive" name="label_additive" min="0" value="<?php echo $material['label_additive']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="label_glue" class="block text-gray-700 text-sm font-bold mb-2">Lem Label</label>
                <input type="number" id="label_glue" name="label_glue" min="0" value="<?php echo $material['label_glue']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="wrap_plastic" class="block text-gray-700 text-sm font-bold mb-2">Plastik Wrap</label>
                <input type="number" id="wrap_plastic" name="wrap_plastic" min="0" value="<?php echo $material['wrap_plastic']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="carton_glue" class="block text-gray-700 text-sm font-bold mb-2">Lem Karton</label>
                <input type="number" id="carton_glue" name="carton_glue" min="0" value="<?php echo $material['carton_glue']; ?>"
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
