<?php
session_start();
// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? '';
    if ($role === 'nutritionist') {
        header('Location: nutritionist_dashboard.php');
    } elseif ($role === 'administrator') {
        header('Location: Admin_dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - GROWTHetect</title>
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
    <style>
        .gradient-bg {
            background: linear-gradient(180deg, #111827 0%, #38495fff 50%, #374151 100%);
        }
        .signup-card {
            background: transparent;
            backdrop-filter: none;
            border: none;
        }
        .input-wrapper {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .input-field, .select-field {
            background: transparent;
            border: none;
            border-bottom: 2px solid rgba(74, 222, 128, 0.5);
            color: #f9fafb;
            transition: all 0.3s ease;
            padding: 0.75rem 2.5rem 0.75rem 0;
            width: 100%;
        }
        .input-field:focus, .select-field:focus {
            border-bottom-color: #4ade80;
            box-shadow: none;
            outline: none;
        }
        .input-field::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        .select-field {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='rgba(74, 222, 128, 0.7)'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.5rem center;
            background-size: 1.5em 1.5em;
            padding-right: 2.5rem;
        }
        .select-field option {
            background-color: #1f2937;
            color: #f9fafb;
        }
        .input-field:-webkit-autofill,
        .input-field:-webkit-autofill:hover,
        .input-field:-webkit-autofill:focus,
        .input-field:-webkit-autofill:active {
            -webkit-background-clip: text;
            -webkit-text-fill-color: #f9fafb;
            transition: background-color 5000s ease-in-out 0s;
            box-shadow: inset 0 0 20px 20px transparent;
            background-color: transparent !important;
        }
        .input-icon {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(74, 222, 128, 0.7);
        }
        .btn-signup {
            background: rgba(14, 236, 95, 1);
            color: white;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-signup:hover {
            background: rgba(200, 180, 255, 0.5);
            transform: translateY(-2px);
        }
        .user-avatar {
            width: 90px;
            height: 90px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 2rem;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        .user-avatar svg {
            width: 45px;
            height: 45px;
            color: #4ade80;
        }
        .growth-text {
            color: #4ade80;
        }
        .back-to-login {
            margin-top: 1.5rem;
            text-align: center;
        }
        .back-to-login-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        .back-to-login-btn {
            display: inline-block;
            padding: 0.5rem 2rem;
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .back-to-login-btn:hover {
            border-color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        .name-row {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 640px) {
            .name-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
    
    <div class="signup-card w-full max-w-2xl relative z-10 mx-auto">
        <!-- Title Section -->
        <div class="text-center mb-6">
            <h1 class="font-extrabold text-white mb-2" style="font-size: 34px; line-height: 1.1;">
                <span class="growth-text">GROWTH</span>etect
            </h1>
            <p class="text-sm text-gray-300 opacity-80">Create Your Account</p>
        </div>
        
        <form id="signupForm">
            <!-- Name Fields Row -->
            <div class="name-row">
                <div class="input-wrapper">
                    <input type="text" id="first_name" name="first_name" required placeholder="First Name"
                        class="input-field">
                    <div class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                </div>
                
                <div class="input-wrapper">
                    <input type="text" id="middle_name" name="middle_name" placeholder="Middle Name (Optional)"
                        class="input-field">
                    <div class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                </div>
                
                <div class="input-wrapper">
                    <input type="text" id="last_name" name="last_name" required placeholder="Last Name"
                        class="input-field">
                    <div class="input-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                </div>
            </div>
            
            <!-- Email Field -->
            <div class="input-wrapper">
                <input type="email" id="email" name="email" required placeholder="Email"
                    class="input-field">
                <div class="input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>
            </div>
            
            <!-- Password Field -->
            <div class="input-wrapper">
                <input type="password" id="password" name="password" required placeholder="Password"
                    class="input-field" minlength="6">
                <div class="input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
            </div>
            
            <!-- Confirm Password Field -->
            <div class="input-wrapper">
                <input type="password" id="confirm_password" name="confirm_password" required placeholder="Confirm Password"
                    class="input-field" minlength="6">
                <div class="input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
            </div>
            
            <!-- Role Selection -->
            <div class="input-wrapper">
                <select id="role" name="role" required class="select-field">
                    <option value="" disabled selected>Select Role</option>
                    <option value="nutritionist">Nutritionist</option>
                    <option value="administrator">Administrator</option>
                </select>
            </div>
            
            <!-- Error/Success Message -->
            <div id="message" class="hidden text-sm px-4 py-3 rounded-lg mb-4"></div>
            
            <!-- Signup Button -->
            <button type="submit" class="btn-signup w-full font-semibold py-4 rounded-md text-lg">
                Create Account
            </button>
        </form>
        
        <!-- Back to Login Section -->
        <div class="back-to-login">
            <p class="back-to-login-text">Already have an account?</p>
            <a href="login.php" class="back-to-login-btn">Back to Login</a>
        </div>
    </div>

    <script>
        document.getElementById('signupForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const messageDiv = document.getElementById('message');
            messageDiv.classList.add('hidden');
            
            // Client-side validation
            const password = formData.get('password');
            const confirmPassword = formData.get('confirm_password');
            
            if (password !== confirmPassword) {
                messageDiv.textContent = 'Passwords do not match';
                messageDiv.style.color = '#ef4444';
                messageDiv.classList.remove('hidden');
                return;
            }
            
            if (password.length < 6) {
                messageDiv.textContent = 'Password must be at least 6 characters';
                messageDiv.style.color = '#ef4444';
                messageDiv.classList.remove('hidden');
                return;
            }
            
            try {
                const response = await fetch('../backend/auth/signup.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    messageDiv.textContent = data.message || 'Account created successfully! Redirecting to login...';
                    messageDiv.style.color = '#4ade80';
                    messageDiv.classList.remove('hidden');
                    
                    // Redirect to login after 2 seconds
                    setTimeout(() => {
                        window.location.href = 'login.php';
                    }, 2000);
                } else {
                    messageDiv.textContent = data.message || 'Account creation failed';
                    messageDiv.style.color = '#ef4444';
                    messageDiv.classList.remove('hidden');
                }
            } catch (error) {
                messageDiv.textContent = 'An error occurred. Please try again.';
                messageDiv.style.color = '#ef4444';
                messageDiv.classList.remove('hidden');
            }
        });
    </script>
</body>
</html>
