<?php
session_start();

/* ---------- CONFIG ---------- */
const DB_HOST = "localhost";
const DB_USER = "root";
const DB_PASS = "";
const DB_NAME = "netflix_app";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, "UTF-8");
}

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    die("Database connection failed.");
}

/* CSRF token */
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

/* ---------- LOGOUT ---------- */
if (isset($_GET["logout"])) {
    $_SESSION = [];
    session_destroy();
    header("Location: " . basename(__FILE__));
    exit();
}

$error = "";
$success = "";
$activeTab = "login";
$oldUsername = "";
$oldEmail = "";

/* ---------- FORM HANDLING ---------- */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals($_SESSION["csrf"], $_POST["csrf"] ?? "")) {
        $error = "Invalid request. Please reload the page and try again.";

    /* REGISTER */
    } elseif (isset($_POST["register"])) {
        $activeTab = "register";
        $oldUsername = trim($_POST["username"] ?? "");
        $oldEmail = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        if (strlen($oldUsername) < 3 || strlen($oldUsername) > 30) {
            $error = "Username must be between 3 and 30 characters.";
        } elseif (!filter_var($oldEmail, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->bind_param("s", $oldEmail);
            $stmt->execute();
            $stmt->store_result();
            $exists = $stmt->num_rows > 0;
            $stmt->close();

            if ($exists) {
                $error = "An account with this email already exists.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                try {
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                    $stmt->bind_param("sss", $oldUsername, $oldEmail, $hash);
                    $stmt->execute();
                    $stmt->close();
                    $success = "Account created. You can log in now.";
                    $activeTab = "login";
                    $oldUsername = "";
                } catch (mysqli_sql_exception $ex) {
                    $error = $ex->getCode() === 1062
                        ? "An account with this email already exists."
                        : "Could not create the account. Please try again.";
                }
            }
        }

    /* LOGIN */
    } elseif (isset($_POST["login"])) {
        $oldEmail = trim($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";

        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email = ?");
        $stmt->bind_param("s", $oldEmail);
        $stmt->execute();
        $stmt->bind_result($id, $username, $hash);

        if ($stmt->fetch() && password_verify($password, $hash)) {
            $stmt->close();
            session_regenerate_id(true);
            $_SESSION["user_id"] = $id;
            $_SESSION["user"] = $username;
            header("Location: " . basename(__FILE__));
            exit();
        }
        $stmt->close();
        $error = "Incorrect email or password.";
    }
}

/* ---------- LOGGED IN: SHOW THE MOVIES PAGE ---------- */
if (isset($_SESSION["user"])) {
    $page = file_get_contents(__DIR__ . "/movies.html");
    echo str_replace("{{USERNAME}}", e($_SESSION["user"]), $page);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Netflix App - Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #000;
            color: #fff;
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .box { background: #111; padding: 40px; border-radius: 10px; width: 320px; max-width: 90%; }
        .logo { color: #e50914; font-weight: 700; font-size: 1.6rem; letter-spacing: 2px; text-align: center; margin-bottom: 20px; }
        .tabs { display: flex; margin-bottom: 20px; }
        .tabs button { flex: 1; background: #222; color: #bbb; border: none; padding: 10px; cursor: pointer; font-family: inherit; }
        .tabs button.active { background: #e50914; color: #fff; }
        form { display: none; }
        form.active { display: block; }
        input { width: 100%; box-sizing: border-box; padding: 10px; margin: 8px 0; border-radius: 5px; border: none; background: #222; color: #fff; font-family: inherit; }
        .submit { width: 100%; padding: 10px; margin-top: 10px; background: #e50914; color: #fff; border: none; border-radius: 5px; cursor: pointer; font-family: inherit; font-weight: 600; }
        .msg { padding: 10px; border-radius: 5px; margin-bottom: 15px; font-size: 0.9rem; }
        .error { background: #5c1117; color: #ffb3b8; }
        .success { background: #12391f; color: #a8e6bb; }
    </style>
</head>
<body>
<div class="box">
    <div class="logo">NETFLIX APP</div>

    <?php if ($error): ?><div class="msg error"><?= e($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="msg success"><?= e($success) ?></div><?php endif; ?>

    <div class="tabs">
        <button type="button" id="tabLogin" class="<?= $activeTab === 'login' ? 'active' : '' ?>">Login</button>
        <button type="button" id="tabRegister" class="<?= $activeTab === 'register' ? 'active' : '' ?>">Register</button>
    </div>

    <form method="POST" id="formLogin" class="<?= $activeTab === 'login' ? 'active' : '' ?>">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="email" name="email" placeholder="Email" value="<?= $activeTab === 'login' ? e($oldEmail) : '' ?>" required>
        <input type="password" name="password" placeholder="Password" required>
        <button class="submit" name="login">Login</button>
    </form>

    <form method="POST" id="formRegister" class="<?= $activeTab === 'register' ? 'active' : '' ?>">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="text" name="username" placeholder="Username" value="<?= e($oldUsername) ?>" minlength="3" maxlength="30" required>
        <input type="email" name="email" placeholder="Email" value="<?= $activeTab === 'register' ? e($oldEmail) : '' ?>" required>
        <input type="password" name="password" placeholder="Password (min. 6 characters)" minlength="6" required>
        <button class="submit" name="register">Create account</button>
    </form>
</div>

<script>
    const tabs = { login: [document.getElementById("tabLogin"), document.getElementById("formLogin")],
                   register: [document.getElementById("tabRegister"), document.getElementById("formRegister")] };
    Object.entries(tabs).forEach(([name, [btn]]) => {
        btn.addEventListener("click", () => {
            Object.values(tabs).forEach(([b, f]) => { b.classList.remove("active"); f.classList.remove("active"); });
            tabs[name][0].classList.add("active");
            tabs[name][1].classList.add("active");
        });
    });
</script>
</body>
</html>
