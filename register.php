
<?php
require_once "includes/db.php";

$message = "";
$messageType = "";
$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirmPassword"] ?? "";

    if (empty($name) || empty($email) || empty($password) || empty($confirmPassword)) {

        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $messageType = "error";

    } elseif (strlen($password) < 6) {

        $message = "Password must be at least 6 characters.";
        $messageType = "error";

    } elseif ($password != $confirmPassword) {

        $message = "Passwords do not match.";
        $messageType = "error";

    } else {

        $checkSql = "SELECT id FROM users WHERE email = ?";
        $checkStmt = mysqli_prepare($conn, $checkSql);

        mysqli_stmt_bind_param($checkStmt, "s", $email);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_store_result($checkStmt);

        if (mysqli_stmt_num_rows($checkStmt) > 0) {

            $message = "This email is already registered.";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $insertSql = "INSERT INTO users (name, email, password, role)
                          VALUES (?, ?, ?, 'user')";

            $insertStmt = mysqli_prepare($conn, $insertSql);

            mysqli_stmt_bind_param(
                $insertStmt,
                "sss",
                $name,
                $email,
                $hashedPassword
            );

            if (mysqli_stmt_execute($insertStmt)) {

                mysqli_stmt_close($insertStmt);
                mysqli_stmt_close($checkStmt);

                header("Location: login.php");
                exit();

            } else {

                $message = "Registration failed. Please try again.";
                $messageType = "error";
            }

            if (isset($insertStmt)) {
                mysqli_stmt_close($insertStmt);
            }
        }

        mysqli_stmt_close($checkStmt);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register - HelpingHands</title>

    <link rel="stylesheet" href="register.css">
</head>

<body>

    <div class="register-container">

        <div class="register-left">

            <div class="brand">
                <h1>HelpingHands</h1>
                <p>Together We Rise, Together We Care, Together We Build a Better Tomorrow</p>
            </div>

        </div>

        <div class="register-right">

            <div class="register-box">

                <h2>Create Account</h2>
                <p>Register your account to get started</p>

                <form id="registerForm" action="register.php" method="POST">

                    <div class="input-group">
                        <label for="name">Full Name</label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="Enter your full name"
                            value="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="email">Email</label>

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
                        <label for="password">Password</label>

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

                    <div class="input-group">
                        <label for="confirmPassword">Confirm Password</label>

                        <div class="password-box">

                            <input
                                type="password"
                                id="confirmPassword"
                                name="confirmPassword"
                                placeholder="Confirm your password"
                                required
                            >

                        </div>
                    </div>

                    <button type="submit" class="register-btn">
                        Create Account
                    </button>

                </form>

                <p class="login-link">
                    Already have an account?
                    <a href="login.php">Login</a>
                </p>

            </div>

        </div>

    </div>

    <?php if (!empty($message)) { ?>

    <div class="message-overlay show" id="messageModal">

        <div class="message-box">

            <div class="message-icon">
                <?php
                if ($messageType == "success") {
                    echo "&#10003;";
                } else {
                    echo "&#10007;";
                }
                ?>
            </div>

            <h2>
                <?php
                if ($messageType == "success") {
                    echo "Success!";
                } else {
                    echo "Error!";
                }
                ?>
            </h2>

            <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>

            <div class="message-actions">

                <form action="register.php" method="GET">
                    <button type="submit">OK</button>
                </form>

            </div>

        </div>

    </div>

    <?php } ?>

</body>
</html>
