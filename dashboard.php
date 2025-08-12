<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Database configuration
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

// Get user details
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM user1 WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Handle voting
$message = '';
$messageType = '';

if (isset($_POST['vote'])) {
    $voting_option = $_POST['vote'];

    // Check if user has already voted
    $check_stmt = $conn->prepare("SELECT * FROM count_vote WHERE voter_id = ?");
    $check_stmt->bind_param("i", $user_id);
    $check_stmt->execute();
    $existing_vote = $check_stmt->get_result();

    if ($existing_vote->num_rows > 0) {
        $message = "You have already voted! Each user can vote only once.";
        $messageType = 'error';
    } else {
        // Insert vote into database
        $vote_stmt = $conn->prepare("INSERT INTO count_vote (voter_id, voting) VALUES (?, ?)");
        $vote_stmt->bind_param("is", $user_id, $voting_option);

        if ($vote_stmt->execute()) {
            $message = "Your vote for " . strtoupper($voting_option) . " has been recorded successfully!";
            $messageType = 'success';
        } else {
            $message = "Error recording your vote. Please try again.";
            $messageType = 'error';
        }
        $vote_stmt->close();
    }
    $check_stmt->close();
}

// Get voting results
$results = [];
$total_votes = 0;

$parties = ['BJP', 'TMC', 'CON'];
foreach ($parties as $party) {
    $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM count_vote WHERE voting = ?");
    $count_stmt->bind_param("s", $party);
    $count_stmt->execute();
    $count_result = $count_stmt->get_result();
    $count = $count_result->fetch_assoc()['count'];
    $results[$party] = $count;
    $total_votes += $count;
    $count_stmt->close();
}

