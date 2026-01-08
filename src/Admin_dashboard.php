<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is an administrator
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'administrator') {
    header('Location: login.php');
    exit;
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $conn->prepare("SELECT first_name, middle_name, last_name, email FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$userDetails = $result->fetch_assoc();
$stmt->close();

// Fetch pending reports count
$stmt = $conn->prepare("SELECT COUNT(*) as pending_count FROM reports WHERE status = 'pending'");
$stmt->execute();
$result = $stmt->get_result();
$pendingData = $result->fetch_assoc();
$pending_reports_count = $pendingData['pending_count'] ?? 0;
$stmt->close();
$conn->close();

$user = [
    'id' => $_SESSION['user_id'],
    'first_name' => $userDetails['first_name'] ?? '',
    'middle_name' => $userDetails['middle_name'] ?? '',
    'last_name' => $userDetails['last_name'] ?? '',
    'email' => $userDetails['email'] ?? $_SESSION['user_email'],
    'role' => $_SESSION['user_role']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard - GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/admin_sidebar.php'; ?>
    
    <main class="md:ml-64 p-8">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Dashboard</h1>
            
            <!-- Stats Cards -->
            <div id="statsCards" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-xs font-medium uppercase">Total Students</p>
                            <p id="totalStudents" class="text-3xl font-bold text-blue-600 mt-2">0</p>
                        </div>
                        <div class="bg-blue-100 rounded-full p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-xs font-medium uppercase">At Risk</p>
                            <p id="atRisk" class="text-3xl font-bold text-red-600 mt-2">0</p>
                        </div>
                        <div class="bg-red-100 rounded-full p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-xs font-medium uppercase">Normal Weight</p>
                            <p id="normal" class="text-3xl font-bold text-green-600 mt-2">0</p>
                        </div>
                        <div class="bg-green-100 rounded-full p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-xs font-medium uppercase">Overweight/Obese</p>
                            <p id="overweight" class="text-3xl font-bold text-orange-600 mt-2">0</p>
                        </div>
                        <div class="bg-orange-100 rounded-full p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sections Container -->
            <div id="mainContent"></div>
        </div>
    </main>

    <script>
        let currentApprovalsPage = 1;
        let currentApprovedPage = 1;
        const itemsPerPage = 10;
        let allPendingReports = [];
        let allApprovedReports = [];

        // Load dashboard data
        async function loadDashboardData() {
            try {
                const response = await fetch('/capstone/backend/api/dashboard.php?type=administrator');
                const data = await response.json();
                
                if (!data.success) {
                    console.error('Failed to load data:', data.message);
                    return;
                }
                
                const dist = data.bmi_distribution || {};
                const underweight = (parseInt(dist['Severely Wasted']) || 0) + (parseInt(dist['Wasted']) || 0);
                const normal = parseInt(dist['Normal']) || 0;
                const overweight = parseInt(dist['Overweight']) || 0;
                const obese = parseInt(dist['Obese']) || 0;
                const total = data.total_students || 0;
                
                // Update stats cards
                document.getElementById('totalStudents').textContent = total;
                document.getElementById('atRisk').textContent = underweight;
                document.getElementById('normal').textContent = normal;
                document.getElementById('overweight').textContent = overweight + obese;
                
                // Load initial section based on hash
                const hash = window.location.hash.substring(1);
                if (hash === 'approvals') {
                    loadApprovals(data);
                } else if (hash === 'approved') {
                    loadApprovedReports(data);
                } else {
                    loadOverview(data);
                }
            } catch (error) {
                console.error('Error loading dashboard data:', error);
            }
        }

        function loadOverview(data) {
            const dist = data.bmi_distribution || {};
            const content = document.getElementById('mainContent');
            
            content.innerHTML = `
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h2 class="text-xl font-bold text-gray-800 mb-4">BMI Status Distribution</h2>
                    <div class="space-y-3">
                        ${Object.keys(dist).length > 0 ? Object.entries(dist).map(([status, count]) => {
                            let colorClass = 'bg-gray-50';
                            if (status === 'Severely Wasted') colorClass = 'bg-red-50';
                            else if (status === 'Wasted') colorClass = 'bg-orange-50';
                            else if (status === 'Normal') colorClass = 'bg-green-50';
                            else if (status === 'Overweight') colorClass = 'bg-yellow-50';
                            else if (status === 'Obese') colorClass = 'bg-purple-50';
                            
                            return `
                                <div class="flex items-center justify-between p-4 ${colorClass} rounded-lg">
                                    <span class="text-gray-700 font-medium">${status}</span>
                                    <span class="text-2xl font-bold text-gray-900">${count}</span>
                                </div>
                            `;
                        }).join('') : '<p class="text-gray-500 text-center py-4">No BMI data available</p>'}
                    </div>
                </div>
            `;
        }

        async function loadApprovals(cachedData = null) {
            const content = document.getElementById('mainContent');
            content.innerHTML = '<p class="text-center text-gray-500 py-8">Loading...</p>';
            
            try {
                let data = cachedData;
                if (!data) {
                    const response = await fetch('/capstone/backend/api/dashboard.php?type=administrator');
                    data = await response.json();
                }
                
                if (!data.success) throw new Error(data.message || 'Failed to load data');
                
                allPendingReports = data.pending_reports_list || [];
                currentApprovalsPage = 1;
                displayApprovals();
            } catch (error) {
                console.error('Error loading approvals:', error);
                content.innerHTML = `
                    <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-lg">
                        <p class="font-medium">Error: ${error.message || 'Failed to load approvals'}</p>
                    </div>
                `;
            }
        }

        function normalizePdfPath(pdfFile) {
            if (!pdfFile) return '';
            
            // Remove leading slashes for consistent processing
            let cleanPath = pdfFile.replace(/^\/+/, '');
            
            // If path already has 1/capstone/, just add leading /
            if (cleanPath.startsWith('1/capstone/')) {
                return '/' + cleanPath;
            }
            
            // If path starts with capstone/ (old format), replace with 1/capstone/
            if (cleanPath.startsWith('capstone/')) {
                return '/1/' + cleanPath;
            }
            
            // If path is just uploads/reports/..., add 1/capstone/ prefix
            if (cleanPath.startsWith('uploads/reports/')) {
                return '/1/capstone/' + cleanPath;
            }
            
            // Default: assume it's a relative path and add 1/capstone/ prefix
            return '/1/capstone/' + cleanPath;
        }

        function displayApprovals() {
            const content = document.getElementById('mainContent');
            
            if (allPendingReports.length === 0) {
                content.innerHTML = `
                    <h2 class="text-2xl font-bold text-gray-800 mb-6">Reports Approval</h2>
                    <div class="bg-white rounded-lg shadow-md p-12 text-center">
                        <svg class="w-16 h-16 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="text-gray-500 text-lg">No pending reports</p>
                    </div>
                `;
                return;
            }
            
            const startIndex = (currentApprovalsPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const paginatedReports = allPendingReports.slice(startIndex, endIndex);
            
            const reportActions = (file) => file ? `
                <div class="flex gap-3 mt-2">
                    <a href="${normalizePdfPath(file)}" target="_blank" class="text-sm text-blue-600 hover:text-blue-800 inline-flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        View
                    </a>
                </div>
            ` : '';
            
            const tableContent = `
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <table class="min-w-full">
                        <thead class="bg-green-600 text-white">
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-bold">Document Title</th>
                                <th class="px-6 py-4 text-left text-sm font-bold">Date of Request</th>
                                <th class="px-6 py-4 text-center text-sm font-bold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            ${paginatedReports.map(report => `
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-gray-900">${report.title}</div>
                                        ${reportActions(report.pdf_file)}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        ${new Date(report.generated_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' })}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <button onclick="approveReport(${report.id})" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 text-sm font-medium transition">
                                            Approve
                                        </button>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Showing <span>${startIndex + 1}</span> to <span>${Math.min(endIndex, allPendingReports.length)}</span> of <span>${allPendingReports.length}</span> reports
                        </div>
                        <div class="flex gap-2" id="approvalsPaginationButtons">
                        </div>
                    </div>
                </div>
            `;
            
            content.innerHTML = `
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Reports Approval</h2>
                ${tableContent}
            `;
            
            renderApprovalsPagination();
        }

        function renderApprovalsPagination() {
            const totalPages = Math.ceil(allPendingReports.length / itemsPerPage);
            const paginationButtons = document.getElementById('approvalsPaginationButtons');
            
            if (!paginationButtons) return;
            
            paginationButtons.innerHTML = '';
            
            // Previous button
            const prevBtn = document.createElement('button');
            prevBtn.textContent = 'Previous';
            prevBtn.className = `px-4 py-2 rounded ${currentApprovalsPage === 1 ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'}`;
            prevBtn.disabled = currentApprovalsPage === 1;
            prevBtn.onclick = () => {
                if (currentApprovalsPage > 1) {
                    currentApprovalsPage--;
                    displayApprovals();
                }
            };
            paginationButtons.appendChild(prevBtn);
            
            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentApprovalsPage - 1 && i <= currentApprovalsPage + 1)) {
                    const pageBtn = document.createElement('button');
                    pageBtn.textContent = i;
                    pageBtn.className = `px-4 py-2 rounded ${i === currentApprovalsPage ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'}`;
                    pageBtn.onclick = () => {
                        currentApprovalsPage = i;
                        displayApprovals();
                    };
                    paginationButtons.appendChild(pageBtn);
                } else if (i === currentApprovalsPage - 2 || i === currentApprovalsPage + 2) {
                    const dots = document.createElement('span');
                    dots.textContent = '...';
                    dots.className = 'px-2 py-2';
                    paginationButtons.appendChild(dots);
                }
            }
            
            // Next button
            const nextBtn = document.createElement('button');
            nextBtn.textContent = 'Next';
            nextBtn.className = `px-4 py-2 rounded ${currentApprovalsPage === totalPages ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'}`;
            nextBtn.disabled = currentApprovalsPage === totalPages;
            nextBtn.onclick = () => {
                if (currentApprovalsPage < totalPages) {
                    currentApprovalsPage++;
                    displayApprovals();
                }
            };
            paginationButtons.appendChild(nextBtn);
        }

        async function loadApprovedReports(cachedData = null) {
            const content = document.getElementById('mainContent');
            content.innerHTML = '<p class="text-center text-gray-500 py-8">Loading...</p>';
            
            try {
                let data = cachedData;
                if (!data) {
                    const response = await fetch('/capstone/backend/api/dashboard.php?type=administrator');
                    data = await response.json();
                }
                
                if (!data.success) throw new Error(data.message || 'Failed to load data');
                
                allApprovedReports = data.approved_reports_list || [];
                currentApprovedPage = 1;
                displayApprovedReports();
            } catch (error) {
                console.error('Error loading approved reports:', error);
                content.innerHTML = `
                    <div class="bg-red-50 border border-red-200 text-red-700 px-6 py-4 rounded-lg">
                        <p class="font-medium">Error: ${error.message || 'Failed to load approved reports'}</p>
                    </div>
                `;
            }
        }

        function displayApprovedReports() {
            const content = document.getElementById('mainContent');
            
            if (allApprovedReports.length === 0) {
                content.innerHTML = `
                    <h2 class="text-2xl font-bold text-gray-800 mb-6">Approved Reports</h2>
                    <div class="bg-white rounded-lg shadow-md p-12 text-center">
                        <svg class="w-16 h-16 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <p class="text-gray-500 text-lg">No approved reports</p>
                    </div>
                `;
                return;
            }
            
            const startIndex = (currentApprovedPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const paginatedReports = allApprovedReports.slice(startIndex, endIndex);
            
            const reportActions = (file) => file ? `
                <div class="flex gap-3 mt-2">
                    <a href="${normalizePdfPath(file)}" target="_blank" class="text-sm text-blue-600 hover:text-blue-800 inline-flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                        </svg>
                        View
                    </a>
                    <a href="/capstone/backend/api/download_report.php?file=${file.split('/').pop()}" class="text-sm text-green-600 hover:text-green-800 inline-flex items-center gap-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                        </svg>
                        Download
                    </a>
                </div>
            ` : '';
            
            const tableContent = `
                <div class="bg-white rounded-lg shadow-md overflow-hidden">
                    <table class="min-w-full">
                        <thead class="bg-green-600 text-white">
                            <tr>
                                <th class="px-6 py-4 text-left text-sm font-bold">Document Title</th>
                                <th class="px-6 py-4 text-left text-sm font-bold">Date Approved</th>
                                <th class="px-6 py-4 text-center text-sm font-bold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            ${paginatedReports.map(report => `
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="text-sm font-semibold text-gray-900">${report.title}</div>
                                        ${reportActions(report.pdf_file)}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-900">
                                        ${report.reviewed_at ? new Date(report.reviewed_at).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' }) : 'N/A'}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex px-3 py-1 text-sm font-medium rounded-full bg-green-100 text-green-800">
                                            Approved
                                        </span>
                                    </td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    <div class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Showing <span>${startIndex + 1}</span> to <span>${Math.min(endIndex, allApprovedReports.length)}</span> of <span>${allApprovedReports.length}</span> reports
                        </div>
                        <div class="flex gap-2" id="approvedPaginationButtons">
                        </div>
                    </div>
                </div>
            `;
            
            content.innerHTML = `
                <h2 class="text-2xl font-bold text-gray-800 mb-6">Approved Reports</h2>
                ${tableContent}
            `;
            
            renderApprovedPagination();
        }

        function renderApprovedPagination() {
            const totalPages = Math.ceil(allApprovedReports.length / itemsPerPage);
            const paginationButtons = document.getElementById('approvedPaginationButtons');
            
            if (!paginationButtons) return;
            
            paginationButtons.innerHTML = '';
            
            // Previous button
            const prevBtn = document.createElement('button');
            prevBtn.textContent = 'Previous';
            prevBtn.className = `px-4 py-2 rounded ${currentApprovedPage === 1 ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'}`;
            prevBtn.disabled = currentApprovedPage === 1;
            prevBtn.onclick = () => {
                if (currentApprovedPage > 1) {
                    currentApprovedPage--;
                    displayApprovedReports();
                }
            };
            paginationButtons.appendChild(prevBtn);
            
            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentApprovedPage - 1 && i <= currentApprovedPage + 1)) {
                    const pageBtn = document.createElement('button');
                    pageBtn.textContent = i;
                    pageBtn.className = `px-4 py-2 rounded ${i === currentApprovedPage ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'}`;
                    pageBtn.onclick = () => {
                        currentApprovedPage = i;
                        displayApprovedReports();
                    };
                    paginationButtons.appendChild(pageBtn);
                } else if (i === currentApprovedPage - 2 || i === currentApprovedPage + 2) {
                    const dots = document.createElement('span');
                    dots.textContent = '...';
                    dots.className = 'px-2 py-2';
                    paginationButtons.appendChild(dots);
                }
            }
            
            // Next button
            const nextBtn = document.createElement('button');
            nextBtn.textContent = 'Next';
            nextBtn.className = `px-4 py-2 rounded ${currentApprovedPage === totalPages ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'}`;
            nextBtn.disabled = currentApprovedPage === totalPages;
            nextBtn.onclick = () => {
                if (currentApprovedPage < totalPages) {
                    currentApprovedPage++;
                    displayApprovedReports();
                }
            };
            paginationButtons.appendChild(nextBtn);
        }

        async function approveReport(id) {
            if (!confirm('Are you sure you want to approve this report?')) return;
            
            const formData = new FormData();
            formData.append('action', 'approve');
            formData.append('report_id', id);
            
            try {
                const response = await fetch('/capstone/backend/api/reports.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await response.json();
                
                if (data.success) {
                    alert('Report approved successfully');
                    
                    // Update the badge count
                    updateBadgeCount();
                    
                    // Reload the approvals list
                    loadApprovals();
                } else {
                    alert('Error: ' + (data.message || 'Failed to approve report'));
                }
            } catch (error) {
                console.error('Error approving report:', error);
                alert('An error occurred while approving the report');
            }
        }
        
        // Function to update the badge count
        async function updateBadgeCount() {
            try {
                const response = await fetch('/capstone/backend/api/dashboard.php?type=administrator');
                const data = await response.json();
                
                if (data.success) {
                    const pendingCount = data.pending_reports || 0;
                    const badge = document.getElementById('approvals-badge');
                    
                    if (badge) {
                        if (pendingCount > 0) {
                            badge.textContent = pendingCount;
                            badge.style.display = '';
                        } else {
                            badge.style.display = 'none';
                        }
                    }
                }
            } catch (error) {
                console.error('Error updating badge count:', error);
            }
        }

        // Handle hash navigation
        window.addEventListener('hashchange', () => {
            const hash = window.location.hash.substring(1);
            if (hash === 'approvals') {
                loadApprovals();
            } else if (hash === 'approved') {
                loadApprovedReports();
            } else {
                loadDashboardData();
            }
        });
        
        // Load data on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadDashboardData();
        });
    </script>
</body>
</html>
