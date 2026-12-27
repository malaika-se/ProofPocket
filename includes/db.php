<?php

$database_url = getenv("NEON_DATABASE_URL");

if (!$database_url) {
    die("Database connection failed: Neon database URL is missing.");
}

try {

    $parts = parse_url($database_url);

    $query = [];
    parse_str($parts["query"] ?? "", $query);

    $host = $parts["host"];
    $port = $parts["port"] ?? 5432;
    $dbname = ltrim($parts["path"], "/");

    $username = rawurldecode($parts["user"]);
    $password = rawurldecode($parts["pass"]);

    $sslmode = $query["sslmode"] ?? "require";

    $dsn = "pgsql:host=$host;port=$port;dbname=$dbname;sslmode=$sslmode";

    $conn = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

} catch (PDOException $e) {

    die("Database connection failed.");

} catch (Throwable $e) {

    die("Database configuration is invalid.");
}

?>