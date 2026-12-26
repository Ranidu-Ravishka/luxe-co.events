<?php
require_once '../includes/config.php';

// Check if already logged in as admin
if (isset($_SESSION['admin']['is_logged_in']) && $_SESSION['admin']['is_logged_in'] === true) {
    header("Location: index.php");
    exit();
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Username or password is incorrect.';
    } elseif (auth_is_rate_limited('admin', $username)) {
        $error = 'Username or password is incorrect.';
    } else {
        try {
            // First try admin_users table
            $stmt = $conn->prepare("SELECT id, username, password, full_name, is_active FROM admin_users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $admin = $result->fetch_assoc();
                
                // Check if account is active
                if ($admin['is_active'] != 1) {
                    $error = 'Username or password is incorrect.';
                }
                // Verify password
                else if (password_verify($password, $admin['password'])) {
                    auth_clear_rate_limit('admin', $username);
                    $_SESSION = [];
                    session_regenerate_id(true);
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                    // Update last login time
                    $update_stmt = $conn->prepare("UPDATE admin_users SET last_login = CURRENT_TIMESTAMP WHERE id = ?");
                    $update_stmt->bind_param("i", $admin['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    // Set admin session variables
                    $_SESSION['admin'] = [
                        'id' => $admin['id'],
                        'username' => $admin['username'],
                        'full_name' => $admin['full_name'],
                        'is_logged_in' => true,
                        'table' => 'admin_users'
                    ];
                    
                    header("Location: index.php");
                    exit();
                } else {
                    $error = 'Username or password is incorrect.';
                }
            } else {
                // Try users table if not found in admin_users
                $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM users WHERE username = ? AND role = 'admin'");
                $stmt->bind_param("s", $username);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 1) {
                    $admin = $result->fetch_assoc();
                    
                    // Verify password
                    if (password_verify($password, $admin['password'])) {
                        auth_clear_rate_limit('admin', $username);
                        $_SESSION = [];
                        session_regenerate_id(true);
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        // Set admin session variables
                        $_SESSION['admin'] = [
                            'id' => $admin['id'],
                            'username' => $admin['username'],
                            'full_name' => $admin['full_name'],
                            'is_logged_in' => true,
                            'table' => 'users'
                        ];
                        
                        header("Location: index.php");
                        exit();
                    } else {
                        $error = 'Username or password is incorrect.';
                    }
                } else {
                    $error = 'Username or password is incorrect.';
                }
            }
            $stmt->close();
            auth_record_failed_attempt('admin', $username);
        } catch (Throwable $e) {
            error_log('Admin login database operation failed: ' . $e->getMessage());
            $error = 'We could not sign you in. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator sign in | Luxe &amp; Co. Events</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
            --canvas: #f5f2ec;
            --surface: #fcfbf8;
            --ink: #282722;
            --muted: #777267;
            --line: rgba(40, 39, 34, .15);
            --gold: #8b7049;
        }

        body {
            color: var(--ink);
            background: var(--canvas);
            font-family: "DM Sans", Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding-block: 2rem;
        }

        .login-container {
            max-width: 440px;
            margin: 0 auto;
            width: 100%;
        }

        .card {
            border: 1px solid var(--line);
            border-radius: 2px;
            background: var(--surface);
            box-shadow: none;
        }

        .card-body {
            padding: clamp(2rem, 7vw, 3.5rem) !important;
        }

        .brand-mark {
            margin-bottom: 2rem;
            color: var(--gold);
            font-size: .7rem;
            font-weight: 700;
            letter-spacing: .16em;
            text-align: center;
            text-transform: uppercase;
        }

        h1 {
            color: var(--ink);
            font-family: "Cormorant Garamond", Georgia, serif;
            font-size: clamp(2.4rem, 8vw, 3rem);
            font-weight: 500;
            letter-spacing: -.025em;
        }

        .login-subtitle {
            color: var(--muted);
        }

        .form-control {
            min-height: 2.9rem;
            color: var(--ink);
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 2px;
        }

        .form-control:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 .2rem rgba(139, 112, 73, .15);
        }

        .form-label {
            color: var(--muted);
            font-size: .88rem;
            font-weight: 500;
        }

        .btn-primary {
            min-height: 2.9rem;
            color: #fff;
            background: var(--ink);
            border-color: var(--ink);
            border-radius: 2px;
            font-size: .84rem;
            letter-spacing: .04em;
        }

        .btn-primary:hover {
            color: var(--ink);
            background: #e8e1d6;
            border-color: #e8e1d6;
        }

        .back-link {
            color: var(--muted);
            font-size: .88rem;
        }

        .back-link:hover {
            color: var(--ink);
        }

        .alert {
            border-radius: 2px;
        }

        .alert-danger {
            color: #842029;
            background: #f8e9e7;
            border-color: #e9c4c0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="card">
                <div class="card-body p-5">
                    <p class="brand-mark">Luxe &amp; Co. Events · Administration</p>
                    <h1 class="text-center mb-2">Welcome back</h1>
                    <p class="login-subtitle text-center mb-4">Sign in to manage your events.</p>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="" autocomplete="on">
                        <?= csrf_field(); ?>
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" 
                                   class="form-control" 
                                   id="username" 
                                   name="username" 
                                   required 
                                   autocomplete="username"
                                   placeholder="Enter admin username">
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" 
                                   class="form-control" 
                                   id="password" 
                                   name="password" 
                                   required
                                   autocomplete="current-password"
                                   placeholder="Enter your password">
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">Login</button>
                    </form>
                </div>
            </div>
            <div class="text-center mt-3">
                <a href="../index.php" class="back-link text-decoration-none">
                    <span aria-hidden="true">←</span> Back to Website
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 