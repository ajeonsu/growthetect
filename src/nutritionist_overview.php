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
    <title>Nutritionist Dashboard - GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/nutritionist_sidebar.php'; ?>
    
    <main class="md:ml-64 p-8">
        <div class="max-w-7xl mx-auto">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Overview</h1>
                <div class="flex items-center space-x-2">
                    <label for="gradeFilter" class="text-sm font-medium text-gray-700">Grade Level:</label>
                    <select id="gradeFilter" onchange="loadDashboardData()" 
                        class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="">All Grades</option>
                        <option value="0">Kinder</option>
                        <option value="1">Grade 1</option>
                        <option value="2">Grade 2</option>
                        <option value="3">Grade 3</option>
                        <option value="4">Grade 4</option>
                        <option value="5">Grade 5</option>
                        <option value="6">Grade 6</option>
                    </select>
                </div>
            </div>
            
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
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
                            <p class="text-gray-500 text-xs font-medium uppercase">Severely Wasted</p>
                            <p id="severelyWasted" class="text-3xl font-bold text-red-600 mt-2">0</p>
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
                            <p class="text-gray-500 text-xs font-medium uppercase">Wasted</p>
                            <p id="wasted" class="text-3xl font-bold text-orange-600 mt-2">0</p>
                        </div>
                        <div class="bg-orange-100 rounded-full p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-xs font-medium uppercase">Normal</p>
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
                            <p class="text-gray-500 text-xs font-medium uppercase">Overweight</p>
                            <p id="overweight" class="text-3xl font-bold text-yellow-600 mt-2">0</p>
                        </div>
                        <div class="bg-yellow-100 rounded-full p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-md p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-gray-500 text-xs font-medium uppercase">Obese</p>
                            <p id="obese" class="text-3xl font-bold text-purple-600 mt-2">0</p>
                        </div>
                        <div class="bg-purple-100 rounded-full p-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Monthly Records -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-xl font-bold text-gray-800">Monthly BMI Records</h2>
                    <div class="flex items-center space-x-2">
                        <label for="yearFilter" class="text-sm font-medium text-gray-700">Year:</label>
                        <select id="yearFilter" onchange="loadMonthlyRecords()" 
                            class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        </select>
                    </div>
                </div>
                <div id="monthlyRecords" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                    <p class="col-span-full text-gray-500 text-center py-8">Loading monthly records...</p>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Load dashboard data
        async function loadDashboardData() {
            try {
                const selectedGrade = document.getElementById('gradeFilter').value;
                
                // Get all students
                const studentsResponse = await fetch('../backend/api/students.php');
                const studentsData = await studentsResponse.json();
                
                // Filter students by grade if selected
                let filteredStudents = studentsData.success ? studentsData.students : [];
                if (selectedGrade !== '') {
                    filteredStudents = filteredStudents.filter(student => student.grade_level == selectedGrade);
                }
                const totalStudents = filteredStudents.length;
                
                // Get student IDs for filtering BMI records
                const studentIds = new Set(filteredStudents.map(s => s.id));
                
                // Get all BMI records
                const bmiResponse = await fetch('../backend/api/bmi_records.php');
                const bmiData = await bmiResponse.json();
                
                if (bmiData.success) {
                    // Filter BMI records by selected grade students
                    let relevantRecords = bmiData.records;
                    if (selectedGrade !== '') {
                        relevantRecords = relevantRecords.filter(record => studentIds.has(record.student_id));
                    }
                    
                    // Get latest BMI record for each student
                    const latestRecords = {};
                    relevantRecords.forEach(record => {
                        if (!latestRecords[record.student_id] || 
                            new Date(record.measured_at) > new Date(latestRecords[record.student_id].measured_at)) {
                            latestRecords[record.student_id] = record;
                        }
                    });
                    
                    // Count by BMI status
                    const statusCounts = {
                        'Severely Wasted': 0,
                        'Wasted': 0,
                        'Normal': 0,
                        'Overweight': 0,
                        'Obese': 0
                    };
                    
                    Object.values(latestRecords).forEach(record => {
                        if (statusCounts.hasOwnProperty(record.bmi_status)) {
                            statusCounts[record.bmi_status]++;
                        }
                    });
                    
                    // Update UI
                    document.getElementById('totalStudents').textContent = totalStudents;
                    document.getElementById('severelyWasted').textContent = statusCounts['Severely Wasted'];
                    document.getElementById('wasted').textContent = statusCounts['Wasted'];
                    document.getElementById('normal').textContent = statusCounts['Normal'];
                    document.getElementById('overweight').textContent = statusCounts['Overweight'];
                    document.getElementById('obese').textContent = statusCounts['Obese'];
                }
            } catch (error) {
                console.error('Error loading dashboard data:', error);
            }
        }

        // Populate year filter
        function populateYearFilter() {
            const yearFilter = document.getElementById('yearFilter');
            const currentYear = new Date().getFullYear();
            const startYear = 2024;
            
            for (let year = currentYear; year >= startYear; year--) {
                const option = document.createElement('option');
                option.value = year;
                option.textContent = year;
                yearFilter.appendChild(option);
            }
        }

        // Load monthly records
        async function loadMonthlyRecords() {
            const selectedYear = document.getElementById('yearFilter').value;
            
            try {
                const response = await fetch('../backend/api/bmi_records.php');
                const data = await response.json();
                
                if (data.success) {
                    // Group records by month for selected year
                    const monthlyData = {};
                    
                    data.records.forEach(record => {
                        const date = new Date(record.measured_at);
                        const year = date.getFullYear();
                        const month = date.getMonth() + 1;
                        
                        if (year == selectedYear) {
                            const monthKey = String(month).padStart(2, '0');
                            
                            if (!monthlyData[monthKey]) {
                                monthlyData[monthKey] = {
                                    count: 0,
                                    students: new Set()
                                };
                            }
                            
                            monthlyData[monthKey].count++;
                            monthlyData[monthKey].students.add(record.student_id);
                        }
                    });
                    
                    displayMonthlyRecords(monthlyData, selectedYear);
                }
            } catch (error) {
                console.error('Error loading monthly records:', error);
                document.getElementById('monthlyRecords').innerHTML = 
                    '<p class="col-span-full text-gray-500 text-center py-8">Error loading monthly records</p>';
            }
        }

        // Display monthly records
        function displayMonthlyRecords(monthlyData, year) {
            const container = document.getElementById('monthlyRecords');
            const monthNames = [
                'January', 'February', 'March', 'April', 'May', 'June',
                'July', 'August', 'September', 'October', 'November', 'December'
            ];
            
            const colors = [
                'bg-blue-50 border-blue-200 text-blue-800',
                'bg-green-50 border-green-200 text-green-800',
                'bg-purple-50 border-purple-200 text-purple-800',
                'bg-pink-50 border-pink-200 text-pink-800',
                'bg-indigo-50 border-indigo-200 text-indigo-800',
                'bg-yellow-50 border-yellow-200 text-yellow-800',
                'bg-cyan-50 border-cyan-200 text-cyan-800',
                'bg-orange-50 border-orange-200 text-orange-800',
                'bg-red-50 border-red-200 text-red-800',
                'bg-teal-50 border-teal-200 text-teal-800',
                'bg-lime-50 border-lime-200 text-lime-800',
                'bg-amber-50 border-amber-200 text-amber-800'
            ];
            
            container.innerHTML = monthNames.map((monthName, index) => {
                const monthKey = String(index + 1).padStart(2, '0');
                const data = monthlyData[monthKey] || { count: 0, students: new Set() };
                const colorClass = colors[index];
                
                return `
                    <div class="border-2 ${colorClass} rounded-lg p-6 hover:shadow-lg transition-shadow">
                        <div class="flex items-center justify-between mb-3">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span class="text-4xl font-bold">${data.count}</span>
                        </div>
                        <h3 class="text-lg font-semibold mb-2">${monthName} ${year}</h3>
                        <div class="space-y-1 text-sm opacity-75">
                            <p>${data.students.size} unique student${data.students.size !== 1 ? 's' : ''}</p>
                            <p>${data.count} BMI record${data.count !== 1 ? 's' : ''}</p>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Load data on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadDashboardData();
            populateYearFilter();
            loadMonthlyRecords();
        });
    </script>
</body>
</html>
