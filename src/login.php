<?php
session_start();
// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? '';
    if ($role === 'nutritionist') {
        header('Location: nutritionist_overview.php');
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
    <title>Login - GROWTHetect</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🌱</text></svg>">
    <link href="output.css?v=<?php echo filemtime(__DIR__ . '/output.css'); ?>" rel="stylesheet">
    <style>
        .gradient-bg {
            background: linear-gradient(180deg, #111827 0%, #38495fff 50%, #374151 100%);
        }
        .login-card {
            background: transparent;
            backdrop-filter: none;
            border: none;
        }
        .input-wrapper {
            position: relative;
            margin-bottom: 1.5rem;
        }
        .input-field {
            background: transparent;
            border: none;
            border-bottom: 2px solid rgba(74, 222, 128, 0.5);
            color: #f9fafb;
            transition: all 0.3s ease;
            padding: 0.75rem 2.5rem 0.75rem 0;
            width: 100%;
        }
        .input-field:focus {
            border-bottom-color: #4ade80;
            box-shadow: none;
            outline: none;
        }
        .input-field::placeholder {
            color: rgba(255, 255, 255, 0.5);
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
        .btn-login {
            background: rgba(14, 236, 95, 1);
            color: white;
            transition: all 0.3s ease;
            border: none;
        }
        .btn-login:hover {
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
        .create-account {
            margin-top: 1.5rem;
            text-align: center;
        }
        .create-account-text {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }
        .create-account-btn {
            display: inline-block;
            padding: 0.5rem 2rem;
            border: 1px solid rgba(255, 255, 255, 0.5);
            border-radius: 20px;
            color: white;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .create-account-btn:hover {
            border-color: white;
            background: rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="gradient-bg min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
    
    <div class="login-card w-full max-w-md relative z-10 mx-auto">
        <!-- Title Section -->
        <div class="text-center mb-6">
            <h1 class="font-extrabold text-white mb-2" style="font-size: 54px; line-height: 1.1;">
                <span class="growth-text">GROWTH</span>etect
            </h1>
            <p class="text-sm text-gray-300 opacity-80">Your Smart Partner in Student Growth Monitoring</p>
        </div>
        
        <!-- User Avatar -->
        <div class="user-avatar">
            <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
            </svg>
        </div>
        
        <form id="loginForm">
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
                    class="input-field">
                <div class="input-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
            </div>
            
            <!-- Error Message -->
            <div id="errorMessage" class="hidden text-sm px-4 py-3 rounded-lg mb-4" style="color: #ef4444; background: transparent; border: none;"></div>
            
            <!-- Login Button -->
            <button type="submit" class="btn-login w-full font-semibold py-4 rounded-md text-lg">
                Login
            </button>
        </form>
        
        <!-- Create Account Section -->
        <div class="create-account">
            <p class="create-account-text">Doesn't have an account?</p>
            <a href="signup.php" class="create-account-btn">Create account</a>
        </div>
    </div>

    <script>
        document.getElementById('loginForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const errorDiv = document.getElementById('errorMessage');
            errorDiv.classList.add('hidden');
            
            try {
                const response = await fetch('../backend/auth/login.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    errorDiv.textContent = data.message || 'Login failed';
                    errorDiv.classList.remove('hidden');
                }
            } catch (error) {
                errorDiv.textContent = 'An error occurred. Please try again.';
                errorDiv.classList.remove('hidden');
            }
        });
    </script>
</body>
</html>
