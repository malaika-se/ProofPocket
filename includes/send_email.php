
<?php

function sendEmail($to, $subject, $html)
{
    // Read API key from .env file
    $envFile = dirname(__DIR__) . "/.env";

    if (!file_exists($envFile)) {
        return [
            "success" => false,
            "message" => "Environment file not found."
        ];
    }

    $env = parse_ini_file($envFile);

    $apiKey = $env["RESEND_API_KEY"] ?? "";

    if (empty($apiKey)) {
        return [
            "success" => false,
            "message" => "Resend API key not found."
        ];
    }

    // Email details
    $data = [
        "from" => "ProofPocket <noreply@proofpocket.me>",
        "to" => [$to],
        "subject" => $subject,
        "html" => $html
    ];

    // Send email using Resend API
    $ch = curl_init("https://api.resend.com/emails");

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);

    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer " . $apiKey,
        "Content-Type: application/json"
    ]);

    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);

        return [
            "success" => false,
            "message" => $error
        ];
    }

    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        return [
            "success" => true,
            "message" => "Email sent successfully."
        ];
    }

    return [
        "success" => false,
        "message" => "Email sending failed. HTTP Code: " . $httpCode,
        "response" => $response
    ];
}
