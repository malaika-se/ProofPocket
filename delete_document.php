
<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["document_id"])) {

    $user_id = $_SESSION["user_id"];
    $document_id = $_POST["document_id"];

    $sql = "SELECT file_name FROM documents
            WHERE id = ? AND user_id = ?";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $document_id, $user_id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $document = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($document) {

        $file_path = "uploads/" . $document["file_name"];

        $sql = "DELETE FROM documents WHERE id = ? AND user_id = ?";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $document_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
}

header("Location: my_vault.php");
exit();
?>
