<?php
require_once "../php/db.php";

$carTypes = $pdo->query("SELECT id, name FROM CarType ORDER BY name")
                ->fetchAll(PDO::FETCH_ASSOC);

$locations = $pdo->query("SELECT id, name FROM Locations ORDER BY name")
                 ->fetchAll(PDO::FETCH_ASSOC);

$availableCars = [];
$message = "";

if (!empty($_GET['pickup_date']) && !empty($_GET['dropoff_date']) && !empty($_GET['pickup_location'])) {
    $pickup  = $_GET['pickup_date'];
    $dropoff = $_GET['dropoff_date'];
    $locId   = $_GET['pickup_location'];
    $typeId  = !empty($_GET['car_type']) ? $_GET['car_type'] : null;

    $sql = "
        SELECT c.id, c.model, c.plate_number,
               ct.name AS car_type,
               ct.daily_rate,
               l.name AS location_name
        FROM Cars c
        JOIN CarType ct ON c.car_type_id = ct.id
        JOIN Locations l ON c.location_id = l.id
        WHERE c.location_id = :loc
          AND c.status = 'available'
          AND NOT EXISTS (
            SELECT 1 FROM Reservations r
            WHERE r.car_id = c.id
              AND r.status = 'active'
              AND NOT (r.dropoff_date < :pickup OR r.pickup_date > :dropoff)
          )
    ";

    $params = [
        ':loc'    => $locId,
        ':pickup' => $pickup,
        ':dropoff'=> $dropoff
    ];

    if ($typeId) {
        $sql .= " AND c.car_type_id = :ctype";
        $params[':ctype'] = $typeId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $availableCars = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$availableCars) {
        $message = "No cars available for that date range and location.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Glam Wheels - Home</title>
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

    <h1>Find your next ride</h1>

    <form method="get">
        <label>Pick-up date:
            <input type="date" name="pickup_date" required
                   value="<?= htmlspecialchars($_GET['pickup_date'] ?? '') ?>">
        </label>

        <label>Drop-off date:
            <input type="date" name="dropoff_date" required
                   value="<?= htmlspecialchars($_GET['dropoff_date'] ?? '') ?>">
        </label>

        <label>Pick-up location:
            <select name="pickup_location" required>
                <option value="">-- Select --</option>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= $loc['id'] ?>"
                        <?= (($_GET['pickup_location'] ?? '') == $loc['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($loc['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Car type:
            <select name="car_type">
                <option value="">Any</option>
                <?php foreach ($carTypes as $ct): ?>
                    <option value="<?= $ct['id'] ?>"
                        <?= (($_GET['car_type'] ?? '') == $ct['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ct['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <h2>Available cars</h2>

    <?php if ($message): ?>
        <div class="alert alert-info"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($availableCars): ?>
        <table class="table">
            <tr>
                <th>Model</th>
                <th>Plate</th>
                <th>Type</th>
                <th>Daily rate</th>
                <th>Location</th>
                <th>Reserve</th>
            </tr>
            <?php foreach ($availableCars as $car): ?>
                <tr>
                    <td><?= htmlspecialchars($car['model']) ?></td>
                    <td><?= htmlspecialchars($car['plate_number']) ?></td>
                    <td><?= htmlspecialchars($car['car_type']) ?></td>
                    <td>$<?= htmlspecialchars($car['daily_rate']) ?></td>
                    <td><?= htmlspecialchars($car['location_name']) ?></td>
                    <td>
                        <a class="btn btn-link"
                           href="reserve.php?car_id=<?= $car['id'] ?>
                           &pickup_date=<?= urlencode($_GET['pickup_date']) ?>
                           &dropoff_date=<?= urlencode($_GET['dropoff_date']) ?>">
                            Reserve
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

</div>
</body>
</html>