<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$sql = "SELECT document_name, COUNT(*) AS total
        FROM documents
        WHERE user_id = ?
        GROUP BY document_name
        ORDER BY document_name ASC";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id]);

$folders = $stmt->fetchAll(PDO::FETCH_ASSOC);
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

            <?php if (count($folders) > 0) { ?>

                <?php foreach ($folders as $folder) { ?>

                    <a href="view_folder.php?name=<?php echo urlencode($folder['document_name']); ?>"
                       class="vault-folder-link">

                        <div class="vault-folder">

                            <div class="folder-icon">📁</div>

                            <h3>
                                <?php echo htmlspecialchars($folder["document_name"]); ?>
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