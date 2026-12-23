
<?php
session_start();

require_once "includes/db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Only Admin and Volunteer can access Campaigns
$userRole = $_SESSION["role"];

if ($userRole != "admin" && $userRole != "volunteer") {
    header("Location: dashboard.php");
    exit();
}

$userName = $_SESSION["name"];
$userId = $_SESSION["user_id"];

$message = "";
$error = "";

// Secure output
function clean($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}


// Handle Add, Update and Delete
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"] ?? "";

    // Delete Campaign
    if ($action == "delete") {

        $id = (int)$_POST["campaign_id"];

        $stmt = mysqli_prepare($conn, "DELETE FROM campaigns WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: campaigns.php?message=deleted");
            exit();
        } else {
            $error = "Unable to delete campaign.";
        }

        mysqli_stmt_close($stmt);
    }


    // Add or Update Campaign
    if ($action == "save") {

        $id = (int)($_POST["campaign_id"] ?? 0);

        $name = trim($_POST["campaignName"] ?? "");
        $description = trim($_POST["campaignDescription"] ?? "");
        $startDate = $_POST["startDate"] ?? "";
        $endDate = $_POST["endDate"] ?? "";
        $targetAmount = (float)($_POST["targetAmount"] ?? 0);
        $collectedAmount = (float)($_POST["collectedAmount"] ?? 0);
        $status = $_POST["campaignStatus"] ?? "";

        // Validation
        if (
            empty($name) ||
            empty($description) ||
            empty($startDate) ||
            empty($endDate)
        ) {
            $error = "Please fill in all required fields.";
        } elseif ($endDate < $startDate) {
            $error = "End date cannot be before start date!";
        } elseif ($targetAmount <= 0 || $collectedAmount < 0) {
            $error = "Please enter valid campaign amounts!";
        } elseif (
            !in_array($status, ["Active", "Completed", "Inactive"])
        ) {
            $error = "Invalid campaign status.";
        } else {

            if ($id > 0) {

                // Update Campaign
                $sql = "UPDATE campaigns SET
                        name = ?,
                        description = ?,
                        start_date = ?,
                        end_date = ?,
                        target_amount = ?,
                        collected_amount = ?,
                        status = ?
                        WHERE id = ?";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "ssssddsi",
                    $name,
                    $description,
                    $startDate,
                    $endDate,
                    $targetAmount,
                    $collectedAmount,
                    $status,
                    $id
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: campaigns.php?message=updated");
                    exit();
                } else {
                    $error = "Campaign update failed.";
                }

                mysqli_stmt_close($stmt);

            } else {

                // Add New Campaign
                $sql = "INSERT INTO campaigns
                        (created_by, name, description, start_date,
                         end_date, target_amount, collected_amount, status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                mysqli_stmt_bind_param(
                    $stmt,
                    "issssdds",
                    $userId,
                    $name,
                    $description,
                    $startDate,
                    $endDate,
                    $targetAmount,
                    $collectedAmount,
                    $status
                );

                if (mysqli_stmt_execute($stmt)) {
                    header("Location: campaigns.php?message=added");
                    exit();
                } else {
                    $error = "Campaign creation failed.";
                }

                mysqli_stmt_close($stmt);
            }
        }
    }
}


// Success Messages
if (isset($_GET["message"])) {

    if ($_GET["message"] == "added") {
        $message = "Campaign added successfully!";
    } elseif ($_GET["message"] == "updated") {
        $message = "Campaign updated successfully!";
    } elseif ($_GET["message"] == "deleted") {
        $message = "Campaign deleted successfully!";
    }
}


// Search Campaign
$search = trim($_GET["search"] ?? "");


// Campaign Statistics
$statsQuery = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active,
        SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) AS completed
     FROM campaigns"
);

$stats = mysqli_fetch_assoc($statsQuery);

$totalCampaigns = $stats["total"] ?? 0;
$activeCampaigns = $stats["active"] ?? 0;
$completedCampaigns = $stats["completed"] ?? 0;


