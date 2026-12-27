<?php
session_start();

include "includes/db.php";

$message = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = $_POST["email"];
    $password = $_POST["password"];

    $sql = 'SELECT * FROM "user" WHERE email = ?';

    $stmt = $conn->prepare($sql);
    $stmt->execute([$email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {

        if (password_verify($password, $user["password"])) {

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["full_name"];

            header("Location: dashboard.php");
            exit();

        } else {
            $message = "Incorrect password!";
        }

    } else {
        $message = "Account not found!";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - ProofPocket</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <section class="login-section">

        <div class="login-card">

            <a href="index.html" class="login-logo">
                ProofPocket
            </a>

            <h1>Welcome Back!</h1>

            <p class="login-subtitle">
                Login to access your personal digital vault.
            </p>
        <?php if ($message != "") { ?>
         <p><?php echo htmlspecialchars($message); ?></p>
        <?php } ?>

            <form action="#" method="POST">

                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Enter your password"
                        required
                    >

                </div>

                <button type="submit" class="login-btn">
                    Login
                </button>

            </form>

            <p class="signup-text">
                Don't have an account?
                <a href="signup.php">Sign Up</a>
            </p>

            <a href="index.html" class="back-home">
                ← Back to Home
            </a>

        </div>

    </section>

</body>
</html>
