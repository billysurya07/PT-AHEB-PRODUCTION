<?php
// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['name'];

// Get current page for active menu highlighting
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Sistem Produksi PT AHEB'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .sidebar-active {
            background-color: rgba(59, 130, 246, 0.1);
            border-left: 4px solid #3b82f6;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s ease-in-out;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .content-wrapper {
                margin-left: 0;
            }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex min-h-screen">
        <!-- Sidebar -->
        <div id="sidebar" class="sidebar fixed w-64 h-full bg-white shadow-lg z-10 transition-transform">
            <!-- Logo -->
            <div class="flex items-center justify-center h-16 border-b bg-blue-600 text-white">
                <span class="text-xl font-bold">PT AHEB</span>
            </div>
            
            <!-- User Info -->
            <div class="p-4 border-b">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold">
                        <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                    </div>
                    <div>
                        <p class="font-semibold"><?php echo $user_name; ?></p>
                        <p class="text-sm text-gray-500"><?php echo ucfirst($user_role); ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Navigation -->
            <nav class="mt-4">
                <ul>
                    <?php if ($user_role === 'admin'): ?>
                        <li>
                            <a href="dashboard.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'dashboard.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-tachometer-alt w-6"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="raw-materials.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'raw-materials.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-boxes w-6"></i>
                                <span>Bahan Baku</span>
                            </a>
                        </li>
                        <li>
                            <a href="products.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'products.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-cube w-6"></i>
                                <span>Kelola Produk</span>
                            </a>
                        </li>
                        <li>
                            <a href="material-types.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'material-types.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-list w-6"></i>
                                <span>Jenis Bahan Baku</span>
                            </a>
                        </li>
                    <?php elseif ($user_role === 'operator'): ?>
                        <li>
                            <a href="dashboard.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'dashboard.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-tachometer-alt w-6"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="production.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'production.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-industry w-6"></i>
                                <span>Produksi</span>
                            </a>
                        </li>
                    <?php elseif ($user_role === 'section_head'): ?>
                        <li>
                            <a href="dashboard.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'dashboard.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-tachometer-alt w-6"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <li>
                            <a href="raw-materials.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'raw-materials.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-boxes w-6"></i>
                                <span>Bahan Baku</span>
                            </a>
                        </li>
                        <li>
                            <a href="production.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'production.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-industry w-6"></i>
                                <span>Produksi</span>
                            </a>
                        </li>
                        <li>
                            <a href="reports.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'reports.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-chart-bar w-6"></i>
                                <span>Laporan</span>
                            </a>
                        </li>
                        <li>
                            <a href="change-logs.php" class="flex items-center px-4 py-3 text-gray-700 hover:bg-blue-50 transition-colors <?php echo ($current_page === 'change-logs.php') ? 'sidebar-active' : ''; ?>">
                                <i class="fas fa-history w-6"></i>
                                <span>Log Perubahan</span>
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <li class="border-t mt-4 pt-2">
                        <a href="../logout.php" class="flex items-center px-4 py-3 text-red-600 hover:bg-red-50 transition-colors">
                            <i class="fas fa-sign-out-alt w-6"></i>
                            <span>Logout</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="content-wrapper flex-1 ml-64 transition-all">
            <!-- Top Bar -->
            <header class="bg-white shadow-sm h-16 flex items-center justify-between px-6">
                <div class="flex items-center">
                    <button id="sidebar-toggle" class="md:hidden text-gray-600 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <h1 class="text-xl font-semibold text-gray-800 ml-2 md:ml-0"><?php echo $page_title ?? 'Sistem Produksi PT AHEB'; ?></h1>
                </div>
                <div class="flex items-center">
                    <span class="hidden md:inline text-gray-600 mr-4"><?php echo date('d F Y'); ?></span>
                    <div class="relative">
                        <button class="flex items-center focus:outline-none">
                            <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white">
                                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                            </div>
                        </button>
                    </div>
                </div>
            </header>
            
            <!-- Page Content -->
            <main class="p-6">

<script>
// Sidebar toggle for mobile
document.getElementById('sidebar-toggle').addEventListener('click', function() {
    document.getElementById('sidebar').classList.toggle('open');
});

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(event) {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebar-toggle');
    
    if (!sidebar.contains(event.target) && !toggle.contains(event.target)) {
        sidebar.classList.remove('open');
    }
});
</script>
