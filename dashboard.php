<?php
// dashboard.php

// Database connection settings
$host = 'localhost';
$user = 'root';
$pass = '123456';
$dbname = 'sim_dashboard';

// Connect to MySQL
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Create database if not exists
$conn->query("CREATE DATABASE IF NOT EXISTS $dbname");
$conn->select_db($dbname);

// Create table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
)");

// Handle form submission (aman dengan prepared statement)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['name'])) {
    $stmt = $conn->prepare("INSERT INTO items (name) VALUES (?)");
    $stmt->bind_param("s", $_POST['name']);
    $stmt->execute();
    $stmt->close();
}

session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Sistem Parkir</title>
</head>
<body>
  <h1>Halo <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?> (<?php echo htmlspecialchars($_SESSION['role']); ?>)</h1>
  
  <div id="auth-area"></div>
  <button onclick="handleLogout()">Logout</button>

  <!-- Form tambah item -->
  <form method="POST">
    <input type="text" name="name" placeholder="Nama item baru" required>
    <button type="submit">Tambah Item</button>
  </form>

  <!-- Daftar item -->
  <h2>Daftar Item</h2>
  <ul>
    <?php
    $result = $conn->query("SELECT * FROM items ORDER BY id DESC");
    while ($row = $result->fetch_assoc()) {
        echo "<li>" . htmlspecialchars($row['name']) . "</li>";
    }
    ?>
  </ul>

<script src="app.js"></script>
<script src="logout.js"></script>

</body>
</html>
