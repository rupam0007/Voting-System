<?php
session_start();

// Database configuration
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "php_lab";

// Messages
$success_message = "";
$error_message = "";

// Create DB connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check DB connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $emailOrMobile = trim($_POST['email_or_mobile']);
    $password = $_POST['password'];

    $errors = [];

    // Validate input (either email or mobile)
    if (empty($emailOrMobile)) {
        $errors[] = "Email or mobile number is required.";
    } else {
        // Check if it's an email or mobile number
        $isEmail = filter_var($emailOrMobile, FILTER_VALIDATE_EMAIL);
        $isMobile = preg_match('/^[0-9]{10,15}$/', $emailOrMobile); // Assumes 10-15 digit mobile numbers
        
        if (!$isEmail && !$isMobile) {
            $errors[] = "Please enter a valid email address or mobile number.";
        }
    }

    // Validate password (min 3 characters)
    if (strlen($password) < 3) {
        $errors[] = "Password must be at least 3 characters long.";
    }

    if (empty($errors)) {
        // Prepare SQL query to check both email and phone columns
        // Assuming your database has both 'email' and 'phone' columns
        $stmt = $conn->prepare("SELECT id, name, email, phone, password FROM user1 WHERE email = ? OR phone = ?");
        $stmt->bind_param("ss", $emailOrMobile, $emailOrMobile);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            // Verify password and login credentials
            if ($password == $user['password'] && 
                ($emailOrMobile == $user['email'] || $emailOrMobile == $user['phone'])) {

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];

                $success_message = "Welcome back, " . htmlspecialchars($user['name']) . "! Login successful.";

                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'dashboard.php';
                    }, 2000);
                </script>";
                exit;
            } else {
                $error_message = "Invalid credentials. Please check your email/mobile and password.";
            }
        } else {
            $error_message = "Invalid credentials. Please check your email/mobile and password.";
        }

        $stmt->close();
    } else {
        $error_message = implode("<br>", $errors);
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login - Welcome Back</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-br from-indigo-500 to-purple-700 min-h-screen flex items-center justify-center font-sans">
    <div class="w-full max-w-md bg-white p-8 rounded-xl shadow-xl">
        <h2 class="text-3xl font-bold text-center text-gray-800 mb-6">Login</h2>

        <!-- Success Message -->
        <?php if (!empty($success_message)): ?>
            <div class="bg-green-500 text-white p-3 rounded mb-4">
                <?php echo $success_message; ?>
                <div class="text-sm">Redirecting...</div>
            </div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if (!empty($error_message)): ?>
            <div class="bg-red-500 text-white p-3 rounded mb-4">
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="on" id="login-form" class="space-y-5">
            <div>
                <label for="email_or_mobile" class="block text-sm font-medium text-gray-700">
                    Email or Mobile Number
                </label>
                <input type="text" name="email_or_mobile" id="email_or_mobile" required
                    value="<?php echo isset($_POST['email_or_mobile']) ? htmlspecialchars($_POST['email_or_mobile']) : ''; ?>"
                    placeholder="Enter email or mobile number"
                    class="mt-1 w-full p-3 border rounded-lg focus:ring focus:ring-indigo-300 outline-none" />
                <!-- <div class="text-xs text-gray-500 mt-1">
                    You can use either your email address or mobile number to login
                </div> -->
            </div>

            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
                <input type="password" name="password" id="password" required
                    class="mt-1 w-full p-3 border rounded-lg focus:ring focus:ring-indigo-300 outline-none" placeholder="Enter your password" />
            </div>

            <div>
                <button type="submit"
                    class="w-full bg-indigo-600 text-white py-3 rounded-lg font-semibold hover:bg-indigo-700 transition">
                    Login
                </button>
            </div>
        </form>

        <div class="mt-6 text-center text-sm">
            Don't have an account?
            <a href="registration.php" class="text-indigo-600 hover:underline">Register</a>
        </div>
    </div>

    <script>
        // Optional: Add some client-side validation feedback
        document.getElementById('email_or_mobile').addEventListener('input', function() {
            const value = this.value.trim();
            const isEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
            const isMobile = /^[0-9]{10,15}$/.test(value);
            
            if (value && !isEmail && !isMobile) {
                this.style.borderColor = '#ef4444';
            } else {
                this.style.borderColor = '#d1d5db';
            }
        });
    </script>
</body>

</html>