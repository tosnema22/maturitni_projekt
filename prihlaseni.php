<?php
session_start();
include 'db.php';

$email = '';
$chyba = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = $_POST['email'];
    $heslo = $_POST['heslo'];

    $heslo_hash = hash('sha256', $heslo);

    $stmt = $db->prepare("
        SELECT *
        FROM uzivatele
        WHERE email = ? AND heslo = ?
    ");
    $stmt->execute([$email, $heslo_hash]);
    $user = $stmt->fetch();

    if ($user) {
        $_SESSION['uzivatel_id'] = $user['Id'];
        $_SESSION['uzivatel_jmeno'] = $user['jmeno'];
        $_SESSION['uzivatel_prijmeni'] = $user['prijmeni'];
        $_SESSION['role_id'] = $user['role_id'];

        header("Location: index.php");
        exit;
    } else {
        echo "Špatný email nebo heslo";
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Přihlášení</title>
    <link rel="stylesheet" href="css/prihlaseni.css">
</head>
<body>

<h1>Přihlášení</h1>


<form method="post">
    <label>Email</label>
    <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>

    <label>Heslo</label>
    <input type="password" name="heslo" required>

    <button type="submit">Přihlásit</button>
</form>

</body>
</html>
