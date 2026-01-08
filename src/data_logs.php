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
    <title>Data Logs | GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
</head>
<body class="bg-gray-50">
    
    <?php include 'includes/nutritionist_sidebar.php'; ?>

    <div class="md:ml-64 p-6 transition-all duration-300">
        
        <!-- Page Header -->
        <div class="mb-6">
            <h1 class="text-3xl font-bold text-gray-800">Data Logs</h1>
            <p class="text-gray-600">View all BMI records and measurements</p>
        </div>

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <div class="flex flex-wrap gap-4 items-end">
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-gray-700 text-sm font-medium mb-2">Date</label>
                    <input type="date" id="filterDate" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-gray-700 text-sm font-medium mb-2">Search Name</label>
                    <input type="text" id="filterName" placeholder="Enter name..." class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-gray-700 text-sm font-medium mb-2">Gender</label>
                    <select id="filterGender" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="">All</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[150px]">
                    <label class="block text-gray-700 text-sm font-medium mb-2">Grade Level</label>
                    <select id="filterGrade" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="">All</option>
                        <option value="0">Kinder</option>
                        <option value="1">Grade 1</option>
                        <option value="2">Grade 2</option>
                        <option value="3">Grade 3</option>
                        <option value="4">Grade 4</option>
                        <option value="5">Grade 5</option>
                        <option value="6">Grade 6</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-gray-700 text-sm font-medium mb-2">BMI Status</label>
                    <select id="filterStatus" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="">All</option>
                        <option value="Severely Wasted">Severely Wasted</option>
                        <option value="Wasted">Wasted</option>
                        <option value="Normal">Normal</option>
                        <option value="Overweight">Overweight</option>
                        <option value="Obese">Obese</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Data Table -->
        <div class="bg-white rounded-lg shadow overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-green-600 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left">LRN No.</th>
                            <th class="px-4 py-3 text-left">Name</th>
                            <th class="px-4 py-3 text-left">Age</th>
                            <th class="px-4 py-3 text-left">Gender</th>
                            <th class="px-4 py-3 text-left">Grade Level</th>
                            <th class="px-4 py-3 text-left">Weight (kg)</th>
                            <th class="px-4 py-3 text-left">Height (cm)</th>
                            <th class="px-4 py-3 text-left">BMI</th>
                            <th class="px-4 py-3 text-left">BMI Status</th>
                            <th class="px-4 py-3 text-left">Date</th>
                            <th class="px-4 py-3 text-left">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="dataLogsTable">
                        <tr>
                            <td colspan="11" class="px-4 py-8 text-center text-gray-500">Loading...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <!-- Pagination -->
            <div id="pagination" class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
                <div class="text-sm text-gray-700">
                    Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalRecords">0</span> records
                </div>
                <div class="flex gap-2" id="paginationButtons">
                    <!-- Pagination buttons will be inserted here -->
                </div>
            </div>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="viewModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-6 w-full max-w-2xl mx-4">
            <h3 class="text-xl font-bold mb-4">Student BMI Details</h3>
            <div id="modalContent" class="space-y-4">
                <!-- Content will be loaded here -->
            </div>
            <div class="mt-6">
                <button onclick="closeViewModal()" class="px-6 py-2 rounded-lg" style="background-color: #4b5563; color: white;">Close</button>
            </div>
        </div>
    </div>

    <script>
        let currentFilters = {};
        let allRecords = [];
        let currentPage = 1;
        const itemsPerPage = 15;

        async function loadDataLogs(filters = {}) {
            try {
                const params = new URLSearchParams();
                if (filters.date) params.append('date', filters.date);
                if (filters.name) params.append('search', filters.name);
                if (filters.gender) params.append('gender', filters.gender);
                if (filters.grade) params.append('grade', filters.grade);
                if (filters.status) params.append('status', filters.status);

                const response = await fetch(`/1/capstone/backend/api/bmi_records.php?${params.toString()}`);
                
                if (response.status === 401) {
                    window.location.href = '/1/capstone/src/login.php';
                    return;
                }
                
                const data = await response.json();
                
                const tbody = document.getElementById('dataLogsTable');
                
                if (data.success && data.records.length > 0) {
                    allRecords = data.records;
                    currentPage = 1;
                    displayRecords();
                } else {
                    tbody.innerHTML = '<tr><td colspan="11" class="px-4 py-8 text-center text-gray-500">No records found</td></tr>';
                    document.getElementById('pagination').style.display = 'none';
                }
            } catch (error) {
                console.error('Error loading data logs:', error);
                document.getElementById('dataLogsTable').innerHTML = '<tr><td colspan="11" class="px-4 py-8 text-center text-red-500">Error loading data</td></tr>';
            }
        }
        
        function displayRecords() {
            const tbody = document.getElementById('dataLogsTable');
            
            if (allRecords.length === 0) {
                tbody.innerHTML = '<tr><td colspan="11" class="px-4 py-8 text-center text-gray-500">No records found</td></tr>';
                document.getElementById('pagination').style.display = 'none';
                return;
            }
            
            document.getElementById('pagination').style.display = 'flex';
            
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const paginatedRecords = allRecords.slice(startIndex, endIndex);
            
            tbody.innerHTML = paginatedRecords.map(record => {
                        const statusClass = getBMIStatusClass(record.bmi_status);
                        return `
                            <tr class="border-b hover:bg-gray-50">
                                <td class="px-4 py-3">${record.lrn}</td>
                                <td class="px-4 py-3">${record.first_name} ${record.last_name}</td>
                                <td class="px-4 py-3">${record.age}</td>
                                <td class="px-4 py-3">${record.gender}</td>
                                <td class="px-4 py-3">Grade ${record.grade_level}</td>
                                <td class="px-4 py-3">${record.weight}</td>
                                <td class="px-4 py-3">${record.height}</td>
                                <td class="px-4 py-3">${record.bmi}</td>
                                <td class="px-4 py-3">
                                    <span class="px-2 py-1 rounded text-sm font-medium ${statusClass}">
                                        ${record.bmi_status}
                                    </span>
                                </td>
                                <td class="px-4 py-3">${new Date(record.measured_at).toLocaleDateString()}</td>
                                <td class="px-4 py-3">
                                    <button onclick="viewDetails(${record.student_id})" class="bg-green-600 text-white px-3 py-1 rounded text-sm hover:bg-green-700">
                                        View
                                    </button>
                                </td>
                            </tr>
                        `;
                    }).join('');
            
            renderPagination();
        }
        
        function renderPagination() {
            const totalPages = Math.ceil(allRecords.length / itemsPerPage);
            const startRecord = allRecords.length === 0 ? 0 : (currentPage - 1) * itemsPerPage + 1;
            const endRecord = Math.min(currentPage * itemsPerPage, allRecords.length);
            
            document.getElementById('showingStart').textContent = startRecord;
            document.getElementById('showingEnd').textContent = endRecord;
            document.getElementById('totalRecords').textContent = allRecords.length;
            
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
                    displayRecords();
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
                        displayRecords();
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
                    displayRecords();
                }
            };
            paginationButtons.appendChild(nextBtn);
        }

        function getBMIStatusClass(status) {
            const statusClasses = {
                'Severely Wasted': 'bg-red-100 text-red-800',
                'Wasted': 'bg-yellow-100 text-yellow-800',
                'Normal': 'bg-green-100 text-green-800',
                'Overweight': 'bg-orange-100 text-orange-800',
                'Obese': 'bg-red-100 text-red-800'
            };
            return statusClasses[status] || 'bg-gray-100 text-gray-800';
        }

        function applyFilters() {
            currentFilters = {
                date: document.getElementById('filterDate').value,
                name: document.getElementById('filterName').value,
                gender: document.getElementById('filterGender').value,
                grade: document.getElementById('filterGrade').value,
                status: document.getElementById('filterStatus').value
            };
            loadDataLogs(currentFilters);
        }

        async function viewDetails(studentId) {
            try {
                const response = await fetch(`/1/capstone/backend/api/bmi_records.php?student_id=${studentId}`);
                
                if (response.status === 401) {
                    window.location.href = '/1/capstone/src/login.php';
                    return;
                }
                
                const data = await response.json();
                
                if (data.success && data.records.length > 0) {
                    const student = data.records[0];
                    const modalContent = document.getElementById('modalContent');
                    
                    modalContent.innerHTML = `
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">LRN</p>
                                <p class="font-semibold">${student.lrn}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Name</p>
                                <p class="font-semibold">${student.first_name} ${student.middle_name || ''} ${student.last_name}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Age</p>
                                <p class="font-semibold">${student.age} years old</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Gender</p>
                                <p class="font-semibold">${student.gender}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Grade Level</p>
                                <p class="font-semibold">Grade ${student.grade_level}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Section</p>
                                <p class="font-semibold">${student.section || 'N/A'}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Parent/Guardian</p>
                                <p class="font-semibold">${student.parent_guardian || 'N/A'}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Contact Number</p>
                                <p class="font-semibold">${student.contact_number || 'N/A'}</p>
                            </div>
                        </div>
                        <div class="mt-6">
                            <h4 class="font-bold text-lg mb-3">BMI History</h4>
                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-100">
                                        <tr>
                                            <th class="px-3 py-2 text-left">Date</th>
                                            <th class="px-3 py-2 text-left">Weight</th>
                                            <th class="px-3 py-2 text-left">Height</th>
                                            <th class="px-3 py-2 text-left">BMI</th>
                                            <th class="px-3 py-2 text-left">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${data.records.map(record => `
                                            <tr class="border-b">
                                                <td class="px-3 py-2">${new Date(record.measured_at).toLocaleDateString()}</td>
                                                <td class="px-3 py-2">${record.weight} kg</td>
                                                <td class="px-3 py-2">${record.height} cm</td>
                                                <td class="px-3 py-2">${record.bmi}</td>
                                                <td class="px-3 py-2">
                                                    <span class="px-2 py-1 rounded text-xs ${getBMIStatusClass(record.bmi_status)}">
                                                        ${record.bmi_status}
                                                    </span>
                                                </td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('viewModal').classList.remove('hidden');
                }
            } catch (error) {
                console.error('Error loading student details:', error);
                alert('Error loading student details');
            }
        }

        function closeViewModal() {
            document.getElementById('viewModal').classList.add('hidden');
        }

        // Auto-filter on date change
        document.getElementById('filterDate').addEventListener('change', applyFilters);
        
        // Auto-filter on name search
        document.getElementById('filterName').addEventListener('input', () => {
            clearTimeout(window.searchTimeout);
            window.searchTimeout = setTimeout(applyFilters, 500);
        });
        
        // Auto-filter on gender change
        document.getElementById('filterGender').addEventListener('change', applyFilters);
        
        // Auto-filter on grade change
        document.getElementById('filterGrade').addEventListener('change', applyFilters);
        
        // Auto-filter on status change
        document.getElementById('filterStatus').addEventListener('change', applyFilters);
        
        // Load data on page load
        loadDataLogs();
    </script>
</body>
</html>
