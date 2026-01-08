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
    <title>Profile - GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
</head>
<body class="bg-gray-100">
    <?php include __DIR__ . '/includes/admin_sidebar.php'; ?>
    
    <main class="md:ml-64 p-8">
        <div class="max-w-4xl mx-auto">
            <h1 class="text-3xl font-bold text-gray-800 mb-8">My Profile</h1>
            
            <div class="bg-white rounded-lg shadow-md p-8">
                <div class="text-center mb-8 pb-6 border-b border-gray-200">
                    <h2 id="profileName" class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h2>
                    <p class="text-gray-500 mt-1">Administrator</p>
                </div>

                <form id="profileForm" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">First Name</label>
                            <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                        
                        <div>
                            <label for="middle_name" class="block text-sm font-medium text-gray-700 mb-2">Middle Name</label>
                            <input type="text" id="middle_name" name="middle_name" value="<?php echo htmlspecialchars($user['middle_name']); ?>"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">Last Name</label>
                            <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                        </div>
                    </div>

                    <div class="pt-6 mt-4 border-t border-gray-200">
                        <button type="button" onclick="openChangePasswordModal()" 
                            class="text-green-600 hover:text-green-700 font-medium text-sm flex items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path>
                            </svg>
                            Change Password
                        </button>
                    </div>

                    <div id="successMessage" class="hidden bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg"></div>
                    <div id="errorMessage" class="hidden bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg"></div>

                    <div class="flex justify-end gap-4 pt-8 mt-4">
                        <button type="button" onclick="location.reload()" 
                            class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                            Cancel
                        </button>
                        <button type="submit" 
                            class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Change Password Modal -->
    <div id="changePasswordModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-xl p-8 max-w-md w-full mx-4">
            <h3 class="text-2xl font-bold text-gray-800 mb-6">Change Password</h3>
            
            <form id="changePasswordForm" class="space-y-4">
                <div>
                    <label for="currentPassword" class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                    <input type="password" id="currentPassword" name="current_password" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
                
                <div>
                    <label for="newPassword" class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                    <input type="password" id="newPassword" name="new_password" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>
                
                <div>
                    <label for="confirmPassword" class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                    <input type="password" id="confirmPassword" name="confirm_password" required
                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500">
                </div>

                <div id="passwordError" class="hidden text-red-600 text-sm"></div>

                <div class="flex justify-end gap-4 pt-6">
                    <button type="button" onclick="closeChangePasswordModal()" 
                        class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" 
                        class="px-6 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Store original values to detect changes
        const originalValues = {
            first_name: document.getElementById('first_name').value,
            middle_name: document.getElementById('middle_name').value,
            last_name: document.getElementById('last_name').value,
            email: document.getElementById('email').value
        };

        // Update profile
        document.getElementById('profileForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const successDiv = document.getElementById('successMessage');
            const errorDiv = document.getElementById('errorMessage');
            
            successDiv.classList.add('hidden');
            errorDiv.classList.add('hidden');
            
            // Check if any field has been changed
            const hasChanges = 
                formData.get('first_name') !== originalValues.first_name ||
                formData.get('middle_name') !== originalValues.middle_name ||
                formData.get('last_name') !== originalValues.last_name ||
                formData.get('email') !== originalValues.email;
            
            if (!hasChanges) {
                errorDiv.textContent = 'Please update some information to proceed';
                errorDiv.classList.remove('hidden');
                return;
            }
            
            try {
                const response = await fetch('../backend/api/update_profile.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successDiv.textContent = data.message;
                    successDiv.classList.remove('hidden');
                    
                    // Update profile name display
                    const firstName = document.getElementById('first_name').value;
                    const lastName = document.getElementById('last_name').value;
                    document.getElementById('profileName').textContent = firstName + ' ' + lastName;
                    
                    // Update original values after successful save
                    originalValues.first_name = firstName;
                    originalValues.middle_name = document.getElementById('middle_name').value;
                    originalValues.last_name = lastName;
                    originalValues.email = document.getElementById('email').value;
                } else {
                    errorDiv.textContent = data.message;
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            }
        });

        // Change password modal
        function openChangePasswordModal() {
            document.getElementById('changePasswordModal').classList.remove('hidden');
        }

        function closeChangePasswordModal() {
            document.getElementById('changePasswordModal').classList.add('hidden');
            document.getElementById('changePasswordForm').reset();
            document.getElementById('passwordError').classList.add('hidden');
        }

        // Change password
        document.getElementById('changePasswordForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const passwordError = document.getElementById('passwordError');
            
            passwordError.classList.add('hidden');
            
            // Validate passwords match
            if (formData.get('new_password') !== formData.get('confirm_password')) {
                passwordError.textContent = 'New passwords do not match';
                passwordError.classList.remove('hidden');
                return;
            }
            
            try {
                const response = await fetch('../backend/api/change_password.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert(data.message);
                    closeChangePasswordModal();
                } else {
                    passwordError.textContent = data.message;
                    passwordError.classList.remove('hidden');
                }
            } catch (error) {
                passwordError.textContent = 'An error occurred. Please try again.';
                passwordError.classList.remove('hidden');
            }
        });

        // Close modal on outside click
        document.getElementById('changePasswordModal').addEventListener('click', (e) => {
            if (e.target.id === 'changePasswordModal') {
                closeChangePasswordModal();
            }
        });
    </script>
</body>
</html>
