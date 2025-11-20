<?php
// Start session and handle login logic at the top
session_start();

// Check if already logged in
if (isset($_SESSION['admin_id'])) {
    header("Location: admin.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "online_voting");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";
$stored_hash = "";

if (isset($_POST['login'])) {
    if (!isset($_POST['email']) || !isset($_POST['password'])) {
        $error = "Please fill in both email and password.";
    } else {
        $email = $conn->real_escape_string($_POST['email']);
        $password = $_POST['password'];

        // Check if default admin exists, if not, insert it
        $check_stmt = $conn->prepare("SELECT id, password FROM admins WHERE email = ?");
        $default_email = "admin@gmail.com";
        $check_stmt->bind_param("s", $default_email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();

        if ($check_result->num_rows == 0) {
            $default_password = password_hash("12345", PASSWORD_BCRYPT);
            $insert_stmt = $conn->prepare("INSERT INTO admins (email, password, first_name, last_name) VALUES (?, ?, ?, ?)");
            $first_name = "Admin";
            $last_name = "User";
            $insert_stmt->bind_param("ssss", $default_email, $default_password, $first_name, $last_name);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $check_stmt->close();

        // Login verification
        $stmt = $conn->prepare("SELECT id, email, password, first_name FROM admins WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $stored_hash = $row['password'];
            if (password_verify($password, $stored_hash)) {
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['admin_email'] = $row['email'];
                $_SESSION['admin_first_name'] = $row['first_name'];
                header("Location: admin.php");
                exit();
            } else {
                $error = "Invalid password. Default password is 54321.";
            }
        } else {
            $error = "Email not found. Default email is admin@gmail.com.";
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - VoteEasy</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Arial', sans-serif; }
        body { background: #f0f4f8; color: #2d3748; line-height: 1.6; min-height: 100vh; display: flex; flex-direction: column; }
        
        /* Header */
        header {
            background: linear-gradient(135deg, #2c5282 0%, #4a90e2 100%);
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo { font-size: 2rem; font-weight: 700; letter-spacing: 1px; }
        nav a {
            color: white;
            font-weight: 500;
            padding: 0.75rem 1.5rem;
            margin-left: 1rem;
            text-decoration: none;
            border-radius: 25px;
            transition: background 0.3s ease, transform 0.2s ease;
        }
        nav a:hover { background: rgba(255, 255, 255, 0.2); transform: translateY(-2px); }

        /* Main */
        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 3rem 2rem;
        }
        .container {
            background: rgba(255, 255, 255, 0.95);
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            text-align: center;
            max-width: 500px;
            width: 100%;
            animation: fadeIn 1s ease-in;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .container h2 {
            font-size: 2.5rem;
            color: #2c5282;
            margin-bottom: 1.5rem;
            font-weight: 700;
        }
        .form-group { margin-bottom: 1.5rem; text-align: left; }
        .form-group label {
            display: block;
            font-size: 1.1rem;
            color: #4a5568;
            margin-bottom: 0.5rem;
        }
        .form-group input {
            width: 100%;
            padding: 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus { border-color: #2c5282; outline: none; }
        .btn {
            padding: 1rem 2.5rem;
            border-radius: 25px;
            font-size: 1.2rem;
            text-decoration: none;
            color: white;
            background: #e53e3e;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .btn:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15); background: #f56565; }
        .alert { color: #e53e3e; font-size: 1rem; margin-top: 1rem; }

        /* Footer */
        footer {
            background: linear-gradient(135deg, #2d3748 0%, #4a5568 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 2rem;
        }
        .footer-section { flex: 1; min-width: 200px; }
        .footer-section h4 { font-size: 1.5rem; margin-bottom: 1rem; font-weight: 600; }
        .footer-section p, .footer-section a { color: #cbd5e0; font-size: 1rem; margin: 0.5rem 0; text-decoration: none; transition: color 0.3s; }
        .footer-section a:hover { color: #fff; }
        footer p { margin-top: 1.5rem; font-size: 0.9rem; color: #a0aec0; }

        /* Responsive */
        @media (max-width: 768px) {
            .container { padding: 2rem; }
        }
    </style>
</head>
<body>
    <header>
        <div class="header-content">
            <div class="logo">VoteEasy</div>
            <nav>
                <a href="index.html">Home</a>
                <a href="about.html">About</a>
                <a href="contact.html">Contact</a>
            </nav>
        </div>
    </header>
    <main>
        <div class="container">
            <h2>Admin Login</h2>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" name="email" id="email" placeholder="admin@gmail.com" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" placeholder="••••••••" required>
                </div>
                <button type="submit" name="login" class="btn">Login</button>
                <?php if (!empty($error)) { echo '<div class="alert">' . $error . '</div>'; } ?>
            </div>
        </form>
    </main>
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h4>About Us</h4>
                <p>Empowering democracy with secure online voting solutions.</p>
            </div>
            <div class="footer-section">
                <h4>Contact</h4>
                <a href="mailto:support@voteeasy.com">support@voteeasy.com</a>
                <p>+977 9848255588</p>
            </div>
            <div class="footer-section">
                <h4>Follow Us</h4>
                <p><a href="#">Twitter</a> | <a href="#">Facebook</a> | <a href="#">LinkedIn</a></p>
            </div>
        </div>
        <p>© 2025 VoteEasy. All rights reserved.</p>
    </footer>
</body>
</html>