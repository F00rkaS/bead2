<?php
// 1. Felhasználói adatok a kezdőlaphoz
$sajat_nev = "A Te Neved"; // Írd be a neved! [cite: 37]
$neptun_kod = "ABC123";    // Írd be a Neptun kódod! [cite: 37]

// 2. Adatbázis kapcsolódás
$servername = "localhost";
$username_db = "root"; // Tárhelyfüggő, shrek-en vagy máshol változhat
$password_db = "";     // Tárhelyfüggő
$dbname = "adatok";

$conn = new mysqli($servername, $username_db, $password_db, $dbname);
if ($conn->connect_error) {
    die("Kapcsolódási hiba: " . $conn->connect_error);
}

// 3. Dekódoló függvény a titkosított password.txt-hez
function decode_passwords($file_path) {
    $key = [5, -14, 31, -9, 3]; // A megadott megoldókulcs [cite: 21]
    $users = [];
    
    if (!file_exists($file_path)) return $users;

    // A fájl beolvasása soronként
    $content = file_get_contents($file_path);
    $lines = explode("\x0A", $content); // Linux EOL (0A) alapú tördelés [cite: 8, 19]

    foreach ($lines as $line) {
        if (empty($line)) continue;
        
        $decoded_line = "";
        for ($i = 0; $i < strlen($line); $i++) {
            $offset = $key[$i % 5]; // Körbe-körbe használjuk a kulcsot [cite: 22]
            $decoded_line .= chr(ord($line[$i]) - $offset); // Visszatekerjük a karaktert [cite: 25]
        }
        
        // Username*Password bontás [cite: 7, 9]
        $parts = explode('*', $decoded_line);
        if (count($parts) == 2) {
            $users[trim($parts[0])] = trim($parts[1]);
        }
    }
    return $users;
}

// 4. Bejelentkezés feldolgozása (POST használatával) [cite: 6]
$message = "";
$bg_color = "white";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_user = $_POST['user'] ?? '';
    $input_pass = $_POST['pass'] ?? '';
    
    $valid_users = decode_passwords("password.txt");

    if (!array_key_exists($input_user, $valid_users)) {
        $message = "Nincs ilyen felhasználó"; // 
    } else if ($valid_users[$input_user] !== $input_pass) {
        $message = "Hibás jelszó"; // 
        // 3 másodperces átirányítás a police.hu-ra 
        header("Refresh: 3; url=https://www.police.hu");
    } else {
        // Sikeres belépés: szín lekérése az adatbázisból 
        $stmt = $conn->prepare("SELECT Titkos FROM tabla WHERE Username = ?");
        $stmt->bind_param("s", $input_user);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            $bg_color = $row['Titkos']; // A háttér a kedvenc szín lesz 
            $message = "Sikeres bejelentkezés!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <title>2. Beadandó feladat</title>
    <style>
        body { background-color: <?php echo $bg_color; ?>; font-family: sans-serif; text-align: center; transition: 0.5s; }
        .login-box { background: rgba(255,255,255,0.8); padding: 20px; border-radius: 10px; display: inline-block; margin-top: 50px; }
    </style>
</head>
<body>

    <header>
        <h1>Beadandó feladat</h1>
        <p>Készítette: <strong><?php echo $sajat_nev; ?></strong> (<?php echo $neptun_kod; ?>)</p> [cite: 37]
    </header>

    <div class="login-box">
        <h2>Bejelentkezés</h2>
        <form method="POST" action="">
            <label>Felhasználónév (Username):</label><br>
            <input type="text" name="user" required><br><br>
            
            <label>Jelszó:</label><br>
            [cite_start]<input type="password" name="pass" required><br><br> [cite: 5]
            
            <input type="submit" value="Belépés">
        </form>
        
        <p><strong><?php echo $message; ?></strong></p>
    </div>

</body>
</html>