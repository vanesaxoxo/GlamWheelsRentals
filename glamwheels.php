
<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = '172.31.17.243';   
$port = '3307';            
$db   = 'glamwheels';      
$user = 'vanesa';          
$pass = 'vanesapass';

try {
    
    $dsn = "mysql:host=$host;port=$port;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<p>Connected to MySQL server ?</p>";

    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS glamwheels
                CHARACTER SET utf8mb4
                COLLATE utf8mb4_unicode_ci");
    echo "<p>Database <strong>glamwheels</strong> ready ?</p>";

    
    $pdo->exec("USE glamwheels");

    $schema = "

    CREATE TABLE IF NOT EXISTS CarType (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(50) NOT NULL,
        daily_rate DECIMAL(8,2) NOT NULL,
        description TEXT
    );

    CREATE TABLE IF NOT EXISTS Locations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        address VARCHAR(255) NOT NULL
    );

    CREATE TABLE IF NOT EXISTS Cars (
        id INT AUTO_INCREMENT PRIMARY KEY,
        plate_number VARCHAR(20) UNIQUE NOT NULL,
        model VARCHAR(100) NOT NULL,
        car_type_id INT NOT NULL,
        location_id INT NOT NULL,
        status ENUM('available','maintenance') DEFAULT 'available',
        FOREIGN KEY (car_type_id) REFERENCES CarType(id),
        FOREIGN KEY (location_id) REFERENCES Locations(id)
    );

    CREATE TABLE IF NOT EXISTS Clients (
        id INT AUTO_INCREMENT PRIMARY KEY,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        phone VARCHAR(20),
        driver_license VARCHAR(50) NOT NULL
    );

    CREATE TABLE IF NOT EXISTS Reservations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        car_id INT NOT NULL,
        client_id INT NOT NULL,
        pickup_location_id INT NOT NULL,
        dropoff_location_id INT NOT NULL,
        pickup_date DATE NOT NULL,
        dropoff_date DATE NOT NULL,
        total_price DECIMAL(10,2) NOT NULL,
        status ENUM('active','cancelled','completed') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (car_id) REFERENCES Cars(id),
        FOREIGN KEY (client_id) REFERENCES Clients(id),
        FOREIGN KEY (pickup_location_id) REFERENCES Locations(id),
        FOREIGN KEY (dropoff_location_id) REFERENCES Locations(id)
    );

    ";

    $pdo->exec($schema);
    echo "<p>Tables created ?</p>";

 
    $pdo->exec("
        INSERT INTO CarType (name, daily_rate, description) VALUES
        ('Economy', 35.00, 'Small and fuel efficient'),
        ('SUV', 60.00, 'Spacious SUV'),
        ('Luxury', 120.00, 'Premium luxury car')
        ON DUPLICATE KEY UPDATE daily_rate = VALUES(daily_rate);

        INSERT INTO Locations (name, address) VALUES
        ('Downtown Office', '123 Main St'),
        ('Airport Branch', 'Airport Rd'),
        ('Mall Pickup', '456 Shopping Ave')
        ON DUPLICATE KEY UPDATE address = VALUES(address);
    ");

    echo "<p>Sample data inserted ?</p>";
    echo "<p>Setup finished. You can now delete <code>setup_glamwheels.php</code> or keep it for reference.</p>";

} catch (PDOException $e) {
    echo "<p><strong>Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}