<?php
/*
 * Feeding Program Management
 * 
 * This module automatically enrolls students with poor BMI status in feeding programs:
 * 
 * - When a new feeding program is created, students with "Severely Wasted" or "Wasted" 
 *   BMI status are automatically enrolled as beneficiaries
 * - A pending report is automatically created and submitted for approval
 * - Eligible students are highlighted in red when manually adding additional beneficiaries
 * - An alert shows the total number of students needing nutritional support
 * - The system uses the most recent BMI measurement for each student
 */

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
    <title>Feeding Program - GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
    <style>
        /* Style for priority students in dropdown */
        select optgroup[label*="PRIORITY"] {
            font-weight: bold;
            color: #991b1b;
            background-color: #fee2e2;
        }
        
        select optgroup[label*="PRIORITY"] option {
            background-color: #fee2e2 !important;
            font-weight: bold;
            color: #991b1b;
            padding: 8px;
        }
        
        select optgroup[label*="Other"] {
            color: #374151;
        }
        
        select option.severely-wasted {
            background-color: #fee2e2 !important;
            color: #991b1b !important;
            font-weight: bold;
        }
        
        select option.wasted {
            background-color: #fef3c7 !important;
            color: #92400e !important;
            font-weight: bold;
        }
        
        /* Make optgroup labels more visible */
        select optgroup {
            font-weight: bold;
            font-size: 0.875rem;
            padding: 4px 0;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/nutritionist_sidebar.php'; ?>
    
    <main class="md:ml-64 p-8">
        <div class="max-w-7xl mx-auto">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Feeding Programs</h1>
                <button onclick="openCreateProgramModal()" 
                    class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Create Program
                </button>
            </div>

            <!-- Alert for students needing feeding support -->
            <div id="needsSupportAlert" class="hidden mb-6 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg">
                <div class="flex items-start">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-red-600 mr-3 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div class="flex-1">
                        <h3 class="font-bold text-red-800">Students Need Feeding Support</h3>
                        <p id="needsSupportText" class="text-red-700 text-sm mt-1"></p>
                        <p class="text-red-600 text-xs mt-2">These students have "Severely Wasted" or "Wasted" BMI status and should be enrolled in feeding programs for nutritional support.</p>
                    </div>
                </div>
            </div>

            <!-- Programs List -->
            <div id="programsList" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                <div class="col-span-full text-center py-8 text-gray-500">Loading programs...</div>
            </div>
        </div>
    </main>

    <!-- Create Program Modal -->
    <div id="programModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl p-8 max-w-2xl w-full mx-4">
            <h3 class="text-2xl font-bold text-gray-800 mb-6">Create Feeding Program</h3>
            
            <form id="programForm" class="space-y-4">
                <div>
                    <label for="programName" class="block text-sm font-medium text-gray-700 mb-1">Program Name *</label>
                    <input type="text" id="programName" name="name" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
                
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea id="description" name="description" rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="startDate" class="block text-sm font-medium text-gray-700 mb-1">Start Date *</label>
                        <input type="date" id="startDate" name="start_date" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div>
                        <label for="endDate" class="block text-sm font-medium text-gray-700 mb-1">End Date *</label>
                        <input type="date" id="endDate" name="end_date" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                </div>

                <div id="programError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm"></div>

                <div class="flex justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeProgramModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Create Program
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Beneficiary Modal -->
    <div id="beneficiaryModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl p-8 max-w-2xl w-full mx-4">
            <h3 class="text-2xl font-bold text-gray-800 mb-6">Add Beneficiary</h3>
            
            <div id="eligibleStudentsInfo" class="mb-4 p-4 bg-red-50 border-l-4 border-red-500 rounded-lg hidden">
                <div class="flex items-start">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-red-600 mr-3 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div class="flex-1">
                        <p class="font-bold text-red-800 text-base mb-1">⚠️ Priority Students Available</p>
                        <p id="eligibleStudentsCount" class="text-red-700 text-sm font-semibold mb-2"></p>
                        <div class="bg-white p-2 rounded border border-red-200">
                            <p class="text-red-800 text-xs font-medium mb-1">📋 Look for students with these indicators in the dropdown:</p>
                            <ul class="text-red-700 text-xs space-y-1 ml-4">
                                <li>🔴 <strong>Severely Wasted</strong> - Highest priority</li>
                                <li>🟠 <strong>Wasted</strong> - High priority</li>
                            </ul>
                            <p class="text-red-600 text-xs mt-2 italic">Priority students appear at the top of the list in a separate group.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <form id="beneficiaryForm" class="space-y-4">
                <input type="hidden" id="beneficiaryProgramId" name="program_id">
                
                <div>
                    <label for="beneficiaryStudent" class="block text-sm font-medium text-gray-700 mb-1">Select Student *</label>
                    <select id="beneficiaryStudent" name="student_id" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        <option value="">Choose a student...</option>
                    </select>
                    <p class="text-xs text-gray-500 mt-1">⚠️ Priority students (highlighted in red) need immediate feeding support</p>
                </div>
                
                <div>
                    <label for="enrollmentDate" class="block text-sm font-medium text-gray-700 mb-1">Enrollment Date *</label>
                    <input type="date" id="enrollmentDate" name="enrollment_date" required
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <div id="beneficiaryError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm"></div>

                <div class="flex justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeBeneficiaryModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Add Beneficiary
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Beneficiaries Modal -->
    <div id="viewBeneficiariesModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 overflow-y-auto">
        <div class="bg-white rounded-lg shadow-xl p-8 max-w-6xl w-full mx-4 my-8">
            <div class="flex justify-between items-center mb-6">
                <h3 id="beneficiariesTitle" class="text-2xl font-bold text-gray-800">Program Beneficiaries</h3>
                <button onclick="closeViewBeneficiariesModal()" class="text-gray-500 hover:text-gray-700">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">LRN</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Grade</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Age</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Enrolled</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">BMI at Enrollment</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Current BMI</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Attendance</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="beneficiariesTableBody" class="bg-white divide-y divide-gray-200">
                        <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">Loading...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let programs = [];
        let students = [];
        let eligibleStudents = [];
        let enrolledStudents = []; // Students already enrolled in current program
        let currentProgramId = null;

        // Load programs
        async function loadPrograms() {
            try {
                const response = await fetch('../backend/api/feeding_program.php?type=programs');
                const data = await response.json();
                
                if (data.success) {
                    programs = data.programs;
                    displayPrograms();
                    // Update eligible count after loading programs
                    loadOverallEligibleCount();
                }
            } catch (error) {
                console.error('Error loading programs:', error);
            }
        }

        // Display programs
        function displayPrograms() {
            const container = document.getElementById('programsList');
            
            if (programs.length === 0) {
                container.innerHTML = '<div class="col-span-full text-center py-8 text-gray-500">No programs found. Create your first program!</div>';
                return;
            }
            
            console.log('Displaying programs:', programs.length);
            container.innerHTML = programs.map(program => {
                const startDate = new Date(program.start_date).toLocaleDateString();
                const endDate = new Date(program.end_date).toLocaleDateString();
                const statusColor = program.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800';
                // Escape program name for use in onclick attribute
                const escapedProgramName = (program.name || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                
                return `
                    <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-shadow p-6">
                        <div class="flex justify-between items-start mb-4">
                            <h3 class="text-xl font-bold text-gray-800">${program.name}</h3>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold ${statusColor}">
                                ${program.status}
                            </span>
                        </div>
                        
                        <p class="text-gray-600 text-sm mb-4">${program.description || 'No description'}</p>
                        
                        <div class="space-y-2 text-sm text-gray-600 mb-4">
                            <div class="flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                ${startDate} - ${endDate}
                            </div>
                            <div class="flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                                ${program.total_beneficiaries} Beneficiaries
                            </div>
                        </div>
                        
                        <div class="space-y-2 mt-4">
                            <div class="flex gap-2">
                                <button onclick="viewBeneficiaries(${program.id})" 
                                    class="flex-1 bg-blue-600 text-white px-3 py-2 rounded-lg hover:bg-blue-700 transition text-sm font-medium">
                                    View
                                </button>
                                <button onclick="openAddBeneficiaryModal(${program.id})" 
                                    class="flex-1 bg-green-600 text-white px-3 py-2 rounded-lg hover:bg-green-700 transition text-sm font-medium">
                                    Add Student
                                </button>
                            </div>
                            <button onclick="generateReport(${program.id}, '${escapedProgramName}', '${program.start_date}', '${program.end_date}')" 
                                style="width: 100%; background-color: #9333ea; color: white; padding: 0.625rem 1rem; border-radius: 0.5rem; font-weight: 600; font-size: 0.875rem; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: none; cursor: pointer; margin-top: 0.5rem;"
                                class="w-full bg-purple-600 text-white px-4 py-2.5 rounded-lg hover:bg-purple-700 transition text-sm font-semibold shadow-md"
                                onmouseover="this.style.backgroundColor='#7e22ce'" 
                                onmouseout="this.style.backgroundColor='#9333ea'">
                                📄 Generate Report
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        // Load students with BMI status
        async function loadStudents() {
            try {
                const [studentsResponse, bmiResponse] = await Promise.all([
                    fetch('../backend/api/students.php'),
                    fetch('../backend/api/bmi_records.php')
                ]);
                
                const studentsData = await studentsResponse.json();
                const bmiData = await bmiResponse.json();
                
                if (studentsData.success) {
                    students = studentsData.students;
                    
                    // Get latest BMI status for each student
                    if (bmiData.success && bmiData.records) {
                        const latestBMI = {};
                        bmiData.records.forEach(record => {
                            const studentId = record.student_id;
                            if (!latestBMI[studentId] || 
                                new Date(record.measured_at) > new Date(latestBMI[studentId].measured_at)) {
                                latestBMI[studentId] = record;
                            }
                        });
                        
                        // Add BMI status to students
                        students = students.map(student => {
                            const bmiRecord = latestBMI[student.id];
                            return {
                                ...student,
                                bmi_status: bmiRecord ? bmiRecord.bmi_status : null,
                                isPriority: bmiRecord && (bmiRecord.bmi_status === 'Severely Wasted' || bmiRecord.bmi_status === 'Wasted')
                            };
                        });
                    }
                    
                    updateStudentDropdowns();
                }
            } catch (error) {
                console.error('Error loading students:', error);
            }
        }

        // Update student dropdowns
        function updateStudentDropdowns() {
            const select = document.getElementById('beneficiaryStudent');
            
            // Get enrolled student IDs - the API returns student_id field
            const enrolledIds = new Set();
            enrolledStudents.forEach(s => {
                // The API returns student_id from the beneficiaries query
                const studentId = s.student_id;
                if (studentId) {
                    enrolledIds.add(parseInt(studentId));
                }
            });
            
            // Filter out already enrolled students
            const availableStudents = students.filter(s => {
                return !enrolledIds.has(parseInt(s.id));
            });
            
            // Separate priority students from regular students based on BMI status
            const priorityStudents = [];
            const regularStudents = [];
            
            availableStudents.forEach(s => {
                const isPriority = s.isPriority || (s.bmi_status === 'Severely Wasted' || s.bmi_status === 'Wasted');
                
                if (isPriority) {
                    // Sort priority students: Severely Wasted first, then Wasted
                    const priority = s.bmi_status === 'Severely Wasted' ? 1 : 2;
                    priorityStudents.push({ student: s, priority });
                } else {
                    regularStudents.push({ student: s });
                }
            });
            
            // Sort priority students by status (Severely Wasted first)
            priorityStudents.sort((a, b) => a.priority - b.priority);
            
            // Build dropdown HTML
            let html = '<option value="">Choose a student...</option>';
            
            // Add priority students section if any exist
            if (priorityStudents.length > 0) {
                html += '<optgroup label="⚠️ PRIORITY STUDENTS (Need Feeding Support)">';
                priorityStudents.forEach(item => {
                    const s = item.student;
                    const status = s.bmi_status || 'Unknown';
                    const statusIcon = status === 'Severely Wasted' ? '🔴' : '🟠';
                    const statusClass = status === 'Severely Wasted' ? 'severely-wasted' : 'wasted';
                    html += `<option value="${s.id}" class="${statusClass}" style="background-color: #fee2e2; font-weight: bold; color: #991b1b;">
                        ${statusIcon} ${s.first_name} ${s.last_name} (Grade ${s.grade_level}) - ${status}
                    </option>`;
                });
                html += '</optgroup>';
            }
            
            // Add regular students section
            if (regularStudents.length > 0) {
                html += '<optgroup label="Other Students">';
                regularStudents.forEach(item => {
                    const s = item.student;
                    html += `<option value="${s.id}">${s.first_name} ${s.last_name} (Grade ${s.grade_level})</option>`;
                });
                html += '</optgroup>';
            }
            
            // Show message if all students are enrolled
            if (availableStudents.length === 0) {
                html += '<option value="" disabled>All students are already enrolled in this program</option>';
            }
            
            select.innerHTML = html;
        }
        
        // Load eligible students (for counting and info display)
        async function loadEligibleStudents(programId) {
            try {
                const response = await fetch(`../backend/api/feeding_program.php?type=eligible_students&program_id=${programId}`);
                const data = await response.json();
                
                if (data.success) {
                    eligibleStudents = data.eligible_students;
                    
                    // Count priority students from available students (excluding enrolled)
                    const enrolledIds = new Set();
                    enrolledStudents.forEach(s => {
                        const studentId = s.student_id;
                        if (studentId) {
                            enrolledIds.add(parseInt(studentId));
                        }
                    });
                    const availableStudents = students.filter(s => !enrolledIds.has(parseInt(s.id)));
                    const priorityStudents = availableStudents.filter(s => s.isPriority);
                    const severelyWasted = priorityStudents.filter(s => s.bmi_status === 'Severely Wasted').length;
                    const wasted = priorityStudents.filter(s => s.bmi_status === 'Wasted').length;
                    
                    // Update dropdown with current student data
                    updateStudentDropdowns();
                    
                    // Show eligible students info
                    const infoDiv = document.getElementById('eligibleStudentsInfo');
                    const countDiv = document.getElementById('eligibleStudentsCount');
                    
                    if (priorityStudents.length > 0) {
                        countDiv.textContent = `${priorityStudents.length} students need feeding support: ${severelyWasted} Severely Wasted, ${wasted} Wasted`;
                        infoDiv.classList.remove('hidden');
                    } else {
                        infoDiv.classList.add('hidden');
                    }
                }
            } catch (error) {
                console.error('Error loading eligible students:', error);
            }
        }
        
        // Open create program modal
        function openCreateProgramModal() {
            document.getElementById('programForm').reset();
            document.getElementById('startDate').value = new Date().toISOString().split('T')[0];
            document.getElementById('programModal').classList.remove('hidden');
        }

        // Close program modal
        function closeProgramModal() {
            document.getElementById('programModal').classList.add('hidden');
            document.getElementById('programError').classList.add('hidden');
        }

        // Load enrolled students for current program
        async function loadEnrolledStudents(programId) {
            try {
                const response = await fetch(`../backend/api/feeding_program.php?type=beneficiaries&program_id=${programId}`);
                const data = await response.json();
                
                if (data.success) {
                    enrolledStudents = data.beneficiaries || [];
                    // Update dropdown if it exists (modal is open)
                    if (document.getElementById('beneficiaryStudent')) {
                        updateStudentDropdowns();
                    }
                    return enrolledStudents;
                }
            } catch (error) {
                console.error('Error loading enrolled students:', error);
            }
            return [];
        }

        // Open add beneficiary modal
        async function openAddBeneficiaryModal(programId) {
            currentProgramId = programId;
            document.getElementById('beneficiaryProgramId').value = programId;
            document.getElementById('enrollmentDate').value = new Date().toISOString().split('T')[0];
            document.getElementById('beneficiaryModal').classList.remove('hidden');
            
            // Load enrolled students first to filter them out
            await loadEnrolledStudents(programId);
            
            // Load students with BMI status if not already loaded
            if (students.length === 0 || !students[0].hasOwnProperty('bmi_status')) {
                await loadStudents();
            }
            
            // Update dropdown and show eligible students info
            updateStudentDropdowns();
            loadEligibleStudents(programId);
        }

        // Close beneficiary modal
        function closeBeneficiaryModal() {
            document.getElementById('beneficiaryModal').classList.add('hidden');
            document.getElementById('beneficiaryError').classList.add('hidden');
        }

        // Generate report for a feeding program
        async function generateReport(programId, programName, startDate, endDate) {
            if (!confirm(`Generate report for "${programName}"? This will create a pending report that will be sent for approval.`)) {
                return;
            }
            
            try {
                // Step 1: Generate the report PDF/HTML
                const formData = new FormData();
                formData.append('program_id', programId);
                formData.append('date_from', startDate);
                formData.append('date_to', endDate);
                formData.append('title', `Feeding Program: ${programName}`);
                formData.append('description', `Feeding program report for ${programName} covering the period from ${new Date(startDate).toLocaleDateString()} to ${new Date(endDate).toLocaleDateString()}.`);
                
                const generateResponse = await fetch('../backend/api/generate_feeding_report.php', {
                    method: 'POST',
                    body: formData
                });
                
                const generateData = await generateResponse.json();
                
                if (!generateData.success) {
                    alert('Failed to generate report: ' + (generateData.message || 'Unknown error'));
                    return;
                }
                
                // Step 2: Create report entry in reports table
                const reportFormData = new FormData();
                reportFormData.append('action', 'generate');
                reportFormData.append('title', `Feeding Program: ${programName}`);
                reportFormData.append('report_type', 'feeding_program');
                reportFormData.append('description', `Feeding program report for ${programName} covering the period from ${new Date(startDate).toLocaleDateString()} to ${new Date(endDate).toLocaleDateString()}.`);
                reportFormData.append('pdf_file', generateData.pdf_path);
                reportFormData.append('data', JSON.stringify({
                    program_id: programId,
                    program_name: programName,
                    start_date: startDate,
                    end_date: endDate,
                    created_date: new Date().toISOString()
                }));
                
                const reportResponse = await fetch('../backend/api/reports.php', {
                    method: 'POST',
                    body: reportFormData
                });
                
                const reportData = await reportResponse.json();
                
                if (reportData.success) {
                    alert('Report generated successfully! It has been submitted as pending and will appear in the Reports page.');
                } else {
                    alert('Report generated but failed to save: ' + (reportData.message || 'Unknown error'));
                }
            } catch (error) {
                console.error('Error generating report:', error);
                alert('An error occurred while generating the report. Please try again.');
            }
        }

        // View beneficiaries
        async function viewBeneficiaries(programId) {
            currentProgramId = programId;
            const program = programs.find(p => p.id == programId);
            
            document.getElementById('beneficiariesTitle').textContent = `${program.name} - Beneficiaries`;
            document.getElementById('viewBeneficiariesModal').classList.remove('hidden');
            
            try {
                const response = await fetch(`../backend/api/feeding_program.php?type=beneficiaries&program_id=${programId}`);
                const data = await response.json();
                
                if (data.success) {
                    displayBeneficiaries(data.beneficiaries);
                }
            } catch (error) {
                console.error('Error loading beneficiaries:', error);
            }
        }

        // Display beneficiaries
        function displayBeneficiaries(beneficiaries) {
            const tbody = document.getElementById('beneficiariesTableBody');
            
            if (beneficiaries.length === 0) {
                tbody.innerHTML = '<tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">No beneficiaries added yet</td></tr>';
                return;
            }
            
            // Helper function to get BMI status color class
            function getBMIStatusClass(status) {
                if (!status) return '';
                const statusLower = status.toLowerCase();
                if (statusLower.includes('severely') || statusLower.includes('wasted')) {
                    return 'bg-red-100 text-red-800';
                } else if (statusLower.includes('overweight') || statusLower.includes('obese')) {
                    return 'bg-orange-100 text-orange-800';
                } else if (statusLower === 'normal') {
                    return 'bg-green-100 text-green-800';
                }
                return 'bg-gray-100 text-gray-800';
            }
            
            tbody.innerHTML = beneficiaries.map(b => {
                const enrollDate = new Date(b.enrollment_date).toLocaleDateString();
                // Make sure we get the beneficiary_id - it should be explicitly set in the query
                const beneficiaryId = b.beneficiary_id;
                const studentName = `${b.first_name || ''} ${b.last_name || ''}`.trim().replace(/'/g, "\\'").replace(/"/g, '&quot;');
                
                // Format BMI at enrollment display
                const bmiAtEnrollmentValue = b.bmi_at_enrollment ? parseFloat(b.bmi_at_enrollment).toFixed(1) : 'N/A';
                const bmiStatusAtEnrollment = b.bmi_status_at_enrollment || 'No Data';
                const bmiStatusAtEnrollmentClass = getBMIStatusClass(b.bmi_status_at_enrollment);
                const bmiAtEnrollmentDisplay = b.bmi_at_enrollment ? 
                    `<div class="flex flex-col">
                        <span class="font-semibold">${bmiAtEnrollmentValue}</span>
                        <span class="px-2 py-0.5 rounded text-xs ${bmiStatusAtEnrollmentClass}">${bmiStatusAtEnrollment}</span>
                    </div>` : 
                    '<span class="text-gray-400">No BMI data</span>';
                
                // Format current BMI display
                const bmiValue = b.bmi ? parseFloat(b.bmi).toFixed(1) : 'N/A';
                const bmiStatus = b.bmi_status || 'No Data';
                const bmiStatusClass = getBMIStatusClass(b.bmi_status);
                const bmiDisplay = b.bmi ? 
                    `<div class="flex flex-col">
                        <span class="font-semibold">${bmiValue}</span>
                        <span class="px-2 py-0.5 rounded text-xs ${bmiStatusClass}">${bmiStatus}</span>
                    </div>` : 
                    '<span class="text-gray-400">No BMI data</span>';
                
                // Debug: log if beneficiary_id is missing
                if (!beneficiaryId) {
                    console.error('Missing beneficiary_id for beneficiary:', b);
                }
                
                return `
                    <tr class="hover:bg-gray-50" data-beneficiary-id="${beneficiaryId}">
                        <td class="px-4 py-3 text-sm text-gray-900">${b.lrn || ''}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">${b.first_name || ''} ${b.last_name || ''}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">Grade ${b.grade_level || ''}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${b.age || ''}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${enrollDate}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${bmiAtEnrollmentDisplay}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${bmiDisplay}</td>
                        <td class="px-4 py-3 text-sm text-gray-900">${b.attendance_rate || 0}%</td>
                        <td class="px-4 py-3 text-sm">
                            <button onclick="removeBeneficiary(${beneficiaryId}, '${studentName}')" 
                                class="bg-red-600 text-white px-3 py-1 rounded-lg hover:bg-red-700 transition text-xs font-medium"
                                ${!beneficiaryId ? 'disabled title="Invalid ID"' : ''}>
                                Remove
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }
        
        // Remove beneficiary from program
        async function removeBeneficiary(beneficiaryId, studentName) {
            if (!confirm(`Are you sure you want to remove ${studentName} from this feeding program? This will also delete their attendance records.`)) {
                return;
            }
            
            // Validate beneficiary ID
            if (!beneficiaryId || beneficiaryId === 'undefined' || beneficiaryId === 'null') {
                alert('Error: Invalid beneficiary ID. Please refresh the page and try again.');
                console.error('Invalid beneficiary ID:', beneficiaryId);
                return;
            }
            
            try {
                const formData = new FormData();
                formData.append('action', 'remove_beneficiary');
                formData.append('beneficiary_id', beneficiaryId);
                
                console.log('Removing beneficiary with ID:', beneficiaryId);
                
                const response = await fetch('../backend/api/feeding_program.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                console.log('Remove response:', data);
                
                if (data.success) {
                    alert('Student removed from program successfully');
                    // Reload beneficiaries list immediately
                    if (currentProgramId) {
                        // Force reload by fetching fresh data
                        const refreshResponse = await fetch(`../backend/api/feeding_program.php?type=beneficiaries&program_id=${currentProgramId}`);
                        const refreshData = await refreshResponse.json();
                        if (refreshData.success) {
                            displayBeneficiaries(refreshData.beneficiaries);
                        } else {
                            console.error('Failed to refresh beneficiaries:', refreshData);
                        }
                    }
                    // Reload programs to update beneficiary count
                    await loadPrograms();
                    // Wait a moment for backend to fully process the removal, then reload eligible count
                    // We need to wait longer to ensure the database transaction is committed
                    setTimeout(async () => {
                        console.log('Refreshing eligible count after removal (first attempt)...');
                        await loadOverallEligibleCount();
                    }, 500);
                    // Also try again after a longer delay to ensure data is fully updated
                    setTimeout(async () => {
                        console.log('Refreshing eligible count after removal (second attempt)...');
                        await loadOverallEligibleCount();
                    }, 1500);
                } else {
                    alert('Error: ' + (data.message || 'Failed to remove student'));
                    console.error('Remove failed:', data);
                }
            } catch (error) {
                console.error('Error removing beneficiary:', error);
                alert('An error occurred. Please try again. Check the console for details.');
            }
        }

        // Close view beneficiaries modal
        function closeViewBeneficiariesModal() {
            document.getElementById('viewBeneficiariesModal').classList.add('hidden');
        }

        // Submit program form
        document.getElementById('programForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'create_program');
            
            const errorDiv = document.getElementById('programError');
            errorDiv.classList.add('hidden');
            
            try {
                const response = await fetch('../backend/api/feeding_program.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Program created successfully');
                    closeProgramModal();
                    await loadPrograms();
                    // Reload eligible count to update the warning alert
                    loadOverallEligibleCount();
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            }
        });

        // Submit beneficiary form
        document.getElementById('beneficiaryForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            formData.append('action', 'add_beneficiary');
            
            const errorDiv = document.getElementById('beneficiaryError');
            errorDiv.classList.add('hidden');
            
            try {
                const response = await fetch('../backend/api/feeding_program.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Beneficiary added successfully');
                    // Reload enrolled students to update the dropdown
                    if (currentProgramId) {
                        await loadEnrolledStudents(currentProgramId);
                    }
                    closeBeneficiaryModal();
                    await loadPrograms();
                    // Reload eligible count to update the warning alert
                    loadOverallEligibleCount();
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            }
        });

        // Load overall eligible students count
        async function loadOverallEligibleCount() {
            try {
                console.log('loadOverallEligibleCount: Starting...');
                
                // Get all enrolled student IDs from ALL programs (with cache busting)
                const enrolledResponse = await fetch(`../backend/api/feeding_program.php?type=all_enrolled_students&_t=${Date.now()}`, {
                    cache: 'no-store',
                    headers: {
                        'Cache-Control': 'no-cache, no-store, must-revalidate',
                        'Pragma': 'no-cache'
                    }
                });
                const enrolledData = await enrolledResponse.json();
                
                const enrolledStudentIds = new Set();
                if (enrolledData.success && enrolledData.enrolled_student_ids) {
                    enrolledData.enrolled_student_ids.forEach(id => {
                        enrolledStudentIds.add(parseInt(id));
                    });
                }
                console.log('loadOverallEligibleCount: Enrolled student IDs (all programs):', Array.from(enrolledStudentIds));
                
                // Load students with BMI status if not already loaded (same as modal uses)
                if (students.length === 0 || !students[0].hasOwnProperty('bmi_status')) {
                    await loadStudents();
                }
                
                // Filter students: not enrolled in ANY program AND have priority status (Severely Wasted or Wasted)
                const availableStudents = students.filter(s => !enrolledStudentIds.has(parseInt(s.id)));
                const priorityStudents = availableStudents.filter(s => s.isPriority === true);
                
                const severelyWasted = priorityStudents.filter(s => s.bmi_status === 'Severely Wasted').length;
                const wasted = priorityStudents.filter(s => s.bmi_status === 'Wasted').length;
                const totalEligible = priorityStudents.length;
                
                console.log('loadOverallEligibleCount: Results:', {
                    totalStudents: students.length,
                    enrolledCount: enrolledStudentIds.size,
                    availableCount: availableStudents.length,
                    priorityCount: priorityStudents.length,
                    severelyWasted,
                    wasted,
                    totalEligible
                });
                
                const alertDiv = document.getElementById('needsSupportAlert');
                const textDiv = document.getElementById('needsSupportText');
                
                if (!alertDiv || !textDiv) {
                    console.error('loadOverallEligibleCount: Alert elements not found!');
                    return;
                }
                
                // Show alert if there are unenrolled students with poor BMI status
                if (totalEligible > 0) {
                    textDiv.textContent = `${totalEligible} students currently have poor BMI status: ${severelyWasted} Severely Wasted and ${wasted} Wasted. Consider enrolling them in feeding programs.`;
                    alertDiv.classList.remove('hidden');
                    alertDiv.style.display = 'block';
                    console.log('loadOverallEligibleCount: ✓ Alert SHOWN');
                } else {
                    // Hide alert if all students with poor BMI are already enrolled
                    alertDiv.classList.add('hidden');
                    alertDiv.style.display = 'none';
                    console.log('loadOverallEligibleCount: ✗ Alert HIDDEN - all at-risk students are enrolled');
                }
            } catch (error) {
                console.error('Error loading eligible count:', error);
                // On error, hide the alert to avoid confusion
                const alertDiv = document.getElementById('needsSupportAlert');
                if (alertDiv) {
                    alertDiv.classList.add('hidden');
                }
            }
        }

        // Load programs on page load
        document.addEventListener('DOMContentLoaded', () => {
            loadPrograms();
            loadStudents();
            loadOverallEligibleCount();
        });
    </script>
</body>
</html>
