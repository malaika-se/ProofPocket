<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["document_id"])) {

    $user_id = $_SESSION["user_id"];
    $document_id = (int)$_POST["document_id"];

    $sql = "SELECT file_name FROM documents
            WHERE id = ? AND user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$document_id, $user_id]);

    $document = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($document) {

        $file_path = "uploads/" . $document["file_name"];

        $sql = "DELETE FROM documents
                WHERE id = ? AND user_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->execute([$document_id, $user_id]);

        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
}

header("Location: my_vault.php");
exit();
?>