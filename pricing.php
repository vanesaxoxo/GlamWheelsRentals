<?php
require_once "../php/db.php";

$carTypes = $pdo->query("SELECT name, daily_rate, description FROM CarType ORDER BY daily_rate")
                ->fetchAll(PDO::FETCH_ASSOC);

$locations = $pdo->query("SELECT name, address FROM Locations ORDER BY name")
                 ->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Pricing & Locations - Glam Wheels</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="page">
<<div class="navbar">
    <a href="index.php" class="nav-title">Glam Wheels</a>
    <div class="nav-links">
        <a href="index.php" class="active">Home</a>
        <a href="reserve.php">Reserve a Car</a>
        <a href="cancel.php">Cancel Reservation</a>
        <a href="pricing.php">Pricing & Locations</a>
    </div>
</div>

    <h1>Pricing & Locations</h1>

    <h2>Car Types</h2>
    <table class="table">
        <tr>
            <th>Type</th>
            <th>Daily Rate</th>
            <th>Description</th>
        </tr>
        <?php foreach ($carTypes as $ct): ?>
            <tr>
                <td><?= htmlspecialchars($ct['name']) ?></td>
                <td>$<?= htmlspecialchars($ct['daily_rate']) ?></td>
                <td><?= htmlspecialchars($ct['description']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Locations</h2>
    <table class="table">
        <tr>
            <th>Location</th>
            <th>Address</th>
        </tr>
        <?php foreach ($locations as $loc): ?>
            <tr>
                <td><?= htmlspecialchars($loc['name']) ?></td>
                <td><?= htmlspecialchars($loc['address']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

</div>
</body>
</html>