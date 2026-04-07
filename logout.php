<?php
session_start();  // Start session to access session variables
if (isset($_POST['confirm_logout'])) {  // Check if user confirmed logout
    session_unset();  // Clear all session variables
    session_destroy();  // Destroy the session
    header("Location: public-dashboard.php");  // Redirect to public dashboard
    exit();  // Ensure script stops execution
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Logout - Masjid Al-A'la</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
  <div class="bg-white shadow-xl rounded-xl p-10 max-w-md text-center">
    <h2 class="text-2xl font-bold text-[#0097b2] mb-6">Log Out Confirmation</h2>
    <p class="mb-6 text-gray-700">Are you sure you want to log out from Masjid Al-A'la Dashboard?</p>
    <form method="POST" class="space-x-4">
      <button type="submit" name="confirm_logout" class="bg-[#0097b2] text-white px-6 py-2 rounded hover:bg-[#007a8a] font-semibold">Yes, Log Out</button>
      <a href="dashboard.php" class="bg-gray-400 text-white px-6 py-2 rounded hover:bg-gray-500 font-semibold">Cancel</a>
    </form>
  </div>
</body>
</html>
