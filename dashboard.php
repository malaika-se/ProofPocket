
<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

// DOCUMENT EXPIRY CALCULATIONS

$sql = "SELECT * FROM documents WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$today = date("Y-m-d");
$soon = date("Y-m-d", strtotime("+30 days"));

$expired = 0;
$expiring_soon = 0;
$valid = 0;

while ($document = mysqli_fetch_assoc($result)) {

    if (!empty($document["expiry_date"])) {

        if ($document["expiry_date"] < $today) {
            $expired++;
        } elseif ($document["expiry_date"] <= $soon) {
            $expiring_soon++;
        } else {
            $valid++;
        }
    }
}

mysqli_stmt_close($stmt);


// SUBSCRIPTION AND STORAGE CHECK

$current_plan = "Free";
$subscription_end_date = "";
$next_plan = null;

$storage_limits = [
    "Free" => 100 * 1024 * 1024,
    "Standard" => 3 * 1024 * 1024 * 1024,
    "Premium" => 5 * 1024 * 1024 * 1024
];

$storage_limit = $storage_limits["Free"];

$sql = "SELECT plan_name, end_date, next_plan_name
        FROM subscriptions
        WHERE user_id = ?
        AND status = 'active'
        AND end_date >= ?
        ORDER BY end_date DESC
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
mysqli_stmt_execute($stmt);

$subscription_result = mysqli_stmt_get_result($stmt);

if ($subscription = mysqli_fetch_assoc($subscription_result)) {

    $current_plan = $subscription["plan_name"];
    $subscription_end_date = $subscription["end_date"];
    $next_plan = $subscription["next_plan_name"];

    if (isset($storage_limits[$current_plan])) {
        $storage_limit = $storage_limits[$current_plan];
    } else {
        $current_plan = "Free";
        $storage_limit = $storage_limits["Free"];
    }
}

mysqli_stmt_close($stmt);


// CALCULATE USED STORAGE

$storage_used = 0;

$sql = "SELECT file_name FROM documents WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$storage_result = mysqli_stmt_get_result($stmt);

while ($file = mysqli_fetch_assoc($storage_result)) {

    $file_path = "uploads/" . $file["file_name"];

    if (file_exists($file_path)) {
        $storage_used += filesize($file_path);
    }
}

mysqli_stmt_close($stmt);

$storage_remaining = max(0, $storage_limit - $storage_used);

$storage_percentage = ($storage_limit > 0)
    ? min(100, ($storage_used / $storage_limit) * 100)
    : 0;

// DOCUMENT EXPIRY NOTIFICATIONS

$expiry_notifications = [];

$reminder_days = [];

if ($current_plan == "Standard") {
    $reminder_days = [7];
} elseif ($current_plan == "Premium") {
    $reminder_days = [30, 7, 1];
}

if (!empty($reminder_days)) {

    $sql = "SELECT document_name, expiry_date
            FROM documents
            WHERE user_id = ?
            AND expiry_date IS NOT NULL
            AND expiry_date >= ?
            ORDER BY expiry_date ASC";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
    mysqli_stmt_execute($stmt);

    $notification_result = mysqli_stmt_get_result($stmt);

    while ($document = mysqli_fetch_assoc($notification_result)) {

        $expiry_timestamp = strtotime($document["expiry_date"]);
        $today_timestamp = strtotime($today);

        $days_left = (int) floor(
            ($expiry_timestamp - $today_timestamp) / 86400
        );

        if (in_array($days_left, $reminder_days)) {

            $expiry_notifications[] = [
                "document_name" => $document["document_name"],
                "expiry_date" => $document["expiry_date"],
                "days_left" => $days_left
            ];
        }
    }

    mysqli_stmt_close($stmt);
}


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - ProofPocket</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="dashboard-page">

<div class="dashboard-layout">

    <aside class="dashboard-sidebar">

        <a href="index.html" class="dashboard-logo">
            ProofPocket<span>.</span>
        </a>

        <p class="sidebar-label">MAIN MENU</p>

        <nav class="sidebar-nav">
            <a href="dashboard.php" class="active">🏠 Dashboard</a>
            <a href="upload.php">📤 Upload Document</a>
            <a href="my_documents.php">📄 My Documents</a>
            <a href="my_vault.php">📁 My Digital Vault</a>
        </nav>

        <div class="sidebar-bottom">
            <a href="logout.php">↪ Logout</a>
        </div>

    </aside>


    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <span class="dashboard-eyebrow">YOUR PERSONAL SPACE</span>
                <h1>Dashboard</h1>
                <p>Manage your important records in one place.</p>
            </div>

            <div class="dashboard-user">
                <div class="user-avatar">👤</div>
                <span><?php echo htmlspecialchars($_SESSION["user_name"]); ?></span>
            </div>

        </header>


        <section class="dashboard-welcome">

            <div>
                <span>WELCOME BACK!</span>

                <h2>
                    Hello, <?php echo htmlspecialchars($_SESSION["user_name"]); ?> 👋
                </h2>

                <p>
                    Your personal digital vault is ready.
                    Keep your important documents organized and accessible.
                </p>
            </div>

            <div class="welcome-icon">🗂️</div>

        </section>


        
    
