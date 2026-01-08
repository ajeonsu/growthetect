<?php
require_once '../backend/auth/auth_helper.php';
requireRole('nutritionist');

$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | GROWTHetect</title>
    <link href="output.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    
    <?php include 'includes/nutritionist_sidebar.php'; ?>

    <div class="md:ml-64 p-6 transition-all duration-300">
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">Report Management</h2>
                <button onclick="openGenerateModal()" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700">
                    Generate Report
                </button>
            </div>
        </div>

        <!-- Reports List -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4">My Reports</h2>
            
            <!-- Filters -->
            <div class="flex gap-2 mb-4">
                <select id="statusFilter" class="px-4 py-2 border rounded-lg">
                    <option value="">All Status</option>
                    <option value="draft">Draft</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
                <select id="typeFilter" class="px-4 py-2 border rounded-lg">
                    <option value="">All Types</option>
                    <option value="monthly_bmi">Monthly BMI</option>
                    <option value="pre_post">Pre and Post</option>
                    <option value="feeding_program">Feeding Program</option>
                </select>
            </div>

            <div id="reportsList">
                <p class="text-center text-gray-500">Loading...</p>
            </div>
            
            <!-- Pagination -->
            <div id="pagination" class="mt-6 pt-4 border-t border-gray-200 flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalRecords">0</span> reports
                </div>
                <div class="flex gap-2" id="paginationButtons">
                    <!-- Pagination buttons will be inserted here -->
                </div>
            </div>
        </div>
    </div>

    <!-- Generate Report Modal -->
    <div id="generateModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold">Generate Report</h3>
                <button onclick="closeGenerateModal()" class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <form id="reportForm" class="space-y-3">
                <input type="hidden" name="action" value="generate">
                
                <div>
                    <label class="block text-gray-700 text-sm mb-1">Report Title *</label>
                    <input type="text" name="title" id="generateTitle" required class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm mb-1">Report Type *</label>
                    <select name="report_type" id="reportType" required class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400">
                        <option value="">Select report type...</option>
                        <option value="monthly_bmi">Monthly BMI Report</option>
                        <option value="pre_post">Pre and Post Report</option>
                        <option value="feeding_program">Feeding Program</option>
                    </select>
                </div>

                <div id="monthFilterContainer" class="hidden">
                    <label class="block text-gray-700 text-sm mb-1">Select Month *</label>
                    <input type="month" name="report_month" id="reportMonth" class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm mb-1">Description</label>
                    <textarea name="description" id="generateDescription" rows="3" class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400"></textarea>
                </div>

                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 font-medium">
                        Submit Report
                    </button>
                    <button type="button" onclick="closeGenerateModal()" class="flex-1 bg-gray-500 text-white py-2 rounded-lg hover:bg-gray-600 font-medium">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Report Modal -->
    <div id="editModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold">Edit Report</h3>
                <button onclick="closeEditModal()" class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <form id="editReportForm" class="space-y-3">
                <input type="hidden" id="editReportId">
                <div>
                    <label class="block text-gray-700 text-sm mb-1">Report Title *</label>
                    <input type="text" id="editTitle" required class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm mb-1">Report Type *</label>
                    <select id="editReportType" required class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400">
                        <option value="">Select report type...</option>
                        <option value="monthly_bmi">Monthly BMI Report</option>
                        <option value="pre_post">Pre and Post Report</option>
                        <option value="feeding_program">Feeding Program</option>
                    </select>
                </div>

                <div id="editMonthFilterContainer" class="hidden">
                    <label class="block text-gray-700 text-sm mb-1">Select Month *</label>
                    <input type="month" id="editReportMonth" class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400">
                </div>

                <div>
                    <label class="block text-gray-700 text-sm mb-1">Description</label>
                    <textarea id="editDescription" rows="3" class="w-full px-3 py-2 text-sm border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-400"></textarea>
                </div>

                <button type="submit" class="w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 font-medium">
                    Update Report
                </button>
            </form>
        </div>
    </div>

    <!-- View Report Modal -->
    <div id="viewModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-bold">View Report</h3>
                <button onclick="closeViewModal()" class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <div class="space-y-3">
                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-1">Report Title</label>
                    <p id="viewTitle" class="text-sm text-gray-800 bg-gray-50 p-3 rounded"></p>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-1">Report Type</label>
                    <p id="viewReportType" class="text-sm text-gray-800 bg-gray-50 p-3 rounded"></p>
                </div>

                <div id="viewMonthContainer" class="hidden">
                    <label class="block text-gray-700 text-sm font-semibold mb-1">Report Month</label>
                    <p id="viewReportMonth" class="text-sm text-gray-800 bg-gray-50 p-3 rounded"></p>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-1">Description</label>
                    <p id="viewDescription" class="text-sm text-gray-800 bg-gray-50 p-3 rounded min-h-[60px]"></p>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-1">Status</label>
                    <p id="viewStatus" class="text-sm"></p>
                </div>

                <div>
                    <label class="block text-gray-700 text-sm font-semibold mb-1">Generated At</label>
                    <p id="viewDate" class="text-sm text-gray-600"></p>
                </div>

                <div id="viewPdfContainer" class="hidden">
                    <div class="flex gap-2">
                        <a id="viewPdfLink" href="#" target="_blank" class="flex-1 bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 font-medium text-center">
                            👁️ View Report
                        </a>
                        <a id="downloadPdfLink" href="#" class="flex-1 bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 font-medium text-center">
                            ⬇️ Download
                        </a>
                    </div>
                </div>

                <button onclick="closeViewModal()" class="w-full bg-gray-600 text-white py-2 rounded-lg hover:bg-gray-700 font-medium">
                    Close
                </button>
            </div>
        </div>
    </div>

    <script>
        let allReports = [];
        let currentPage = 1;
        const itemsPerPage = 10;
        
        async function loadReports() {
            const status = document.getElementById('statusFilter').value;
            const type = document.getElementById('typeFilter').value;
            const params = new URLSearchParams();
            
            if (status) params.append('status', status);
            if (type) params.append('type', type);
            
            try {
                const response = await fetch(`/1/capstone/backend/api/reports.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    allReports = data.reports;
                    currentPage = 1;
                    displayReports();
                }
            } catch (error) {
                console.error('Error loading reports:', error);
            }
        }
        
        function displayReports() {
            const reportsList = document.getElementById('reportsList');
            
            if (allReports.length === 0) {
                reportsList.innerHTML = '<p class="text-center text-gray-500">No reports found</p>';
                document.getElementById('pagination').style.display = 'none';
                return;
            }
            
            document.getElementById('pagination').style.display = 'flex';
            
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const paginatedReports = allReports.slice(startIndex, endIndex);
            
            reportsList.innerHTML = paginatedReports.map(report => `
                            <div class="bg-gray-50 hover:bg-gray-100 transition rounded-lg p-3 mb-2 border border-gray-200">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 flex-1 min-w-0">
                                        <div class="w-8 h-8 rounded-lg bg-blue-100 flex items-center justify-center flex-shrink-0">
                                            <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <h4 class="font-semibold text-gray-900 text-base truncate">${report.title}</h4>
                                            <div class="flex items-center gap-3 mt-1">
                                                <p class="text-xs text-gray-600 capitalize">${formatReportType(report.report_type)}</p>
                                                <span class="text-xs text-gray-400">${new Date(report.generated_at).toLocaleString()}</span>
                                            </div>
                                            ${report.review_notes ? `<p class="text-xs text-gray-600 mt-1 bg-yellow-50 px-2 py-1 rounded"><strong>Notes:</strong> ${report.review_notes}</p>` : ''}
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <span class="px-2 py-1 rounded-full text-xs font-semibold ${getStatusClass(report.status)}">${report.status.toUpperCase()}</span>
                                        <div class="flex gap-1">
                                            ${report.pdf_file ? `
                                                <a href="${normalizePdfPath(report.pdf_file)}" target="_blank" class="inline-flex items-center gap-1 px-4 py-2 bg-white hover:bg-green-50 text-green-600 border-2 border-green-600 text-sm font-semibold rounded-lg shadow-md transition" title="View Report">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                    View
                                                </a>
                                                ${report.status === 'approved' ? `
                                                    <a href="/1/capstone/backend/api/download_report.php?file=${report.pdf_file.split('/').pop()}" class="inline-flex items-center gap-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg shadow-md transition" title="Download Report">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                                        </svg>
                                                        Download
                                                    </a>
                                                ` : ''}
                                            ` : `
                                                <a href="/1/capstone/backend/api/view_report.php?id=${report.id}" target="_blank" class="inline-flex items-center gap-1 px-4 py-2 bg-white hover:bg-green-50 text-green-600 border-2 border-green-600 text-sm font-semibold rounded-lg shadow-md transition" title="View Report">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                    View
                                                </a>
                                            `}
                                            ${getActionButtons(report)}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `).join('');
            
            renderPagination();
        }
        
        function renderPagination() {
            const totalPages = Math.ceil(allReports.length / itemsPerPage);
            const startRecord = allReports.length === 0 ? 0 : (currentPage - 1) * itemsPerPage + 1;
            const endRecord = Math.min(currentPage * itemsPerPage, allReports.length);
            
            document.getElementById('showingStart').textContent = startRecord;
            document.getElementById('showingEnd').textContent = endRecord;
            document.getElementById('totalRecords').textContent = allReports.length;
            
            const paginationButtons = document.getElementById('paginationButtons');
            paginationButtons.innerHTML = '';
            
            // Previous button
            const prevBtn = document.createElement('button');
            prevBtn.textContent = 'Previous';
            prevBtn.className = `px-4 py-2 rounded ${currentPage === 1 ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'}`;
            prevBtn.disabled = currentPage === 1;
            prevBtn.onclick = () => {
                if (currentPage > 1) {
                    currentPage--;
                    displayReports();
                }
            };
            paginationButtons.appendChild(prevBtn);
            
            // Page numbers
            for (let i = 1; i <= totalPages; i++) {
                if (i === 1 || i === totalPages || (i >= currentPage - 1 && i <= currentPage + 1)) {
                    const pageBtn = document.createElement('button');
                    pageBtn.textContent = i;
                    pageBtn.className = `px-4 py-2 rounded ${i === currentPage ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-700 hover:bg-gray-300'}`;
                    pageBtn.onclick = () => {
                        currentPage = i;
                        displayReports();
                    };
                    paginationButtons.appendChild(pageBtn);
                } else if (i === currentPage - 2 || i === currentPage + 2) {
                    const dots = document.createElement('span');
                    dots.textContent = '...';
                    dots.className = 'px-2 py-2';
                    paginationButtons.appendChild(dots);
                }
            }
            
            // Next button
            const nextBtn = document.createElement('button');
            nextBtn.textContent = 'Next';
            nextBtn.className = `px-4 py-2 rounded ${currentPage === totalPages ? 'bg-gray-300 text-gray-500 cursor-not-allowed' : 'bg-green-600 text-white hover:bg-green-700'}`;
            nextBtn.disabled = currentPage === totalPages;
            nextBtn.onclick = () => {
                if (currentPage < totalPages) {
                    currentPage++;
                    displayReports();
                }
            };
            paginationButtons.appendChild(nextBtn);
        }
        
        function formatReportType(type) {
            const types = {
                'monthly_bmi': 'Monthly BMI',
                'pre_post': 'Pre and Post',
                'feeding_program': 'Feeding Program'
            };
            return types[type] || type.replace('_', ' ');
        }

        function getStatusClass(status) {
            const classes = {
                'draft': 'bg-gray-100 text-gray-800',
                'pending': 'bg-yellow-100 text-yellow-800',
                'approved': 'bg-green-100 text-green-800',
                'rejected': 'bg-red-100 text-red-800'
            };
            return classes[status] || 'bg-gray-100 text-gray-800';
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

        function getActionButtons(report) {
            if (report.status === 'approved') {
                // Approved reports - View details only
                return '';
            } else if (report.status === 'pending' || report.status === 'rejected' || report.status === 'draft') {
                // Pending, Rejected, Draft - Edit and Delete
                return `
                    <button onclick="editReport(${report.id})" class="inline-flex items-center gap-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white border-2 border-blue-700 text-sm font-semibold rounded-lg shadow-md transition outline outline-2 outline-blue-500" title="Edit Report">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        Edit
                    </button>
                    <button onclick="deleteReport(${report.id})" class="inline-flex items-center gap-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white border-2 border-red-700 text-sm font-semibold rounded-lg shadow-md transition outline outline-2 outline-red-500" title="Delete Report">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                        Delete
                    </button>
                `;
            }
            return '';
        }

        function openGenerateModal() {
            document.getElementById('generateModal').classList.remove('hidden');
        }

        function closeGenerateModal() {
            document.getElementById('generateModal').classList.add('hidden');
            document.getElementById('reportForm').reset();
            document.getElementById('monthFilterContainer').classList.add('hidden');
            document.getElementById('reportMonth').required = false;
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
            document.getElementById('editReportForm').reset();
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.add('hidden');
        }

        async function viewReport(id) {
            try {
                const response = await fetch(`/1/capstone/backend/api/reports.php?id=${id}`);
                const data = await response.json();
                
                if (data.success && data.report) {
                    const report = data.report;
                    document.getElementById('viewTitle').textContent = report.title;
                    document.getElementById('viewReportType').textContent = formatReportType(report.report_type);
                    document.getElementById('viewDescription').textContent = report.description || 'No description';
                    document.getElementById('viewStatus').innerHTML = `<span class="px-3 py-1 rounded text-sm ${getStatusClass(report.status)}">${report.status.toUpperCase()}</span>`;
                    document.getElementById('viewDate').textContent = new Date(report.generated_at).toLocaleString();
                    
                    // Show month if it's a monthly BMI report
                    const viewMonthContainer = document.getElementById('viewMonthContainer');
                    if (report.report_type === 'monthly_bmi' && report.data && report.data.report_month) {
                        const monthDate = new Date(report.data.report_month + '-01');
                        const monthName = monthDate.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
                        document.getElementById('viewReportMonth').textContent = monthName;
                        viewMonthContainer.classList.remove('hidden');
                    } else {
                        viewMonthContainer.classList.add('hidden');
                    }
                    
                    // Show PDF link if available
                    const viewPdfContainer = document.getElementById('viewPdfContainer');
                    if (report.pdf_file) {
                        const pdfFileName = report.pdf_file.split('/').pop();
                        document.getElementById('viewPdfLink').href = normalizePdfPath(report.pdf_file);
                        document.getElementById('downloadPdfLink').href = '/1/capstone/backend/api/download_report.php?file=' + pdfFileName;
                        viewPdfContainer.classList.remove('hidden');
                    } else {
                        viewPdfContainer.classList.add('hidden');
                    }
                    
                    document.getElementById('viewModal').classList.remove('hidden');
                }
            } catch (error) {
                alert('Error loading report');
            }
        }

        async function editReport(id) {
            try {
                const response = await fetch(`/1/capstone/backend/api/reports.php?id=${id}`);
                const data = await response.json();
                
                if (data.success && data.report) {
                    const report = data.report;
                    document.getElementById('editReportId').value = report.id;
                    document.getElementById('editTitle').value = report.title;
                    document.getElementById('editReportType').value = report.report_type;
                    document.getElementById('editDescription').value = report.description || '';
                    
                    // Show/hide month filter and set value
                    const editMonthContainer = document.getElementById('editMonthFilterContainer');
                    const editReportMonth = document.getElementById('editReportMonth');
                    if (report.report_type === 'monthly_bmi') {
                        editMonthContainer.classList.remove('hidden');
                        editReportMonth.required = true;
                        editReportMonth.value = report.data && report.data.report_month ? report.data.report_month : '';
                    } else {
                        editMonthContainer.classList.add('hidden');
                        editReportMonth.required = false;
                        editReportMonth.value = '';
                    }
                    
                    document.getElementById('editModal').classList.remove('hidden');
                }
            } catch (error) {
                alert('Error loading report');
            }
        }

        document.getElementById('editReportForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const id = document.getElementById('editReportId').value;
            const title = document.getElementById('editTitle').value;
            const reportType = document.getElementById('editReportType').value;
            const description = document.getElementById('editDescription').value;
            const reportMonth = document.getElementById('editReportMonth').value;
            
            console.log('Updating report with:', { id, title, reportType, description, reportMonth });
            
            const submitBtn = e.target.querySelector('[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Updating...';
            
            const formData = new FormData();
            formData.append('action', 'update');
            formData.append('id', id);
            formData.append('title', title);
            formData.append('report_type', reportType);
            formData.append('description', description);
            if (reportMonth) {
                formData.append('report_month', reportMonth);
            }
            
            try {
                const response = await fetch('/1/capstone/backend/api/update_report.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Report updated successfully');
                    closeEditModal();
                    loadReports();
                } else {
                    alert('Error: ' + (data.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Update error:', error);
                alert('An error occurred while updating');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Update Report';
            }
        });

        async function deleteReport(id) {
            if (!confirm('Are you sure you want to delete this report?')) return;
            
            try {
                const response = await fetch(`/1/capstone/backend/api/reports.php?id=${id}`, {
                    method: 'DELETE'
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Report deleted successfully');
                    loadReports();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                alert('An error occurred while deleting');
            }
        }

        document.getElementById('reportForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const submitBtn = e.target.querySelector('[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Generating...';
            
            const formData = new FormData(e.target);
            const reportType = formData.get('report_type');
            const reportMonth = formData.get('report_month');
            
            let pdfFile = null;
            
            try {
                // Generate PDF for monthly BMI reports
                if (reportType === 'monthly_bmi' && reportMonth) {
                    submitBtn.textContent = 'Generating PDF...';
                    
                    const pdfFormData = new FormData();
                    pdfFormData.append('report_month', reportMonth);
                    pdfFormData.append('title', formData.get('title'));
                    pdfFormData.append('description', formData.get('description'));
                    
                    const pdfResponse = await fetch('/1/capstone/backend/api/generate_pdf.php', {
                        method: 'POST',
                        body: pdfFormData
                    });
                    
                    if (!pdfResponse.ok) {
                        const errorText = await pdfResponse.text();
                        console.error('PDF Response Error:', errorText);
                        alert('Error generating PDF: ' + errorText.substring(0, 200));
                        return;
                    }
                    
                    const pdfData = await pdfResponse.json();
                    
                    if (!pdfData.success) {
                        alert('Error generating PDF: ' + (pdfData.message || 'Unknown error'));
                        return;
                    }
                    
                    pdfFile = pdfData.pdf_path;
                }
                
                submitBtn.textContent = 'Submitting...';
                
                formData.set('data', JSON.stringify({
                    generated_date: new Date().toISOString(),
                    type: reportType
                }));
                
                if (pdfFile) {
                    formData.append('pdf_file', pdfFile);
                }
                
                const response = await fetch('/1/capstone/backend/api/reports.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Report generated and submitted for approval');
                    closeGenerateModal();
                    loadReports();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('An error occurred while generating the report');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Submit Report';
            }
        });

        document.getElementById('statusFilter').addEventListener('change', loadReports);
        document.getElementById('typeFilter').addEventListener('change', loadReports);
        
        // Show/hide month filter based on report type
        document.getElementById('reportType').addEventListener('change', function() {
            const monthFilterContainer = document.getElementById('monthFilterContainer');
            const reportMonth = document.getElementById('reportMonth');
            
            if (this.value === 'monthly_bmi') {
                monthFilterContainer.classList.remove('hidden');
                reportMonth.required = true;
            } else {
                monthFilterContainer.classList.add('hidden');
                reportMonth.required = false;
                reportMonth.value = '';
            }
        });
        
        // Show/hide month filter in edit modal based on report type
        document.getElementById('editReportType').addEventListener('change', function() {
            const editMonthContainer = document.getElementById('editMonthFilterContainer');
            const editReportMonth = document.getElementById('editReportMonth');
            
            if (this.value === 'monthly_bmi') {
                editMonthContainer.classList.remove('hidden');
                editReportMonth.required = true;
            } else {
                editMonthContainer.classList.add('hidden');
                editReportMonth.required = false;
                editReportMonth.value = '';
            }
        });
        
        loadReports();
    </script>
</body>
</html>
