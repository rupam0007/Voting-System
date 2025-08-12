<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "php_lab";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database if it doesn't exist
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === TRUE) {
    $conn->select_db($dbname);

    // Create users table if it doesn't exist
    $createTable = "CREATE TABLE IF NOT EXISTS users (
        id INT(11) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL,
        dob DATE NOT NULL,
        gender ENUM('male', 'female', 'other') NOT NULL,
        phone VARCHAR(10) NOT NULL,
        village VARCHAR(100) NOT NULL,
        post VARCHAR(100) NOT NULL,
        pin VARCHAR(6) NOT NULL,
        district VARCHAR(100) NOT NULL,
        state VARCHAR(100) NOT NULL,
        ps VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($createTable);
} else {
    die("Error creating database: " . $conn->error);
}

$success_message = "";
$error_message = "";

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    $phone = trim($_POST['phone']);
    $village = trim($_POST['village']);
    $post = trim($_POST['post']);
    $pin = trim($_POST['pin']);
    $district = trim($_POST['district']);
    $state = trim($_POST['state']);
    $ps = trim($_POST['ps']);

    $errors = [];

    if (empty($name) || strlen($name) < 2) {
        $errors[] = "Name must be at least 2 characters long.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (strlen($password) < 3) {
        $errors[] = "Password must be at least 3 characters long.";
    }

    $birth_date = new DateTime($dob);
    $today = new DateTime();
    $age = $today->diff($birth_date)->y;
    if ($age < 18) {
        $errors[] = "You must be at least 18 years old to register.";
    }

    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = "Phone number must be exactly 10 digits.";
    }

    if (!preg_match('/^[0-9]{6}$/', $pin)) {
        $errors[] = "PIN code must be exactly 6 digits.";
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $check_email->bind_param("s", $email);
        $check_email->execute();
        $result = $check_email->get_result();

        if ($result->num_rows > 0) {
            $error_message = "Email address already exists. Please use a different email.";
        } else {
            $stmt = $conn->prepare("INSERT INTO user1 (name, email, password, dob, gender, phone, village, post, pin, district, state, ps) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssss", $name, $email, $password, $dob, $gender, $phone, $village, $post, $pin, $district, $state, $ps);

            if ($stmt->execute()) {
                $success_message = "Registration successful! Welcome aboard, " . htmlspecialchars($name) . "!";
                $_POST = array(); // Clear form data
            } else {
                $error_message = "Error: " . $stmt->error;
            }

            $stmt->close();
        }

        $check_email->close();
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
    <title>Registration Form</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .form-container {
            backdrop-filter: blur(20px);
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
        }

        .input-field {
            transition: all 0.3s ease;
            border: 2px solid #e2e8f0;
        }

        .input-field:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }

        .input-field:hover {
            border-color: #cbd5e0;
        }

        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            transition: all 0.3s ease;
            transform: perspective(1px) translateZ(0);
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.3);
        }

        .submit-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .alert-message {
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .radio-option {
            position: relative;
            cursor: pointer;
        }

        .radio-option input[type="radio"] {
            opacity: 0;
            position: absolute;
        }

        .radio-option .radio-custom {
            width: 20px;
            height: 20px;
            border: 2px solid #e2e8f0;
            border-radius: 50%;
            margin-right: 8px;
            position: relative;
            transition: all 0.2s ease;
        }

        .radio-option input[type="radio"]:checked+.radio-custom {
            border-color: #667eea;
            background: #667eea;
        }

        .radio-option input[type="radio"]:checked+.radio-custom::after {
            content: '';
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: white;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .success-message {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            animation: slideIn 0.5s ease-out;
        }

        .error-message {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            animation: slideIn 0.5s ease-out;
        }
    </style>
</head>

<body class="py-8 px-4">
    <div class="max-w-2xl mx-auto">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-white mb-2">Create Account</h1>
            <!-- <p class="text-white/80">Join us today and get started</p> -->
        </div>

        <!-- Form Container -->
        <div class="form-container rounded-2xl p-8">
            <!-- Success Message -->
            <?php if (!empty($success_message)): ?>
                <div class="success-message">
                    <div class="flex items-center">
                        <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <?php echo $success_message; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Error Message -->
            <?php if (!empty($error_message)): ?>
                <div class="error-message">
                    <div class="flex items-start">
                        <svg class="w-6 h-6 mr-3 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div><?php echo $error_message; ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <form id="reg-form" method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" class="space-y-6">
                <!-- Name -->
                <div class="space-y-2">
                    <label for="name" class="block text-sm font-semibold text-gray-700">Full Name</label>
                    <input type="text" id="name" name="name" required
                        class="input-field w-full p-4 rounded-xl outline-none"
                        placeholder="Enter your full name"
                        value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>" />
                </div>

                <!-- Email -->
                <div class="space-y-2">
                    <label for="email" class="block text-sm font-semibold text-gray-700">Email Address</label>
                    <input type="email" id="email" name="email" required
                        class="input-field w-full p-4 rounded-xl outline-none"
                        placeholder="Enter your email address"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" />
                    <div id="email-alert" class="alert-message text-red-500 text-sm hidden flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        Please enter a valid email address.
                    </div>
                </div>

                <!-- Password -->
                <div class="space-y-2">
                    <label for="password" class="block text-sm font-semibold text-gray-700">Password</label>
                    <input type="password" id="password" name="password" required minlength="3"
                        class="input-field w-full p-4 rounded-xl outline-none"
                        placeholder="Create a strong password" />
                    <div id="password-alert" class="alert-message text-red-500 text-sm hidden flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        Password must be at least 3 characters long.
                    </div>
                </div>

                <!-- Date of Birth -->
                <div class="space-y-2">
                    <label for="dob" class="block text-sm font-semibold text-gray-700">Date of Birth</label>
                    <input type="date" id="dob" name="dob" required
                        class="input-field w-full p-4 rounded-xl outline-none"
                        value="<?php echo isset($_POST['dob']) ? htmlspecialchars($_POST['dob']) : ''; ?>" />
                    <div id="dob-alert" class="alert-message text-red-500 text-sm hidden flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        You must be at least 18 years old to register.
                    </div>
                </div>

                <!-- Gender -->
                <div class="space-y-3">
                    <label class="block text-sm font-semibold text-gray-700">Gender</label>
                    <div class="flex gap-6">
                        <label class="radio-option flex items-center">
                            <input type="radio" name="gender" value="male" required
                                <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'male') ? 'checked' : ''; ?> />
                            <div class="radio-custom"></div>
                            <span class="text-gray-700">Male</span>
                        </label>
                        <label class="radio-option flex items-center">
                            <input type="radio" name="gender" value="female" required
                                <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'female') ? 'checked' : ''; ?> />
                            <div class="radio-custom"></div>
                            <span class="text-gray-700">Female</span>
                        </label>
                        <label class="radio-option flex items-center">
                            <input type="radio" name="gender" value="other" required
                                <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'other') ? 'checked' : ''; ?> />
                            <div class="radio-custom"></div>
                            <span class="text-gray-700">Other</span>
                        </label>
                    </div>
                </div>

                <!-- Phone -->
                <div class="space-y-2">
                    <label for="phone" class="block text-sm font-semibold text-gray-700">Phone Number</label>
                    <input type="tel" id="phone" name="phone" required maxlength="10"
                        class="input-field w-full p-4 rounded-xl outline-none"
                        placeholder="Enter 10-digit phone number"
                        value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" />
                    <div id="phone-alert" class="alert-message text-red-500 text-sm hidden flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        <span id="phone-alert-text">Phone number must be exactly 10 digits.</span>
                    </div>
                </div>

                <!-- Address Section -->
                <div class="space-y-4">
                    <h3 class="text-lg font-semibold text-gray-700 border-b border-gray-200 pb-2">Address Information</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="village" class="block text-sm font-medium text-gray-600 mb-1">Village/Area</label>
                            <input type="text" id="village" name="village" required
                                class="input-field w-full p-3 rounded-lg outline-none"
                                placeholder="Enter village/area"
                                value="<?php echo isset($_POST['village']) ? htmlspecialchars($_POST['village']) : ''; ?>" />
                        </div>

                        <div>
                            <label for="post" class="block text-sm font-medium text-gray-600 mb-1">Post Office</label>
                            <input type="text" id="post" name="post" required
                                class="input-field w-full p-3 rounded-lg outline-none"
                                placeholder="Enter post office"
                                value="<?php echo isset($_POST['post']) ? htmlspecialchars($_POST['post']) : ''; ?>" />
                        </div>

                        <div>
                            <label for="pin" class="block text-sm font-medium text-gray-600 mb-1">PIN Code</label>
                            <input type="text" id="pin" name="pin" required maxlength="6"
                                class="input-field w-full p-3 rounded-lg outline-none"
                                placeholder="Enter 6-digit PIN"
                                value="<?php echo isset($_POST['pin']) ? htmlspecialchars($_POST['pin']) : ''; ?>" />
                            <div id="pin-alert" class="alert-message text-red-500 text-sm hidden flex items-center mt-1">
                                <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                                </svg>
                                PIN code must be exactly 6 digits.
                            </div>
                        </div>

                        <div>
                            <label for="district" class="block text-sm font-medium text-gray-600 mb-1">District</label>
                            <input type="text" id="district" name="district" required
                                class="input-field w-full p-3 rounded-lg outline-none"
                                placeholder="Enter district"
                                value="<?php echo isset($_POST['district']) ? htmlspecialchars($_POST['district']) : ''; ?>" />
                        </div>

                        <div>
                            <label for="state" class="block text-sm font-medium text-gray-600 mb-1">State</label>
                            <input type="text" id="state" name="state" required
                                class="input-field w-full p-3 rounded-lg outline-none"
                                placeholder="Enter state"
                                value="<?php echo isset($_POST['state']) ? htmlspecialchars($_POST['state']) : ''; ?>" />
                        </div>

                        <div>
                            <label for="ps" class="block text-sm font-medium text-gray-600 mb-1">Police Station</label>
                            <input type="text" id="ps" name="ps" required
                                class="input-field w-full p-3 rounded-lg outline-none"
                                placeholder="Enter police station"
                                value="<?php echo isset($_POST['ps']) ? htmlspecialchars($_POST['ps']) : ''; ?>" />
                        </div>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="pt-4">
                    <button type="submit" id="submit-btn"
                        class="submit-btn w-full py-4 px-6 text-white font-semibold rounded-xl outline-none">
                        Create Account
                    </button>
                </div>

                <!-- Login Link -->
                <div class="text-center pt-4">
                    <p class="text-gray-600">
                        Already have an account?
                        <a href="login.php" class="text-blue-600 hover:text-blue-700 font-semibold transition-colors">
                            Login Here!
                        </a>
                    </p>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Form validation object
        const validation = {
            isValid: {
                email: <?php echo !empty($_POST['email']) ? 'true' : 'false'; ?>,
                password: false,
                dob: <?php echo !empty($_POST['dob']) ? 'true' : 'false'; ?>,
                phone: <?php echo !empty($_POST['phone']) ? 'true' : 'false'; ?>,
                pin: <?php echo !empty($_POST['pin']) ? 'true' : 'false'; ?>
            },

            checkFormValidity() {
                const submitBtn = document.getElementById('submit-btn');
                const allValid = Object.values(this.isValid).every(valid => valid) &&
                    document.querySelector('input[name="gender"]:checked');
                submitBtn.disabled = !allValid;
            }
        };

        // Email validation
        document.getElementById('email').addEventListener('input', function() {
            const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const alertElement = document.getElementById('email-alert');

            if (this.value.length === 0) {
                alertElement.classList.add('hidden');
                validation.isValid.email = false;
            } else if (!pattern.test(this.value)) {
                alertElement.classList.remove('hidden');
                validation.isValid.email = false;
            } else {
                alertElement.classList.add('hidden');
                validation.isValid.email = true;
            }
            validation.checkFormValidity();
        });

        // Password validation
        document.getElementById('password').addEventListener('input', function() {
            const alertElement = document.getElementById('password-alert');

            if (this.value.length === 0) {
                alertElement.classList.add('hidden');
                validation.isValid.password = false;
            } else if (this.value.length < 3) {
                alertElement.classList.remove('hidden');
                validation.isValid.password = false;
            } else {
                alertElement.classList.add('hidden');
                validation.isValid.password = true;
            }
            validation.checkFormValidity();
        });

        // Date of Birth validation
        document.getElementById('dob').addEventListener('change', function() {
            const dob = new Date(this.value);
            const today = new Date();
            let age = today.getFullYear() - dob.getFullYear();
            const monthDiff = today.getMonth() - dob.getMonth();

            if (monthDiff < 0 || (monthDiff === 0 && today.getDate() < dob.getDate())) {
                age--;
            }

            const alertElement = document.getElementById('dob-alert');

            if (age < 18) {
                alertElement.classList.remove('hidden');
                this.value = '';
                validation.isValid.dob = false;
            } else {
                alertElement.classList.add('hidden');
                validation.isValid.dob = true;
            }
            validation.checkFormValidity();
        });

        // Phone validation
        document.getElementById('phone').addEventListener('input', function() {
            const alertElement = document.getElementById('phone-alert');
            const alertText = document.getElementById('phone-alert-text');

            // Remove all non-numeric characters
            const cleaned = this.value.replace(/[^0-9]/g, '');

            // Replace input with cleaned version
            this.value = cleaned.slice(0, 10);

            if (this.value.length === 0) {
                alertElement.classList.add('hidden');
                validation.isValid.phone = false;
            } else if (cleaned !== this.value.replace(/[^0-9]/g, '')) {
                alertText.textContent = "Only numbers are allowed.";
                alertElement.classList.remove('hidden');
                validation.isValid.phone = false;
            } else if (this.value.length !== 10) {
                alertText.textContent = "Phone number must be exactly 10 digits.";
                alertElement.classList.remove('hidden');
                validation.isValid.phone = false;
            } else {
                alertElement.classList.add('hidden');
                validation.isValid.phone = true;
            }
            validation.checkFormValidity();
        });

        // PIN code validation
        document.getElementById('pin').addEventListener('input', function() {
            const alertElement = document.getElementById('pin-alert');

            // Remove all non-numeric characters
            this.value = this.value.replace(/[^0-9]/g, '');

            if (this.value.length === 0) {
                alertElement.classList.add('hidden');
                validation.isValid.pin = false;
            } else if (this.value.length !== 6) {
                alertElement.classList.remove('hidden');
                validation.isValid.pin = false;
            } else {
                alertElement.classList.add('hidden');
                validation.isValid.pin = true;
            }
            validation.checkFormValidity();
        });

        // Gender validation
        document.querySelectorAll('input[name="gender"]').forEach(radio => {
            radio.addEventListener('change', function() {
                validation.checkFormValidity();
            });
        });

        // Initialize form validation state
        validation.checkFormValidity();

        // Auto-hide success/error messages after 5 seconds
        setTimeout(function() {
            const successMsg = document.querySelector('.success-message');
            const errorMsg = document.querySelector('.error-message');
            if (successMsg) successMsg.style.display = 'none';
            if (errorMsg) errorMsg.style.display = 'none';
        }, 5000);
    </script>
</body>

</html>