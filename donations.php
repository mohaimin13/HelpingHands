
<?php
session_start();

require_once "includes/db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION["user_id"];
$userName = $_SESSION["name"];
$userEmail = $_SESSION["email"];
$userRole = $_SESSION["role"];

// Check user role
if ($userRole != "admin" && $userRole != "volunteer" && $userRole != "user") {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$isManager = ($userRole == "admin" || $userRole == "volunteer");

$error = "";
$showForm = false;

// Escape output
function clean($value) {
    return htmlspecialchars($value, ENT_QUOTES, "UTF-8");
}

// Find user ID using email
function findUserId($conn, $email) {
    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $foundId);

    if (mysqli_stmt_fetch($stmt)) {
        mysqli_stmt_close($stmt);
        return $foundId;
    }

    mysqli_stmt_close($stmt);
    return null;
}

// Default form values
$formData = [
    "id" => "",
    "donor_name" => "",
    "donor_email" => "",
    "amount" => "",
    "donation_date" => date("Y-m-d"),
    "payment_method" => "",
    "purpose" => ""
];

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"] ?? "";

    // Add donation
    if ($action == "add") {

        $donorName = trim($_POST["donor_name"] ?? "");
        $donorEmail = trim($_POST["donor_email"] ?? "");
        $amount = $_POST["amount"] ?? "";
        $date = $_POST["donation_date"] ?? "";
        $method = $_POST["payment_method"] ?? "";
        $purpose = trim($_POST["purpose"] ?? "");

        // User can only donate using own account details
        if ($userRole == "user") {
            $donorName = $userName;
            $donorEmail = $userEmail;
        }

        $formData = [
            "id" => "",
            "donor_name" => $donorName,
            "donor_email" => $donorEmail,
            "amount" => $amount,
            "donation_date" => $date,
            "payment_method" => $method,
            "purpose" => $purpose
        ];

        $showForm = true;

        if (
            empty($donorName) ||
            empty($donorEmail) ||
            empty($amount) ||
            empty($date) ||
            empty($method) ||
            empty($purpose)
        ) {
            $error = "Please complete all donation fields.";

        } elseif (!filter_var($donorEmail, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        } elseif (!is_numeric($amount) || $amount <= 0) {
            $error = "Please enter a valid donation amount.";

        } else {

            $donorUserId = null;

            if ($userRole == "user") {
                $donorUserId = $userId;
            } else {
                $donorUserId = findUserId($conn, $donorEmail);
            }

            $sql = "INSERT INTO donations
                    (user_id, donor_name, donor_email, amount,
                     donation_date, payment_method, purpose)
                    VALUES (?, ?, ?, ?, ?, ?, ?)";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "issdsss",
                $donorUserId,
                $donorName,
                $donorEmail,
                $amount,
                $date,
                $method,
                $purpose
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: donations.php");
                exit();
            } else {
                $error = "Donation could not be saved.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    // Update donation
    elseif ($action == "update" && $isManager) {

        $donationId = $_POST["donation_id"] ?? "";
        $donorName = trim($_POST["donor_name"] ?? "");
        $donorEmail = trim($_POST["donor_email"] ?? "");
        $amount = $_POST["amount"] ?? "";
        $date = $_POST["donation_date"] ?? "";
        $method = $_POST["payment_method"] ?? "";
        $purpose = trim($_POST["purpose"] ?? "");

        $formData = [
            "id" => $donationId,
            "donor_name" => $donorName,
            "donor_email" => $donorEmail,
            "amount" => $amount,
            "donation_date" => $date,
            "payment_method" => $method,
            "purpose" => $purpose
        ];

        $showForm = true;

        if (
            empty($donationId) ||
            empty($donorName) ||
            empty($donorEmail) ||
            empty($amount) ||
            empty($date) ||
            empty($method) ||
            empty($purpose)
        ) {
            $error = "Please complete all donation fields.";

        } elseif (!filter_var($donorEmail, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";

        } elseif (!is_numeric($amount) || $amount <= 0) {
            $error = "Please enter a valid donation amount.";

        } else {

            $donorUserId = findUserId($conn, $donorEmail);

            $sql = "UPDATE donations
                    SET user_id = ?, donor_name = ?, donor_email = ?,
                        amount = ?, donation_date = ?,
                        payment_method = ?, purpose = ?
                    WHERE id = ?";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "issdsssi",
                $donorUserId,
                $donorName,
                $donorEmail,
                $amount,
                $date,
                $method,
                $purpose,
                $donationId
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: donations.php");
                exit();
            } else {
                $error = "Donation could not be updated.";
            }

            mysqli_stmt_close($stmt);
        }
    }

    // Delete donation
    elseif ($action == "delete" && $isManager) {

        $donationId = $_POST["donation_id"] ?? "";

        if (!empty($donationId)) {

            $sql = "DELETE FROM donations WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param($stmt, "i", $donationId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        header("Location: donations.php");
        exit();
    }
}

// Load donation for editing
if ($isManager && isset($_GET["edit"])) {

    $editId = $_GET["edit"];

    $sql = "SELECT id, donor_name, donor_email, amount,
                   donation_date, payment_method, purpose
            FROM donations
            WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);

    mysqli_stmt_bind_result(
        $stmt,
        $editDonationId,
        $editDonorName,
        $editDonorEmail,
        $editAmount,
        $editDate,
        $editMethod,
        $editPurpose
    );

    if (mysqli_stmt_fetch($stmt)) {

        $formData = [
            "id" => $editDonationId,
            "donor_name" => $editDonorName,
            "donor_email" => $editDonorEmail,
            "amount" => $editAmount,
            "donation_date" => $editDate,
            "payment_method" => $editMethod,
            "purpose" => $editPurpose
        ];

        $showForm = true;
    }

    mysqli_stmt_close($stmt);
}

// Load donations
if ($isManager) {

    $search = trim($_GET["search"] ?? "");

    if ($search != "") {

        $sql = "SELECT * FROM donations
                WHERE donor_name LIKE ? OR donor_email LIKE ?
                ORDER BY id DESC";

        $stmt = mysqli_prepare($conn, $sql);
        $searchValue = "%" . $search . "%";

        mysqli_stmt_bind_param(
            $stmt,
            "ss",
            $searchValue,
            $searchValue
        );

    } else {

        $sql = "SELECT * FROM donations ORDER BY id DESC";
        $stmt = mysqli_prepare($conn, $sql);
    }

} else {

    $sql = "SELECT * FROM donations
            WHERE user_id = ?
            ORDER BY id DESC";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$donations = [];

while ($row = mysqli_fetch_assoc($result)) {
    $donations[] = $row;
}

mysqli_stmt_close($stmt);

// Calculate statistics
$totalDonations = count($donations);
$totalAmount = 0;

foreach ($donations as $donation) {
    $totalAmount += $donation["amount"];
}

// Set form information
if (!$showForm) {
    if ($userRole == "user") {
        $formData["donor_name"] = $userName;
        $formData["donor_email"] = $userEmail;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donations | HelpingHand</title>
    <link rel="stylesheet" href="donations.css">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">

        <div class="logo">
            <h2>HelpingHands</h2>
        </div>

        <nav class="sidebar-menu">

            <a href="dashboard.php">Dashboard</a>

            <?php if ($isManager) { ?>
                <a href="volunteers.php" class="management-link">Volunteers</a>
                <a href="donations.php" class="active">Donations</a>
                <a href="campaigns.php" class="management-link">Campaigns</a>
                <a href="distribution.php" class="management-link">Distribution</a>
                <a href="reports.php" class="management-link">Reports</a>
            <?php } ?>

            <?php if ($userRole == "user") { ?>
                <a href="donations.php" class="active">Donations</a>
            <?php } ?>

        </nav>

        <form action="logout.php" method="POST" style="margin-top:auto;">
            <button type="submit" class="logout-btn">Logout</button>
        </form>

    </aside>

    <main class="main-content">

        <header class="top-header">

            <div>
                <h1>Donations</h1>

                <p>
                    <?php
                    echo $userRole == "user"
                        ? "Make donations and view your donation history."
                        : "Manage all donation records.";
                    ?>
                </p>
            </div>

            <div class="user-info">
                <span><?php echo clean($userName); ?></span>
            </div>

        </header>

        <?php if ($isManager) { ?>

        <section class="stats-container">

            <div class="stat-card">
                <h3>Total Donations</h3>
                <h2><?php echo $totalDonations; ?></h2>
            </div>

            <div class="stat-card">
                <h3>Total Amount</h3>
                <h2>৳<?php echo number_format($totalAmount, 2); ?></h2>
            </div>

        </section>

        <?php } ?>

        <section class="donation-section">

            <div class="section-header">

                <div>
                    <h2>
                        <?php
                        echo $userRole == "user"
                            ? "My Donation History"
                            : "All Donation Records";
                        ?>
                    </h2>

                    <p>
                        <?php
                        echo $userRole == "user"
                            ? "Your personal donation records."
                            : "View and manage all donations.";
                        ?>
                    </p>
                </div>

                <a
                    href="donations.php?form=1"
                    id="addDonationBtn"
                    style="text-decoration:none;"
                >
                    <?php
                    echo $userRole == "user"
                        ? "+ Make Donation"
                        : "+ Add Donation";
                    ?>
                </a>

            </div>

            <?php if ($isManager) { ?>

            <div class="search-container">

                <form action="donations.php" method="GET">

                    <input
                        type="text"
                        name="search"
                        id="searchDonation"
                        placeholder="Search by donor name or email..."
                        value="<?php echo clean($_GET["search"] ?? ""); ?>"
                    >

                </form>

            </div>

            <?php } ?>

            <div
                class="form-container"
                id="donationFormContainer"
                style="<?php echo ($showForm || isset($_GET["form"])) ? 'display:block;' : 'display:none;'; ?>"
            >

                <h2>
                    <?php
                    echo !empty($formData["id"])
                        ? "Edit Donation"
                        : "Make a Donation";
                    ?>
                </h2>

                <?php if ($error != "") { ?>
                    <p style="color:red; margin-bottom:15px;">
                        <?php echo clean($error); ?>
                    </p>
                <?php } ?>

                <form action="donations.php" method="POST">

                    <input
                        type="hidden"
                        name="donation_id"
                        value="<?php echo clean($formData["id"]); ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="<?php echo !empty($formData["id"]) ? 'update' : 'add'; ?>"
                    >

                    <div class="form-group">

                        <label for="donorName">Donor Name</label>

                        <input
                            type="text"
                            name="donor_name"
                            id="donorName"
                            placeholder="Enter donor name"
                            value="<?php echo clean($formData["donor_name"]); ?>"
                            <?php echo $userRole == "user" ? "readonly" : ""; ?>
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="donorEmail">Email Address</label>

                        <input
                            type="email"
                            name="donor_email"
                            id="donorEmail"
                            placeholder="Enter donor email"
                            value="<?php echo clean($formData["donor_email"]); ?>"
                            <?php echo $userRole == "user" ? "readonly" : ""; ?>
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="donationAmount">Donation Amount (৳)</label>

                        <input
                            type="number"
                            name="amount"
                            id="donationAmount"
                            placeholder="Enter donation amount"
                            min="1"
                            step="0.01"
                            value="<?php echo clean($formData["amount"]); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="donationDate">Donation Date</label>

                        <input
                            type="date"
                            name="donation_date"
                            id="donationDate"
                            value="<?php echo clean($formData["donation_date"]); ?>"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="donationMethod">Payment Method</label>

                        <select name="payment_method" id="donationMethod" required>

                            <option value="">Select Payment Method</option>

                            <option value="Cash"
                                <?php echo $formData["payment_method"] == "Cash" ? "selected" : ""; ?>>
                                Cash
                            </option>

                            <option value="bKash"
                                <?php echo $formData["payment_method"] == "bKash" ? "selected" : ""; ?>>
                                bKash
                            </option>

                            <option value="Nagad"
                                <?php echo $formData["payment_method"] == "Nagad" ? "selected" : ""; ?>>
                                Nagad
                            </option>

                            <option value="Bank Transfer"
                                <?php echo $formData["payment_method"] == "Bank Transfer" ? "selected" : ""; ?>>
                                Bank Transfer
                            </option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="donationPurpose">Donation Purpose</label>

                        <textarea
                            name="purpose"
                            id="donationPurpose"
                            placeholder="Enter donation purpose"
                            required
                        ><?php echo clean($formData["purpose"]); ?></textarea>

                    </div>

                    <div class="form-buttons">

                        <button type="submit" id="saveDonationBtn">
                            <?php
                            echo !empty($formData["id"])
                                ? "Update Donation"
                                : "Submit Donation";
                            ?>
                        </button>

                        <a
                            href="donations.php"
                            id="cancelDonationBtn"
                            style="text-decoration:none; display:inline-block; padding:11px 20px; border-radius:9px; background:#e7e7e9; color:#333; font-size:14px; font-weight:700;"
                        >
                            Cancel
                        </a>

                    </div>

                </form>

            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Donor Name</th>
                            <th>Email</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Payment Method</th>
                            <th>Purpose</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (count($donations) > 0) { ?>

                            <?php foreach ($donations as $donation) { ?>

                                <tr>

                                    <td><?php echo clean($donation["donor_name"]); ?></td>

                                    <td><?php echo clean($donation["donor_email"]); ?></td>

                                    <td>
                                        ৳<?php echo number_format($donation["amount"], 2); ?>
                                    </td>

                                    <td><?php echo clean($donation["donation_date"]); ?></td>

                                    <td><?php echo clean($donation["payment_method"]); ?></td>

                                    <td><?php echo clean($donation["purpose"]); ?></td>

                                    <td>

                                        <?php if ($isManager) { ?>

                                            <a
                                                href="donations.php?edit=<?php echo $donation["id"]; ?>"
                                                class="edit-btn"
                                                style="text-decoration:none; display:inline-block;"
                                            >
                                                Edit
                                            </a>

                                            <form
                                                action="donations.php"
                                                method="POST"
                                                style="display:inline;"
                                            >

                                                <input
                                                    type="hidden"
                                                    name="action"
                                                    value="delete"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="donation_id"
                                                    value="<?php echo $donation["id"]; ?>"
                                                >

                                                <button
                                                    type="submit"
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
                                <td colspan="7" style="text-align:center;">
                                    No donations found.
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
