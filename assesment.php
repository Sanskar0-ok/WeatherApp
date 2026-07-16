<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Connection
$serverName = "localhost";
$userName = "root";
$password = "";
$database = "weather";

$conn = mysqli_connect($serverName, $userName, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Create table if it doesn't exist
$createTable = "CREATE TABLE IF NOT EXISTS weather (
    id INT AUTO_INCREMENT PRIMARY KEY,
    humidity FLOAT NOT NULL,
    wind FLOAT NOT NULL,
    pressure FLOAT NOT NULL,
    created_date DATETIME NOT NULL,
    city VARCHAR(50) NOT NULL,
    main VARCHAR(20) NOT NULL,
    temp FLOAT NOT NULL
)";

if (!mysqli_query($conn, $createTable)) {
    die("Failed to create table: " . mysqli_error($conn));
}

// Get city
$cityName = isset($_GET['q']) ? trim($_GET['q']) : "Kathmandu";
$cityName = mysqli_real_escape_string($conn, $cityName);

// Check if data exists from the last 2 hours
$checkDate = date('Y-m-d H:i:s', strtotime('-2 hours'));

$sql = "SELECT * FROM weather
        WHERE city='$cityName'
        AND created_date > '$checkDate'
        ORDER BY created_date DESC
        LIMIT 1";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die(mysqli_error($conn));
}

// If no recent data exists, fetch from API
if (mysqli_num_rows($result) == 0) {

    $apiKey = "e1bdfdd9008ca48c8781f6a2ba987313";

    $url = "https://api.openweathermap.org/data/2.5/weather?q=" .
            urlencode($cityName) .
            "&units=metric&appid=" .
            $apiKey;

    $response = file_get_contents($url);

    if ($response === false) {
        die("Unable to contact OpenWeather API.");
    }

    $data = json_decode($response, true);

    if (!isset($data["cod"]) || $data["cod"] != 200) {
        die(json_encode($data));
    }

    $humidity = $data["main"]["humidity"];
    $wind = $data["wind"]["speed"];
    $pressure = $data["main"]["pressure"];
    $main = $data["weather"][0]["main"];
    $temp = $data["main"]["temp"];
    $currentDate = date("Y-m-d H:i:s");

    $insert = "INSERT INTO weather
        (humidity, wind, pressure, created_date, city, main, temp)
        VALUES
        ('$humidity','$wind','$pressure','$currentDate','$cityName','$main','$temp')";

    if (!mysqli_query($conn, $insert)) {
        die(mysqli_error($conn));
    }

    // Read the newly inserted row
    $result = mysqli_query($conn, $sql);
}

$rows = array();

while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
}

header("Content-Type: application/json");
echo json_encode($rows);

mysqli_close($conn);