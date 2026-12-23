
<?php
session_start();

require_once "includes/db.php";

// Login Check
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Role Check
$userRole = $_SESSION["role"];

if ($userRole != "admin" && $userRole != "volunteer") {
    header("Location: dashboard.php");
    exit();
}

$userName = $_SESSION["name"];
$userId = $_SESSION["user_id"];

$message = "";
$error = "";

// Secure Output
function clean($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}


// Add, Update and Delete
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"] ?? "";

    // Delete Distribution
    if ($action == "delete") {

        $id = (int)($_POST["distribution_id"] ?? 0);

        $stmt = mysqli_prepare(
            $conn,
            "DELETE FROM distributions WHERE id = ?"
        );

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: distribution.php?message=deleted");
            exit();
        } else {
            $error = "Unable to delete distribution.";
        }

        mysqli_stmt_close($stmt);
    }


    // Save Distribution
    if ($action == "save") {

        $id = (int)($_POST["distribution_id"] ?? 0);

        $recipientName = trim($_POST["recipientName"] ?? "");
        $phone = trim($_POST["recipientPhone"] ?? "");
        $address = trim($_POST["recipientAddress"] ?? "");
        $itemName = trim($_POST["itemName"] ?? "");
        $quantity = (int)($_POST["quantity"] ?? 0);
        $date = $_POST["distributionDate"] ?? "";
        $status = $_POST["distributionStatus"] ?? "";

        // Validation
        if (
            empty($recipientName) ||
            empty($phone) ||
            empty($address) ||
            empty($itemName) ||
            empty($date)
        ) {
            $error = "Please fill in all required fields.";

        } elseif ($quantity <= 0) {

            $error = "Please enter a valid quantity!";

        } elseif (
            !in_array($status, ["Pending", "Distributed"])
        ) {

            $error = "Invalid distribution status.";

        } else {

            if ($id > 0) {

                // Update Distribution
                $sql = "UPDATE distributions SET
                        recipient_name = ?,
                        phone = ?,
                        address = ?,
                        item_name = ?,
                        quantity = ?,
                        distribution_date = ?,
                        status = ?
                        WHERE id = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssissi",
                    $recipientName,
                    $phone,
                    $address,
                    $itemName,
                    $quantity,
                    $date,
                    $status,
                    $id
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: distribution.php?message=updated");
                    exit();
                } else {
                    $error = "Distribution update failed.";
                }

                mysqli_stmt_close($stmt);

            } else {

                // Add Distribution
                $sql = "INSERT INTO distributions
                        (recipient_name, phone, address, item_name,
                         quantity, distribution_date, status, created_by)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssissi",
                    $recipientName,
                    $phone,
                    $address,
                    $itemName,
                    $quantity,
                    $date,
                    $status,
                    $userId
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: distribution.php?message=added");
                    exit();
                } else {
                    $error = "Distribution creation failed.";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}



if (isset($_GET["message"])) {

    if ($_GET["message"] == "added") {
        $message = "Distribution added successfully!";
    } elseif ($_GET["message"] == "updated") {
        $message = "Distribution updated successfully!";
    } elseif ($_GET["message"] == "deleted") {
        $message = "Distribution deleted successfully!";
    }
}


// Search
$search = trim($_GET["search"] ?? "");


// Statistics
$statsQuery = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Distributed' THEN 1 ELSE 0 END) AS distributed,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending
     FROM distributions"
);

$stats = mysqli_fetch_assoc($statsQuery);

$totalDistributions = $stats["total"] ?? 0;
$completedDistributions = $stats["distributed"] ?? 0;
$pendingDistributions = $stats["pending"] ?? 0;


// Edit Distribution
$editDistribution = null;

$showForm = isset($_GET["add"]);

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM distributions WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $editDistribution = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($editDistribution) {
        $showForm = true;
    }
}


