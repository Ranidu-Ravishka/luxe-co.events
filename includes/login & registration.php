<?php
require_once __DIR__ . '/config.php';

// Get login data from session if it exists
$loginEmail = isset($_SESSION['login_email']) ? $_SESSION['login_email'] : '';
$loginErrors = isset($_SESSION['login_errors']) ? $_SESSION['login_errors'] : [];

// Get registration data from session if it exists
$registrationData = isset($_SESSION['registration_data']) ? $_SESSION['registration_data'] : [];
$registrationErrors = isset($_SESSION['registration_errors']) ? $_SESSION['registration_errors'] : [];
$registrationSuccess = isset($_SESSION['registration_success']) ? $_SESSION['registration_success'] : '';

// Clear session data after retrieving it
unset($_SESSION['login_email']);
unset($_SESSION['login_errors']);
unset($_SESSION['registration_data']);
unset($_SESSION['registration_errors']);
unset($_SESSION['registration_success']);
$initialAuthTab = !empty($registrationErrors) || !empty($registrationSuccess) ? 'register' : 'login';
$pageTitle = 'Sign in or register | Luxe & Co. Events';
$pageDescription = 'Sign in or create an account to manage your wedding planning journey.';
include_once __DIR__ . '/header.php';
?>
    <section class="auth-page">
        <!-- Background Pattern -->
        <div class="auth-background">
            <div class="pattern-overlay"></div>
        </div>

        <div class="auth-container animate-on-scroll">
            <div class="auth-header">
                <div class="auth-logo">
                    <i class="fas fa-heart"></i>
                </div>
                <h1 class="auth-title">Welcome Back</h1>
                <p class="auth-subtitle">Sign in to continue to your account</p>
            </div>
            
            <div class="auth-tabs" role="tablist" aria-label="Account access">
                <button type="button" class="auth-tab <?= $initialAuthTab === 'login' ? 'active' : ''; ?>" id="login-tab" role="tab" aria-selected="<?= $initialAuthTab === 'login' ? 'true' : 'false'; ?>" aria-controls="login-section" data-tab="login" <?= $initialAuthTab === 'login' ? '' : 'tabindex="-1"'; ?>>Sign in</button>
                <button type="button" class="auth-tab <?= $initialAuthTab === 'register' ? 'active' : ''; ?>" id="register-tab" role="tab" aria-selected="<?= $initialAuthTab === 'register' ? 'true' : 'false'; ?>" aria-controls="register-section" data-tab="register" <?= $initialAuthTab === 'register' ? '' : 'tabindex="-1"'; ?>>Create account</button>
            </div>

            <!-- Login Form -->
            <div class="form-section <?= $initialAuthTab === 'login' ? 'active' : ''; ?>" id="login-section" role="tabpanel" aria-labelledby="login-tab" <?= $initialAuthTab === 'login' ? '' : 'hidden'; ?>>
                <form class="auth-form" id="login-form" action="process_login.php" method="POST">
                    <?= csrf_field(); ?>
                    <!-- Login Error Messages -->
                    <?php if (!empty($loginErrors)): ?>
                    <div class="alert alert-danger">
                        <?php echo implode('<br>', array_map('htmlspecialchars', $loginErrors)); ?>
                    </div>
                    <?php endif; ?>

                    <div class="form-group mb-3">
                        <label for="login-email" class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" id="login-email" name="email" placeholder="Enter your email" required value="<?php echo htmlspecialchars($loginEmail); ?>">
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label for="login-password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="login-password" name="password" placeholder="Enter your password" required>
                            <button type="button" class="btn btn-outline-secondary password-toggle" aria-label="Show password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-auth w-100">
                        <span class="btn-text">Login</span>
                        <span class="btn-loader"></span>
                    </button>
                    
                    <div class="form-footer">
                    </div>
                </form>
            </div>

            <!-- Registration Form -->
            <div class="form-section <?= $initialAuthTab === 'register' ? 'active' : ''; ?>" id="register-section" role="tabpanel" aria-labelledby="register-tab" <?= $initialAuthTab === 'register' ? '' : 'hidden'; ?>>
                <form class="auth-form" id="register-form" action="process_registration.php" method="POST">
                    <?= csrf_field(); ?>
                    <!-- Registration Success Message -->
                    <?php if (!empty($registrationSuccess)): ?>
                    <div class="alert alert-success">
                        <?php echo htmlspecialchars($registrationSuccess); ?>
                    </div>
                    <?php endif; ?>

                    <!-- Registration Error Messages -->
                    <?php if (!empty($registrationErrors)): ?>
                    <div class="alert alert-danger">
                        <?php echo implode('<br>', array_map('htmlspecialchars', $registrationErrors)); ?>
                    </div>
                    <?php endif; ?>

                    <!-- Full Name -->
                    <div class="form-group mb-3">
                        <label for="full-name" class="form-label">Full Name</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" class="form-control" id="full-name" name="full_name" placeholder="Enter your full name" required value="<?php echo isset($registrationData['full_name']) ? htmlspecialchars($registrationData['full_name']) : ''; ?>">
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="form-group mb-3">
                        <label for="register-email" class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" class="form-control" id="register-email" name="email" placeholder="Enter your email" required value="<?php echo isset($registrationData['email']) ? htmlspecialchars($registrationData['email']) : ''; ?>">
                        </div>
                    </div>

                    <!-- Password -->
                    <div class="form-group mb-3">
                        <label for="register-password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="register-password" name="password" placeholder="Create a password" required minlength="8" maxlength="72">
                            <button type="button" class="btn btn-outline-secondary password-toggle" aria-label="Show password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Confirm Password -->
                    <div class="form-group mb-3">
                        <label for="confirm-password" class="form-label">Confirm Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" class="form-control" id="confirm-password" name="confirm_password" placeholder="Confirm your password" required minlength="8" maxlength="72">
                            <button type="button" class="btn btn-outline-secondary password-toggle" aria-label="Show password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Terms & Conditions -->
                    <div class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" id="terms" name="agree_terms" required>
                        <label class="form-check-label" for="terms">
                            I agree to the Terms &amp; Conditions
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-auth w-100">
                        <span class="btn-text">Register</span>
                        <span class="btn-loader"></span>
                    </button>
                    
                    <div class="form-footer">
                        Already have an account? <a href="#" class="switch-tab" data-tab="login">Login</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
<?php include_once __DIR__ . '/footer.php'; ?>
 