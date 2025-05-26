<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Kelola Jenis Bahan Baku - PT AHEB";

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $code = trim($_POST['code']);
                $name = trim($_POST['name']);
                $unit = trim($_POST['unit']);
                $description = trim($_POST['description']);
                
                try {
                    $stmt = $conn->prepare("INSERT INTO material_types (code, name, unit, description, created_by) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param("ssssi", $code, $name, $unit, $description, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        logActivity($conn, $_SESSION['user_id'], 'CREATE', "Menambah jenis bahan baku: $name", $_SERVER['REMOTE_ADDR']);
                        $_SESSION['success_message'] = "Jenis bahan baku berhasil ditambahkan.";
                    } else {
                        $_SESSION['error_message'] = "Gagal menambahkan jenis bahan baku.";
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    $_SESSION['error_message'] = "Error: " . $e->getMessage();
                }
                break;
                
            case 'edit':
                $id = (int)$_POST['id'];
                $code = trim($_POST['code']);
                $name = trim($_POST['name']);
                $unit = trim($_POST['unit']);
                $description = trim($_POST['description']);
                
                try {
                    $stmt = $conn->prepare("UPDATE material_types SET code = ?, name = ?, unit = ?, description = ?, updated_by = ? WHERE id = ?");
                    $stmt->bind_param("ssssii", $code, $name, $unit, $description, $_SESSION['user_id'], $id);
                    
                    if ($stmt->execute()) {
                        logActivity($conn, $_SESSION['user_id'], 'UPDATE', "Mengubah jenis bahan baku: $name", $_SERVER['REMOTE_ADDR']);
                        $_SESSION['success_message'] = "Jenis bahan baku berhasil diubah.";
                    } else {
                        $_SESSION['error_message'] = "Gagal mengubah jenis bahan baku.";
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    $_SESSION['error_message'] = "Error: " . $e->getMessage();
                }
                break;
                
            case 'toggle_status':
                $id = (int)$_POST['id'];
                $new_status = $_POST['status'] == 'active' ? 'inactive' : 'active';
                
                try {
                    $stmt = $conn->prepare("UPDATE material_types SET status = ?, updated_by = ? WHERE id = ?");
                    $stmt->bind_param("sii", $new_status, $_SESSION['user_id'], $id);
                    
                    if ($stmt->execute()) {
                        logActivity($conn, $_SESSION['user_id'], 'UPDATE', "Mengubah status jenis bahan baku ID: $id menjadi $new_status", $_SERVER['REMOTE_ADDR']);
                        $_SESSION['success_message'] = "Status berhasil diubah.";
                    } else {
                        $_SESSION['error_message'] = "Gagal mengubah status.";
                    }
                    $stmt->close();
                } catch (Exception $e) {
                    $_SESSION['error_message'] = "Error: " . $e->getMessage();
                }
                break;
                
            case 'delete':
                $id = (int)$_POST['id'];
                
                try {
                    // Get material type name first
                    $stmt = $conn->prepare("SELECT name FROM material_types WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $material = $result->fetch_assoc();
                    $stmt->close();
                    
                    if ($material) {
                        $stmt = $conn->prepare("DELETE FROM material_types WHERE id = ?");
                        $stmt->bind_param("i", $id);
                        
                        if ($stmt->execute()) {
                            logActivity($conn, $_SESSION['user_id'], 'DELETE', "Menghapus jenis bahan baku: " . $material['name'], $_SERVER['REMOTE_ADDR']);
                            $_SESSION['success_message'] = "Jenis bahan baku '{$material['name']}' berhasil dihapus.";
                        } else {
                            $_SESSION['error_message'] = "Gagal menghapus jenis bahan baku.";
                        }
                        $stmt->close();
                    } else {
                        $_SESSION['error_message'] = "Jenis bahan baku tidak ditemukan.";
                    }
                } catch (Exception $e) {
                    $_SESSION['error_message'] = "Error: " . $e->getMessage();
                }
                break;
        }
        
        header("Location: material-types.php");
        exit();
    }
}

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

