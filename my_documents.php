
<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];

$search = "";

$sql = "SELECT * FROM documents WHERE user_id = ?";

if (isset($_GET["search"]) && !empty(trim($_GET["search"]))) {
    $search = trim($_GET["search"]);

    $sql .= " AND (document_name LIKE ? OR category LIKE ?)";
}

$sql .= " ORDER BY uploaded_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if ($search != "") {
    $search_value = "%" . $search . "%";

    mysqli_stmt_bind_param($stmt, "iss", $user_id, $search_value, $search_value);
} else {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Documents - ProofPocket</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<section class="login-section">
    <div class="login-card">

        <a href="dashboard.php" class="login-logo">ProofPocket</a>

        <h1>My Documents</h1>

        <p class="login-subtitle">Your uploaded records.</p>

        <!-- Search Bar -->

        <form action="my_documents.php" method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search by document name or category..."
                value="<?php echo htmlspecialchars($search); ?>"
            >

            <button type="submit" class="login-btn">Search</button>

        </form>

        <?php if (mysqli_num_rows($result) > 0) { ?>

            <?php while ($document = mysqli_fetch_assoc($result)) { ?>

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
                       target="_blank">View Document</a>

                </div>

            <?php } ?>

        <?php } else { ?>

            <p>No documents found.</p>

        <?php } ?>

        <a href="my_documents.php" class="back-home">Clear Search</a>

        <a href="upload.php" class="login-btn">Upload Another Document</a>

        <a href="dashboard.php" class="back-home">← Back to Dashboard</a>

    </div>
</section>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
