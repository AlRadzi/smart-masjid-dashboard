<?php
session_start();
$conn = new mysqli("localhost", "root", "", "smart_ala");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$login_error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = trim($conn->real_escape_string($_POST['username']));
    $pass = trim($conn->real_escape_string($_POST['password']));
    $hashed_pass = md5($pass); // Ideally, use password_hash() and password_verify() instead of md5

    // Updated SQL to use the new 'users' table structure
    $sql = "SELECT * FROM users WHERE username = '$user' AND password = '$hashed_pass'";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        $_SESSION['username'] = $user;
        header("Location: dashboard.php");
        exit();
    } else {
        $login_error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Masjid Al-A'la</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
  <div class="bg-white shadow-xl rounded-xl p-8 w-full max-w-md text-center">
    <img src="LogoIndex.png" alt="LogoIndex.png" class="mx-auto w-24 mb-4">
    <h1 class="text-2xl font-bold text-[#0097b2] mb-1">Masjid Al-A'la Energy Dashboard</h1>
    <p class="text-sm text-gray-600 mb-6 font-semibold">Log In</p>

    <?php if (!empty($login_error)): ?>
      <div class="bg-red-100 text-red-700 p-3 rounded-md mb-4 text-sm">
        <?= $login_error ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4 text-left">
      <div>
        <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
        <input type="text" id="username" name="username" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#0097b2] focus:border-[#0097b2]" required>
      </div>
      <div>
        <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
        <input type="password" id="password" name="password" class="mt-1 block w-full px-4 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#0097b2] focus:border-[#0097b2]" required>
      </div>
      <button type="submit" class="w-full bg-[#0097b2] hover:bg-[#007a8a] text-white font-semibold py-2 px-4 rounded-md">Log In</button>
    </form>

    <div class="mt-4 text-sm text-gray-600">
      Don't have an account? <a href="signup.php" class="text-[#0097b2] font-semibold hover:underline">Sign Up</a>
    </div>
  </div>
</body>
</html>
