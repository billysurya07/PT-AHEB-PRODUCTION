<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has section_head role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'section_head') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Data Bahan Baku - PT AHEB";

// Get raw materials data with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$stmt = $conn->prepare("SELECT rm.*, u.name as created_by_name 
                       FROM raw_materials rm
                       LEFT JOIN users u ON rm.created_by = u.id
                       ORDER BY rm.date DESC, rm.id DESC LIMIT ? OFFSET ?");
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$materials = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get total count for pagination
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM raw_materials");
$stmt->execute();
$result = $stmt->get_result();
$total_records = $result->fetch_assoc()['total'];
$total_pages = ceil($total_records / $limit);
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Data Bahan Baku</h1>
        
        <div class="flex items-center">
            <form method="GET" action="raw-materials.php" class="flex items-center">
                <input type="date" name="date_filter" 
                       class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline mr-2"
                       value="<?php echo isset($_GET['date_filter']) ? $_GET['date_filter'] : ''; ?>">
                <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Filter
                </button>
                <?php if (isset($_GET['date_filter'])): ?>
                    <a href="raw-materials.php" class="ml-2 text-blue-500 hover:text-blue-700">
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
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['created_by_name']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['bottles']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['bottle_caps']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['jet_print_ink']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['label_additive']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['label_glue']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['wrap_plastic']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo $material['carton_glue']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200">
                                <a href="edit-raw-material.php?id=<?php echo $material['id']; ?>" class="text-blue-500 hover:text-blue-700 mr-2">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="px-4 py-2 border-b border-gray-200 text-center">Tidak ada data bahan baku</td>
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

<?php include '../includes/footer.php'; ?>
