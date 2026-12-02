<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simulated User Database (Session Store)
if (!isset($_SESSION['users'])) {
    $_SESSION['users'] = [
        'demo@example.com' => [
            'username' => 'DemoUser',
            'email' => 'demo@example.com',
            'password' => password_hash('Password123!', PASSWORD_DEFAULT)
        ]
    ];
}

$current_view = 'login'; // 'login' | 'register' | 'welcome'
$errors = [];
$success_message = '';

function sanitize($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Handle GET view transitions
if (isset($_GET['view']) && in_array($_GET['view'], ['login', 'register', 'welcome'])) {
    $current_view = $_GET['view'];
}

// Process POST Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $current_view = 'login';
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // Required field validation
        if (empty($email)) {
            $errors['email'] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Please enter a valid email format.";
        }

        if (empty($password)) {
            $errors['password'] = "Password is required.";
        }

        if (empty($errors)) {
            if (isset($_SESSION['users'][$email]) && password_verify($password, $_SESSION['users'][$email]['password'])) {
                $_SESSION['logged_in_user'] = $_SESSION['users'][$email]['username'];
                $current_view = 'welcome';
            } else {
                $errors['general'] = "Invalid email or password. (Try demo@example.com / Password123!)";
            }
        }

    } elseif ($action === 'register') {
        $current_view = 'register';
        
        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        // Required field validation
        if (empty($username)) {
            $errors['username'] = "Username is required.";
        }

        // Email validation
        if (empty($email)) {
            $errors['email'] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Please enter a valid email format.";
        } elseif (isset($_SESSION['users'][$email])) {
            $errors['email'] = "This email is already registered.";
        }

        // Password validation
        if (empty($password)) {
            $errors['reg_password'] = "Password is required.";
        } elseif (strlen($password) < 6) {
            $errors['reg_password'] = "Password must be at least 6 characters long.";
        }

        // Password confirmation
        if (empty($confirm_password)) {
            $errors['confirm_password'] = "Please confirm your password.";
        } elseif ($password !== $confirm_password) {
            $errors['confirm_password'] = "Passwords do not match.";
        }

        if (empty($errors)) {
            // Save registered user
            $_SESSION['users'][$email] = [
                'username' => $username,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT)
            ];
            
            $success_message = "Registration successful! You can now sign in.";
            $current_view = 'login';
        }

    } elseif ($action === 'logout') {
        unset($_SESSION['logged_in_user']);
        $current_view = 'login';
    }
}

// Welcome route access guard
if ($current_view === 'welcome' && !isset($_SESSION['logged_in_user'])) {
    $current_view = 'login';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CS15 2nd Lab Exam</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- SIGN IN CARD -->
    <?php if ($current_view === 'login'): ?>
        <div class="auth-card">
            <h1 class="form-title">Please sign in.</h1>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success"><?php echo $success_message; ?></div>
            <?php endif; ?>

            <?php if (isset($errors['general'])): ?>
                <div class="alert alert-error"><?php echo $errors['general']; ?></div>
            <?php endif; ?>

            <form action="index.php?view=login" method="POST">
                <input type="hidden" name="action" value="login">

                <div class="form-group <?php echo isset($errors['email']) ? 'has-error' : ''; ?>">
                    <label for="signin-email">Email</label>
                    <input type="text" id="signin-email" name="email" placeholder="Enter email" 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <?php if (isset($errors['email'])): ?>
                        <div class="error-text"><?php echo $errors['email']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group <?php echo isset($errors['password']) ? 'has-error' : ''; ?>">
                    <label for="signin-password">Password</label>
                    <input type="password" id="signin-password" name="password" placeholder="Enter password">
                    <?php if (isset($errors['password'])): ?>
                        <div class="error-text"><?php echo $errors['password']; ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary">Sign In</button>

                <div class="forgot-link-container">
                    <a href="#" class="forgot-link">Forgot password?</a>
                </div>
            </form>
        </div>
        <a href="?view=register" class="outer-link">No account yet? Register.</a>
    <?php endif; ?>

    <!-- REGISTRATION CARD -->
    <?php if ($current_view === 'register'): ?>
        <div class="auth-card">
            <h1 class="form-title text-uppercase">REGISTRATION</h1>

            <form action="index.php?view=register" method="POST">
                <input type="hidden" name="action" value="register">

                <div class="form-group <?php echo isset($errors['username']) ? 'has-error' : ''; ?>">
                    <label for="reg-username">Username</label>
                    <input type="text" id="reg-username" name="username" placeholder="Enter username"
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    <?php if (isset($errors['username'])): ?>
                        <div class="error-text"><?php echo $errors['username']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group <?php echo isset($errors['email']) ? 'has-error' : ''; ?>">
                    <label for="reg-email">Email</label>
                    <input type="text" id="reg-email" name="email" placeholder="Enter email"
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <?php if (isset($errors['email'])): ?>
                        <div class="error-text"><?php echo $errors['email']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group <?php echo isset($errors['reg_password']) ? 'has-error' : ''; ?>">
                    <label for="reg-password">Password</label>
                    <input type="password" id="reg-password" name="password" placeholder="Enter password">
                    <?php if (isset($errors['reg_password'])): ?>
                        <div class="error-text"><?php echo $errors['reg_password']; ?></div>
                    <?php endif; ?>
                </div>

                <div class="form-group <?php echo isset($errors['confirm_password']) ? 'has-error' : ''; ?>">
                    <label for="reg-confirm-password">Confirm Password</label>
                    <input type="password" id="reg-confirm-password" name="confirm_password" placeholder="Confirm password">
                    <?php if (isset($errors['confirm_password'])): ?>
                        <div class="error-text"><?php echo $errors['confirm_password']; ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn-primary">Submit</button>
            </form>
        </div>
        <a href="?view=login" class="outer-link">Already have an account? Sign In.</a>
    <?php endif; ?>

    <!-- WELCOME VIEW -->
    <?php if ($current_view === 'welcome'): ?>
        <div class="auth-card text-center">
            <h1 class="form-title">Welcome back, <?php echo htmlspecialchars($_SESSION['logged_in_user'] ?? 'User'); ?>!</h1>
            <p class="welcome-subtitle">You have successfully logged into your account.</p>
            
            <form action="index.php" method="POST">
                <input type="hidden" name="action" value="logout">
                <button type="submit" class="btn-secondary">Sign Out</button>
            </form>
        </div>
    <?php endif; ?>

</body>
</html>