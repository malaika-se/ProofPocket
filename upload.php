
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Document - ProofPocket</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<section class="login-section">
    <div class="login-card">

        <a href="dashboard.php" class="login-logo">ProofPocket</a>

        <h1>Upload Your Document</h1>

        <p class="login-subtitle">
            Add your important records to your digital vault.
        </p>

        <form action="save_document.php" method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Document Name</label>
                <input type="text" name="document_name"
                placeholder="Enter document name" required>
            </div>

           
<div class="form-group">
    <label>Category</label>

    <select name="category" id="category" required>
        <option value="">Select Category</option>
        <option value="Personal">Personal</option>
        <option value="Education">Education</option>
        <option value="Medical">Medical</option>
        <option value="Financial">Financial</option>
        <option value="Other">Other</option>
    </select>
</div>

<div class="form-group" id="other-category-group" style="display: none;">
    <label>Enter Your Category</label>

    <input
        type="text"
        name="other_category"
        id="other_category"
        placeholder="e.g. Driving License, Insurance, Certificate"
    >
</div>


            <div class="form-group">
                <label>Expiry Date (Optional)</label>
                <input type="date" name="expiry_date">
            </div>

            <div class="form-group">
                <label>Select Document</label>
                <input type="file" name="document" required>
            </div>

            <button type="submit" class="login-btn">
                Upload Document
            </button>

        </form>

        <a href="dashboard.php" class="back-home">
            ← Back to Dashboard
        </a>

    </div>
</section>


<script>
    document.getElementById("category").addEventListener("change", function() {

        var otherGroup = document.getElementById("other-category-group");
        var otherInput = document.getElementById("other_category");

        if (this.value === "Other") {
            otherGroup.style.display = "block";
            otherInput.required = true;
        } else {
            otherGroup.style.display = "none";
            otherInput.required = false;
            otherInput.value = "";
        }

    });
</script>

</body>
</html>
