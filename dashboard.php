
<?php

session_start();

// Check if user is logged in
if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

// Get user information from session
$userName = $_SESSION["name"];
$userRole = $_SESSION["role"];

// Check valid user role
if ($userRole != "admin" && $userRole != "volunteer" && $userRole != "user") {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit();
}


if ($userRole == "admin") {
    $welcomeMessage = "Welcome Admin! You have full control of HelpingHands.";
} 
else if ($userRole == "volunteer") {
    $welcomeMessage = "Welcome Volunteer! Manage your organization activities.";
} 
else {
    $welcomeMessage = "Welcome! Thank you for supporting us.";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - HelpingHands</title>

    <link rel="stylesheet" href="dashboard.css">
</head>

<body>

    <div class="dashboard-container">

        <aside class="sidebar">

            <h2>HelpingHands</h2>

            <nav>
                <a href="dashboard.php" class="active">Dashboard</a>

                <?php if ($userRole == "admin" || $userRole == "volunteer") { ?>

                   <a href="volunteers.php" class="management-link">Volunteers</a>
                 <a href="donations.php" class="management-link">Donations</a>
                <a href="campaigns.php" class="management-link">Campaigns</a>
                <a href="distribution.php" class="management-link">Distribution</a>
                <a href="reports.php" class="management-link">Reports</a>

                <?php } ?>

            </nav>

  <form action="logout.php" method="POST" style="margin-top:auto;">
    <button type="submit" class="logout-btn">
        Logout
    </button>
</form>
        </aside>

        <main class="main-content">

            <header class="topbar">

                <div>
                    <h1>Dashboard</h1>
                    <p>Welcome back to HelpingHands!</p>
                </div>

                <div class="user-info">
                    <span id="userName">
                        <?php echo htmlspecialchars($userName); ?>
                    </span>
                    <span id="userRole"></span>
                </div>

            </header>

            <section class="welcome-section">

                <h2>
                    Welcome,
                    <span id="welcomeName">
                        <?php echo htmlspecialchars($userName); ?>
                    </span>!
                </h2>

                <p id="welcomeMessage">
                    <?php echo htmlspecialchars($welcomeMessage); ?>
                </p>

            </section>

            <?php if ($userRole == "admin" || $userRole == "volunteer") { ?>

                <section class="stats-container" id="adminStats">

                    <div class="stat-card">
                        <h3>Total Volunteers</h3>
                        <p id="totalVolunteers">0</p>
                    </div>

                    <div class="stat-card">
                        <h3>Total Donations</h3>
                        <p id="totalDonations">৳0</p>
                    </div>

                    <div class="stat-card">
                        <h3>Active Campaigns</h3>
                        <p id="activeCampaigns">0</p>
                    </div>

                    <div class="stat-card">
                        <h3>Distributions</h3>
                        <p id="totalDistributions">0</p>
                    </div>

                </section>

            <?php } ?>

            <?php if ($userRole == "user") { ?>

                <section id="userSection">

                    <div class="recent-activity">
                        <h2>Make a Difference Today!</h2>

                        <p>
                            Your contribution can help people in need.
                        </p>

                        <br>

                        <a href="donations.php">
                            Go to Donations
                        </a>
                    </div>

                </section>

            <?php } ?>

            <?php if ($userRole == "admin" || $userRole == "volunteer") { ?>

                <section class="recent-activity management-link">

                    <h2>Recent Activities</h2>

                    <div id="activityList">
                        <p>No recent activities yet.</p>
                    </div>

                </section>

            <?php } ?>

        </main>

    </div>

</body>
</html>
