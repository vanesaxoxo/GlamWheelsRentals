<?php
require_once "../php/db.php";

$msg = "";
$msgClass = "alert-info";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resId = $_POST['reservation_id'];
    $email = $_POST['email'];

    $stmt = $pdo->prepare("
        UPDATE Reservations r
        JOIN Clients c ON r.client_id = c.id
        SET r.status = 'cancelled'
        WHERE r.id = :id AND c.email = :email AND r.status = 'active'
    ");
    $stmt->execute([':id' => $resId, ':email' => $email]);

    if ($stmt->rowCount() > 0) {
        $msg = "Reservation #$resId has been cancelled.";
        $msgClass = "alert-success";
    } else {
        $msg = "Reservation not found, already cancelled, or email does not match.";
        $msgClass = "alert-error";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Cancel Reservation - Glam Wheels</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page">
   <div class="navbar">
    <a href="index.php" class="nav-title">Glam Wheels</a>
    <div class="nav-links">
        <a href="index.php" class="active">Home</a>
        <a href="reserve.php">Reserve a Car</a>
        <a href="cancel.php">Cancel Reservation</a>
        <a href="pricing.php">Pricing & Locations</a>
    </div>
</div>

    <h1>Cancel a Reservation</h1>

    <?php if ($msg): ?>
        <div class="alert <?= $msgClass ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <form method="post">
        <label>Reservation ID:
            <input type="number" name="reservation_id" required>
        </label>

        <label>Email used for booking:
            <input type="email" name="email" required>
        </label>

        <button type="submit" class="btn btn-primary">Cancel Reservation</button>
    </form>

</div>
</body>
</html>