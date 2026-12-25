
<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$sql = "SELECT category, COUNT(*) AS total
        FROM documents
        WHERE user_id = ?
        GROUP BY category";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "i", $user_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Digital Vault - ProofPocket</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<section class="login-section">
    <div class="login-card">

        <a href="dashboard.php" class="login-logo">ProofPocket</a>

        <h1>My Digital Vault</h1>

        <p class="login-subtitle">
            Your documents, neatly organized.
        </p>

        <div class="vault-folders">

            <?php if (mysqli_num_rows($result) > 0) { ?>

                <?php while ($folder = mysqli_fetch_assoc($result)) { ?>

                    <a href="view_folder.php?category=<?php echo urlencode($folder['category']); ?>"
                       class="vault-folder-link">

                        <div class="vault-folder">

                            <div class="folder-icon">📁</div>

                            <h3>
                                <?php echo htmlspecialchars($folder["category"]); ?>
                            </h3>

                            <p>
                                <?php echo $folder["total"]; ?> Documents
                            </p>

                        </div>

                    </a>

                <?php } ?>

            <?php } else { ?>

                <p>No folders yet. Upload your first document!</p>

            <?php } ?>

        </div>

        <a href="upload.php" class="login-btn">Upload Document</a>

        <a href="dashboard.php" class="back-home">
            ← Back to Dashboard
        </a>

    </div>
</section>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
