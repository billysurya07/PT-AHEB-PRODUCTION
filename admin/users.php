<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$page_title = "Kelola Pengguna - PT AHEB";

$success_message = '';
$error_message = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        // Add new user
        $name = sanitizeInput($_POST['name']);
        $username = sanitizeInput($_POST['username']);
        $password = $_POST['password'];
        $role = sanitizeInput($_POST['role']);
        
        if (empty($name) || empty($username) || empty($password) || empty($role)) {
            $error_message = "Semua field harus diisi";
        } elseif (strlen($password) < 6) {
            $error_message = "Password minimal 6 karakter";
        } else {
            // Check if username already exists
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error_message = "Username sudah digunakan";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $conn->prepare("INSERT INTO users (name, username, password, role, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("ssss", $name, $username, $hashed_password, $role);
                
                if ($stmt->execute()) {
                    $success_message = "Pengguna berhasil ditambahkan";
                    logActivity($_SESSION['user_id'], 'create', "Added new user: $username ($role)");
                } else {
                    $error_message = "Gagal menambahkan pengguna: " . $conn->error;
                }
            }
            $stmt->close();
        }
    } elseif ($action === 'edit') {
        // Edit user
        $user_id = $_POST['user_id'];
        $name = sanitizeInput($_POST['name']);
        $username = sanitizeInput($_POST['username']);
        $role = sanitizeInput($_POST['role']);
        $password = $_POST['password'];
        
        if (empty($name) || empty($username) || empty($role)) {
            $error_message = "Nama, username, dan role harus diisi";
        } else {
            // Check if username already exists for other users
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->bind_param("si", $username, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error_message = "Username sudah digunakan oleh pengguna lain";
            } else {
                if (!empty($password)) {
                    // Update with new password
                    if (strlen($password) < 6) {
                        $error_message = "Password minimal 6 karakter";
                    } else {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $conn->prepare("UPDATE users SET name = ?, username = ?, password = ?, role = ?, updated_at = NOW() WHERE id = ?");
                        $stmt->bind_param("ssssi", $name, $username, $hashed_password, $role, $user_id);
                    }
                } else {
                    // Update without changing password
                    $stmt = $conn->prepare("UPDATE users SET name = ?, username = ?, role = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->bind_param("sssi", $name, $username, $role, $user_id);
                }
                
                if (!$error_message && $stmt->execute()) {
                    $success_message = "Data pengguna berhasil diperbarui";
                    logActivity($_SESSION['user_id'], 'update', "Updated user: $username ($role)");
                } elseif (!$error_message) {
                    $error_message = "Gagal memperbarui data pengguna";
                }
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        // Delete user
        $user_id = $_POST['user_id'];
        
        // Prevent deleting own account
        if ($user_id == $_SESSION['user_id']) {
            $error_message = "Tidak dapat menghapus akun sendiri";
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $success_message = "Pengguna berhasil dihapus";
                logActivity($_SESSION['user_id'], 'delete', "Deleted user ID: $user_id");
            } else {
                $error_message = "Gagal menghapus pengguna";
            }
            $stmt->close();
        }
    }
}

// Get users data with filters
$where_clauses = [];
$params = [];
$types = "";

if (isset($_GET['role_filter']) && !empty($_GET['role_filter'])) {
    $where_clauses[] = "role = ?";
    $params[] = $_GET['role_filter'];
    $types .= "s";
}

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $where_clauses[] = "(name LIKE ? OR username LIKE ?)";
    $search_term = "%" . $_GET['search'] . "%";
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "ss";
}

$query = "SELECT * FROM users";
if (!empty($where_clauses)) {
    $query .= " WHERE " . implode(" AND ", $where_clauses);
}
$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
$users = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

include '../includes/header.php';
?>

