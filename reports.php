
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



function clean($data) {
    return htmlspecialchars((string)$data, ENT_QUOTES, 'UTF-8');
}


// Volunteer Statistics
$volunteerQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM volunteers"
);

$volunteerStats = mysqli_fetch_assoc($volunteerQuery);

$totalVolunteers = $volunteerStats["total"] ?? 0;


// Donation Statistics
$donationStatsQuery = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(amount), 0) AS total_amount
     FROM donations"
);

$donationStats = mysqli_fetch_assoc($donationStatsQuery);

$totalDonations = $donationStats["total"] ?? 0;
$totalDonationAmount = $donationStats["total_amount"] ?? 0;


// Campaign Statistics
$campaignQuery = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Active' THEN 1 ELSE 0 END) AS active
     FROM campaigns"
);

$campaignStats = mysqli_fetch_assoc($campaignQuery);

$totalCampaigns = $campaignStats["total"] ?? 0;
$totalActiveCampaigns = $campaignStats["active"] ?? 0;


// Distribution Statistics
$distributionQuery = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM distributions"
);

$distributionStats = mysqli_fetch_assoc($distributionQuery);

$totalDistributions = $distributionStats["total"] ?? 0;


// Donation Report
$donationResult = mysqli_query(
    $conn,
    "SELECT donor_name, donor_email, amount,
            donation_date, payment_method
     FROM donations
     ORDER BY id DESC"
);


// Campaign Report
$campaignResult = mysqli_query(
    $conn,
    "SELECT name, target_amount, collected_amount, status
     FROM campaigns
     ORDER BY id DESC"
);


// Distribution Report
$distributionResult = mysqli_query(
    $conn,
    "SELECT recipient_name, item_name, quantity,
            distribution_date, status
     FROM distributions
     ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Reports | HelpingHand</title>

    <link rel="stylesheet" href="reports.css">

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

            <a href="distribution.php">Distribution</a>

            <a href="reports.php" class="active">Reports</a>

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
                <h1>Reports</h1>
                <p>Overview of HelpingHand activities</p>
            </div>

            <div class="user-info">

                <span id="userName">
                    <?php echo clean($userName); ?>
                </span>

            </div>

        </header>


        <!-- Report Summary -->
        <section class="stats-container">

            <div class="stat-card">

                <h3>Total Volunteers</h3>

                <h2 id="reportVolunteers">
                    <?php echo $totalVolunteers; ?>
                </h2>

            </div>


            <div class="stat-card">

                <h3>Total Donations</h3>

                <h2 id="reportDonationCount">
                    <?php echo $totalDonations; ?>
                </h2>

            </div>


            <div class="stat-card">

                <h3>Total Donation Amount</h3>

                <h2 id="reportDonationAmount">
                    ৳<?php echo number_format((float)$totalDonationAmount, 2); ?>
                </h2>

            </div>


            <div class="stat-card">

                <h3>Total Campaigns</h3>

                <h2 id="reportCampaigns">
                    <?php echo $totalCampaigns; ?>
                </h2>

            </div>


            <div class="stat-card">

                <h3>Active Campaigns</h3>

                <h2 id="reportActiveCampaigns">
                    <?php echo $totalActiveCampaigns; ?>
                </h2>

            </div>


            <div class="stat-card">

                <h3>Total Distributions</h3>

                <h2 id="reportDistributions">
                    <?php echo $totalDistributions; ?>
                </h2>

            </div>

        </section>


        <!-- Donation Report -->
        <section class="report-section">

            <div class="section-header">
                <h2>Donation Report</h2>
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
                        </tr>

                    </thead>


                    <tbody id="reportDonationTable">

                        <?php if (mysqli_num_rows($donationResult) > 0) { ?>

                            <?php while ($donation = mysqli_fetch_assoc($donationResult)) { ?>

                                <tr>

                                    <td>
                                        <?php echo clean($donation["donor_name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($donation["donor_email"]); ?>
                                    </td>

                                    <td>
                                        ৳<?php echo number_format((float)$donation["amount"], 2); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($donation["donation_date"]); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($donation["payment_method"]); ?>
                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="5" style="text-align:center;">
                                    No donation records available.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- Campaign Report -->
        <section class="report-section">

            <div class="section-header">
                <h2>Campaign Report</h2>
            </div>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>Campaign Name</th>
                            <th>Target Amount</th>
                            <th>Collected Amount</th>
                            <th>Status</th>
                        </tr>

                    </thead>


                    <tbody id="reportCampaignTable">

                        <?php if (mysqli_num_rows($campaignResult) > 0) { ?>

                            <?php while ($campaign = mysqli_fetch_assoc($campaignResult)) { ?>

                                <tr>

                                    <td>
                                        <?php echo clean($campaign["name"]); ?>
                                    </td>

                                    <td>
                                        ৳<?php echo number_format((float)$campaign["target_amount"], 2); ?>
                                    </td>

                                    <td>
                                        ৳<?php echo number_format((float)$campaign["collected_amount"], 2); ?>
                                    </td>

                                    <td>
                                        <?php echo clean($campaign["status"]); ?>
                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="4" style="text-align:center;">
                                    No campaign records available.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>


        <!-- Distribution Report -->
        <section class="report-section">

            <div class="section-header">
                <h2>Distribution Report</h2>
            </div>

            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>Recipient</th>
                            <th>Item</th>
                            <th>Quantity</th>
                            <th>Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>


                    <tbody id="reportDistributionTable">

                        <?php if (mysqli_num_rows($distributionResult) > 0) { ?>

                            <?php while ($item = mysqli_fetch_assoc($distributionResult)) { ?>

                                <tr>

                                    <td>
                                        <?php echo clean($item["recipient_name"]); ?>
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
                                        <?php echo clean($item["status"]); ?>
                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="5" style="text-align:center;">
                                    No distribution records available.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

        </section>


        <p class="report-note">
            Reports are generated automatically from saved project data.
        </p>

    </main>

</div>

</body>
</html>
