
<?php

$cookieLifetime = 0;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["rememberMe"])) {
    $cookieLifetime = 30 * 24 * 60 * 60;
}

session_set_cookie_params([
    "lifetime" => $cookieLifetime,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]),
    "httponly" => true,
    "samesite" => "Lax"
]);

session_start();

require_once "includes/db.php";

$loginError = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {

        $loginError = "Please enter your email and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $loginError = "Please enter a valid email address.";

    } else {

        $sql = "SELECT id, name, email, password, role FROM users WHERE email = ?";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) == 1) {

            mysqli_stmt_bind_result(
                $stmt,
                $userId,
                $userName,
                $userEmail,
                $userPassword,
                $userRole
            );

            mysqli_stmt_fetch($stmt);

            if (password_verify($password, $userPassword) || $password === $userPassword)  {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $userId;
                $_SESSION["name"] = $userName;
                $_SESSION["email"] = $userEmail;
                $_SESSION["role"] = $userRole;

                mysqli_stmt_close($stmt);
                mysqli_close($conn);

               header("Location: dashboard.php");
                exit();

            } else {

                $loginError = "Invalid email or password.";
            }

        } else {

            $loginError = "Invalid email or password.";
        }

        mysqli_stmt_close($stmt);
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>HelpingHands - Login</title>

    <link rel="stylesheet" href="login.css">
</head>

<body>

    <div class="login-container">

        <div class="login-left">

            <div class="brand">
                <h1>HelpingHands</h1>
            </div>

            <div class="welcome-text">
                <p>
                    Together We Rise, Together We Care,
                    Together We Build a Better Tomorrow.
                </p>
            </div>

        </div>

        <div class="login-right">

            <div class="login-box">

                <h2>Welcome Back!</h2>

                <p class="login-subtitle">
                    Login to your HelpingHands account
                </p>

                <form id="loginForm" action="login.php" method="POST">

                    <p id="loginError" class="login-error"
                       style="<?php echo !empty($loginError) ? 'display:block;' : 'display:none;'; ?>">

                        <?php echo htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8'); ?>

                    </p>

                    <div class="input-group">

                        <label for="email">
                            <span class="field-icon">✉</span>
                            Email Address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="Enter your email"
                            value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >

                    </div>

                    <div class="input-group">

                        <label for="password">
                            <span class="field-icon">🔒</span>
                            Password
                        </label>

                        <div class="password-box">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter your password"
                                required
                            >

                        </div>

                    </div>

                    <div class="login-options">

                        <label class="remember-me">

                            <input
                                type="checkbox"
                                id="rememberMe"
                                name="rememberMe"
                                value="1"
                            >

                            Remember me

                        </label>

                        

                    </div>

                    <button type="submit" class="login-btn">

                        <span class="login-icon">➜</span>
                        Login

                    </button>

                </form>

                <p class="register-text">

                    Don't have an account?

                    <a href="register.php">
                        Create an account
                    </a>

                </p>

            </div>

        </div>

    </div>

</body>
</html>
