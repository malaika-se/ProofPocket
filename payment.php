
<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$error = "";
$success = "";
$today = date("Y-m-d");

// Available paid plans
$plans = array(
    "Standard" => 500.00,
    "Premium" => 700.00
);

// Get current active subscription
function getActiveSubscription($conn, $user_id, $today) {

    $sql = "SELECT id, plan_name, amount, start_date, end_date,
                   next_plan_name, next_amount
            FROM subscriptions
            WHERE user_id = ?
            AND status = 'active'
            AND end_date >= ?
            ORDER BY end_date DESC
            LIMIT 1";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $subscription = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    return $subscription ? $subscription : false;
}

$active_subscription = getActiveSubscription(
    $conn,
    $user_id,
    $today
);

// Show success message
if (isset($_SESSION["payment_success"])) {
    $success = $_SESSION["payment_success"];
    unset($_SESSION["payment_success"]);
}

// Process form
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $action = $_POST["action"] ?? "";

    $active_subscription = getActiveSubscription(
        $conn,
        $user_id,
        $today
    );

    // Schedule Premium to Standard downgrade
    if ($action == "schedule_downgrade") {

        if (
            $active_subscription &&
            $active_subscription["plan_name"] == "Premium"
        ) {

            $sql = "UPDATE subscriptions
                    SET next_plan_name = 'Standard',
                        next_amount = 500.00
                    WHERE id = ?
                    AND user_id = ?
                    AND status = 'active'";

            $stmt = mysqli_prepare($conn, $sql);

            if ($stmt) {

                mysqli_stmt_bind_param(
                    $stmt,
                    "ii",
                    $active_subscription["id"],
                    $user_id
                );

                if (mysqli_stmt_execute($stmt)) {

                    $_SESSION["payment_success"] =
                        "Your Standard downgrade has been scheduled for your next renewal.";

                    mysqli_stmt_close($stmt);

                    header("Location: payment.php");
                    exit();

                } else {
                    $error = "Downgrade could not be scheduled.";
                }

                mysqli_stmt_close($stmt);

            } else {
                $error = "Database query failed.";
            }

        } else {
            $error = "Downgrade is not available for your current plan.";
        }
    }

    // Process card payment
    elseif ($action == "pay") {

        $selected_plan = $_POST["selected_plan"] ?? "";

        if (!isset($plans[$selected_plan])) {

            $error = "Please select a valid paid plan.";

        } elseif (
            $active_subscription &&
            $active_subscription["plan_name"] == "Premium"
        ) {

            $error = "You already have an active Premium subscription.";

        } elseif (
            $active_subscription &&
            $active_subscription["plan_name"] == "Standard" &&
            $selected_plan != "Premium"
        ) {

            $error = "You already have an active Standard subscription. You can upgrade to Premium.";

        } else {

            $card_name = trim($_POST["card_name"] ?? "");

            $card_number = preg_replace(
                '/[\s-]/',
                '',
                $_POST["card_number"] ?? ""
            );

            $expiry = trim($_POST["expiry"] ?? "");
            $cvv = trim($_POST["cvv"] ?? "");

            if (
                $card_name == "" ||
                $card_number == "" ||
                $expiry == "" ||
                $cvv == ""
            ) {

                $error = "Please fill in all card details.";

            } else {

                // Validate demo expiry date
                $expiry_parts = explode("/", $expiry);
                $valid_expiry = false;

                if (
                    count($expiry_parts) == 2 &&
                    preg_match('/^[0-9]{2}$/', $expiry_parts[0]) &&
                    preg_match('/^[0-9]{2}$/', $expiry_parts[1])
                ) {

                    $month = (int)$expiry_parts[0];
                    $year = (int)$expiry_parts[1];

                    $current_year = (int)date("y");
                    $current_month = (int)date("m");

                    if ($month >= 1 && $month <= 12) {

                        if (
                            $year > $current_year ||
                            (
                                $year == $current_year &&
                                $month >= $current_month
                            )
                        ) {
                            $valid_expiry = true;
                        }
                    }
                }

                // Demo card validation
                if (
                    $card_number != "4242424242424242" ||
                    $cvv != "123" ||
                    !$valid_expiry
                ) {

                    $error = "Demo payment failed. Please use valid test card details.";

                } else {

                    $amount = $plans[$selected_plan];
                    $currency = "PKR";
                    $payment_method = "card";
                    $payment_type = "demo";
                    $status = "success";

                    $transaction_ref =
                        "PP-DEMO-" .
                        strtoupper(bin2hex(random_bytes(5)));

                    $start_date = date("Y-m-d");

                    $end_date = date(
                        "Y-m-d",
                        strtotime("+1 month")
                    );

                    try {

                        mysqli_begin_transaction($conn);

                        // Recheck current subscription
                        $active_subscription = getActiveSubscription(
                            $conn,
                            $user_id,
                            $today
                        );

                        // Only Standard to Premium upgrade is allowed
                        if (
                            $active_subscription &&
                            $active_subscription["plan_name"] == "Premium"
                        ) {
                            throw new Exception("Premium is already active.");
                        }

                        if (
                            $active_subscription &&
                            (
                                $active_subscription["plan_name"] != "Standard" ||
                                $selected_plan != "Premium"
                            )
                        ) {
                            throw new Exception("Invalid plan selection.");
                        }

                        // End old Standard plan during immediate upgrade
                        if ($active_subscription) {

                            $old_id = $active_subscription["id"];

                            $sql = "UPDATE subscriptions
                                    SET status = 'upgraded'
                                    WHERE id = ?
                                    AND user_id = ?
                                    AND status = 'active'";

                            $stmt = mysqli_prepare($conn, $sql);

                            if (!$stmt) {
                                throw new Exception("Old subscription update failed.");
                            }

                            mysqli_stmt_bind_param(
                                $stmt,
                                "ii",
                                $old_id,
                                $user_id
                            );

                            if (!mysqli_stmt_execute($stmt)) {
                                throw new Exception("Old subscription update failed.");
                            }

                            mysqli_stmt_close($stmt);
                        }

                        // Insert payment record
                        $sql = "INSERT INTO payments
                                (user_id, amount, currency, payment_method,
                                 payment_type, transaction_ref, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?)";

                        $stmt = mysqli_prepare($conn, $sql);

                        if (!$stmt) {
                            throw new Exception("Payment query failed.");
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            "idsssss",
                            $user_id,
                            $amount,
                            $currency,
                            $payment_method,
                            $payment_type,
                            $transaction_ref,
                            $status
                        );

                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception("Payment could not be saved.");
                        }

                        $payment_id = mysqli_insert_id($conn);

                        mysqli_stmt_close($stmt);

                        // Create new subscription
                        $sql = "INSERT INTO subscriptions
                                (user_id, plan_name, amount, status,
                                 start_date, end_date)
                                VALUES (?, ?, ?, ?, ?, ?)";

                        $stmt = mysqli_prepare($conn, $sql);

                        if (!$stmt) {
                            throw new Exception("Subscription query failed.");
                        }

                        $plan_name = $selected_plan;
                        $subscription_status = "active";

                        mysqli_stmt_bind_param(
                            $stmt,
                            "isdsss",
                            $user_id,
                            $plan_name,
                            $amount,
                            $subscription_status,
                            $start_date,
                            $end_date
                        );

                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception("Subscription could not be created.");
                        }

                        $subscription_id = mysqli_insert_id($conn);

                        mysqli_stmt_close($stmt);

                        // Link payment to subscription
                        $sql = "UPDATE payments
                                SET subscription_id = ?
                                WHERE id = ?";

                        $stmt = mysqli_prepare($conn, $sql);

                        if (!$stmt) {
                            throw new Exception("Payment linking failed.");
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            "ii",
                            $subscription_id,
                            $payment_id
                        );

                        if (!mysqli_stmt_execute($stmt)) {
                            throw new Exception("Payment linking failed.");
                        }

                        mysqli_stmt_close($stmt);

                        mysqli_commit($conn);

                        $_SESSION["payment_success"] =
                            "Demo payment successful! Your " .
                            $selected_plan .
                            " plan is now active.";

                        header("Location: payment.php");
                        exit();

                    } catch (Exception $e) {

                        mysqli_rollback($conn);

                        $error = "Payment could not be completed. Please try again.";
                    }
                }
            }
        }
    }
}

