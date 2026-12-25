
<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$message = "";
$message_type = "success";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $document_name = trim($_POST["document_name"]);
    $category = $_POST["category"];

if ($category == "Other") {
    $category = trim($_POST["other_category"]);

    if (empty($category)) {
        $message = "Please enter your document category.";
        $message_type = "error";
    }
}
    $user_id = $_SESSION["user_id"];

    $expiry_date = !empty($_POST["expiry_date"])
        ? $_POST["expiry_date"]
        : null;

    if ($message_type == "error") {

    // Keep the category validation error

} elseif (!isset($_FILES["document"]) ||
        $_FILES["document"]["error"] != 0) {
        $message = "Please select a valid document to upload.";
        $message_type = "error";

    } else {

        $file_name = $_FILES["document"]["name"];
        $temp_name = $_FILES["document"]["tmp_name"];

        $allowed_types = ["pdf", "jpg", "jpeg", "png"];

        $file_extension = strtolower(
            pathinfo($file_name, PATHINFO_EXTENSION)
        );

        if (!in_array($file_extension, $allowed_types)) {

            $message = "Only PDF, JPG and PNG files are allowed.";
            $message_type = "error";

        }

        else {

            // CHECK USER SUBSCRIPTION

            $today = date("Y-m-d");
            $current_plan = "Free";

            $sql = "SELECT plan_name FROM subscriptions
                    WHERE user_id = ?
                    AND status = 'active'
                    AND end_date >= ?
                    ORDER BY end_date DESC
                    LIMIT 1";

            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "is", $user_id, $today);
            mysqli_stmt_execute($stmt);

            $plan_result = mysqli_stmt_get_result($stmt);

            if ($plan = mysqli_fetch_assoc($plan_result)) {
                $current_plan = $plan["plan_name"];
            }

            mysqli_stmt_close($stmt);


            // STORAGE LIMITS

            $storage_limits = [
                "Free" => 100 * 1024 * 1024,
                "Standard" => 3 * 1024 * 1024 * 1024,
                "Premium" => 5 * 1024 * 1024 * 1024
            ];

            $storage_limit = isset($storage_limits[$current_plan])
                ? $storage_limits[$current_plan]
                : $storage_limits["Free"];


            // CALCULATE EXISTING STORAGE

            $storage_used = 0;

            $sql = "SELECT file_name FROM documents WHERE user_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);

            $files_result = mysqli_stmt_get_result($stmt);

            while ($file = mysqli_fetch_assoc($files_result)) {

                $existing_file = "uploads/" . $file["file_name"];

                if (file_exists($existing_file)) {
                    $storage_used += filesize($existing_file);
                }
            }

            mysqli_stmt_close($stmt);


            // CHECK NEW FILE SIZE

            $new_file_size = $_FILES["document"]["size"];

            if (($storage_used + $new_file_size) > $storage_limit) {

                $message = "Storage limit reached! Upgrade your plan to upload more documents.";
                $message_type = "error";

            } else {

            $upload_folder = "uploads/";

            if (!is_dir($upload_folder)) {
                mkdir($upload_folder, 0755, true);
            }

            $new_file_name = uniqid("doc_", true) . "." . $file_extension;

            if (move_uploaded_file(
                $temp_name,
                $upload_folder . $new_file_name
            )) {

                $sql = "INSERT INTO documents
                        (user_id, document_name, category, file_name, expiry_date)
                        VALUES (?, ?, ?, ?, ?)";

                $stmt = mysqli_prepare($conn, $sql);

                if ($stmt) {

                    mysqli_stmt_bind_param(
                        $stmt,
                        "issss",
                        $user_id,
                        $document_name,
                        $category,
                        $new_file_name,
                        $expiry_date
                    );

                    if (mysqli_stmt_execute($stmt)) {

                        $message = "Your document has been uploaded successfully!";

                    } else {

                        unlink($upload_folder . $new_file_name);

                        $message = "Unable to save your document. Please try again.";
                        $message_type = "error";

                    }

                    mysqli_stmt_close($stmt);

                } else {

                    unlink($upload_folder . $new_file_name);

                    $message = "Something went wrong. Please try again.";
                    $message_type = "error";

                }

                       } else {

                $message = "File upload failed. Please try again.";
                $message_type = "error";

            }
            }
        }
    }

} else {

    header("Location: upload.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Upload Status - ProofPocket</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            background: #FAF7FF;
            color: #51465F;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        .status-card {
            width: 100%;
            max-width: 480px;
            padding: 45px 35px;
            text-align: center;
            background: #FFFFFF;
            border: 1px solid #E5D9F1;
            border-radius: 20px;
            box-shadow: 0 8px 30px rgba(81, 70, 95, 0.08);
        }

        .status-icon {
            width: 75px;
            height: 75px;
            margin: 0 auto 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #F8DDE8;
            font-size: 35px;
        }

        .status-card h1 {
            font-size: 26px;
            margin-bottom: 12px;
            color: #51465F;
        }

        .status-card p {
            font-size: 15px;
            line-height: 1.7;
            color: #81758B;
            margin-bottom: 28px;
        }

        .status-button {
            display: inline-block;
            padding: 13px 24px;
            margin: 5px;
            background: #B77C9D;
            color: #FFFFFF;
            text-decoration: none;
            border-radius: 9px;
            font-weight: 600;
            transition: 0.3s;
        }

        .status-button:hover {
            background: #A9668A;
        }

        .secondary-button {
            background: #EDE5FA;
            color: #51465F;
        }

        .secondary-button:hover {
            background: #D9C7F2;
            color: #51465F;
        }

        @media (max-width: 480px) {

            .status-card {
                padding: 35px 22px;
            }

            .status-card h1 {
                font-size: 23px;
            }

            .status-button {
                display: block;
                margin: 10px 0;
            }

        }

    </style>

</head>

<body>

    <div class="status-card">

        <?php if ($message_type == "success") { ?>

            <div class="status-icon">✓</div>

            <h1>Upload Successful!</h1>

        <?php } else { ?>

            <div class="status-icon">!</div>

            <h1>Upload Failed</h1>

        <?php } ?>

        <p>
            <?php echo htmlspecialchars($message); ?>
        </p>

        <?php if ($message_type == "success") { ?>

            <a href="my_documents.php" class="status-button">
                View My Documents
            </a>

        <?php } ?>

        <a href="upload.php" class="status-button secondary-button">
            <?php
            echo ($message_type == "success")
                ? "Upload Another Document"
                : "Try Again";
            ?>
        </a>

        <a href="dashboard.php" class="status-button secondary-button">
            Dashboard
        </a>

    </div>

</body>

</html>