// Build query
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(code LIKE ? OR name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'ss';
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
    $param_types .= 's';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Get total count
$count_query = "SELECT COUNT(*) as total FROM material_types $where_clause";
if (!empty($params)) {
    $stmt = $conn->prepare($count_query);
    if (!empty($param_types)) {
        $stmt->bind_param($param_types, ...$params);
    }
} else {
    $stmt = $conn->prepare($count_query);
}
$stmt->execute();
$total_records = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$total_pages = ceil($total_records / $limit);

// Get material types data
$query = "SELECT mt.*, u.name as created_by_name 
          FROM material_types mt 
          LEFT JOIN users u ON mt.created_by = u.id 
          $where_clause 
          ORDER BY mt.id DESC 
          LIMIT ? OFFSET ?";

$params[] = $limit;
$params[] = $offset;
$param_types .= 'ii';

$stmt = $conn->prepare($query);
$stmt->bind_param($param_types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$material_types = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include '../includes/header.php';
?>

<!-- Success/Error Messages -->
<?php if (isset($_SESSION['success_message'])): ?>
    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
        <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
    </div>
<?php endif; ?>

<?php if (isset($_SESSION['error_message'])): ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
        <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
    </div>
<?php endif; ?>

<div class="space-y-6">
    <!-- Header -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <div class="flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Kelola Jenis Bahan Baku</h1>
                <p class="text-gray-600 mt-1">Kelola jenis-jenis bahan baku yang tersedia</p>
            </div>
            <button onclick="showAddModal()" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-3 rounded-lg transition-colors duration-200">
                <i class="fas fa-plus mr-2"></i>Tambah Jenis Bahan Baku
            </button>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Pencarian</label>
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                       placeholder="Cari kode atau nama..." 
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                <select name="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    <option value="">Semua Status</option>
                    <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Aktif</option>
                    <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Nonaktif</option>
                </select>
            </div>
            <div class="flex items-end space-x-2">
                <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                    <i class="fas fa-search mr-2"></i>Filter
                </button>
                <a href="material-types.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                    <i class="fas fa-undo mr-2"></i>Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Material Types Table -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <div class="w-full">
            <table class="w-full border-collapse">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="border border-gray-200 px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-16">No</th>
                        <th class="border border-gray-200 px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Kode</th>
                        <th class="border border-gray-200 px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-48">Nama</th>
                        <th class="border border-gray-200 px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Satuan</th>
                        <th class="border border-gray-200 px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deskripsi</th>
                        <th class="border border-gray-200 px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-24">Status</th>
                        <th class="border border-gray-200 px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Dibuat</th>
                        <th class="border border-gray-200 px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php if (count($material_types) > 0): ?>
                        <?php foreach ($material_types as $index => $type): ?>
                            <tr class="hover:bg-gray-50 transition-colors duration-150">
                                <td class="border border-gray-200 px-4 py-3 text-sm font-medium text-gray-900">
                                    <?php echo $offset + $index + 1; ?>
                                </td>
                                <td class="border border-gray-200 px-4 py-3">
                                    <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                        <?php echo htmlspecialchars($type['code']); ?>
                                    </span>
                                </td>
                                <td class="border border-gray-200 px-4 py-3 text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($type['name']); ?>
                                </td>
                                <td class="border border-gray-200 px-4 py-3 text-sm text-gray-900">
                                    <?php echo htmlspecialchars($type['unit']); ?>
                                </td>
                                <td class="border border-gray-200 px-4 py-3 text-sm text-gray-900">
                                    <div class="max-w-xs">
                                        <?php echo htmlspecialchars($type['description'] ?? '-'); ?>
                                    </div>
                                </td>
                                <td class="border border-gray-200 px-4 py-3">
                                    <form method="POST" class="inline">
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                        <input type="hidden" name="status" value="<?php echo $type['status']; ?>">
                                        <button type="submit" class="<?php echo $type['status'] == 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?> px-2 py-1 text-xs font-medium rounded-full transition-colors duration-200">
                                            <?php echo $type['status'] == 'active' ? 'Aktif' : 'Nonaktif'; ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="border border-gray-200 px-4 py-3 text-xs text-gray-500">
                                    <div class="font-medium text-gray-900"><?php echo htmlspecialchars($type['created_by_name'] ?? 'System'); ?></div>
                                    <div><?php echo date('d/m/Y H:i', strtotime($type['created_at'])); ?></div>
                                </td>
                                <td class="border border-gray-200 px-4 py-3 text-sm font-medium">
                                    <div class="flex space-x-2">
                                        <button onclick="showEditModal(<?php echo htmlspecialchars(json_encode($type)); ?>)" 
                                                class="text-blue-600 hover:text-blue-900 transition-colors duration-150">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </button>
                                        <form method="POST" action="material-types.php" class="inline" onsubmit="return confirmDelete('<?php echo htmlspecialchars($type['name']); ?>')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $type['id']; ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900 transition-colors duration-150">
                                                <i class="fas fa-trash mr-1"></i>Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="border border-gray-200 px-6 py-12 text-center text-gray-500">
                                <div class="flex flex-col items-center">
                                    <i class="fas fa-inbox text-4xl mb-4"></i>
                                    <p>Tidak ada data jenis bahan baku</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="mt-6 flex justify-between items-center">
                <div class="text-sm text-gray-700">
                    Menampilkan <?php echo $offset + 1; ?> - <?php echo min($offset + $limit, $total_records); ?> dari <?php echo $total_records; ?> data
                </div>
                <div class="flex space-x-2">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" 
                           class="px-3 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors duration-200">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" 
                           class="px-3 py-2 <?php echo $i == $page ? 'bg-blue-500 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'; ?> rounded-lg transition-colors duration-200">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&status=<?php echo urlencode($status_filter); ?>" 
                           class="px-3 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors duration-200">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Modal -->
<div id="addModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Tambah Jenis Bahan Baku</h3>
                    <button onclick="hideAddModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <form method="POST">
                    <input type="hidden" name="action" value="add">
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Kode</label>
                            <input type="text" name="code" required maxlength="20" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Contoh: BTL">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama</label>
                            <input type="text" name="name" required maxlength="100" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Contoh: Botol">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Satuan</label>
                            <select name="unit" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Pilih Satuan</option>
                                <option value="pcs">Pcs</option>
                                <option value="box">Box</option>
                                <option value="karton">Karton</option>
                                <option value="ml">ML</option>
                                <option value="liter">Liter</option>
                                <option value="botol">Botol</option>
                                <option value="tube">Tube</option>
                                <option value="gram">Gram</option>
                                <option value="kg">Kg</option>
                                <option value="pack">Pack</option>
                                <option value="meter">Meter</option>
                                <option value="roll">Roll</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
                            <textarea name="description" rows="3" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                      placeholder="Deskripsi jenis bahan baku..."></textarea>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="hideAddModal()" 
                                class="px-4 py-2 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition-colors duration-200">
                            Batal
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors duration-200">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
            <div class="p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">Edit Jenis Bahan Baku</h3>
                    <button onclick="hideEditModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <form method="POST" id="editForm">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="id" id="editId">
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Kode</label>
                            <input type="text" name="code" id="editCode" required maxlength="20" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Contoh: BTL">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nama</label>
                            <input type="text" name="name" id="editName" required maxlength="100" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Contoh: Botol">
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Satuan</label>
                            <select name="unit" id="editUnit" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                <option value="">Pilih Satuan</option>
                                <option value="pcs">Pcs</option>
                                <option value="box">Box</option>
                                <option value="karton">Karton</option>
                                <option value="ml">ML</option>
                                <option value="liter">Liter</option>
                                <option value="botol">Botol</option>
                                <option value="tube">Tube</option>
                                <option value="gram">Gram</option>
                                <option value="kg">Kg</option>
                                <option value="pack">Pack</option>
                                <option value="meter">Meter</option>
                                <option value="roll">Roll</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Deskripsi</label>
                            <textarea name="description" id="editDescription" rows="3" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                      placeholder="Deskripsi jenis bahan baku..."></textarea>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="hideEditModal()" 
                                class="px-4 py-2 text-gray-700 bg-gray-200 rounded-lg hover:bg-gray-300 transition-colors duration-200">
                            Batal
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors duration-200">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showAddModal() {
    document.getElementById('addModal').classList.remove('hidden');
}

function hideAddModal() {
    document.getElementById('addModal').classList.add('hidden');
}

function showEditModal(materialType) {
    document.getElementById('editId').value = materialType.id;
    document.getElementById('editCode').value = materialType.code;
    document.getElementById('editName').value = materialType.name;
    document.getElementById('editUnit').value = materialType.unit;
    document.getElementById('editDescription').value = materialType.description || '';
    document.getElementById('editModal').classList.remove('hidden');
}

function hideEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}

function confirmDelete(materialName) {
    return confirm('Apakah Anda yakin ingin menghapus jenis bahan baku "' + materialName + '"?');
}

// Close modal when clicking outside
document.getElementById('addModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideAddModal();
    }
});

document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) {
        hideEditModal();
    }
});
</script>

<?php include '../includes/footer.php'; ?>
