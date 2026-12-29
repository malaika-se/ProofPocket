<?php
session_start();

include "includes/db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(403);
    exit("Access denied.");
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    http_response_code(400);
    exit("Invalid document ID.");
}

$user_id = $_SESSION["user_id"];
$document_id = (int) $_GET["id"];

$sql = "SELECT file_data, file_name
        FROM documents
        WHERE id = ? AND user_id = ?";

$stmt = $conn->prepare($sql);
$stmt->execute([$document_id, $user_id]);

$document = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$document || $document["file_data"] === null) {
    http_response_code(404);
    exit("Document not found.");
}

$file_extension = strtolower(
    pathinfo($document["file_name"], PATHINFO_EXTENSION)
);

$mime_types = [
    "pdf" => "application/pdf",
    "jpg" => "image/jpeg",
    "jpeg" => "image/jpeg",
    "png" => "image/png"
];

if (!isset($mime_types[$file_extension])) {
    http_response_code(415);
    exit("Unsupported file type.");
}

header("Content-Type: " . $mime_types[$file_extension]);
header("Content-Disposition: inline; filename=\"document." . $file_extension . "\"");
header("Content-Length: " . strlen($document["file_data"]));
header("X-Content-Type-Options: nosniff");

echo $document["file_data"];
exit();
?>