<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Data Bahan Baku - PT AHEB";

// Handle delete action
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $delete_id = (int)$_GET['id'];
    
    try {
        // Get material data before deletion for logging
        $stmt = $conn->prepare("SELECT * FROM raw_materials WHERE id = ?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $material_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($material_data) {
            // Delete the record
            $stmt = $conn->prepare("DELETE FROM raw_materials WHERE id = ?");
            $stmt->bind_param("i", $delete_id);
            
            if ($stmt->execute()) {
                // Log the deletion
                logActivity($conn, $_SESSION['user_id'], 'DELETE', "Menghapus data bahan baku tanggal " . $material_data['date'], $_SERVER['REMOTE_ADDR']);
                
                $_SESSION['success_message'] = "Data bahan baku berhasil dihapus.";
            } else {
                $_SESSION['error_message'] = "Gagal menghapus data bahan baku.";
            }
            $stmt->close();
        } else {
            $_SESSION['error_message'] = "Data tidak ditemukan.";
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
    
    // Redirect to prevent resubmission
    header("Location: raw-materials.php");
    exit();
}

// Handle form submission for adding new raw materials
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_raw_material'])) {
    $date = $_POST['date'];
    $bottles = $_POST['bottles'];
    $bottle_caps = $_POST['bottle_caps'];
    $jet_print_ink = $_POST['jet_print_ink'];
    $label_additive = $_POST['label_additive'];
    $label_glue = $_POST['label_glue'];
    $wrap_plastic = $_POST['wrap_plastic'];
    $carton_glue = $_POST['carton_glue'];

    try {
        $stmt = $conn->prepare("INSERT INTO raw_materials (date, bottles, bottle_caps, jet_print_ink, label_additive, label_glue, wrap_plastic, carton_glue, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("siiiiiiii", $date, $bottles, $bottle_caps, $jet_print_ink, $label_additive, $label_glue, $wrap_plastic, $carton_glue, $_SESSION['user_id']);

        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'CREATE', "Menambah data bahan baku tanggal " . $date, $_SERVER['REMOTE_ADDR']);
            $_SESSION['success_message'] = "Data bahan baku berhasil ditambahkan.";
        } else {
            $_SESSION['error_message'] = "Gagal menambahkan data bahan baku: " . $stmt->error;
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
    
    header("Location: raw-materials.php");
    exit();
}

// Handle form submission for updating raw materials
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_raw_material'])) {
    $id = $_POST['id'];
    $date = $_POST['date'];
    $bottles = $_POST['bottles'];
    $bottle_caps = $_POST['bottle_caps'];
    $jet_print_ink = $_POST['jet_print_ink'];
    $label_additive = $_POST['label_additive'];
    $label_glue = $_POST['label_glue'];
    $wrap_plastic = $_POST['wrap_plastic'];
    $carton_glue = $_POST['carton_glue'];

    try {
        $stmt = $conn->prepare("UPDATE raw_materials SET date = ?, bottles = ?, bottle_caps = ?, jet_print_ink = ?, label_additive = ?, label_glue = ?, wrap_plastic = ?, carton_glue = ?, updated_at = NOW() WHERE id = ?");
        $stmt->bind_param("siiiiiiii", $date, $bottles, $bottle_caps, $jet_print_ink, $label_additive, $label_glue, $wrap_plastic, $carton_glue, $id);

        if ($stmt->execute()) {
            logActivity($conn, $_SESSION['user_id'], 'UPDATE', "Mengubah data bahan baku tanggal " . $date, $_SERVER['REMOTE_ADDR']);
            $_SESSION['success_message'] = "Data bahan baku berhasil diubah.";
        } else {
            $_SESSION['error_message'] = "Gagal mengubah data bahan baku: " . $stmt->error;
        }
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error: " . $e->getMessage();
    }
    
    header("Location: raw-materials.php");
    exit();
}

// Get raw materials data with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$where_clause = "";
$params = [];
$types = "";

if (isset($_GET['date_filter']) && !empty($_GET['date_filter'])) {
    $where_clause = "WHERE rm.date = ?";
    $params[] = $_GET['date_filter'];
    $types .= "s";
}

