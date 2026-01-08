<!-- Mobile Navbar -->
<header class="md:hidden bg-gray-900 text-white flex justify-between items-center px-4 py-3">
    <h1 class="text-lg font-bold tracking-wide">GROWTHetect</h1>
    <button id="menu-toggle" class="focus:outline-none">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
        </svg>
    </button>
</header>

<!-- Sidebar -->
<aside id="sidebar" class="fixed left-0 top-0 h-full w-64 bg-gray-900 text-white shadow-lg transform -translate-x-full md:translate-x-0 transition-transform duration-300 ease-in-out flex flex-col z-50">
    <div class="p-6 border-b border-gray-700">
        <h1 class="text-2xl font-extrabold text-green-400 tracking-wide">GROWTHetect</h1>
    </div>
    <div class="px-6 py-3 border-b border-gray-700">
        <h2 class="text-sm font-semibold text-gray-300 uppercase tracking-wide">Nutritionist Dashboard</h2>
    </div>
    <nav class="flex-1 mt-4 px-4 space-y-2">
        <a href="nutritionist_overview.php" class="flex items-center px-4 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'nutritionist_overview.php' ? 'bg-gray-800' : 'hover:bg-gray-800'; ?> transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7m-9 2v8m-4 0h8" /></svg>
            Overview
        </a>
        <a href="student_registration.php" class="flex items-center px-4 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'student_registration.php' ? 'bg-gray-800' : 'hover:bg-gray-800'; ?> transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
            Student Registration
        </a>
        <a href="bmi_tracking.php" class="flex items-center px-4 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'bmi_tracking.php' ? 'bg-gray-800' : 'hover:bg-gray-800'; ?> transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" /></svg>
            BMI Tracking
        </a>
        <a href="data_logs.php" class="flex items-center px-4 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'data_logs.php' ? 'bg-gray-800' : 'hover:bg-gray-800'; ?> transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
            Data Logs
        </a>
        <a href="feeding_program.php" class="flex items-center px-4 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'feeding_program.php' ? 'bg-gray-800' : 'hover:bg-gray-800'; ?> transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            Feeding Program
        </a>
        <a href="reports.php" class="flex items-center px-4 py-2 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'bg-gray-800' : 'hover:bg-gray-800'; ?> transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            Reports
        </a>
    </nav>
    <div class="border-t border-gray-700 p-4 space-y-2">
        <a href="nutritionist_profile.php" class="flex items-center px-4 py-3 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'nutritionist_profile.php' ? 'bg-gray-800' : 'hover:bg-gray-800'; ?> transition">
            <div class="w-10 h-10 rounded-full bg-green-600 flex items-center justify-center text-white font-bold text-sm mr-3">
                <?php 
                    // Get first name and last name from session or database
                    require_once __DIR__ . '/../../config/database.php';
                    $sidebarConn = getDBConnection();
                    $stmt = $sidebarConn->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
                    $stmt->bind_param("i", $_SESSION['user_id']);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    $userData = $result->fetch_assoc();
                    $stmt->close();
                    $sidebarConn->close();
                    $initials = strtoupper(substr($userData['first_name'], 0, 1) . substr($userData['last_name'], 0, 1));
                    $fullName = $userData['first_name'] . ' ' . $userData['last_name'];
                    echo $initials;
                ?>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-medium text-gray-100 truncate"><?php echo htmlspecialchars($fullName); ?></p>
                <p class="text-xs text-gray-400">Nutritionist</p>
            </div>
        </a>
        <a href="#" onclick="confirmLogout(event)" style="background-color: rgba(127, 29, 29, 0.1);" class="flex items-center px-4 py-3 rounded-lg text-red-400 transition-all duration-200 group logout-btn">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span class="font-medium">Logout</span>
        </a>
        <style>
            .logout-btn:hover {
                background-color: #dc2626 !important;
                color: white !important;
            }
            .logout-btn:hover svg {
                transform: scale(1.1);
            }
        </style>
    </div>
</aside>

<script>
// Mobile menu toggle
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('menu-toggle');
    const sidebar = document.getElementById('sidebar');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('-translate-x-full');
        });
    }
});

// Logout confirmation
function confirmLogout(event) {
    event.preventDefault();
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = '../backend/auth/logout.php';
    }
}
</script>
