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
        <h2 class="text-sm font-semibold text-gray-300 uppercase tracking-wide">Administrator Dashboard</h2>
    </div>
    <nav class="flex-1 mt-4 px-4 space-y-2">
        <a href="Admin_dashboard.php" id="nav-overview" class="nav-link flex items-center px-4 py-2 rounded-lg hover:bg-gray-800 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            Overview
        </a>
        <a href="Admin_dashboard.php#approvals" id="nav-approvals" class="nav-link flex items-center px-4 py-2 rounded-lg hover:bg-gray-800 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="flex-1">Approvals</span>
            <?php if (isset($pending_reports_count) && $pending_reports_count > 0): ?>
                <span id="approvals-badge" class="bg-red-600 text-white text-xs font-bold px-2 py-1 rounded-full min-w-[20px] text-center"><?php echo $pending_reports_count; ?></span>
            <?php else: ?>
                <span id="approvals-badge" class="bg-red-600 text-white text-xs font-bold px-2 py-1 rounded-full min-w-[20px] text-center" style="display: none;"></span>
            <?php endif; ?>
        </a>
        <a href="Admin_dashboard.php#approved" id="nav-approved" class="nav-link flex items-center px-4 py-2 rounded-lg hover:bg-gray-800 transition">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
            </svg>
            Approved Reports
        </a>
    </nav>
    <div class="border-t border-gray-700 p-4 space-y-2">
        <a href="admin_profile.php" class="flex items-center px-4 py-3 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'admin_profile.php' ? 'bg-gray-800' : 'hover:bg-gray-800'; ?> transition">
            <div class="w-10 h-10 rounded-full bg-green-600 flex items-center justify-center text-white font-bold text-sm mr-3">
                <?php 
                $displayName = isset($user['first_name']) ? $user['first_name'] . ' ' . $user['last_name'] : (isset($user['name']) ? $user['name'] : 'Admin');
                echo strtoupper(substr($displayName, 0, 2)); 
                ?>
            </div>
            <div class="flex-1 min-w-0">
                <p class="font-medium text-gray-100 truncate"><?php echo htmlspecialchars($displayName); ?></p>
                <p class="text-xs text-gray-400">Administrator</p>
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
    
    // Set active navigation based on current page and hash
    function setActiveNav() {
        const currentPage = '<?php echo basename($_SERVER['PHP_SELF']); ?>';
        const navLinks = document.querySelectorAll('.nav-link');
        
        // Remove active class from all links
        navLinks.forEach(link => {
            link.classList.remove('bg-gray-800');
        });
        
        if (currentPage === 'Admin_dashboard.php') {
            const hash = window.location.hash;
            
            if (hash === '#approvals') {
                document.getElementById('nav-approvals').classList.add('bg-gray-800');
            } else if (hash === '#approved') {
                document.getElementById('nav-approved').classList.add('bg-gray-800');
            } else {
                document.getElementById('nav-overview').classList.add('bg-gray-800');
            }
        }
    }
    
    // Set active nav on page load
    setActiveNav();
    
    // Update active nav when hash changes
    window.addEventListener('hashchange', setActiveNav);
    
    // Update active nav when clicking nav links
    document.querySelectorAll('.nav-link').forEach(link => {
        link.addEventListener('click', function() {
            setTimeout(setActiveNav, 50);
        });
    });
});

// Logout confirmation
function confirmLogout(event) {
    event.preventDefault();
    if (confirm('Are you sure you want to logout?')) {
        window.location.href = '../backend/auth/logout.php';
    }
}
</script>
