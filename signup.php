<?php
session_start();
$conn = new mysqli("localhost", "root", "", "smart_ala");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$signup_error = $signup_success = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $email = $_POST['email'];
    $phone_number = $_POST['phone'];
    $ic_mykad_number = $_POST['ic'];

    // Validate if passwords match
    if ($password !== $confirm_password) {
        $signup_error = "Passwords do not match.";
    } else {
        // Check if username or IC/MyKad is already taken
        $sql_check = "SELECT * FROM users WHERE username = '$username' OR ic_mykad_number = '$ic_mykad_number'";
        $result_check = $conn->query($sql_check);
        if ($result_check->num_rows > 0) {
            $signup_error = "Username or IC/MyKad is already in use.";
        } else {
            // Hash the password
            $hashed_password = md5($password); // Note: Consider using password_hash() for better security

            // Insert the new user into the database
            $sql_insert = "INSERT INTO users (username, password, email, phone_number, ic_mykad_number) 
                           VALUES ('$username', '$hashed_password', '$email', '$phone_number', '$ic_mykad_number')";

            if ($conn->query($sql_insert) === TRUE) {
                $signup_success = "Sign-up successful! You can now log in.";
            } else {
                $signup_error = "Error: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign Up - Masjid Al-A'la</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">
  <div class="bg-white w-full max-w-md p-8 rounded-2xl shadow-xl">
    <div class="text-center mb-6">
      <img src="LogoIndex.png" alt="Logo" class="mx-auto w-20 mb-2">
      <h1 class="text-2xl font-bold text-[#0097b2]">Masjid Al-A'la Energy Dashboard</h1>
      <p class="text-gray-600">Sign Up</p>
    </div>

    <!-- Display Error or Success Messages -->
    <?php if (!empty($signup_error)): ?>
      <div class="bg-red-100 text-red-700 px-4 py-2 rounded mb-4 text-sm">
        <?= $signup_error ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($signup_success)): ?>
      <div class="bg-green-100 text-green-700 px-4 py-2 rounded mb-4 text-sm">
        <?= $signup_success ?>
      </div>
    <?php endif; ?>

    <!-- Sign Up Form -->
    <form method="POST">
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Username</label>
          <input type="text" name="username" class="w-full mt-1 px-4 py-2 border rounded-lg focus:ring focus:ring-[#0097b2] focus:outline-none" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Password</label>
          <input type="password" name="password" class="w-full mt-1 px-4 py-2 border rounded-lg focus:ring focus:ring-[#0097b2] focus:outline-none" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Confirm Password</label>
          <input type="password" name="confirm_password" class="w-full mt-1 px-4 py-2 border rounded-lg focus:ring focus:ring-[#0097b2] focus:outline-none" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Email</label>
          <input type="email" name="email" class="w-full mt-1 px-4 py-2 border rounded-lg focus:ring focus:ring-[#0097b2] focus:outline-none" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Phone Number</label>
          <input type="text" name="phone" class="w-full mt-1 px-4 py-2 border rounded-lg focus:ring focus:ring-[#0097b2] focus:outline-none" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">IC/MyKad Number</label>
          <input type="text" name="ic" class="w-full mt-1 px-4 py-2 border rounded-lg focus:ring focus:ring-[#0097b2] focus:outline-none" required>
        </div>
      </div>
      <button type="submit" class="w-full mt-6 bg-[#0097b2] text-white py-2 rounded-lg font-semibold hover:bg-[#007a8a]">Sign Up</button>
    </form>

    <p class="text-center text-sm text-gray-600 mt-4">Already have an account? <a href="index.php" class="text-[#0097b2] font-semibold hover:underline">Log In</a></p>
  </div>
</body>
</html>
