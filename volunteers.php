
<?php
session_start();

require_once "includes/db.php";

// Check Login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userName = $_SESSION["name"];
$userRole = $_SESSION["role"];

// Only Admin and Volunteer can access
if ($userRole != "admin" && $userRole != "volunteer") {
    header("Location: dashboard.php");
    exit();
}

$message = "";
$error = "";

$showForm = false;
$editMode = false;

$name = "";
$email = "";
$phone = "";
$address = "";
$status = "Active";
$volunteerId = "";


if (isset($_SESSION["message"])) {
    $message = $_SESSION["message"];
    unset($_SESSION["message"]);
}

// Add or Edit Form
if ($userRole == "admin" && isset($_GET["action"])) {

    $showForm = true;

    if ($_GET["action"] == "edit" && isset($_GET["id"])) {

        $volunteerId = $_GET["id"];

        $stmt = mysqli_prepare(
            $conn,
            "SELECT * FROM volunteers WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $volunteerId);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $volunteer = mysqli_fetch_assoc($result);

        if ($volunteer) {
            $editMode = true;
            $name = $volunteer["name"];
            $email = $volunteer["email"];
            $phone = $volunteer["phone"];
            $address = $volunteer["address"];
            $status = $volunteer["status"];
        } else {
            $showForm = false;
            $error = "Volunteer not found!";
        }

        mysqli_stmt_close($stmt);
    }

    if ($_GET["action"] == "add") {
        $showForm = true;
    }
}

// Save Volunteer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["saveVolunteer"])) {

    if ($userRole != "admin") {
        header("Location: volunteers.php");
        exit();
    }

    $volunteerId = $_POST["volunteerId"];
    $name = trim($_POST["volunteerName"]);
    $email = trim($_POST["volunteerEmail"]);
    $phone = trim($_POST["volunteerPhone"]);
    $address = trim($_POST["volunteerAddress"]);
    $status = $_POST["volunteerStatus"];

    $showForm = true;
    $editMode = !empty($volunteerId);

    // Basic validation
    if (
        empty($name) ||
        empty($email) ||
        empty($phone) ||
        empty($address)
    ) {
        $error = "All fields are required!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address!";
    } else {

        if ($editMode) {

            // Find volunteer's user account
            $stmt = mysqli_prepare(
                $conn,
                "SELECT user_id FROM volunteers WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $volunteerId);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $oldVolunteer = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$oldVolunteer) {
                $error = "Volunteer not found!";
            } else {

                $userId = $oldVolunteer["user_id"];

                // Check duplicate email
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id FROM users WHERE email = ? AND id != ?"
                );

                mysqli_stmt_bind_param($stmt, "si", $email, $userId);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) > 0) {
                    $error = "This email is already used by another account!";
                }

                mysqli_stmt_close($stmt);

                if (empty($error)) {

                    mysqli_begin_transaction($conn);

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE users SET name = ?, email = ? WHERE id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "ssi",
                        $name,
                        $email,
                        $userId
                    );

                    $userUpdated = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    $stmt = mysqli_prepare(
                        $conn,
                        "UPDATE volunteers SET name = ?, email = ?, phone = ?, address = ?, status = ? WHERE id = ?"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sssssi",
                        $name,
                        $email,
                        $phone,
                        $address,
                        $status,
                        $volunteerId
                    );

                    $volunteerUpdated = mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);

                    if ($userUpdated && $volunteerUpdated) {
                        mysqli_commit($conn);

                        $_SESSION["message"] = "Volunteer updated successfully!";
                        header("Location: volunteers.php");
                        exit();
                    } else {
                        mysqli_rollback($conn);
                        $error = "Unable to update volunteer!";
                    }
                }
            }

        } else {

            // New Volunteer Password
            $password = $_POST["volunteerPassword"];
            $confirmPassword = $_POST["confirmPassword"];

            if (strlen($password) < 6) {
                $error = "Password must be at least 6 characters long!";
            } elseif ($password != $confirmPassword) {
                $error = "Passwords do not match!";
            } else {

                // Check existing email
                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT id FROM users WHERE email = ?"
                );

                mysqli_stmt_bind_param($stmt, "s", $email);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);

                if (mysqli_num_rows($result) > 0) {
                    $error = "This email already has an account!";
                }

                mysqli_stmt_close($stmt);

                if (empty($error)) {

                    $hashedPassword = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    mysqli_begin_transaction($conn);

                    // Create user account
                    $stmt = mysqli_prepare(
                        $conn,
                        "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'volunteer')"
                    );

                    mysqli_stmt_bind_param(
                        $stmt,
                        "sss",
                        $name,
                        $email,
                        $hashedPassword
                    );

                    $userCreated = mysqli_stmt_execute($stmt);
                    $userId = mysqli_insert_id($conn);

                    mysqli_stmt_close($stmt);

                    if ($userCreated) {

                        // Insert volunteer information
                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO volunteers (user_id, name, email, phone, address, status) VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        mysqli_stmt_bind_param(
                            $stmt,
                            "isssss",
                            $userId,
                            $name,
                            $email,
                            $phone,
                            $address,
                            $status
                        );

                        $volunteerCreated = mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);

                        if ($volunteerCreated) {
                            mysqli_commit($conn);

                            $_SESSION["message"] = "Volunteer account created successfully!";
                            header("Location: volunteers.php");
                            exit();
                        } else {
                            mysqli_rollback($conn);
                            $error = "Unable to create volunteer!";
                        }

                    } else {
                        mysqli_rollback($conn);
                        $error = "Unable to create volunteer account!";
                    }
                }
            }
        }
    }
}

