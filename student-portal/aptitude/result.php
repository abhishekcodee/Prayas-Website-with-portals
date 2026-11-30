<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Result</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- PRAYAS design system (portal theme) -->
    <link rel="stylesheet" href="../assets/css/prayas-portal.css">
</head>
<body>

<h2 style="text-align:center;margin-top:100px;">

Result Page Coming Soon...

</h2>

</body>
</html>