$stmt = $conn->prepare("SELECT rm.*, u.name as created_by_name 
                       FROM raw_materials rm
                       LEFT JOIN users u ON rm.created_by = u.id
                       $where_clause
                       ORDER BY rm.date DESC, rm.id DESC LIMIT ? OFFSET ?");

$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$materials = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total count for pagination
$count_where = str_replace("rm.", "", $where_clause);
$count_params = array_slice($params, 0, -2); // Remove limit and offset
$count_types = substr($types, 0, -2); // Remove "ii"

$stmt = $conn->prepare("SELECT COUNT(*) as total FROM raw_materials " . $count_where);
if (!empty($count_params)) {
    $stmt->bind_param($count_types, ...$count_params);
}
$stmt->execute();
$result = $stmt->get_result();
$total_records = $result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);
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

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Data Bahan Baku</h1>
        
        <div class="flex items-center space-x-4">
            <!-- Date Filter -->
            <form method="GET" action="raw-materials.php" class="flex items-center">
                <input type="date" name="date_filter" 
                       class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                       value="<?php echo isset($_GET['date_filter']) ? $_GET['date_filter'] : ''; ?>">
                <button type="submit" class="ml-2 bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Filter
                </button>
                <?php if (isset($_GET['date_filter'])): ?>
                    <a href="raw-materials.php" class="ml-2 text-blue-500 hover:text-blue-700">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </form>
            
            <!-- Add Button -->
            <button onclick="openAddModal()" class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                <i class="fas fa-plus mr-2"></i>Tambah Data
            </button>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Waktu Input</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Diinput Oleh</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Botol</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tutup Botol</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tinta Jet Print</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Additive Label</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lem Label</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plastik Wrap</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lem Karton</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($materials) > 0): ?>
                    <?php foreach ($materials as $material): ?>
                        <tr>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo formatDateID($material['date']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200">
                                <div class="text-sm">
                                    <?php if ($material['created_at']): ?>
                                        <div class="font-medium"><?php echo date('d/m/Y', strtotime($material['created_at'])); ?></div>
                                        <div class="text-gray-500"><?php echo date('H:i:s', strtotime($material['created_at'])); ?></div>
                                    <?php else: ?>
                                        <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['created_by_name'] ?? 'Unknown'; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($material['bottles']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($material['bottle_caps']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($material['jet_print_ink']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($material['label_additive']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($material['label_glue']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($material['wrap_plastic']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo number_format($material['carton_glue']); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200">
                                <button onclick="editMaterial(<?php echo htmlspecialchars(json_encode($material)); ?>)" class="text-blue-500 hover:text-blue-700 mr-2">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button onclick="deleteMaterial(<?php echo $material['id']; ?>, '<?php echo formatDateID($material['date']); ?>')" class="text-red-500 hover:text-red-700">
                                    <i class="fas fa-trash"></i> Hapus
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="11" class="px-4 py-2 border-b border-gray-200 text-center">Tidak ada data bahan baku</td>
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
                            <a href="?page=<?php echo $page - 1; ?><?php echo isset($_GET['date_filter']) ? '&date_filter=' . $_GET['date_filter'] : ''; ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 text-gray-500 hover:bg-gray-50 rounded-l-md">
                                &laquo; Prev
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li>
                            <a href="?page=<?php echo $i; ?><?php echo isset($_GET['date_filter']) ? '&date_filter=' . $_GET['date_filter'] : ''; ?>" 
                               class="px-3 py-2 bg-white border border-gray-300 <?php echo $i === $page ? 'text-blue-600 bg-blue-50' : 'text-gray-500 hover:bg-gray-50'; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li>
                            <a href="?page=<?php echo $page + 1; ?><?php echo isset($_GET['date_filter']) ? '&date_filter=' . $_GET['date_filter'] : ''; ?>" 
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

<!-- Add/Edit Modal -->
<div id="materialModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-11/12 md:w-3/4 lg:w-1/2 shadow-lg rounded-md bg-white">
        <div class="mt-3">
            <h3 class="text-lg font-medium text-gray-900 mb-4" id="modalTitle">Tambah Data Bahan Baku</h3>
            <form id="materialForm" method="POST" action="raw-materials.php">
                <input type="hidden" id="materialId" name="id">
                <input type="hidden" id="formAction" name="add_raw_material" value="1">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Tanggal</label>
                        <input type="date" id="date" name="date" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Botol</label>
                        <input type="number" id="bottles" name="bottles" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Tutup Botol</label>
                        <input type="number" id="bottle_caps" name="bottle_caps" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Tinta Jet Print</label>
                        <input type="number" id="jet_print_ink" name="jet_print_ink" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Additive Label</label>
                        <input type="number" id="label_additive" name="label_additive" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Lem Label</label>
                        <input type="number" id="label_glue" name="label_glue" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Plastik Wrap</label>
                        <input type="number" id="wrap_plastic" name="wrap_plastic" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    
                    <div>
                        <label class="block text-gray-700 text-sm font-bold mb-2">Lem Karton</label>
                        <input type="number" id="carton_glue" name="carton_glue" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                </div>
                
                <div class="flex justify-end mt-6">
                    <button type="button" onclick="closeModal()" class="mr-2 bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        Batal
                    </button>
                    <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Data Bahan Baku';
    document.getElementById('materialForm').reset();
    document.getElementById('materialId').value = '';
    document.getElementById('formAction').name = 'add_raw_material';
    document.getElementById('date').value = new Date().toISOString().split('T')[0];
    document.getElementById('materialModal').classList.remove('hidden');
}

function editMaterial(material) {
    document.getElementById('modalTitle').textContent = 'Edit Data Bahan Baku';
    document.getElementById('materialId').value = material.id;
    document.getElementById('formAction').name = 'update_raw_material';
    document.getElementById('date').value = material.date;
    document.getElementById('bottles').value = material.bottles;
    document.getElementById('bottle_caps').value = material.bottle_caps;
    document.getElementById('jet_print_ink').value = material.jet_print_ink;
    document.getElementById('label_additive').value = material.label_additive;
    document.getElementById('label_glue').value = material.label_glue;
    document.getElementById('wrap_plastic').value = material.wrap_plastic;
    document.getElementById('carton_glue').value = material.carton_glue;
    document.getElementById('materialModal').classList.remove('hidden');
}

function deleteMaterial(id, date) {
    if (confirm('Apakah Anda yakin ingin menghapus data bahan baku tanggal ' + date + '?')) {
        window.location.href = 'raw-materials.php?action=delete&id=' + id;
    }
}

function closeModal() {
    document.getElementById('materialModal').classList.add('hidden');
}

// Close modal when clicking outside
document.getElementById('materialModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>

<?php include '../includes/footer.php'; ?>
