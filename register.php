
<?php
session_start();
require "db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST["username"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

   
    if ($password !== $confirm_password) {
        $_SESSION['alert'] = "Password not matched!";
        header("Location: register.php");
        exit();
    }

    $check = $conn->prepare("SELECT user_id FROM users WHERE username = ?");
    $check->bind_param("s", $username);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $_SESSION['alert'] = "Username is already taken! Please choose another.";
        $check->close();
        header("Location: register.php");
        exit();
    }
    $check->close();

    $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $username, $password);

    if ($stmt->execute()) {
        $_SESSION['alert'] = "Registration successful!";
        header("Location: index.php");
        exit();
    }
    $stmt->close();
    header("Location: register.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>register</title>
    <script src="script.js" defer></script>
    <link rel="stylesheet" href="Style.css">
</head>
<body class="register_page">
    <h2>Create an Account</h2>
    <form action="register.php" method="POST">
        <label>Username:</label><br>
        <input type="text" name="username" required><br><br>
        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>
        <label>Confirm Password:</label><br>
        <input type="password" name="confirm_password" required><br><br>
        <button type="submit">Register</button>
        <a href="index.php" id="back_login_btn">back to login</a>
    </form>

    <?php
    if (isset($_SESSION['alert'])) {
        $msg = json_encode($_SESSION['alert']);
        echo "<script>alert($msg);</script>";
        unset($_SESSION['alert']);
    }
    ?>
</body>
</html>
