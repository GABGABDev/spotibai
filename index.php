<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>login</title>
    <script src="script.js" defer></script>
    <link rel="stylesheet" href="Style.css">
</head>
<body>
    <h1 id="Spotibai_title">Spotibai</h1>

    <div class="form">
        <form action="main.php" method="POST">
        <label for="Username" class="username">Username:</label>
        <input type="text" id="name" name="user_name"required><br>
        <label for="password" class="password">Password:</label>
        <input type="password" id="pass" name="pass_word" required>
        <button type="button" id="button">show</button><br>
        <button type="submit" id="Submit_btn">Submit</button>
        <a href="register.php" id="register_btn">Register now</a>
    </form>
         
    </div>

    <?php
    if(isset($_SESSION['alert'])){
        $msg = json_encode($_SESSION['alert']);
        echo "<script>alert($msg);</script>";
        unset($_SESSION['alert']);
    }
    ?>
</body>
</html>