<!-- SUBSCRIPTION PLANS AND STORAGE -->

<section style="
    background: #F0EAF8;
    padding: 25px;
    border-radius: 14px;
    margin: 25px 0;
    border: 1px solid #E5D9F1;
">

    <div style="margin-bottom: 22px;">
        <span style="font-size: 13px; color: #A66F91; font-weight: 600;">
            YOUR SUBSCRIPTION
        </span>

        <h2 style="margin: 6px 0; color: #51465F;">
            Choose Your Plan
        </h2>

        <p style="color: #756A7D;">
            Compare plans and choose the storage that suits your needs.
        </p>
    </div>

    <!-- CURRENT PLAN DETAILS -->

    <div style="
        background: #D9C7F2;
        padding: 18px;
        border-radius: 12px;
        margin-bottom: 22px;
    ">

        <h3 style="color: #51465F;">
            Your Current Plan: <?php echo htmlspecialchars($current_plan); ?>
        </h3>

        <p style="margin-top: 8px;">
            <strong>Storage Used:</strong>
            <?php echo number_format($storage_used / (1024 * 1024), 2); ?> MB
        </p>

        <p style="margin-top: 5px;">
            <strong>Storage Limit:</strong>
            <?php echo number_format($storage_limit / (1024 * 1024), 0); ?> MB
        </p>

        <p style="margin-top: 5px;">
            <strong>Remaining:</strong>
            <?php echo number_format($storage_remaining / (1024 * 1024), 2); ?> MB
        </p>

        <div style="
            height: 10px;
            background: #EDE5FA;
            border-radius: 10px;
            margin-top: 12px;
            overflow: hidden;
        ">
            <div style="
                width: <?php echo $storage_percentage; ?>%;
                height: 100%;
                background: #B77C9D;
            "></div>
        </div>

        <?php if ($current_plan != "Free") { ?>
            <p style="margin-top: 12px;">
                <strong>Valid Until:</strong>
                <?php echo date("d M Y", strtotime($subscription_end_date)); ?>
            </p>
        <?php } ?>

        <?php if (!empty($next_plan)) { ?>
            <p style="margin-top: 8px;">
                <strong>Scheduled Next Plan:</strong>
                <?php echo htmlspecialchars($next_plan); ?>
            </p>
        <?php } ?>

    </div>


    <!-- PLAN COMPARISON -->

    <div style="
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
        gap: 15px;
    ">

        <!-- FREE PLAN -->

        <div style="
            background: #EDE5FA;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #E5D9F1;
        ">

            <h3 style="color: #51465F;">Free</h3>

            <h2 style="margin: 12px 0; color: #51465F;">
                PKR 0
            </h2>

            <p style="color: #756A7D;">100 MB Storage</p>

            <p style="margin-top: 12px; font-size: 14px;">
                Basic document storage
            </p>

            <?php if ($current_plan == "Free") { ?>

                <p style="
                    margin-top: 18px;
                    color: #A66F91;
                    font-weight: 600;
                ">
                    ✓ Current Plan
                </p>

            <?php } else { ?>

                <p style="margin-top: 18px; color: #756A7D;">
                    Free Plan
                </p>

            <?php } ?>

        </div>


        <!-- STANDARD PLAN -->

        <div style="
            background: #F8DDE8;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #D9C7F2;
        ">

            <h3 style="color: #51465F;">Standard</h3>

            <h2 style="margin: 12px 0; color: #51465F;">
                PKR 500
            </h2>

            <p style="color: #756A7D;">3 GB Storage</p>

            <p style="margin-top: 12px; font-size: 14px;">
                More space for your important documents
            </p>

            <?php if ($current_plan == "Standard") { ?>

                <p style="
                    margin-top: 18px;
                    color: #A66F91;
                    font-weight: 600;
                ">
                    ✓ Current Plan
                </p>

            <?php } else { ?>

                <a href="payment.php" style="
                    display: inline-block;
                    margin-top: 18px;
                    padding: 10px 16px;
                    background: #EDE5FA;
                    color: #51465F;
                    text-decoration: none;
                    border-radius: 8px;
                    font-weight: 600;
                ">
                    View Plan →
                </a>

            <?php } ?>

            <p style="font-size: 12px; margin-top: 8px; color: #81758B;">
                Per month
            </p>

        </div>


        <!-- PREMIUM PLAN -->

        <div style="
            background: #D9C7F2;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid #D9C7F2;
        ">

            <h3 style="color: #51465F;">Premium</h3>

            <h2 style="margin: 12px 0; color: #51465F;">
                PKR 700
            </h2>

            <p style="color: #756A7D;">5 GB Storage</p>

            <p style="margin-top: 12px; font-size: 14px;">
                Maximum storage for your digital vault
            </p>

            <?php if ($current_plan == "Premium") { ?>

                <p style="
                    margin-top: 18px;
                    color: #A66F91;
                    font-weight: 600;
                ">
                    ✓ Current Plan
                </p>

            <?php } else { ?>

                <a href="payment.php" style="
                    display: inline-block;
                    margin-top: 18px;
                    padding: 10px 16px;
                    background: #B77C9D;
                    color: #FFFFFF;
                    text-decoration: none;
                    border-radius: 8px;
                    font-weight: 600;
                ">
                    View Plan →
                </a>

            <?php } ?>

            <p style="font-size: 12px; margin-top: 8px; color: #81758B;">
                Per month
            </p>

        </div>

    </div>