// Refresh subscription
$active_subscription = getActiveSubscription(
    $conn,
    $user_id,
    $today
);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>ProofPocket Plans</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #FAF7FF;
            color: #51465F;
            min-height: 100vh;
            padding: 40px 20px;
        }

        .payment-container {
            max-width: 650px;
            margin: 20px auto;
            background: #FFFFFF;
            padding: 35px;
            border-radius: 18px;
            box-shadow: 0 5px 25px rgba(81, 70, 95, 0.10);
        }

        h1 {
            text-align: center;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .subtitle {
            text-align: center;
            color: #81758B;
            margin-bottom: 25px;
        }

        .plans {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 25px;
        }

        .plan-card {
            background: #F0EAF8;
            border: 1px solid #E5D9F1;
            padding: 18px 10px;
            border-radius: 12px;
            text-align: center;
        }

        .plan-card h2 {
            font-size: 17px;
            margin-bottom: 10px;
        }

        .storage {
            font-size: 19px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .price {
            color: #B77C9D;
            font-size: 17px;
            font-weight: bold;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 1px solid #E5D9F1;
            border-radius: 8px;
            font-size: 15px;
            outline: none;
            background: #FFFFFF;
            color: #51465F;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #B77C9D;
        }

        .card-row {
            display: flex;
            gap: 12px;
        }

        .card-row .form-group {
            flex: 1;
            min-width: 0;
        }

        .pay-btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: #B77C9D;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 8px;
        }

        .pay-btn:hover {
            background: #A9668A;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            text-align: center;
            line-height: 1.5;
        }

        .error {
            background: #FCE4E4;
            color: #A52A2A;
        }

        .success {
            background: #E3F5E8;
            color: #236B38;
        }

        .active-box {
            background: #E3F5E8;
            color: #236B38;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            line-height: 1.8;
            margin-bottom: 22px;
        }

        .downgrade-box {
            background: #F0EAF8;
            padding: 18px;
            border-radius: 12px;
            text-align: center;
            margin-top: 18px;
            line-height: 1.7;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #B77C9D;
            text-decoration: none;
        }

        @media (max-width: 550px) {

            .plans {
                grid-template-columns: 1fr;
            }

            .payment-container {
                padding: 22px;
            }

        }

    </style>

</head>

<body>

    <div class="payment-container">

        <h1>ProofPocket Plans</h1>

        <p class="subtitle">
            Choose the storage plan that suits you.
        </p>

        <?php if ($error != "") { ?>

            <div class="message error">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php } ?>

        <?php if ($success != "") { ?>

            <div class="message success">
                <?php echo htmlspecialchars($success); ?>
            </div>

        <?php } ?>

        <div class="plans">

            <div class="plan-card">

                <h2>Free</h2>

                <div class="storage">100 MB</div>

                <div class="price">Free</div>

            </div>

            <div class="plan-card">

                <h2>Standard</h2>

                <div class="storage">3 GB</div>

                <div class="price">PKR 500</div>

                <p>/ month</p>

            </div>

            <div class="plan-card">

                <h2>Premium</h2>

                <div class="storage">5 GB</div>

                <div class="price">PKR 700</div>

                <p>/ month</p>

            </div>

        </div>

        <?php if ($active_subscription) { ?>

            <div class="active-box">

                <h2>
                    ⭐ <?php echo htmlspecialchars($active_subscription["plan_name"]); ?>
                    Plan Active
                </h2>

                <p>
                    Storage:
                    <?php
                    echo $active_subscription["plan_name"] == "Premium"
                        ? "5 GB"
                        : "3 GB";
                    ?>
                </p>

                <p>
                    <strong>Valid Until:</strong>
                    <?php
                    echo date(
                        "d M Y",
                        strtotime($active_subscription["end_date"])
                    );
                    ?>
                </p>

                <?php if (
                    $active_subscription["next_plan_name"] == "Standard"
                ) { ?>

                    <p>
                        Your Standard downgrade is scheduled for your next renewal.
                    </p>

                <?php } ?>

            </div>

            <?php if (
                $active_subscription["plan_name"] == "Standard"
            ) { ?>

                <h2 style="text-align:center; margin-bottom:15px;">
                    Upgrade to Premium
                </h2>

                <p class="subtitle">
                    Pay PKR 700 for a new one-month Premium subscription.
                    Your new month starts immediately after payment.
                </p>

                <form method="POST" action="payment.php">

                    <input type="hidden" name="action" value="pay">
                    <input type="hidden" name="selected_plan" value="Premium">

                    <div class="form-group">

                        <label>Cardholder Name</label>

                        <input
                            type="text"
                            name="card_name"
                            placeholder="Enter cardholder name"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>Card Number</label>

                        <input
                            type="text"
                            name="card_number"
                            placeholder="Enter card number"
                            maxlength="19"
                            inputmode="numeric"
                            required
                        >

                    </div>

                    <div class="card-row">

                        <div class="form-group">

                            <label>Expiry Date</label>

                            <input
                                type="text"
                                name="expiry"
                                placeholder="MM/YY"
                                maxlength="5"
                                required
                            >

                        </div>

                        <div class="form-group">

                            <label>CVV</label>

                            <input
                                type="password"
                                name="cvv"
                                placeholder="CVV"
                                maxlength="3"
                                inputmode="numeric"
                                required
                            >

                        </div>

                    </div>

                    <button type="submit" class="pay-btn">
                        Upgrade and Pay PKR 700
                    </button>

                </form>

            <?php } elseif (
                $active_subscription["plan_name"] == "Premium"
            ) { ?>

                <?php if (
                    $active_subscription["next_plan_name"] != "Standard"
                ) { ?>

                    <div class="downgrade-box">

                        <h3>Switch to Standard?</h3>

                        <p>
                            Your current Premium plan will remain active
                            until its expiry date.
                        </p>

                        <p>
                            Standard will be scheduled for your next renewal.
                        </p>

                        <form method="POST" action="payment.php">

                            <input
                                type="hidden"
                                name="action"
                                value="schedule_downgrade"
                            >

                            <button type="submit" class="pay-btn">
                                Schedule Standard Downgrade
                            </button>

                        </form>

                    </div>

                <?php } ?>

            <?php } ?>

        <?php } else { ?>

            <form method="POST" action="payment.php">

                <input type="hidden" name="action" value="pay">

                <div class="form-group">

                    <label>Select Paid Plan</label>

                    <select name="selected_plan" required>

                        <option value="Standard">
                            Standard - 3 GB - PKR 500/month
                        </option>

                        <option value="Premium">
                            Premium - 5 GB - PKR 700/month
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Cardholder Name</label>

                    <input
                        type="text"
                        name="card_name"
                        placeholder="Enter cardholder name"
                        required
                    >

                </div>

                <div class="form-group">

                    <label>Card Number</label>

                    <input
                        type="text"
                        name="card_number"
                        placeholder="Enter card number"
                        maxlength="19"
                        inputmode="numeric"
                        required
                    >

                </div>

                <div class="card-row">

                    <div class="form-group">

                        <label>Expiry Date</label>

                        <input
                            type="text"
                            name="expiry"
                            placeholder="MM/YY"
                            maxlength="5"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label>CVV</label>

                        <input
                            type="password"
                            name="cvv"
                            placeholder="CVV"
                            maxlength="3"
                            inputmode="numeric"
                            required
                        >

                    </div>

                </div>

                <button type="submit" class="pay-btn">
                    Continue to Payment
                </button>

            </form>

        <?php } ?>

        <a href="dashboard.php" class="back-link">
            Back to Dashboard
        </a>

    </div>

</body>

</html>