// Delete Volunteer
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["deleteVolunteer"])) {

    if ($userRole != "admin") {
        header("Location: volunteers.php");
        exit();
    }

    $deleteId = $_POST["deleteId"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT user_id FROM volunteers WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $deleteId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $volunteer = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($volunteer) {

        $userId = $volunteer["user_id"];

        // Deleting user also deletes volunteer due to ON DELETE CASCADE
        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM users WHERE id = ? AND role = 'volunteer'"
        );

        mysqli_stmt_bind_param($stmt, "i", $userId);

        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            $_SESSION["message"] = "Volunteer and login account deleted successfully!";
        } else {
            $_SESSION["message"] = "Unable to delete volunteer!";
        }

        mysqli_stmt_close($stmt);

    } else {
        $_SESSION["message"] = "Volunteer not found!";
    }

    header("Location: volunteers.php");
    exit();
}

// Search
$search = "";

if (isset($_GET["search"])) {
    $search = trim($_GET["search"]);
}

$searchText = "%" . $search . "%";

// Get Volunteers
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM volunteers WHERE name LIKE ? OR email LIKE ? ORDER BY id DESC"
);

mysqli_stmt_bind_param($stmt, "ss", $searchText, $searchText);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$volunteers = [];

while ($row = mysqli_fetch_assoc($result)) {
    $volunteers[] = $row;
}

mysqli_stmt_close($stmt);

// Statistics
$totalResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM volunteers"
);

$totalVolunteers = mysqli_fetch_assoc($totalResult)["total"];

$activeResult = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM volunteers WHERE status = 'Active'"
);