</section>




        <section class="expiry-section">

            <div class="dashboard-section-heading">

                <div>
                    <span>DOCUMENT OVERVIEW</span>
                    <h2>Expiry Reminders</h2>
                </div>

                <p>Keep track of your important documents.</p>

            </div>


            <div class="expiry-cards">

                <div class="expiry-card expired-card">
                    <div class="expiry-icon">⚠️</div>
                    <p>Expired Documents</p>
                    <h3><?php echo $expired; ?></h3>
                    <span>Documents past their expiry date</span>
                </div>

                <div class="expiry-card soon-card">
                    <div class="expiry-icon">⏳</div>
                    <p>Expiring Within 30 Days</p>
                    <h3><?php echo $expiring_soon; ?></h3>
                    <span>Documents needing attention</span>
                </div>

                <div class="expiry-card valid-card">
                    <div class="expiry-icon">✓</div>
                    <p>Valid Documents</p>
                    <h3><?php echo $valid; ?></h3>
                    <span>Documents currently valid</span>
                </div>

            </div>

        </section>

    <?php if (!empty($expiry_notifications)) { ?>

<section style="
    background: #F0EAF8;
    padding: 22px 25px;
    border-radius: 14px;
    margin: 25px 0;
    border: 1px solid #E5D9F1;
">

    <div style="margin-bottom: 18px;">
        <span style="font-size: 13px; color: #A66F91; font-weight: 600;">
            DOCUMENT ALERTS
        </span>

        <h2 style="margin: 6px 0; color: #51465F;">
            Expiry Notifications 🔔
        </h2>

        <p style="color: #756A7D;">
            Important reminders for your documents.
        </p>
    </div>

    <?php foreach ($expiry_notifications as $notification) { ?>

        <div style="
            background: #F8DDE8;
            padding: 15px 18px;
            border-radius: 10px;
            margin-top: 10px;
            border: 1px solid #E9BBD2;
        ">

            <h3 style="color: #51465F;">
                <?php echo htmlspecialchars($notification["document_name"]); ?>
            </h3>

            <p style="margin-top: 5px; color: #51465F;">
                <?php
                if ($notification["days_left"] == 1) {
                    echo "This document will expire tomorrow!";
                } else {
                    echo "This document will expire in " .
                         $notification["days_left"] . " days.";
                }
                ?>
            </p>

            <p style="margin-top: 5px; color: #756A7D; font-size: 13px;">
                Expiry Date:
                <?php echo date("d M Y", strtotime($notification["expiry_date"])); ?>
            </p>

        </div>

    <?php } ?>

</section>

<?php } ?>
        <section class="dashboard-actions">

            <div class="dashboard-section-heading">

                <div>
                    <span>QUICK ACCESS</span>
                    <h2>Manage Your Documents</h2>
                </div>

            </div>


            <div class="action-cards">

                <a href="upload.php" class="action-card">
                    <div class="action-icon">📤</div>
                    <h3>Upload Document</h3>
                    <p>Add a new document to your personal digital vault.</p>
                    <span>Upload Now →</span>
                </a>

                <a href="my_documents.php" class="action-card">
                    <div class="action-icon">📄</div>
                    <h3>My Documents</h3>
                    <p>View and manage all your uploaded documents.</p>
                    <span>View Documents →</span>
                </a>

                <a href="my_vault.php" class="action-card">
                    <div class="action-icon">📁</div>
                    <h3>My Digital Vault</h3>
                    <p>Explore your organized document categories.</p>
                    <span>Open Vault →</span>
                </a>

            </div>

        </section>


        <footer class="dashboard-footer">
            <p>© 2026 ProofPocket. Your documents, your space.</p>
        </footer>

    </main>

</div>

</body>
</html>
