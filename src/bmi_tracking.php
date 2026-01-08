<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Check if user is logged in and is a nutritionist
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'nutritionist') {
    header('Location: login.php');
    exit;
}

$user = [
    'id' => $_SESSION['user_id'],
    'name' => $_SESSION['user_name'],
    'email' => $_SESSION['user_email'],
    'role' => $_SESSION['user_role']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BMI Tracking - GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/nutritionist_sidebar.php'; ?>
    
    <main class="md:ml-64 p-8">
        <div class="max-w-7xl mx-auto">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">BMI Tracking</h1>
                <button onclick="openRecordBMIModal()" 
                    class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Record BMI
                </button>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="flex flex-wrap gap-4 items-end">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-gray-700 text-sm font-medium mb-2">Date</label>
                        <input type="date" id="dateFilter" 
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-gray-700 text-sm font-medium mb-2">Search Student</label>
                        <input type="text" id="searchInput" placeholder="Search student..." 
                            class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div class="flex-1 min-w-[150px]">
                        <label class="block text-gray-700 text-sm font-medium mb-2">Grade Level</label>
                        <select id="gradeFilter" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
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
                        <select id="statusFilter" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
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

            <!-- BMI Records Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-green-600 text-white">
                            <tr>
                                <th class="px-4 py-3 text-left">Date</th>
                                <th class="px-4 py-3 text-left">Student</th>
                                <th class="px-4 py-3 text-left">Grade</th>
                                <th class="px-4 py-3 text-left">Age</th>
                                <th class="px-4 py-3 text-left">Weight (kg)</th>
                                <th class="px-4 py-3 text-left">Height (cm)</th>
                                <th class="px-4 py-3 text-left">BMI</th>
                                <th class="px-4 py-3 text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody id="bmiTableBody" class="bg-white divide-y divide-gray-200">
                            <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">Loading BMI records...</td></tr>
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
    </main>

    <!-- Record BMI Modal -->
    <div id="bmiModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl p-8 max-w-2xl w-full mx-4">
            <h3 class="text-2xl font-bold text-gray-800 mb-6">Record BMI Measurement</h3>
            
            <form id="bmiForm" class="space-y-4">
                <div>
                    <label for="studentSelect" class="block text-sm font-medium text-gray-700 mb-1">Select Student *</label>
                    <select id="studentSelect" name="student_id" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="">Choose a student...</option>
                    </select>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="weight" class="block text-sm font-medium text-gray-700 mb-1">Weight (kg) *</label>
                        <input type="number" id="weight" name="weight" step="0.1" required oninput="calculateBMI()"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div>
                        <label for="height" class="block text-sm font-medium text-gray-700 mb-1">Height (cm) *</label>
                        <input type="number" id="height" name="height" step="0.1" required oninput="calculateBMI()"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                </div>
                
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-600">Calculated BMI</p>
                            <p id="calculatedBMI" class="text-2xl font-bold text-gray-800">-</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-600">Status</p>
                            <p id="bmiStatus" class="text-2xl font-bold">-</p>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="source" value="manual">

                <div id="bmiError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm"></div>

                <div class="flex justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeBMIModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Save Record
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let students = [];
        let bmiRecords = [];
        let currentPage = 1;
        const itemsPerPage = 15;

        // Load students for dropdown
        async function loadStudents() {
            try {
                const response = await fetch('../backend/api/students.php');
                const data = await response.json();
                
                if (data.success) {
                    students = data.students;
                    const select = document.getElementById('studentSelect');
                    select.innerHTML = '<option value="">Choose a student...</option>' +
                        students.map(s => `<option value="${s.id}">${s.first_name} ${s.last_name} (Grade ${s.grade_level})</option>`).join('');
                }
            } catch (error) {
                console.error('Error loading students:', error);
            }
        }

        // Load BMI records
        async function loadBMIRecords() {
            const search = document.getElementById('searchInput').value;
            const date = document.getElementById('dateFilter').value;
            const grade = document.getElementById('gradeFilter').value;
            const status = document.getElementById('statusFilter').value;
            
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            if (date) params.append('date', date);
            if (grade) params.append('grade', grade);
            if (status) params.append('status', status);
            
            try {
                const response = await fetch(`../backend/api/bmi_records.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    bmiRecords = data.records;
                    currentPage = 1;
                    displayBMIRecords();
                }
            } catch (error) {
                console.error('Error loading BMI records:', error);
            }
        }

        // Display BMI records
        function displayBMIRecords() {
            const tbody = document.getElementById('bmiTableBody');
            
            if (bmiRecords.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No BMI records found</td></tr>';
                document.getElementById('pagination').style.display = 'none';
                return;
            }
            
            document.getElementById('pagination').style.display = 'flex';
            
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const paginatedRecords = bmiRecords.slice(startIndex, endIndex);
            
            tbody.innerHTML = paginatedRecords.map(record => {
                const statusColor = getStatusColor(record.bmi_status);
                const date = new Date(record.measured_at).toLocaleDateString();
                
                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">${date}</td>
                        <td class="px-4 py-3">
                            ${record.first_name} ${record.last_name}
                        </td>
                        <td class="px-4 py-3">Grade ${record.grade_level}</td>
                        <td class="px-4 py-3">${record.age}</td>
                        <td class="px-4 py-3">${parseFloat(record.weight).toFixed(1)}</td>
                        <td class="px-4 py-3">${parseFloat(record.height).toFixed(1)}</td>
                        <td class="px-4 py-3">${parseFloat(record.bmi).toFixed(2)}</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs font-semibold rounded ${statusColor}">
                                ${record.bmi_status}
                            </span>
                        </td>
                    </tr>
                `;
            }).join('');
            
            renderPagination();
        }
        
        function renderPagination() {
            const totalPages = Math.ceil(bmiRecords.length / itemsPerPage);
            const startRecord = bmiRecords.length === 0 ? 0 : (currentPage - 1) * itemsPerPage + 1;
            const endRecord = Math.min(currentPage * itemsPerPage, bmiRecords.length);
            
            document.getElementById('showingStart').textContent = startRecord;
            document.getElementById('showingEnd').textContent = endRecord;
            document.getElementById('totalRecords').textContent = bmiRecords.length;
            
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
                    displayBMIRecords();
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
                        displayBMIRecords();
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
                    displayBMIRecords();
                }
            };
            paginationButtons.appendChild(nextBtn);
        }

        // Get status color
        function getStatusColor(status) {
            const colors = {
                'Severely Wasted': 'bg-red-100 text-red-800',
                'Wasted': 'bg-orange-100 text-orange-800',
                'Normal': 'bg-green-100 text-green-800',
                'Overweight': 'bg-yellow-100 text-yellow-800',
                'Obese': 'bg-red-100 text-red-800'
            };
            return colors[status] || 'bg-gray-100 text-gray-800';
        }

        // Open BMI modal
        function openRecordBMIModal() {
            document.getElementById('bmiForm').reset();
            document.getElementById('calculatedBMI').textContent = '-';
            document.getElementById('bmiStatus').textContent = '-';
            document.getElementById('bmiModal').classList.remove('hidden');
            if (students.length === 0) loadStudents();
        }

        // Close BMI modal
        function closeBMIModal() {
            document.getElementById('bmiModal').classList.add('hidden');
            document.getElementById('bmiError').classList.add('hidden');
        }

        // Calculate BMI
        function calculateBMI() {
            const weight = parseFloat(document.getElementById('weight').value);
            const height = parseFloat(document.getElementById('height').value);
            
            if (weight && height) {
                const bmi = weight / Math.pow(height / 100, 2);
                document.getElementById('calculatedBMI').textContent = bmi.toFixed(2);
                
                let status = 'Normal';
                let statusColor = 'text-green-600';
                
                if (bmi < 16) {
                    status = 'Severely Wasted';
                    statusColor = 'text-red-600';
                } else if (bmi < 18.5) {
                    status = 'Wasted';
                    statusColor = 'text-orange-600';
                } else if (bmi < 25) {
                    status = 'Normal';
                    statusColor = 'text-green-600';
                } else if (bmi < 30) {
                    status = 'Overweight';
                    statusColor = 'text-yellow-600';
                } else {
                    status = 'Obese';
                    statusColor = 'text-red-600';
                }
                
                const statusEl = document.getElementById('bmiStatus');
                statusEl.textContent = status;
                statusEl.className = `text-2xl font-bold ${statusColor}`;
            }
        }

        // Submit BMI form
        document.getElementById('bmiForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const errorDiv = document.getElementById('bmiError');
            errorDiv.classList.add('hidden');
            
            try {
                const response = await fetch('../backend/api/bmi_records.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('BMI recorded successfully');
                    closeBMIModal();
                    loadBMIRecords();
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            }
        });

        // Load BMI records on page load
        document.addEventListener('DOMContentLoaded', loadBMIRecords);

        // Search on input
        document.getElementById('searchInput').addEventListener('input', () => {
            clearTimeout(window.searchTimeout);
            window.searchTimeout = setTimeout(loadBMIRecords, 500);
        });
        
        // Auto-filter on date change
        document.getElementById('dateFilter').addEventListener('change', loadBMIRecords);
        
        // Auto-filter on grade change
        document.getElementById('gradeFilter').addEventListener('change', loadBMIRecords);
        
        // Auto-filter on status change
        document.getElementById('statusFilter').addEventListener('change', loadBMIRecords);
    </script>
</body>
</html>