// Distribution Records
if ($search != "") {

    $searchValue = "%" . $search . "%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM distributions
         WHERE recipient_name LIKE ? OR item_name LIKE ?
         ORDER BY id DESC"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $searchValue,
        $searchValue
    );

    mysqli_stmt_execute($stmt);

    $distributionResult = mysqli_stmt_get_result($stmt);

} else {

    $distributionResult = mysqli_query(
        $conn,
        "SELECT * FROM distributions ORDER BY id DESC"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Distribution | HelpingHand</title>

    <link rel="stylesheet" href="distribution.css">

</head>

<body>

<div class="dashboard-container">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="logo">
            <h2>HelpingHands</h2>
        </div>

        <nav class="sidebar-menu">

            <a href="dashboard.php">Dashboard</a>

            <a href="volunteers.php">Volunteers</a>

            <a href="donations.php">Donations</a>

            <a href="campaigns.php">Campaigns</a>

            <a href="distribution.php" class="active">
                Distribution
            </a>

            <a href="reports.php">Reports</a>

        </nav>

<form action="logout.php" method="POST" style="margin-top:auto;">            
                Logout
            </button>
        </form>

    </aside>


    <!-- Main Content -->
    <main class="main-content">

        <header class="top-header">

            <div>
                <h1>Distribution</h1>
                <p>Track and manage aid distribution</p>
            </div>

            <div class="user-info">
                <span id="userName">
                    <?php echo clean($userName); ?>
                </span>
            </div>

        </header>


        <!-- Statistics -->
        <section class="stats-container">

            <div class="stat-card">
                <h3>Total Distributions</h3>
                <h2><?php echo $totalDistributions; ?></h2>
            </div>

            <div class="stat-card">
                <h3>Distributed</h3>
                <h2><?php echo $completedDistributions; ?></h2>
            </div>

            <div class="stat-card">
                <h3>Pending</h3>
                <h2><?php echo $pendingDistributions; ?></h2>
            </div>

        </section>


        <!-- Distribution Section -->
        <section class="distribution-section">

            <div class="section-header">

                <div>
                    <h2>Distribution Records</h2>
                    <p>Manage all aid distribution records</p>
                </div>

                <a href="distribution.php?add=1"
                   style="text-decoration:none;">

                    <button type="button" id="addDistributionBtn">
                        + Add Distribution
                    </button>

                </a>

            </div>


            <!-- Messages -->
            <?php if ($message != "") { ?>

                <p style="color:green; margin-bottom:15px;">
                    <?php echo clean($message); ?>
                </p>

            <?php } ?>

            <?php if ($error != "") { ?>

                <p style="color:red; margin-bottom:15px;">
                    <?php echo clean($error); ?>
                </p>

            <?php } ?>


            <!-- Search -->
            <form method="GET" action="distribution.php">

                <div class="search-container">

                    <input
                        type="text"
                        name="search"
                        id="searchDistribution"
                        placeholder="Search by recipient name or item..."
                        value="<?php echo clean($search); ?>"
                    >

                </div>

            </form>


            <!-- Distribution Form -->
            <div
                class="form-container"
                id="distributionFormContainer"
                style="<?php echo $showForm || $error != "" ? 'display:block;' : ''; ?>"
            >

                <h2 id="formTitle">

                    <?php
                    echo $editDistribution
                        ? "Edit Distribution"
                        : "Add New Distribution";
                    ?>

                </h2>


                <form method="POST" action="distribution.php">

                    <input type="hidden" name="action" value="save">

                    <input
                        type="hidden"
                        name="distribution_id"
                        value="<?php echo clean($editDistribution["id"] ?? 0); ?>"
                    >


                    <div class="form-group">

                        <label for="recipientName">
                            Recipient Name
                        </label>

                        <input
                            type="text"
                            name="recipientName"
                            id="recipientName"
                            placeholder="Enter recipient name"
                            value="<?php echo clean($editDistribution["recipient_name"] ?? ($_POST["recipientName"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="recipientPhone">
                            Phone Number
                        </label>

                        <input
                            type="tel"
                            name="recipientPhone"
                            id="recipientPhone"
                            placeholder="Enter phone number"
                            value="<?php echo clean($editDistribution["phone"] ?? ($_POST["recipientPhone"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="recipientAddress">
                            Address
                        </label>

                        <textarea
                            name="recipientAddress"
                            id="recipientAddress"
                            placeholder="Enter recipient address"
                            required
                        ><?php echo clean($editDistribution["address"] ?? ($_POST["recipientAddress"] ?? "")); ?></textarea>

                    </div>


                    <div class="form-group">

                        <label for="itemName">
                            Item / Aid Name
                        </label>

                        <input
                            type="text"
                            name="itemName"
                            id="itemName"
                            placeholder="Example: Food Package"
                            value="<?php echo clean($editDistribution["item_name"] ?? ($_POST["itemName"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="quantity">
                            Quantity
                        </label>

                        <input
                            type="number"
                            name="quantity"
                            id="quantity"
                            min="1"
                            placeholder="Enter quantity"
                            value="<?php echo clean($editDistribution["quantity"] ?? ($_POST["quantity"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="distributionDate">
                            Distribution Date
                        </label>

                        <input
                            type="date"
                            name="distributionDate"
                            id="distributionDate"
                            value="<?php echo clean($editDistribution["distribution_date"] ?? ($_POST["distributionDate"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="distributionStatus">
                            Status
                        </label>

                        <?php
                        $selectedStatus =
                            $editDistribution["status"]
                            ?? ($_POST["distributionStatus"] ?? "Pending");
                        ?>

                        <select
                            name="distributionStatus"
                            id="distributionStatus"
                            required
                        >

                            <option value="Pending"
                                <?php echo $selectedStatus == "Pending" ? "selected" : ""; ?>>
                                Pending
                            </option>

                            <option value="Distributed"
                                <?php echo $selectedStatus == "Distributed" ? "selected" : ""; ?>>
                                Distributed
                            </option>

                        </select>

                    </div>


                    <div class="form-buttons">

                        <button
                            type="submit"
                            id="saveDistributionBtn"
                        >

                            <?php
                            echo $editDistribution
                                ? "Update Distribution"
                                : "Save Distribution";
                            ?>

                        </button>


                        <a href="distribution.php">

                            <button
                                type="button"
                                id="cancelDistributionBtn"
                            >
                                Cancel
                            </button>

                        </a>

                    </div>

                </form>

            </div>


            <!-- Distribution Table -->
            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>Recipient</th>
                            <th>Phone</th>
                            <th>Address</th>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody id="distributionTableBody">

                        <?php if (mysqli_num_rows($distributionResult) > 0) { ?>

                            <?php while ($item = mysqli_fetch_assoc($distributionResult)) { ?>

                                <tr>

                                    <td>
                                        <?php echo clean($item["recipient_name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($item["phone"]); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($item["address"]); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($item["item_name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo (int)$item["quantity"]; ?>
                                    </td>

                                    <td>
                                        <?php echo clean($item["distribution_date"]); ?>
                                    </td>

                                    <td>

                                        <span class="status-<?php echo strtolower(clean($item["status"])); ?>">
                                            <?php echo clean($item["status"]); ?>
                                        </span>

                                    </td>

                                    <td>

                                        <a href="distribution.php?edit=<?php echo (int)$item["id"]; ?>">
                                            <button type="button" class="edit-btn">
                                                Edit
                                            </button>
                                        </a>


                                        <form
                                            method="POST"
                                            action="distribution.php"
                                            style="display:inline;"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="distribution_id"
                                                value="<?php echo (int)$item["id"]; ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="delete-btn"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>

                                <td colspan="8" style="text-align:center;">
                                    No distribution records found.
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
