<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Edit Produk - PT AHEB";

$success_message = '';
$error_message = '';

// Check if ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: products.php");
    exit();
}

$id = $_GET['id'];

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate inputs
    $product_name = sanitizeInput($_POST['product_name']);
    $product_code = sanitizeInput($_POST['product_code']);
    $description = sanitizeInput($_POST['description']);
    
    if (empty($product_name) || empty($product_code)) {
        $error_message = "Nama produk dan kode produk harus diisi";
    } else {
        // Get current values for logging changes
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $old_data = $result->fetch_assoc();
        $stmt->close();
        
        // Update record
        $stmt = $conn->prepare("UPDATE products SET product_name = ?, product_code = ?, description = ?, 
                               updated_at = NOW(), updated_by = ? WHERE id = ?");
        $stmt->bind_param("sssii", $product_name, $product_code, $description, $_SESSION['user_id'], $id);
        
        if ($stmt->execute()) {
            $success_message = "Produk berhasil diperbarui";
            
            // Log changes
            if ($old_data['product_name'] != $product_name) {
                logDataChange($_SESSION['user_id'], 'products', $id, 'product_name', $old_data['product_name'], $product_name);
            }
            if ($old_data['product_code'] != $product_code) {
                logDataChange($_SESSION['user_id'], 'products', $id, 'product_code', $old_data['product_code'], $product_code);
            }
            if ($old_data['description'] != $description) {
                logDataChange($_SESSION['user_id'], 'products', $id, 'description', $old_data['description'], $description);
            }
            
            logActivity($_SESSION['user_id'], 'update', "Updated product ID: $id");
        } else {
            $error_message = "Gagal memperbarui produk: " . $conn->error;
        }
        
        $stmt->close();
    }
}

// Get product data
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: products.php");
    exit();
}

$product = $result->fetch_assoc();
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex items-center mb-6">
        <a href="products.php" class="text-blue-500 hover:text-blue-700 mr-4">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
        <h1 class="text-2xl font-bold text-gray-800">Edit Produk</h1>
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
    
    <form method="POST" action="edit-product.php?id=<?php echo $id; ?>" class="mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label for="product_name" class="block text-gray-700 text-sm font-bold mb-2">Nama Produk</label>
                <input type="text" id="product_name" name="product_name" value="<?php echo $product['product_name']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
            
            <div>
                <label for="product_code" class="block text-gray-700 text-sm font-bold mb-2">Kode Produk</label>
                <input type="text" id="product_code" name="product_code" value="<?php echo $product['product_code']; ?>"
                       class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       required>
            </div>
        </div>
        
        <div class="mb-6">
            <label for="description" class="block text-gray-700 text-sm font-bold mb-2">Deskripsi</label>
            <textarea id="description" name="description" rows="4"
                      class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"><?php echo $product['description']; ?></textarea>
        </div>
        
        <div>
            <button type="submit" 
                    class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                <i class="fas fa-save mr-2"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
