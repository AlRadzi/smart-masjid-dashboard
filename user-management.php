<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "smart_ala");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

$limit = 10;
$page = max((int)($_GET['page'] ?? 1), 1);
$offset = ($page - 1) * $limit;
$total_rows = $conn->query("SELECT COUNT(*) AS total FROM users")->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $limit);
$users = $conn->query("SELECT * FROM users ORDER BY id ASC LIMIT $limit OFFSET $offset");

$edit_mode = false;
$edit_id = $edit_username = $edit_email = $edit_phone = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_user'])) {
        $new_username = $_POST['username'];
        $new_password = md5($_POST['password']);
        $new_email = $_POST['email'];
        $new_phone = $_POST['phone'];
        $sql = "INSERT INTO users (username, password, email, phone) VALUES ('$new_username', '$new_password', '$new_email', '$new_phone')";
        $conn->query($sql);
    } elseif (isset($_POST['update_user'])) {
        $id = $_POST['id'];
        $sql = "UPDATE users SET username='{$_POST['username']}', email='{$_POST['email']}', phone='{$_POST['phone']}' WHERE id=$id";
        $conn->query($sql);
    } elseif (isset($_POST['remove_user'])) {
        $id = $_POST['id'];
        $conn->query("DELETE FROM users WHERE id=$id");
    } elseif (isset($_POST['edit_user'])) {
        $edit_mode = true;
        $edit_id = $_POST['id'];
        $edit_username = $_POST['username'];
        $edit_email = $_POST['email'];
        $edit_phone = $_POST['phone'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>User Management - Masjid Al-A'la</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 text-gray-800">
  <div class="flex min-h-screen overflow-hidden">
    <aside class="w-60 bg-[#0097b2] text-white flex flex-col items-center py-8 space-y-6 fixed h-full shadow-lg">
      <img src="LogoTrans.png" alt="Logo" class="w-24 h-24 object-contain rounded-full shadow-md">
      <h1 class="text-xl font-bold -mt-2 tracking-wide">Masjid Al-A'la</h1>
      <nav class="flex flex-col w-full space-y-2 px-4">
        <a href="dashboard.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Dashboard</a>
        <a href="data-management.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Data Management</a>
        <a href="user-management.php" class="py-2 px-4 rounded bg-white text-[#0097b2] font-semibold">User Management</a>
        <a href="monthly-report.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Monthly Report</a>
        <a href="settings.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Settings</a>
        <a href="logout.php" class="py-2 px-4 rounded hover:bg-white hover:text-[#0097b2] transition">Logout</a>
      </nav>
    </aside>

    <header class="ml-60 bg-[#0097b2] text-white shadow flex items-center justify-between px-6 py-4 fixed w-[calc(100%-15rem)] z-10">
      <h2 class="text-xl font-bold tracking-wide">Masjid Al-A'la Dashboard System</h2>
      <div class="flex items-center gap-6 text-sm text-white">
        <div><span class="font-semibold">Username:</span> admin</div>
        <div id="liveDateTime" class="font-mono text-xs"></div>
      </div>
    </header>

    <main class="flex-1 ml-60 p-8 pt-28 min-w-0">
      <h1 class="text-2xl font-bold text-[#0097b2] mb-6">User Management</h1>

      <div class="bg-white p-6 rounded-xl shadow mb-6">
        <form method="POST">
          <input type="hidden" name="id" value="<?= $edit_id ?>">
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <input type="text" name="username" class="border border-gray-300 p-2 rounded w-full" placeholder="Username" value="<?= $edit_username ?>" required>
            <?php if (!$edit_mode): ?>
              <input type="password" name="password" class="border border-gray-300 p-2 rounded w-full" placeholder="Password" required>
            <?php endif; ?>
            <input type="email" name="email" class="border border-gray-300 p-2 rounded w-full" placeholder="Email" value="<?= $edit_email ?>" required>
            <input type="text" name="phone" class="border border-gray-300 p-2 rounded w-full" placeholder="Phone" value="<?= $edit_phone ?>" required>
            <div class="col-span-full">
              <button type="submit" name="<?= $edit_mode ? 'update_user' : 'add_user' ?>" class="w-full bg-[#0097b2] text-white font-semibold py-2 px-4 rounded hover:bg-[#007a8a] mt-2">
                <?= $edit_mode ? 'Update User' : 'Add User' ?>
              </button>
            </div>
          </div>
        </form>
      </div>

      <div class="bg-white p-4 rounded-xl shadow">
        <table class="min-w-full table-auto text-sm">
          <thead class="bg-[#007a8a] text-white">
            <tr>
              <th class="px-4 py-2">ID</th>
              <th class="px-4 py-2">Username</th>
              <th class="px-4 py-2">Email</th>
              <th class="px-4 py-2">Phone</th>
              <th class="px-4 py-2">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-200">
            <?php while ($row = $users->fetch_assoc()): ?>
              <tr class="text-center">
                <td class="px-4 py-2"><?= $row['id'] ?></td>
                <td class="px-4 py-2"><?= $row['username'] ?></td>
                <td class="px-4 py-2"><?= $row['email'] ?></td>
                <td class="px-4 py-2"><?= $row['phone_number'] ?></td>
                <td class="px-4 py-2 space-x-1">
                  <form method="POST" class="inline-block">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <input type="hidden" name="username" value="<?= $row['username'] ?>">
                    <input type="hidden" name="email" value="<?= $row['email'] ?>">
                    <input type="hidden" name="phone" value="<?= $row['phone_number'] ?>">
                    <button type="submit" name="edit_user" class="bg-yellow-400 text-black px-3 py-1 rounded text-xs">Edit</button>
                  </form>
                  <form method="POST" class="inline-block">
                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                    <button type="submit" name="remove_user" class="bg-red-600 text-white px-3 py-1 rounded text-xs hover:bg-red-700">Remove</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>

        <div class="mt-4">
          <ul class="flex justify-center space-x-1 text-sm">
            <li class="<?= $page == 1 ? 'opacity-50' : '' ?>">
              <a class="px-3 py-1 bg-white border rounded" href="?page=<?= $page - 1 ?>">&laquo;</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
              <li>
                <a class="px-3 py-1 border rounded <?= $i == $page ? 'bg-[#0097b2] text-white' : 'bg-white' ?>" href="?page=<?= $i ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>
            <li class="<?= $page == $total_pages ? 'opacity-50' : '' ?>">
              <a class="px-3 py-1 bg-white border rounded" href="?page=<?= $page + 1 ?>">&raquo;</a>
            </li>
          </ul>
        </div>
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
