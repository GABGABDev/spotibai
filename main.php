<?php session_start();
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();

    session_start();
    $_SESSION['alert'] = "You have been logged out.";
    header("Location: index.php");
    exit();



}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Main</title>
    <script src="script.js?v=4" defer></script>
<link rel="stylesheet" href="Style.css?v=4">
</head>
<body class="main_page">
    <?php
    require "db.php";
    if($_SERVER["REQUEST_METHOD"]==="POST" && isset($_POST["user_name"])){
        $username = $_POST["user_name"];
        $password = $_POST["pass_word"];
        $stmt = $conn->prepare("select * from users where username = ?
        and password = ?");
        $stmt->bind_param("ss",$username,$password);
        $stmt->execute();
        $result = $stmt->get_result();


        if($result->num_rows >0){
            $row = $result->fetch_assoc();
            $_SESSION["username"] = $row["username"];
            $_SESSION["user_id"] = $row["user_id"];

            echo "<script>
                   alert('successfully log in');
                   window.location.href = 'main.php';
                   </script>";

            exit();
                 
        }else{
            echo "<script>
                   alert('Invalid username or password!');
                   window.location.href = 'index.php';
                 </script>";
            exit();
        }

    }if (!isset($_SESSION["username"])) {
    header("Location: index.php");
    exit();
    }
// sonngs
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_FILES["song"])) {
        $title = trim($_POST["title"]);
        $user_id = $_SESSION["user_id"];

        if ($_FILES["song"]["error"] !== UPLOAD_ERR_OK) {
            $_SESSION["alert"] = "Upload failed. The file may be too big.";
        } else {
            $ext = strtolower(pathinfo($_FILES["song"]["name"], PATHINFO_EXTENSION));
            $allowed = ["mp3", "wav", "ogg"];

            if (!in_array($ext, $allowed)) {
                $_SESSION["alert"] = "Only mp3, wav, and ogg files are allowed.";
            } else {
                $path = "uploads/" . uniqid() . "." . $ext;

                if (move_uploaded_file($_FILES["song"]["tmp_name"], $path)) {
                    $stmt = $conn->prepare("INSERT INTO songs (user_id, title, file_path) VALUES (?, ?, ?)");
                    $stmt->bind_param("iss", $user_id, $title, $path);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION["alert"] = "Song uploaded!";
                } else {
                    $_SESSION["alert"] = "Could not save the file. Does the uploads folder exist?";
                }
            }
        }
        header("Location: main.php");
        exit();
    }

    // playlistsss
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["playlist_name"])) {
        $name = trim($_POST["playlist_name"]);
        $user_id = $_SESSION["user_id"];

        if ($name === "") {
            $_SESSION["alert"] = "Playlist name can't be empty.";
        } else {
            $stmt = $conn->prepare("INSERT INTO playlists (user_id, name) VALUES (?, ?)");
            $stmt->bind_param("is", $user_id, $name);

            if ($stmt->execute()) {
                $_SESSION["alert"] = "Playlist created!";
            } else {
                $_SESSION["alert"] = "Database error: " . $stmt->error;
            }
            $stmt->close();
        }
        header("Location: main.php");
        exit();
    }

        // add song to playlist
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_song_id"])) {
        $song_id = (int)$_POST["add_song_id"];
        $playlist_id = (int)$_POST["playlist_id"];
        $user_id = $_SESSION["user_id"];

       $stmt = $conn->prepare("SELECT 1 FROM playlists p, songs s
                                WHERE p.playlist_id = ? AND p.user_id = ?
                                AND s.song_id = ?");
        $stmt->bind_param("iii", $playlist_id, $user_id, $song_id);
        $stmt->execute();
        $ok = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($ok) {
            $stmt = $conn->prepare("INSERT IGNORE INTO playlist_songs (playlist_id, song_id) VALUES (?, ?)");
            $stmt->bind_param("ii", $playlist_id, $song_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION["alert"] = "Song added to playlist!";
        } else {
            $_SESSION["alert"] = "Something went wrong.";
        }
        header("Location: main.php");
        exit();
    }
     // ---------- REMOVE SONG FROM PLAYLIST ----------
    if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["remove_song_id"])) {
        $song_id = (int)$_POST["remove_song_id"];
        $playlist_id = (int)$_POST["playlist_id"];
        $user_id = $_SESSION["user_id"];

        // only delete if the playlist belongs to this user
        $stmt = $conn->prepare("DELETE ps FROM playlist_songs ps
                                JOIN playlists p ON p.playlist_id = ps.playlist_id
                                WHERE ps.playlist_id = ? AND ps.song_id = ? AND p.user_id = ?");
        $stmt->bind_param("iii", $playlist_id, $song_id, $user_id);

        if ($stmt->execute()) {
            $_SESSION["alert"] = "Song removed from playlist.";
        } else {
            $_SESSION["alert"] = "Database error: " . $stmt->error;
        }
        $stmt->close();

        header("Location: main.php?playlist=" . $playlist_id);
        exit();
    }

    // playlists for the dropdowns
    $pl_stmt = $conn->prepare("SELECT playlist_id, name FROM playlists WHERE user_id = ?");
    $pl_stmt->bind_param("i", $_SESSION["user_id"]);
    $pl_stmt->execute();
    $my_playlists = $pl_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $pl_stmt->close();
    
    ?>

    <div class="title_class">
        <h1 id="welcome_spotibai_id">welcome to spotibai</h1>
        <h1 id="username_id">Username: <?php echo htmlspecialchars($_SESSION["username"], ENT_QUOTES, 'UTF-8'); ?></h1>
        <a href="main.php?logout=1" id="logout_btn">Logout</a>
    </div>
    <div>
        <form action="main.php" method="POST" enctype="multipart/form-data">
            <input type="text" name="title" required>
            <input type="file" name="song" accept="audio/*" required>
            <button type="submit">Upload</button>
        </form>
    </div>

    <div>
        <h2>Your Songs</h2>
        <?php
        $stmt = $conn->prepare("SELECT s.song_id, s.title, s.file_path, u.username
                                FROM songs s
                                JOIN users u ON u.user_id = s.user_id
                                ORDER BY s.uploaded_at DESC");
        $stmt->execute();
        $songs = $stmt->get_result();

        if ($songs->num_rows === 0) {
            echo "<p>No songs yet. Upload one above!</p>";
        }

        while ($song = $songs->fetch_assoc()) {
            echo "<div>";
            echo "<p>" . htmlspecialchars($song["title"], ENT_QUOTES, 'UTF-8') . " <small>by " . htmlspecialchars($song["username"], ENT_QUOTES, 'UTF-8') . "</small></p>";
            echo "<audio controls src='" . htmlspecialchars($song["file_path"], ENT_QUOTES, 'UTF-8') . "'></audio>";
            if (count($my_playlists) > 0) {
                echo "<form action='main.php' method='POST'>";
                echo "<input type='hidden' name='add_song_id' value='" . (int)$song["song_id"] . "'>";
                echo "<select name='playlist_id'>";
                foreach ($my_playlists as $pl) {
                    echo "<option value='" . (int)$pl["playlist_id"] . "'>" . htmlspecialchars($pl["name"], ENT_QUOTES, 'UTF-8') . "</option>";
                }
                echo "</select>";
                echo "<button type='submit'>Add to playlist</button>";
                echo "</form>";
            }
            echo "</div>";
        }
        $stmt->close();
        ?>
    </div>
    <div>
        <h2>Create Playlist</h2>
        <form action="main.php" method="POST">
            <input type="text" name="playlist_name" placeholder="Playlist name" required>
            <button type="submit">Create</button>
        </form>
    </div>
        <div>
        <h2>Your Playlists <button type="button" id="toggle_playlists">hide</button></h2>
        <div id="playlist_list">
            <?php
            $stmt = $conn->prepare("SELECT playlist_id, name FROM playlists WHERE user_id = ?");
            $stmt->bind_param("i", $_SESSION["user_id"]);
            $stmt->execute();
            $playlists = $stmt->get_result();

            if ($playlists->num_rows === 0) {
                echo "<p>No playlists yet.</p>";
            }

            while ($pl = $playlists->fetch_assoc()) {
                        echo "<p><a href='main.php?playlist=" . (int)$pl["playlist_id"] . "'>" . htmlspecialchars($pl["name"], ENT_QUOTES, 'UTF-8') . "</a></p>";


                // show the songs under the playlist that was clicked
                if (isset($_GET["playlist"]) && (int)$_GET["playlist"] === (int)$pl["playlist_id"]) {
                         $song_stmt = $conn->prepare("SELECT s.song_id, s.title, s.file_path
                                                 FROM songs s
                                                 JOIN playlist_songs ps ON s.song_id = ps.song_id
                                                 WHERE ps.playlist_id = ?");
                    $song_stmt->bind_param("i", $pl["playlist_id"]);
                    $song_stmt->execute();
                    $items = $song_stmt->get_result();

                    echo "<div>";
                    if ($items->num_rows === 0) {
                        echo "<p>No songs in this playlist yet.</p>";
                    }
                    while ($item = $items->fetch_assoc()) {
                        echo "<p>" . htmlspecialchars($item["title"], ENT_QUOTES, 'UTF-8') . "</p>";
                        echo "<audio controls src='" . htmlspecialchars($item["file_path"], ENT_QUOTES, 'UTF-8') . "'></audio>";
                        echo "<form action='main.php' method='POST'>";
                        echo "<input type='hidden' name='remove_song_id' value='" . (int)$item["song_id"] . "'>";
                        echo "<input type='hidden' name='playlist_id' value='" . (int)$pl["playlist_id"] . "'>";
                        echo "<button type='submit'>Remove</button>";
                        echo "</form>";
                    }
                    echo "</div>";
                    $song_stmt->close();
                }
            }
            $stmt->close();
            ?>
        </div>
    </div>

    <?php
    if (isset($_SESSION['alert'])) {
        $msg = json_encode($_SESSION['alert']);
        echo "<script>alert($msg);</script>";
        unset($_SESSION['alert']);

    }

    ?>
    
     <script>
        // Forces reload if browser Back button tries to show page
        window.addEventListener("pageshow", function(event) {
            if (event.persisted) {
                window.location.reload();
            }
        });
    </script>
</body>
    
    
</html>