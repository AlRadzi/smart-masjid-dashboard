<?php
session_start();

$conn = new mysqli("localhost", "root", "", "smart_ala");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$update_message = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_SESSION['username'];
    if (isset($_POST['change_username'])) {
        $new_username = $conn->real_escape_string($_POST['new_username']);
        $sql = "UPDATE users SET username='$new_username' WHERE username='$username'";
        if ($conn->query($sql) === TRUE) {
            $_SESSION['username'] = $new_username;
            $update_message = "Username updated successfully!";
        } else {
            $update_message = "Error updating username.";
        }
    } elseif (isset($_POST['change_password'])) {
        $new_password = md5($_POST['new_password']);
        $sql = "UPDATE users SET password='$new_password' WHERE username='$username'";
        if ($conn->query($sql) === TRUE) {
            $update_message = "Password updated successfully!";
        } else {
            $update_message = "Error updating password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Settings - Masjid Al-A'la</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">
  <div class="flex min-h-screen overflow-hidden">
    <!-- Sidebar -->
    <aside class="w-60 bg-[#0097b2] text-white flex flex-col items-center py-8 space-y-6 fixed h-full shadow-lg">
      <img src="LogoTrans.png" alt="Logo" class="w-24 h-24 object-contain rounded-full shadow-md">
      <h1 class="text-xl font-bold -mt-2 tracking-wide">Masjid Al-A'la</h1>
      <nav class="flex flex-col w-full space-y-2 px-4">
        <a href="dashboard.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Dashboard</a>
        <a href="data-management.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Data Management</a>
        <a href="user-management.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">User Management</a>
        <a href="monthly-report.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Monthly Report</a>
        <a href="settings.php" class="py-2 px-4 rounded bg-white text-[#0097b2] font-semibold">Settings</a>
        <a href="logout.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Logout</a>
      </nav>
    </aside>

    <!-- Header -->
    <header class="ml-60 bg-[#0097b2] text-white shadow flex items-center justify-between px-6 py-4 fixed w-[calc(100%-15rem)] z-10">
      <h2 class="text-xl font-bold tracking-wide">Masjid Al-A'la Dashboard System</h2>
      <div class="flex items-center gap-6 text-sm text-white">
        <div><span class="font-semibold">Username:</span> <?= $_SESSION['username'] ?></div>
        <div id="liveDateTime" class="font-mono text-xs"></div>
      </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 ml-60 p-8 pt-28 min-w-0">
      <h1 class="text-2xl font-bold text-[#0097b2] mb-6">Settings</h1>
      <?php if ($update_message): ?>
        <div class="bg-blue-100 text-blue-700 px-4 py-2 rounded mb-6"><?= $update_message ?></div>
      <?php endif; ?>

      <!-- Change Username Form -->
      <div class="bg-white p-6 rounded-xl shadow mb-6">
        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
          <label class="font-semibold">Change Username</label>
          <input type="text" name="new_username" class="border border-gray-300 p-2 rounded w-full" placeholder="New Username" required>
          <div></div>
          <button type="submit" name="change_username" class="bg-[#0097b2] text-white px-6 py-2 rounded hover:bg-[#007a8a] w-full">Change Username</button>
        </form>
      </div>

      <!-- Change Password Form -->
      <div class="bg-white p-6 rounded-xl shadow">
        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
          <label class="font-semibold">Change Password</label>
          <input type="password" name="new_password" class="border border-gray-300 p-2 rounded w-full" placeholder="New Password" required>
          <div></div>
          <button type="submit" name="change_password" class="bg-[#0097b2] text-white px-6 py-2 rounded hover:bg-[#007a8a] w-full">Change Password</button>
        </form>
      </div>
    </main>
  </div>

<script>
  function updateDateTime() {
    const now = new Date();
    const options = {
      weekday: 'short', year: 'numeric', month: 'short', day: 'numeric',
      hour: '2-digit', minute: '2-digit', second: '2-digit'
    };
    document.getElementById('liveDateTime').textContent = now.toLocaleString('en-MY', options);
  }
  setInterval(updateDateTime, 1000);
  updateDateTime();
</script>
</body>
</html>
