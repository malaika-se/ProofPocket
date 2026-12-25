
<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $document_id = (int)$_POST["document_id"];
    $document_name = trim($_POST["document_name"]);
    $category = $_POST["category"];
    $expiry_date = !empty($_POST["expiry_date"])
        ? $_POST["expiry_date"]
        : null;

    $allowed_categories = [
        "Personal", "Education", "Medical", "Financial", "Other"
    ];

    if ($document_name == "") {
        $error = "Document name is required.";
    } elseif (!in_array($category, $allowed_categories)) {
        $error = "Invalid category selected.";
    } elseif ($expiry_date !== null) {
        $date = DateTime::createFromFormat("!Y-m-d", $expiry_date);

        if (!$date || $date->format("Y-m-d") !== $expiry_date) {
            $error = "Invalid expiry date.";
        }
    }

    if ($error == "") {

        $sql = "UPDATE documents
                SET document_name = ?, category = ?, expiry_date = ?
                WHERE id = ? AND user_id = ?";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "sssii",
            $document_name,
            $category,
            $expiry_date,
            $document_id,
            $user_id
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);

            header("Location: view_folder.php?category=" . urlencode($category));
            exit();

        } else {
            $error = "Unable to update document.";
        }

        mysqli_stmt_close($stmt);
    }

} else {

    $document_id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;
}

$sql = "SELECT * FROM documents WHERE id = ? AND user_id = ?";

$stmt = mysqli_prepare($conn, $sql);

mysqli_stmt_bind_param($stmt, "ii", $document_id, $user_id);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$document = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$document) {
    die("Document not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Document - ProofPocket</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<section class="login-section">
    <div class="login-card">

        <a href="dashboard.php" class="login-logo">ProofPocket</a>

        <h1>Edit Document</h1>

        <p class="login-subtitle">
            Update your document details.
        </p>

        <?php if ($error != "") { ?>
            <p><?php echo htmlspecialchars($error); ?></p>
        <?php } ?>

        <form action="edit_document.php" method="POST">

            <input type="hidden" name="document_id"
                   value="<?php echo $document['id']; ?>">

            <div class="form-group">
                <label>Document Name</label>

                <input type="text" name="document_name"
                       value="<?php echo htmlspecialchars($document['document_name']); ?>"
                       required>
            </div>

            <div class="form-group">
                <label>Category</label>

                <select name="category" required>

                    <option value="Personal" <?php if ($document['category'] == "Personal") echo "selected"; ?>>Personal</option>

                    <option value="Education" <?php if ($document['category'] == "Education") echo "selected"; ?>>Education</option>

                    <option value="Medical" <?php if ($document['category'] == "Medical") echo "selected"; ?>>Medical</option>

                    <option value="Financial" <?php if ($document['category'] == "Financial") echo "selected"; ?>>Financial</option>

                    <option value="Other" <?php if ($document['category'] == "Other") echo "selected"; ?>>Other</option>

                </select>
            </div>

            <div class="form-group">
                <label>Expiry Date (Optional)</label>

                <input type="date" name="expiry_date"
                       value="<?php echo htmlspecialchars($document['expiry_date'] ?? ''); ?>">
            </div>

            <button type="submit" class="login-btn">
                Save Changes
            </button>

        </form>

        <a href="view_folder.php?category=<?php echo urlencode($document['category']); ?>"
           class="back-home">
            ← Back to Folder
        </a>

    </div>
</section>

</body>
</html>
