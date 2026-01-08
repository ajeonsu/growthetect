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
    <title>Monthly Record - GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/nutritionist_sidebar.php'; ?>
    
    <main class="md:ml-64 p-8">
        <div class="max-w-7xl mx-auto">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">Monthly BMI Record</h1>
            
            <!-- Generate Report Form -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Generate Monthly Report</h2>
                
                <form id="reportForm" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="reportMonth" class="block text-sm font-medium text-gray-700 mb-1">Select Month *</label>
                            <input type="month" id="reportMonth" name="month" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                        
                        <div>
                            <label for="reportTitle" class="block text-sm font-medium text-gray-700 mb-1">Report Title *</label>
                            <input type="text" id="reportTitle" name="title" required placeholder="e.g., Monthly BMI Assessment Report"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>
                    
                    <div>
                        <label for="reportDescription" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                        <textarea id="reportDescription" name="description" rows="3" placeholder="Add any notes or descriptions for this report..."
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                    </div>

                    <div id="formError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg"></div>
                    <div id="formSuccess" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg"></div>

                    <button type="submit" id="generateBtn"
                        class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Generate Report
                    </button>
                </form>
            </div>

            <!-- Monthly Statistics -->
            <div class="bg-white rounded-lg shadow-md p-6 mb-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Select Month to View Statistics</h2>
                
                <div class="flex items-center space-x-4 mb-6">
                    <input type="month" id="statsMonth" 
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    <button onclick="loadMonthlyStats()" 
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700 transition">
                        Load Statistics
                    </button>
                </div>

                <div id="statsContainer" class="hidden">
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
                        <div class="bg-blue-50 rounded-lg p-4">
                            <p class="text-sm text-gray-600 mb-1">Total Students</p>
                            <p id="totalStudents" class="text-3xl font-bold text-blue-600">0</p>
                        </div>
                        <div class="bg-red-50 rounded-lg p-4">
                            <p class="text-sm text-gray-600 mb-1">Severely Wasted</p>
                            <p id="severelyWasted" class="text-3xl font-bold text-red-600">0</p>
                        </div>
                        <div class="bg-orange-50 rounded-lg p-4">
                            <p class="text-sm text-gray-600 mb-1">Wasted</p>
                            <p id="wasted" class="text-3xl font-bold text-orange-600">0</p>
                        </div>
                        <div class="bg-green-50 rounded-lg p-4">
                            <p class="text-sm text-gray-600 mb-1">Normal</p>
                            <p id="normal" class="text-3xl font-bold text-green-600">0</p>
                        </div>
                        <div class="bg-yellow-50 rounded-lg p-4">
                            <p class="text-sm text-gray-600 mb-1">Overweight/Obese</p>
                            <p id="overweight" class="text-3xl font-bold text-yellow-600">0</p>
                        </div>
                    </div>

                    <!-- Records Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">LRN</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Grade</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Age</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Weight</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Height</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">BMI</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                </tr>
                            </thead>
                            <tbody id="recordsTableBody" class="bg-white divide-y divide-gray-200">
                                <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">No records found</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Set default month to current month or URL parameter
        const urlParams = new URLSearchParams(window.location.search);
        const monthParam = urlParams.get('month');
        const today = new Date();
        const currentMonth = monthParam || today.toISOString().slice(0, 7);
        document.getElementById('reportMonth').value = currentMonth;
        document.getElementById('statsMonth').value = currentMonth;
        
        // Auto-load stats if month parameter is present
        if (monthParam) {
            setTimeout(() => loadMonthlyStats(), 500);
        }

        // Generate report
        document.getElementById('reportForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('report_type', 'monthly_bmi');
            
            const errorDiv = document.getElementById('formError');
            const successDiv = document.getElementById('formSuccess');
            const generateBtn = document.getElementById('generateBtn');
            
            errorDiv.classList.add('hidden');
            successDiv.classList.add('hidden');
            
            generateBtn.disabled = true;
            generateBtn.innerHTML = '<svg class="animate-spin w-5 h-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Generating...';
            
            try {
                const response = await fetch('../backend/api/generate_pdf.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successDiv.innerHTML = `
                        <p class="font-medium mb-2">${data.message}</p>
                        <div class="flex space-x-2">
                            <a href="${data.pdf_path}" target="_blank" class="text-green-700 hover:text-green-800 font-medium underline">View Report</a>
                            <span class="text-gray-400">•</span>
                            <a href="${data.pdf_path}" download class="text-green-700 hover:text-green-800 font-medium underline">Download Report</a>
                        </div>
                    `;
                    successDiv.classList.remove('hidden');
                    document.getElementById('reportForm').reset();
                    document.getElementById('reportMonth').value = currentMonth;
                } else {
                    errorDiv.textContent = data.message || 'Failed to generate report';
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            } finally {
                generateBtn.disabled = false;
                generateBtn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg> Generate Report';
            }
        });

        // Load monthly statistics
        async function loadMonthlyStats() {
            const month = document.getElementById('statsMonth').value;
            if (!month) {
                alert('Please select a month');
                return;
            }
            
            const startDate = month + '-01';
            const endDate = new Date(month + '-01');
            endDate.setMonth(endDate.getMonth() + 1);
            endDate.setDate(0);
            const endDateStr = endDate.toISOString().split('T')[0];
            
            try {
                const response = await fetch(`../backend/api/bmi_records.php?date=${startDate}`);
                const data = await response.json();
                
                if (data.success) {
                    const records = data.records.filter(r => {
                        const recordDate = r.measured_at.split(' ')[0];
                        return recordDate >= startDate && recordDate <= endDateStr;
                    });
                    
                    // Get latest record per student
                    const latestRecords = {};
                    records.forEach(record => {
                        if (!latestRecords[record.student_id] || 
                            record.measured_at > latestRecords[record.student_id].measured_at) {
                            latestRecords[record.student_id] = record;
                        }
                    });
                    
                    const monthlyRecords = Object.values(latestRecords);
                    
                    // Calculate statistics
                    const stats = {
                        total: monthlyRecords.length,
                        severelyWasted: 0,
                        wasted: 0,
                        normal: 0,
                        overweight: 0
                    };
                    
                    monthlyRecords.forEach(record => {
                        if (record.bmi_status === 'Severely Wasted') stats.severelyWasted++;
                        else if (record.bmi_status === 'Wasted') stats.wasted++;
                        else if (record.bmi_status === 'Normal') stats.normal++;
                        else if (record.bmi_status === 'Overweight' || record.bmi_status === 'Obese') stats.overweight++;
                    });
                    
                    // Update UI
                    document.getElementById('totalStudents').textContent = stats.total;
                    document.getElementById('severelyWasted').textContent = stats.severelyWasted;
                    document.getElementById('wasted').textContent = stats.wasted;
                    document.getElementById('normal').textContent = stats.normal;
                    document.getElementById('overweight').textContent = stats.overweight;
                    
                    displayMonthlyRecords(monthlyRecords);
                    document.getElementById('statsContainer').classList.remove('hidden');
                }
            } catch (error) {
                alert('Error loading monthly statistics');
                console.error(error);
            }
        }

        // Display monthly records
        function displayMonthlyRecords(records) {
            const tbody = document.getElementById('recordsTableBody');
            
            if (records.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">No records found for this month</td></tr>';
                return;
            }
            
            tbody.innerHTML = records.map(record => {
                const statusColor = getStatusColor(record.bmi_status);
                const date = new Date(record.measured_at).toLocaleDateString();
                
                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-900">${record.lrn}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">${record.first_name} ${record.last_name}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">Grade ${record.grade_level}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${record.age}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${parseFloat(record.weight).toFixed(1)} kg</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${parseFloat(record.height).toFixed(1)} cm</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${parseFloat(record.bmi).toFixed(2)}</td>
                        <td class="px-4 py-3 text-sm">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full ${statusColor}">
                                ${record.bmi_status}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">${date}</td>
                    </tr>
                `;
            }).join('');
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
    </script>
</body>
</html>