<div class="bg-white rounded-lg shadow-md p-6 mb-6">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Kelola Pengguna</h1>
    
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
    
    <!-- Filter Section -->
    <div class="bg-gray-50 rounded-lg p-4 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-filter mr-2 text-blue-500"></i>Filter & Pencarian
        </h3>
        <form method="GET" action="users.php" class="flex flex-wrap items-center gap-4">
            <div>
                <label for="role_filter" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                <select name="role_filter" id="role_filter" 
                        class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    <option value="">Semua Role</option>
                    <option value="admin" <?php echo (isset($_GET['role_filter']) && $_GET['role_filter'] === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    <option value="operator" <?php echo (isset($_GET['role_filter']) && $_GET['role_filter'] === 'operator') ? 'selected' : ''; ?>>Operator</option>
                    <option value="section_head" <?php echo (isset($_GET['role_filter']) && $_GET['role_filter'] === 'section_head') ? 'selected' : ''; ?>>Section Head</option>
                </select>
            </div>
            
            <div>
                <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Pencarian</label>
                <input type="text" name="search" id="search" 
                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>"
                       placeholder="Cari nama atau username..."
                       class="shadow appearance-none border rounded py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
            </div>
            
            <div class="flex items-end">
                <button type="submit" 
                        class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    <i class="fas fa-search mr-1"></i> Filter
                </button>
                
                <?php if (isset($_GET['role_filter']) || isset($_GET['search'])): ?>
                    <a href="users.php" 
                       class="ml-2 bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                        <i class="fas fa-times mr-1"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Add User Form -->
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6 border border-gray-200">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">
            <i class="fas fa-user-plus mr-2 text-blue-500"></i>Tambah Pengguna Baru
        </h2>
        
        <form method="POST" action="users.php" class="mb-6">
            <input type="hidden" name="action" value="add">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label for="name" class="block text-gray-700 text-sm font-bold mb-2">Nama Lengkap</label>
                    <input type="text" id="name" name="name" 
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                           required>
                </div>
                
                <div>
                    <label for="username" class="block text-gray-700 text-sm font-bold mb-2">Username</label>
                    <input type="text" id="username" name="username" 
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                           required>
                </div>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label for="password" class="block text-gray-700 text-sm font-bold mb-2">Password</label>
                    <input type="password" id="password" name="password" 
                           class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                           minlength="6" required>
                    <p class="text-xs text-gray-500 mt-1">Minimal 6 karakter</p>
                </div>
                
                <div>
                    <label for="role" class="block text-gray-700 text-sm font-bold mb-2">Role</label>
                    <select id="role" name="role" 
                            class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                            required>
                        <option value="">Pilih Role</option>
                        <option value="admin">Admin</option>
                        <option value="operator">Operator</option>
                        <option value="section_head">Section Head</option>
                    </select>
                </div>
            </div>
            
            <div>
                <button type="submit" 
                        class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    <i class="fas fa-plus mr-2"></i> Tambah Pengguna
                </button>
            </div>
        </form>
    </div>
    
    <!-- Users List -->
    <h2 class="text-xl font-semibold text-gray-800 mb-4">
        <i class="fas fa-users mr-2 text-blue-500"></i>Daftar Pengguna (<?php echo count($users); ?>)
    </h2>
    
    <div class="overflow-x-auto">
        <table class="min-w-full bg-white border border-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nama</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Username</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dibuat</th>
                    <th class="px-4 py-2 border-b border-gray-200 bg-gray-50 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($users) > 0): ?>
                    <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2 border-b border-gray-200">
                                <div class="flex items-center">
                                    <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white text-sm font-bold mr-3">
                                        <?php echo strtoupper(substr($user['name'], 0, 1)); ?>
                                    </div>
                                    <?php echo $user['name']; ?>
                                </div>
                            </td>
                            <td class="px-4 py-2 border-b border-gray-200 font-mono"><?php echo $user['username']; ?></td>
                            <td class="px-4 py-2 border-b border-gray-200">
                                <?php
                                $role_colors = [
                                    'admin' => 'bg-red-100 text-red-800',
                                    'operator' => 'bg-blue-100 text-blue-800',
                                    'section_head' => 'bg-green-100 text-green-800'
                                ];
                                $role_labels = [
                                    'admin' => 'Admin',
                                    'operator' => 'Operator',
                                    'section_head' => 'Section Head'
                                ];
                                ?>
                                <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo $role_colors[$user['role']]; ?>">
                                    <?php echo $role_labels[$user['role']]; ?>
                                </span>
                            </td>
                            <td class="px-4 py-2 border-b border-gray-200"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td class="px-4 py-2 border-b border-gray-200">
                                <div class="flex items-center space-x-2">
                                    <button onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)" 
                                            class="text-blue-500 hover:text-blue-700">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <button onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo $user['name']; ?>')" 
                                                class="text-red-500 hover:text-red-700">
                                            <i class="fas fa-trash"></i> Hapus
                                        </button>
                                    <?php else: ?>
                                        <span class="text-gray-400 text-sm">Akun Anda</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            <i class="fas fa-users text-4xl mb-4"></i>
                            <p>Tidak ada pengguna yang ditemukan</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg shadow-xl max-w-md w-full">
            <div class="p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Edit Pengguna</h3>
                
                <form id="editForm" method="POST" action="users.php">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    
                    <div class="mb-4">
                        <label for="edit_name" class="block text-gray-700 text-sm font-bold mb-2">Nama Lengkap</label>
                        <input type="text" id="edit_name" name="name" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                               required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_username" class="block text-gray-700 text-sm font-bold mb-2">Username</label>
                        <input type="text" id="edit_username" name="username" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                               required>
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_role" class="block text-gray-700 text-sm font-bold mb-2">Role</label>
                        <select id="edit_role" name="role" 
                                class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                                required>
                            <option value="admin">Admin</option>
                            <option value="operator">Operator</option>
                            <option value="section_head">Section Head</option>
                        </select>
                    </div>
                    
                    <div class="mb-4">
                        <label for="edit_password" class="block text-gray-700 text-sm font-bold mb-2">Password Baru</label>
                        <input type="password" id="edit_password" name="password" 
                               class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"
                               minlength="6">
                        <p class="text-xs text-gray-500 mt-1">Kosongkan jika tidak ingin mengubah password</p>
                    </div>
                    
                    <div class="flex justify-end space-x-2">
                        <button type="button" onclick="closeEditModal()" 
                                class="bg-gray-500 hover:bg-gray-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                            Batal
                        </button>
                        <button type="submit" 
                                class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function editUser(user) {
    document.getElementById('edit_user_id').value = user.id;
    document.getElementById('edit_name').value = user.name;
    document.getElementById('edit_username').value = user.username;
    document.getElementById('edit_role').value = user.role;
    document.getElementById('edit_password').value = '';
    
    document.getElementById('editModal').classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('editModal').classList.add('hidden');
}

function deleteUser(userId, userName) {
    if (confirm(`Apakah Anda yakin ingin menghapus pengguna "${userName}"?\n\nData yang sudah dihapus tidak dapat dikembalikan.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'users.php';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        form.appendChild(actionInput);
        
        const userIdInput = document.createElement('input');
        userIdInput.type = 'hidden';
        userIdInput.name = 'user_id';
        userIdInput.value = userId;
        form.appendChild(userIdInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Close modal when clicking outside
document.getElementById('editModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeEditModal();
    }
});
</script>

<?php include '../includes/footer.php'; ?>
