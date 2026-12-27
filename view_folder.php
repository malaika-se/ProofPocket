<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

if (!isset($_GET["name"])) {
    header("Location: my_vault.php");
    exit();
}

$document_name = $_GET["name"];

$sql = "SELECT * FROM documents
        WHERE user_id = ? AND document_name = ?
        ORDER BY uploaded_at DESC";

$stmt = $conn->prepare($sql);
$stmt->execute([$user_id, $document_name]);

$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($document_name); ?> - ProofPocket</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<section class="login-section">
    <div class="login-card">

        <a href="dashboard.php" class="login-logo">ProofPocket</a>

        <h1><?php echo htmlspecialchars($document_name); ?> Folder</h1>

        <p class="login-subtitle">
            Documents stored in this folder.
        </p>

        <?php if (count($documents) > 0) { ?>

            <?php foreach ($documents as $document) { ?>

                <div class="document-card">

                    <h3>
                        <?php echo htmlspecialchars($document["document_name"]); ?>
                    </h3>

                    <p>
                        Category:
                        <?php echo htmlspecialchars($document["category"]); ?>
                    </p>

                    <p>
                        Expiry Date:
                        <?php
                        if (!empty($document["expiry_date"])) {
                            echo date("d M Y", strtotime($document["expiry_date"]));
                        } else {
                            echo "No expiry date";
                        }
                        ?>
                    </p>

                    <a href="uploads/<?php echo rawurlencode($document["file_name"]); ?>"
                       target="_blank">
                        View Document
                    </a>

                    <br><br>

                    <a href="edit_document.php?id=<?php echo $document['id']; ?>"
                       class="login-btn">
                        Edit Document
                    </a>

                    <form action="delete_document.php" method="POST"
                          onsubmit="return confirm('Are you sure you want to delete this document?');">

                        <input type="hidden" name="document_id"
                               value="<?php echo $document['id']; ?>">

                        <button type="submit" class="login-btn">
                            Delete Document
                        </button>

                    </form>

                </div>

            <?php } ?>

        <?php } else { ?>

            <p>No documents found in this folder.</p>

        <?php } ?>

        <a href="upload.php" class="login-btn">Upload Document</a>

        <a href="my_vault.php" class="back-home">
            ← Back to My Vault
        </a>

    </div>
</section>
</body>
</html>