// Check if current user has voted
$user_has_voted = false;
$user_vote = '';
$user_vote_stmt = $conn->prepare("SELECT voting FROM count_vote WHERE voter_id = ?");
$user_vote_stmt->bind_param("i", $user_id);
$user_vote_stmt->execute();
$user_vote_result = $user_vote_stmt->get_result();
if ($user_vote_result->num_rows > 0) {
    $user_has_voted = true;
    $user_vote = $user_vote_result->fetch_assoc()['voting'];
}
$user_vote_stmt->close();

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php?message=logged_out");
    exit();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Welcome <?php echo htmlspecialchars($user['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    animation: {
                        'fadeIn': 'fadeIn 0.5s ease-in-out',
                        'slideUp': 'slideUp 0.3s ease-out',
                        'pulse-soft': 'pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    }
                }
            }
        }
    </script>
    <style>
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideUp {
            from {
                transform: translateY(20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .vote-card {
            transition: all 0.3s ease;
            background: linear-gradient(145deg, #ffffff, #f0f0f0);
            box-shadow: 20px 20px 60px #bebebe, -20px -20px 60px #ffffff;
        }

        .vote-card:hover {
            transform: translateY(-5px);
            box-shadow: 25px 25px 80px #bebebe, -25px -25px 80px #ffffff;
        }

        .progress-bar {
            transition: width 1s ease-in-out;
        }
    </style>
</head>

<body class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-purple-50">
    <!-- Navigation Bar -->
    <nav class="bg-white/80 backdrop-blur-md shadow-lg mb-8 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-4">
                    <div class="w-12 h-12 bg-gradient-to-tr from-orange-400 to-pink-500 rounded-full flex items-center justify-center shadow-lg ring-2 ring-orange-300 ring-offset-2">
                        <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.955a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.37 2.449a1 1 0 00-.364 1.118l1.287 3.955c.3.921-.755 1.688-1.54 1.118l-3.37-2.449a1 1 0 00-1.176 0l-3.37 2.449c-.785.57-1.84-.197-1.54-1.118l1.287-3.955a1 1 0 00-.364-1.118L2.065 9.382c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.955z" />
                        </svg>
                    </div>

                    <div>
                        <h1 class="text-2xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                            Voting Dashboard
                        </h1>
                        <!-- <p class="text-sm text-gray-500">Democratic Participation Platform</p> -->
                    </div>
                </div>

                <div class="flex items-center space-x-4">
                    <div class="text-right">
                        <p class="text-sm text-gray-500">Welcome back,</p>
                        <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($user['name']); ?></p>
                    </div>
                    <a href="?logout=1" class="bg-gradient-to-r from-red-500 to-pink-600 hover:from-red-600 hover:to-pink-700 text-white px-4 py-2 rounded-xl font-medium flex items-center space-x-2 transition-all duration-300 shadow-lg hover:shadow-xl">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 space-y-8">
        <!-- Message Display -->
        <?php if (!empty($message)): ?>
            <div class="animate-fadeIn">
                <div class="<?php echo $messageType === 'success' ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700'; ?> border-l-4 p-4 rounded-r-lg shadow-md">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <?php if ($messageType === 'success'): ?>
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            <?php else: ?>
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                            <?php endif; ?>
                        </svg>
                        <p class="font-medium"><?php echo htmlspecialchars($message); ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- User Voting Status -->
        <?php if ($user_has_voted): ?>
            <div class="vote-card p-6 rounded-2xl animate-slideUp">
                <div class="flex items-center justify-center space-x-3 text-green-600">
                    <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                    </svg>
                    <div class="text-center">
                        <h3 class="text-xl font-bold">Vote Recorded!</h3>
                        <p class="text-gray-600">You voted for: <span class="font-semibold text-gray-800"><?php echo strtoupper($user_vote); ?></span></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Voting Section -->
        <?php if (!$user_has_voted): ?>
            <div class="vote-card p-8 rounded-2xl animate-slideUp">
                <h2 class="text-3xl font-bold text-center mb-2 bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                    Cast Your Vote
                </h2>
                <p class="text-center text-gray-600 mb-8">Choose your preferred political party</p>

                <form method="POST" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <!-- BJP Button -->
                        <button type="submit" name="vote" value="BJP"
                            class="group relative overflow-hidden bg-gradient-to-r from-orange-400 to-orange-600 hover:from-orange-500 hover:to-orange-700 text-white p-6 rounded-2xl font-bold text-xl transition-all duration-300 transform hover:scale-105 shadow-xl hover:shadow-2xl">
                            <div class="absolute inset-0 bg-white opacity-0 group-hover:opacity-10 transition-opacity duration-300"></div>
                           <div class="relative z-10 flex flex-col items-center space-y-2">
    <svg class="w-8 h-8" viewBox="0 0 24 24" fill="currentColor">
        <path d="M12 2L3 12l9 10 9-10-9-10z" fill="#FF9933"/>  {/* Saffron color */}
        <path d="M12 12l-4.5 5L12 22l4.5-5L12 12z" fill="#FFFFFF"/>  {/* White color */}
        <path d="M12 12l4.5-5L12 2l-4.5 5L12 12z" fill="#138808"/>  {/* Green color */}
        <path d="M12 12l-6 3 6 3 6-3-6-3z" fill="#000080"/>  {/* Navy blue color */}
    </svg>
    <span>BJP</span>
</div>
                        </button>

                        <!-- TMC Button -->
                        <button type="submit" name="vote" value="TMC"
                            class="group relative overflow-hidden bg-gradient-to-r from-green-400 to-green-600 hover:from-green-500 hover:to-green-700 text-white p-6 rounded-2xl font-bold text-xl transition-all duration-300 transform hover:scale-105 shadow-xl hover:shadow-2xl">
                            <div class="absolute inset-0 bg-white opacity-0 group-hover:opacity-10 transition-opacity duration-300"></div>
                            <div class="relative z-10 flex flex-col items-center space-y-2">
  <!-- TMC Shapla (Grass Flower) Symbol -->
  <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
    <!-- Saffron outer petals -->
    <path d="M12 2C7.5 2 4 5.5 4 10c0 2.8 1.5 5.2 3.8 6.5L12 22l4.2-5.5C18.5 15.2 20 12.8 20 10c0-4.5-3.5-8-8-8zm0 14c-2.5 0-4.5-2-4.5-4.5S9.5 7 12 7s4.5 2 4.5 4.5S14.5 16 12 16z" fill="#FF9933"/>
    <!-- White middle petals -->
    <path d="M12 9c-1.7 0-3 1.3-3 3s1.3 3 3 3 3-1.3 3-3-1.3-3-3-3zm0 4c-0.6 0-1-0.4-1-1s0.4-1 1-1 1 0.4 1 1-0.4 1-1 1z" fill="#FFFFFF"/>
    <!-- Green center -->
    <path d="M12 11c-1.1 0-2 0.9-2 2s0.9 2 2 2 2-0.9 2-2-0.9-2-2-2z" fill="#228B22"/>
  </svg>
  <span>TMC</span>
</div>
                        </button>

                        <!-- CON Button -->
                        <button type="submit" name="vote" value="CON"
                            class="group relative overflow-hidden bg-gradient-to-r from-blue-400 to-blue-600 hover:from-blue-500 hover:to-blue-700 text-white p-6 rounded-2xl font-bold text-xl transition-all duration-300 transform hover:scale-105 shadow-xl hover:shadow-2xl">
                            <div class="absolute inset-0 bg-white opacity-0 group-hover:opacity-10 transition-opacity duration-300"></div>
                           <div class="relative z-10 flex flex-col items-center space-y-2">
  <!-- Praying Hands SVG (stylized for CON) -->
  <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 20 20">
    <path d="M9 2C7.9 2 7 2.9 7 4v10c0 1.1.9 2 2 2h2c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2H9zm0 12H8V5h1v9zm2 0h-1V5h1v9z"></path>
  </svg>
  <span>CON</span>
</div>
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Voting Results -->
        <div class="vote-card p-8 rounded-2xl animate-slideUp">
            <h2 class="text-3xl font-bold text-center mb-2 bg-gradient-to-r from-green-600 to-blue-600 bg-clip-text text-transparent">
                Live Voting Results
            </h2>
            <p class="text-center text-gray-600 mb-8">Total Votes: <span class="font-bold text-2xl text-gray-800"><?php echo $total_votes; ?></span></p>

            <div class="space-y-6">
                <?php
                $colors = [
                    'BJP' => ['bg' => 'from-orange-400 to-orange-600', 'text' => 'text-orange-600'],
                    'TMC' => ['bg' => 'from-green-400 to-green-600', 'text' => 'text-green-600'],
                    'CON' => ['bg' => 'from-blue-400 to-blue-600', 'text' => 'text-blue-600']
                ];

                foreach ($results as $party => $votes):
                    $percentage = $total_votes > 0 ? ($votes / $total_votes) * 100 : 0;
                ?>
                    <div class="space-y-2">
                        <div class="flex justify-between items-center">
                            <h3 class="text-xl font-bold <?php echo $colors[$party]['text']; ?>">
                                <?php echo $party; ?>
                            </h3>
                            <div class="text-right">
                                <span class="text-2xl font-bold text-gray-800"><?php echo $votes; ?></span>
                                <span class="text-gray-500 ml-2">(<?php echo number_format($percentage, 1); ?>%)</span>
                            </div>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-4 overflow-hidden">
                            <div class="progress-bar h-full bg-gradient-to-r <?php echo $colors[$party]['bg']; ?> rounded-full shadow-lg"
                                style="width: <?php echo $percentage; ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($total_votes > 0): ?>
                <div class="mt-8 p-4 bg-gradient-to-r from-purple-100 to-pink-100 rounded-xl">
                    <p class="text-center text-gray-700">
                        <strong>Leading Party:</strong>
                        <span class="text-xl font-bold <?php
                                                        $leading_party = array_keys($results, max($results))[0];
                                                        echo $colors[$leading_party]['text'];
                                                        ?>">
                            <?php echo $leading_party; ?>
                        </span>
                        with <?php echo max($results); ?> votes
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Add some interactive animations
        document.addEventListener('DOMContentLoaded', function() {
            // Animate progress bars on load
            setTimeout(() => {
                const progressBars = document.querySelectorAll('.progress-bar');
                progressBars.forEach(bar => {
                    bar.style.width = bar.style.width;
                });
            }, 500);

            // Add click feedback for buttons
            const buttons = document.querySelectorAll('button[type="submit"]');
            buttons.forEach(button => {
                button.addEventListener('click', function(e) {
                    this.style.transform = 'scale(0.95)';
                    setTimeout(() => {
                        this.style.transform = 'scale(1.05)';
                        setTimeout(() => {
                            this.style.transform = '';
                        }, 150);
                    }, 100);
                });
            });
        });
    </script>
</body>

</html>