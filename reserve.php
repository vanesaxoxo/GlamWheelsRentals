<?php
require_once "../php/db.php";

$locations = $pdo->query("SELECT id, name FROM Locations ORDER BY name")
                 ->fetchAll(PDO::FETCH_ASSOC);

$car = null;
$pickup  = $_GET['pickup_date']  ?? ($_POST['pickup_date']  ?? '');
$dropoff = $_GET['dropoff_date'] ?? ($_POST['dropoff_date'] ?? '');
$carId   = $_GET['car_id']       ?? ($_POST['car_id']       ?? '');

if ($carId !== '') {
    $stmt = $pdo->prepare("
        SELECT c.id, c.model, ct.name AS car_type, ct.daily_rate
        FROM Cars c
        JOIN CarType ct ON c.car_type_id = ct.id
        WHERE c.id = :id
    ");
    $stmt->execute([':id' => $carId]);
    $car = $stmt->fetch(PDO::FETCH_ASSOC);
}

$resultMsg = "";
$resultClass = "alert-info";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $carId   = $_POST['car_id'] ?? '';

    if ($carId === '') {
        $resultMsg = "Please go back to Home, search for cars, and click Reserve on a specific car.";
        $resultClass = "alert-error";
    } else {
        $pickup  = $_POST['pickup_date'];
        $dropoff = $_POST['dropoff_date'];

        $pickupLoc  = $_POST['pickup_location'];
        $dropoffLoc = $_POST['dropoff_location'];

        $first = $_POST['first_name'];
        $last  = $_POST['last_name'];
        $email = $_POST['email'];
        $phone = $_POST['phone'];
        $dl    = $_POST['driver_license'];

        try {
            $pdo->beginTransaction();

            
            $stmt = $pdo->prepare("SELECT id FROM Clients WHERE email = :email");
            $stmt->execute([':email' => $email]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($client) {
                $clientId = $client['id'];
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO Clients (first_name, last_name, email, phone, driver_license)
                    VALUES (:fn, :ln, :email, :phone, :dl)
                ");
                $stmt->execute([
                    ':fn'    => $first,
                    ':ln'    => $last,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':dl'    => $dl
                ]);
                $clientId = $pdo->lastInsertId();
            }

            
            $stmt = $pdo->prepare("
                SELECT ct.daily_rate
                FROM Cars c
                JOIN CarType ct ON c.car_type_id = ct.id
                WHERE c.id = :id
            ");
            $stmt->execute([':id' => $carId]);
            $carInfo = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$carInfo) {
                throw new Exception("Car not found.");
            }

            $pickupDate  = new DateTime($pickup);
            $dropoffDate = new DateTime($dropoff);
            $days = max(1, $pickupDate->diff($dropoffDate)->days);
            $total = $days * (float)$carInfo['daily_rate'];

            
            $stmt = $pdo->prepare("
                INSERT INTO Reservations
                (car_id, client_id, pickup_location_id, dropoff_location_id,
                 pickup_date, dropoff_date, total_price, status)
                VALUES
                (:car, :client, :pickloc, :droploc, :pickdate, :dropdate, :total, 'active')
            ");
            $stmt->execute([
                ':car'     => $carId,
                ':client'  => $clientId,
                ':pickloc' => $pickupLoc,
                ':droploc' => $dropoffLoc,
                ':pickdate'=> $pickup,
                ':dropdate'=> $dropoff,
                ':total'   => $total
            ]);

            $resId = $pdo->lastInsertId();
            $pdo->commit();

            $resultMsg = "Reservation created! Your ID is #$resId. Total: $$total";
            $resultClass = "alert-success";

        } catch (Exception $e) {
            $pdo->rollBack();
            $resultMsg = "Error creating reservation: " . $e->getMessage();
            $resultClass = "alert-error";
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reserve a Car - Glam Wheels</title>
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

    <h1>Reserve a Car</h1>

    <?php if ($car): ?>
        <h2>Selected car</h2>
        <p><strong><?= htmlspecialchars($car['model']) ?></strong>
           (<?= htmlspecialchars($car['car_type']) ?>)
        </p>
    <?php else: ?>
        <div class="alert alert-info">
            No specific car selected. Go to the Home page, search, and click
            <strong>Reserve</strong> on a car to auto-fill this page.
        </div>
    <?php endif; ?>

    <?php if ($resultMsg): ?>
        <div class="alert <?= $resultClass ?>"><?= htmlspecialchars($resultMsg) ?></div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="car_id" value="<?= htmlspecialchars($carId) ?>">

        <h2>Rental details</h2>

        <label>Pick-up date:
            <input type="date" name="pickup_date" required value="<?= htmlspecialchars($pickup) ?>">
        </label>

        <label>Drop-off date:
            <input type="date" name="dropoff_date" required value="<?= htmlspecialchars($dropoff) ?>">
        </label>

        <label>Pick-up location:
            <select name="pickup_location" required>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= $loc['id'] ?>"><?= htmlspecialchars($loc['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Drop-off location:
            <select name="dropoff_location" required>
                <?php foreach ($locations as $loc): ?>
                    <option value="<?= $loc['id'] ?>"><?= htmlspecialchars($loc['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <h2>Client information</h2>

        <label>First name:
            <input type="text" name="first_name" required>
        </label>

        <label>Last name:
            <input type="text" name="last_name" required>
        </label>

        <label>Email:
            <input type="email" name="email" required>
        </label>

        <label>Phone:
            <input type="text" name="phone">
        </label>

        <label>Driver license:
            <input type="text" name="driver_license" required>
        </label>

        <button type="submit" class="btn btn-primary">Confirm Reservation</button>
    </form>

</div>
</body>
</html>