// Edit Campaign
$editCampaign = null;
$showForm = isset($_GET["add"]);

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM campaigns WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $editId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $editCampaign = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($editCampaign) {
        $showForm = true;
    }
}


// Campaign List
if ($search != "") {

    $searchValue = "%" . $search . "%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM campaigns
         WHERE name LIKE ?
         ORDER BY id DESC"
    );

    mysqli_stmt_bind_param($stmt, "s", $searchValue);
    mysqli_stmt_execute($stmt);

    $campaignResult = mysqli_stmt_get_result($stmt);

} else {

    $campaignResult = mysqli_query(
        $conn,
        "SELECT * FROM campaigns ORDER BY id DESC"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Campaigns | HelpingHand</title>

    <link rel="stylesheet" href="campaigns.css">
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

            <a href="volunteers.php" class="management-link">
                Volunteers
            </a>

            <a href="donations.php">Donations</a>

            <a href="campaigns.php" class="active management-link">
                Campaigns
            </a>

            <a href="distribution.php" class="management-link">
                Distribution
            </a>

            <a href="reports.php" class="management-link">
                Reports
            </a>

        </nav>

        <form action="logout.php" method="POST" style="margin-top:auto;">
            <button type="submit" class="logout-btn">
                Logout
            </button>
        </form>

    </aside>


    <!-- Main Content -->
    <main class="main-content">

        <header class="top-header">

            <div>
                <h1>Campaigns</h1>
                <p id="pageDescription">
                    Manage your donation campaigns
                </p>
            </div>

            <div class="user-info">
                <span id="userName"><?php echo clean($userName); ?></span>
            </div>

        </header>


        <!-- Statistics -->
        <section class="stats-container management-content">

            <div class="stat-card">
                <h3>Total Campaigns</h3>
                <h2><?php echo $totalCampaigns; ?></h2>
            </div>

            <div class="stat-card">
                <h3>Active Campaigns</h3>
                <h2><?php echo $activeCampaigns; ?></h2>
            </div>

            <div class="stat-card">
                <h3>Completed Campaigns</h3>
                <h2><?php echo $completedCampaigns; ?></h2>
            </div>

        </section>


        <!-- Campaign Section -->
        <section class="campaign-section management-content">

            <div class="section-header">

                <div>
                    <h2>Campaign List</h2>
                    <p>View and manage all campaigns</p>
                </div>

                <a href="campaigns.php?add=1" style="text-decoration:none;">
                    <button type="button" id="addCampaignBtn">
                        + Add Campaign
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
            <form method="GET" action="campaigns.php">

                <div class="search-container">

                    <input
                        type="text"
                        name="search"
                        id="searchCampaign"
                        placeholder="Search by campaign name..."
                        value="<?php echo clean($search); ?>"
                    >

                </div>

            </form>


            <!-- Campaign Form -->
            <div
                class="form-container"
                id="campaignFormContainer"
                style="<?php echo $showForm || $error != "" ? 'display:block;' : ''; ?>"
            >

                <h2 id="formTitle">
                    <?php
                    echo $editCampaign
                        ? "Edit Campaign"
                        : "Add New Campaign";
                    ?>
                </h2>

                <form method="POST" action="campaigns.php">

                    <input type="hidden" name="action" value="save">

                    <input
                        type="hidden"
                        name="campaign_id"
                        value="<?php echo clean($editCampaign["id"] ?? 0); ?>"
                    >


                    <div class="form-group">

                        <label for="campaignName">
                            Campaign Name
                        </label>

                        <input
                            type="text"
                            name="campaignName"
                            id="campaignName"
                            placeholder="Enter campaign name"
                            value="<?php echo clean($editCampaign["name"] ?? ($_POST["campaignName"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="campaignDescription">
                            Description
                        </label>

                        <textarea
                            name="campaignDescription"
                            id="campaignDescription"
                            placeholder="Enter campaign description"
                            required
                        ><?php echo clean($editCampaign["description"] ?? ($_POST["campaignDescription"] ?? "")); ?></textarea>

                    </div>


                    <div class="form-group">

                        <label for="startDate">
                            Start Date
                        </label>

                        <input
                            type="date"
                            name="startDate"
                            id="startDate"
                            value="<?php echo clean($editCampaign["start_date"] ?? ($_POST["startDate"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="endDate">
                            End Date
                        </label>

                        <input
                            type="date"
                            name="endDate"
                            id="endDate"
                            value="<?php echo clean($editCampaign["end_date"] ?? ($_POST["endDate"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="targetAmount">
                            Target Amount (৳)
                        </label>

                        <input
                            type="number"
                            name="targetAmount"
                            id="targetAmount"
                            placeholder="Enter target amount"
                            min="1"
                            step="0.01"
                            value="<?php echo clean($editCampaign["target_amount"] ?? ($_POST["targetAmount"] ?? "")); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="collectedAmount">
                            Collected Amount (৳)
                        </label>

                        <input
                            type="number"
                            name="collectedAmount"
                            id="collectedAmount"
                            placeholder="Enter collected amount"
                            min="0"
                            step="0.01"
                            value="<?php echo clean($editCampaign["collected_amount"] ?? ($_POST["collectedAmount"] ?? 0)); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label for="campaignStatus">
                            Status
                        </label>

                        <select
                            name="campaignStatus"
                            id="campaignStatus"
                            required
                        >

                            <?php
                            $selectedStatus =
                                $editCampaign["status"]
                                ?? ($_POST["campaignStatus"] ?? "Active");
                            ?>

                            <option value="Active"
                                <?php echo $selectedStatus == "Active" ? "selected" : ""; ?>>
                                Active
                            </option>

                            <option value="Completed"
                                <?php echo $selectedStatus == "Completed" ? "selected" : ""; ?>>
                                Completed
                            </option>

                            <option value="Inactive"
                                <?php echo $selectedStatus == "Inactive" ? "selected" : ""; ?>>
                                Inactive
                            </option>

                        </select>

                    </div>


                    <div class="form-buttons">

                        <button
                            type="submit"
                            id="saveCampaignBtn"
                        >
                            <?php echo $editCampaign ? "Update Campaign" : "Save Campaign"; ?>
                        </button>

                        <a href="campaigns.php">
                            <button
                                type="button"
                                id="cancelCampaignBtn"
                            >
                                Cancel
                            </button>
                        </a>

                    </div>

                </form>

            </div>


            <!-- Campaign Table -->
            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>Campaign Name</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Target Amount</th>
                            <th>Collected Amount</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>


                    <tbody id="campaignTableBody">

                        <?php if (mysqli_num_rows($campaignResult) > 0) { ?>

                            <?php while ($campaign = mysqli_fetch_assoc($campaignResult)) { ?>

                                <tr>

                                    <td>
                                        <?php echo clean($campaign["name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($campaign["start_date"]); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($campaign["end_date"]); ?>
                                    </td>

                                    <td>
                                        ৳<?php echo number_format((float)$campaign["target_amount"], 2); ?>
                                    </td>

                                    <td>
                                        ৳<?php echo number_format((float)$campaign["collected_amount"], 2); ?>
                                    </td>

                                    <td>

                                        <span class="status-<?php echo strtolower(clean($campaign["status"])); ?>">
                                            <?php echo clean($campaign["status"]); ?>
                                        </span>

                                    </td>

                                    <td>

                                        <a href="campaigns.php?edit=<?php echo (int)$campaign["id"]; ?>">
                                            <button type="button" class="edit-btn">
                                                Edit
                                            </button>
                                        </a>


                                        <form
                                            method="POST"
                                            action="campaigns.php"
                                            style="display:inline;"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete"
                                            >

                                            <input
                                                type="hidden"
                                                name="campaign_id"
                                                value="<?php echo (int)$campaign["id"]; ?>"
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

                                <td colspan="7" style="text-align:center;">
                                    No campaigns found.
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

<?php
if (isset($stmt)) {
    mysqli_stmt_close($stmt);
}
?>
