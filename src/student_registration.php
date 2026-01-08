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
    <title>Student Registration - GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/nutritionist_sidebar.php'; ?>
    
    <main class="md:ml-64 p-8">
        <div class="max-w-7xl mx-auto">
            <div class="flex justify-between items-center mb-8">
                <h1 class="text-3xl font-bold text-gray-800">Student Registration</h1>
                <button onclick="openAddStudentModal()" 
                    class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Student
                </button>
            </div>

            <!-- Search and Filters -->
            <div class="bg-white rounded-lg shadow p-6 mb-6">
                <div class="flex flex-wrap gap-4 items-end">
                    <div class="flex-1 min-w-[200px]">
                        <label class="block text-gray-700 text-sm font-medium mb-2">Search Name or LRN</label>
                        <input type="text" id="searchInput" placeholder="Search by name or LRN..." 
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
                    
                    <div class="flex-1 min-w-[150px]">
                        <label class="block text-gray-700 text-sm font-medium mb-2">Gender</label>
                        <select id="genderFilter" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="">All</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Students Table -->
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-green-600 text-white">
                            <tr>
                                <th class="px-4 py-3 text-left">LRN</th>
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Gender</th>
                                <th class="px-4 py-3 text-left">Age</th>
                                <th class="px-4 py-3 text-left">Grade</th>
                                <th class="px-4 py-3 text-left">Section</th>
                                <th class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="studentsTableBody" class="bg-white divide-y divide-gray-200">
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Loading students...</td></tr>
                        </tbody>
                    </table>
                </div>
                <!-- Pagination -->
                <div id="pagination" class="px-6 py-4 border-t border-gray-200 flex items-center justify-between">
                    <div class="text-sm text-gray-700">
                        Showing <span id="showingStart">0</span> to <span id="showingEnd">0</span> of <span id="totalRecords">0</span> students
                    </div>
                    <div class="flex gap-2" id="paginationButtons">
                        <!-- Pagination buttons will be inserted here -->
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Add/Edit Student Modal -->
    <div id="studentModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 overflow-y-auto">
        <div class="bg-white rounded-lg shadow-xl p-8 max-w-3xl w-full mx-4 my-8">
            <h3 id="modalTitle" class="text-2xl font-bold text-gray-800 mb-6">Add Student</h3>
            
            <form id="studentForm" class="space-y-4">
                <input type="hidden" id="studentId" name="id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="lrn" class="block text-sm font-medium text-gray-700 mb-1">LRN *</label>
                        <input type="text" id="lrn" name="lrn" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div>
                        <label for="birthdate" class="block text-sm font-medium text-gray-700 mb-1">Birthdate *</label>
                        <input type="date" id="birthdate" name="birthdate" required onchange="calculateAge()"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div>
                        <label for="firstName" class="block text-sm font-medium text-gray-700 mb-1">First Name *</label>
                        <input type="text" id="firstName" name="first_name" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div>
                        <label for="middleName" class="block text-sm font-medium text-gray-700 mb-1">Middle Name</label>
                        <input type="text" id="middleName" name="middle_name"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div>
                        <label for="lastName" class="block text-sm font-medium text-gray-700 mb-1">Last Name *</label>
                        <input type="text" id="lastName" name="last_name" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div>
                        <label for="age" class="block text-sm font-medium text-gray-700 mb-1">Age</label>
                        <input type="number" id="age" name="age" readonly
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg bg-gray-50">
                    </div>
                    
                    <div>
                        <label for="gender" class="block text-sm font-medium text-gray-700 mb-1">Gender *</label>
                        <select id="gender" name="gender" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="gradeLevel" class="block text-sm font-medium text-gray-700 mb-1">Grade Level *</label>
                        <select id="gradeLevel" name="grade_level" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                            <option value="">Select Grade</option>
                            <option value="0">Kinder</option>
                            <option value="1">Grade 1</option>
                            <option value="2">Grade 2</option>
                            <option value="3">Grade 3</option>
                            <option value="4">Grade 4</option>
                            <option value="5">Grade 5</option>
                            <option value="6">Grade 6</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="section" class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                        <input type="text" id="section" name="section"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                    
                    <div>
                        <label for="contactNumber" class="block text-sm font-medium text-gray-700 mb-1">Contact Number</label>
                        <input type="tel" id="contactNumber" name="contact_number"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                    </div>
                </div>
                
                <div>
                    <label for="address" class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                    <textarea id="address" name="address" rows="2"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500"></textarea>
                </div>
                
                <div>
                    <label for="parentGuardian" class="block text-sm font-medium text-gray-700 mb-1">Parent/Guardian Name</label>
                    <input type="text" id="parentGuardian" name="parent_guardian"
                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <div id="formError" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg text-sm"></div>

                <div class="flex justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeStudentModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Save Student
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let students = [];
        let editingStudentId = null;
        let currentPage = 1;
        const itemsPerPage = 15;

        // Load students
        async function loadStudents() {
            const search = document.getElementById('searchInput').value;
            const grade = document.getElementById('gradeFilter').value;
            const gender = document.getElementById('genderFilter').value;
            
            const params = new URLSearchParams();
            if (search) params.append('search', search);
            if (grade) params.append('grade', grade);
            if (gender) params.append('gender', gender);
            
            try {
                const response = await fetch(`../backend/api/students.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    students = data.students;
                    currentPage = 1;
                    displayStudents();
                }
            } catch (error) {
                console.error('Error loading students:', error);
            }
        }

        // Display students in table
        function displayStudents() {
            const tbody = document.getElementById('studentsTableBody');
            
            if (students.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No students found</td></tr>';
                document.getElementById('pagination').style.display = 'none';
                return;
            }
            
            document.getElementById('pagination').style.display = 'flex';
            
            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = startIndex + itemsPerPage;
            const paginatedStudents = students.slice(startIndex, endIndex);
            
            tbody.innerHTML = paginatedStudents.map(student => `
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-3">${student.lrn}</td>
                    <td class="px-4 py-3">
                        ${student.first_name} ${student.middle_name || ''} ${student.last_name}
                    </td>
                    <td class="px-4 py-3">${student.gender}</td>
                    <td class="px-4 py-3">${student.age || '-'}</td>
                    <td class="px-4 py-3">Grade ${student.grade_level}</td>
                    <td class="px-4 py-3">${student.section || '-'}</td>
                    <td class="px-4 py-3">
                        <button onclick="editStudent(${student.id})" 
                            class="bg-blue-600 text-white px-3 py-1 rounded text-sm hover:bg-blue-700">Edit</button>
                        <button onclick="deleteStudent(${student.id})" 
                            class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700 ml-2">Delete</button>
                    </td>
                </tr>
            `).join('');
            
            renderPagination();
        }
        
        function renderPagination() {
            const totalPages = Math.ceil(students.length / itemsPerPage);
            const startRecord = students.length === 0 ? 0 : (currentPage - 1) * itemsPerPage + 1;
            const endRecord = Math.min(currentPage * itemsPerPage, students.length);
            
            document.getElementById('showingStart').textContent = startRecord;
            document.getElementById('showingEnd').textContent = endRecord;
            document.getElementById('totalRecords').textContent = students.length;
            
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
                    displayStudents();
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
                        displayStudents();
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
                    displayStudents();
                }
            };
            paginationButtons.appendChild(nextBtn);
        }

        // Open modal for adding student
        function openAddStudentModal() {
            editingStudentId = null;
            document.getElementById('modalTitle').textContent = 'Add Student';
            document.getElementById('studentForm').reset();
            document.getElementById('studentId').value = '';
            document.getElementById('studentModal').classList.remove('hidden');
        }

        // Close modal
        function closeStudentModal() {
            document.getElementById('studentModal').classList.add('hidden');
            document.getElementById('formError').classList.add('hidden');
        }

        // Calculate age from birthdate
        function calculateAge() {
            const birthdate = new Date(document.getElementById('birthdate').value);
            const today = new Date();
            let age = today.getFullYear() - birthdate.getFullYear();
            const monthDiff = today.getMonth() - birthdate.getMonth();
            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < birthdate.getDate())) {
                age--;
            }
            document.getElementById('age').value = age;
        }

        // Edit student
        function editStudent(id) {
            const student = students.find(s => s.id == id);
            if (!student) return;
            
            editingStudentId = id;
            document.getElementById('modalTitle').textContent = 'Edit Student';
            document.getElementById('studentId').value = student.id;
            document.getElementById('lrn').value = student.lrn;
            document.getElementById('firstName').value = student.first_name;
            document.getElementById('middleName').value = student.middle_name || '';
            document.getElementById('lastName').value = student.last_name;
            document.getElementById('birthdate').value = student.birthdate;
            document.getElementById('age').value = student.age;
            document.getElementById('gender').value = student.gender;
            document.getElementById('gradeLevel').value = student.grade_level;
            document.getElementById('section').value = student.section || '';
            document.getElementById('address').value = student.address || '';
            document.getElementById('parentGuardian').value = student.parent_guardian || '';
            document.getElementById('contactNumber').value = student.contact_number || '';
            
            document.getElementById('studentModal').classList.remove('hidden');
        }

        // Delete student
        async function deleteStudent(id) {
            if (!confirm('Are you sure you want to delete this student?')) return;
            
            try {
                const response = await fetch(`../backend/api/students.php?id=${id}`, {
                    method: 'DELETE'
                });
                const data = await response.json();
                
                if (data.success) {
                    alert(data.message);
                    loadStudents();
                } else {
                    alert(data.message);
                }
            } catch (error) {
                alert('Error deleting student');
            }
        }

        // Submit form
        document.getElementById('studentForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const errorDiv = document.getElementById('formError');
            errorDiv.classList.add('hidden');
            
            try {
                const method = editingStudentId ? 'PUT' : 'POST';
                const url = '../backend/api/students.php';
                
                let response;
                if (method === 'PUT') {
                    const params = new URLSearchParams(formData);
                    response = await fetch(url, {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: params
                    });
                } else {
                    response = await fetch(url, {
                        method: 'POST',
                        body: formData
                    });
                }
                
                const data = await response.json();
                
                if (data.success) {
                    alert(data.message);
                    closeStudentModal();
                    loadStudents();
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            }
        });

        // Load students on page load
        document.addEventListener('DOMContentLoaded', loadStudents);

        // Search on input
        document.getElementById('searchInput').addEventListener('input', () => {
            clearTimeout(window.searchTimeout);
            window.searchTimeout = setTimeout(loadStudents, 500);
        });
        
        // Auto-filter on grade change
        document.getElementById('gradeFilter').addEventListener('change', loadStudents);
        
        // Auto-filter on gender change
        document.getElementById('genderFilter').addEventListener('change', loadStudents);
    </script>
</body>
</html>
