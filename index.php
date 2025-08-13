<?php
session_start();

// Login config
$USER = "admin";
$PASS = "admin123";

if (!isset($_SESSION['logged_in'])) {
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if ($_POST['username'] === $USER && $_POST['password'] === $PASS) {
            $_SESSION['logged_in'] = true;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit;
        } else {
            $error = "Login gagal!";
        }
    }

    echo '
    <!DOCTYPE html>
    <html>
    <head>
        <title>Safe WSO</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <style>body{background:#121212;color:white}</style>
    </head>
    <body class="d-flex justify-content-center align-items-center vh-100">
        <form method="post" class="p-4 bg-dark rounded shadow" style="width:300px;">
            <h4 class="mb-3 text-center">Login Safe WSO</h4>';
    if (!empty($error)) echo '<div class="alert alert-danger">' . $error . '</div>';
    echo '
            <input type="text" name="username" class="form-control mb-2" placeholder="Username" required>
            <input type="password" name="password" class="form-control mb-3" placeholder="Password" required>
            <button class="btn btn-primary w-100">Login</button>
        </form>
    </body>
    </html>';
    exit;
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// File actions
$path = isset($_GET['path']) ? $_GET['path'] : getcwd();
if (!file_exists($path)) $path = getcwd();
chdir($path);

function h($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function list_dir($path) {
    $items = scandir($path);
    foreach ($items as $item) {
        if ($item == ".") continue;
        $full = $path . DIRECTORY_SEPARATOR . $item;
        $is_dir = is_dir($full);
        $link = "?path=" . urlencode($full);
        echo "<tr>";
        echo "<td>" . ($is_dir ? "📁" : "📄") . "</td>";
        echo "<td><a href='" . h($link) . "'>" . h($item) . "</a></td>";
        echo "<td>" . ($is_dir ? "-" : filesize($full)) . "</td>";
        echo "<td>
                <a class='btn btn-sm btn-secondary' href='?edit=" . urlencode($full) . "'>Edit</a>
                <a class='btn btn-sm btn-success' href='?download=" . urlencode($full) . "'>Download</a>
                <a class='btn btn-sm btn-danger' href='?delete=" . urlencode($full) . "' onclick='return confirm(\"Hapus?\")'>Delete</a>
              </td>";
        echo "</tr>";
    }
}

if (isset($_GET['delete'])) {
    $target = $_GET['delete'];
    if (is_file($target)) unlink($target);
    header("Location: ?path=" . urlencode(dirname($target)));
    exit;
}

if (isset($_GET['download'])) {
    $file = $_GET['download'];
    if (is_file($file)) {
        header("Content-Disposition: attachment; filename=" . basename($file));
        header("Content-Type: application/octet-stream");
        readfile($file);
        exit;
    }
}

if (isset($_GET['edit'])) {
    $file = $_GET['edit'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        file_put_contents($file, $_POST['content']);
        header("Location: ?path=" . urlencode(dirname($file)));
        exit;
    }
    $content = file_get_contents($file);
    echo "<!DOCTYPE html><html><head><title>Edit</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>body{background:#121212;color:white}</style></head><body class='p-4'>";
    echo "<h4>Edit: " . h(basename($file)) . "</h4>";
    echo "<form method='post'><textarea name='content' class='form-control mb-3' rows='20'>" . h($content) . "</textarea>
    <button class='btn btn-primary'>Simpan</button> <a class='btn btn-secondary' href='?path=" . urlencode(dirname($file)) . "'>Kembali</a></form>";
    echo "</body></html>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $up = $_FILES['file'];
    $allow = ['txt','html'];
    $ext = strtolower(pathinfo($up['name'], PATHINFO_EXTENSION));
    if (in_array($ext, $allow)) {
        $target = $path . DIRECTORY_SEPARATOR . basename($up['name']);
        if (is_writable($path)) {
            move_uploaded_file($up['tmp_name'], $target);
        } else {
            echo "<div class='alert alert-danger'>Folder tidak bisa ditulis: $path</div>";
        }
    }
    header("Location: ?path=" . urlencode($path));
    exit;
}

echo "<!DOCTYPE html><html><head><title>Safe WSO</title>
<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'>
<style>body{background:#121212;color:white} a{color:#0df}</style></head><body class='p-4'>";
echo "<div class='mb-3'><h4>Safe WSO File Manager</h4>";
echo "<a href='?logout=1' class='btn btn-sm btn-warning'>Logout</a></div>";
echo "<div class='mb-3'><strong>Path: </strong>" . h($path) . "</div>";
echo "<form method='post' enctype='multipart/form-data' class='mb-3'>
<input type='file' name='file' class='form-control mb-2' required>
<button class='btn btn-success'>Upload</button>
</form>";

echo "<table class='table table-dark table-striped'><thead><tr><th>#</th><th>Nama</th><th>Ukuran</th><th>Aksi</th></tr></thead><tbody>";
list_dir($path);
echo "</tbody></table>";
echo "</body></html>";
?>