$activeVolunteers = mysqli_fetch_assoc($activeResult)["total"];

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteers | HelpingHand</title>
    <link rel="stylesheet" href="volunteers.css">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <div class="logo">
            <h2>HelpingHands</h2>
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php">Dashboard</a>
            <a href="volunteers.php" class="active">Volunteers</a>
            <a href="donations.php">Donations</a>
            <a href="campaigns.php">Campaigns</a>
            <a href="distribution.php">Distribution</a>
            <a href="reports.php">Reports</a>
        </nav>

        <form action="logout.php" method="POST" style="margin-top:auto;">
            <button type="submit" class="logout-btn">Logout</button>
        </form>

    </aside>

    <main class="main-content">

        <header class="top-header">
            <div>
                <h1>Volunteers</h1>
                <p>Manage your volunteers</p>
            </div>

            <div class="user-info">
                <span><?php echo htmlspecialchars($userName); ?></span>
            </div>
        </header>

        <?php if (!empty($message)) { ?>
            <p><?php echo htmlspecialchars($message); ?></p>
        <?php } ?>

        <?php if (!empty($error)) { ?>
            <p style="color: red;">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php } ?>

        <section class="stats-container">

            <div class="stat-card">
                <h3>Total Volunteers</h3>
                <h2><?php echo $totalVolunteers; ?></h2>
            </div>

            <div class="stat-card">
                <h3>Active Volunteers</h3>
                <h2><?php echo $activeVolunteers; ?></h2>
            </div>

        </section>

        <section class="volunteer-section">

            <div class="section-header">

                <div>
                    <h2>Volunteer List</h2>
                    <p>View and manage all volunteers</p>
                </div>

                <?php if ($userRole == "admin") { ?>
                    <a href="volunteers.php?action=add">
                        <button type="button" id="addVolunteerBtn">
                            + Add Volunteer
                        </button>
                    </a>
                <?php } ?>

            </div>

            <div class="search-container">

                <form action="volunteers.php" method="GET">
                    <input
                        type="text"
                        name="search"
                        placeholder="Search by name or email..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >
                    <button type="submit">Search</button>
                </form>

            </div>

            <?php if ($showForm && $userRole == "admin") { ?>

                <div class="form-container" style="display: block;">

                    <h2>
                        <?php echo $editMode ? "Edit Volunteer" : "Add New Volunteer"; ?>
                    </h2>

                    <form action="volunteers.php" method="POST">

                        <input
                            type="hidden"
                            name="volunteerId"
                            value="<?php echo htmlspecialchars($volunteerId); ?>"
                        >

                        <div class="form-group">
                            <label>Full Name</label>
                            <input
                                type="text"
                                name="volunteerName"
                                placeholder="Enter full name"
                                value="<?php echo htmlspecialchars($name); ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Email Address</label>
                            <input
                                type="email"
                                name="volunteerEmail"
                                placeholder="Enter email address"
                                value="<?php echo htmlspecialchars($email); ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Phone Number</label>
                            <input
                                type="tel"
                                name="volunteerPhone"
                                placeholder="Enter phone number"
                                value="<?php echo htmlspecialchars($phone); ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Address</label>
                            <textarea
                                name="volunteerAddress"
                                placeholder="Enter address"
                                required
                            ><?php echo htmlspecialchars($address); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Status</label>
                            <select name="volunteerStatus">
                                <option value="Active" <?php if ($status == "Active") echo "selected"; ?>>
                                    Active
                                </option>
                                <option value="Inactive" <?php if ($status == "Inactive") echo "selected"; ?>>
                                    Inactive
                                </option>
                            </select>
                        </div>

                        <?php if (!$editMode) { ?>

                            <div class="form-group">
                                <label>Password</label>
                                <input
                                    type="password"
                                    name="volunteerPassword"
                                    placeholder="Create login password"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label>Confirm Password</label>
                                <input
                                    type="password"
                                    name="confirmPassword"
                                    placeholder="Confirm password"
                                    required
                                >
                            </div>

                        <?php } ?>

                        <div class="form-buttons">

                            <button
                                type="submit"
                                name="saveVolunteer"
                            >
                                <?php echo $editMode ? "Update Volunteer" : "Create Volunteer Account"; ?>
                            </button>

                            <a href="volunteers.php">
                                <button type="button">Cancel</button>
                            </a>

                        </div>

                    </form>

                </div>

            <?php } ?>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($volunteers) > 0) { ?>

                            <?php foreach ($volunteers as $volunteer) { ?>

                                <tr>

                                    <td>
                                        <?php echo htmlspecialchars($volunteer["name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($volunteer["email"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($volunteer["phone"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($volunteer["address"]); ?>
                                    </td>

                                    <td>
                                        <span class="<?php echo $volunteer["status"] == "Active" ? "status-active" : "status-inactive"; ?>">
                                            <?php echo htmlspecialchars($volunteer["status"]); ?>
                                        </span>
                                    </td>

                                    <td>

                                        <?php if ($userRole == "admin") { ?>

                                            <a href="volunteers.php?action=edit&id=<?php echo $volunteer["id"]; ?>">
                                                <button type="button" class="edit-btn">
                                                    Edit
                                                </button>
                                            </a>

                                            <form action="volunteers.php" method="POST" style="display: inline;">

                                                <input
                                                    type="hidden"
                                                    name="deleteId"
                                                    value="<?php echo $volunteer["id"]; ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    name="deleteVolunteer"
                                                    class="delete-btn"
                                                >
                                                    Delete
                                                </button>

                                            </form>

                                        <?php } ?>

                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="6" style="text-align: center;">
                                    No volunteers found.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
