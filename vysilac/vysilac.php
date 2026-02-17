<?php
session_start();
if (!isset($_SESSION['uzivatel_id'])) {
    header("Location: ../prihlaseni/prihlaseni.php");
    exit;
}
include '../db.php';

$vypis_error = '';
$vypis_ok = '';

$stmt = $db->query("SELECT id, nazev_vysilace FROM vysilace ORDER BY nazev_vysilace");
$vysilace = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nazev = $_POST['nazev_vysilace'] ?? '';
    $predchozi = $_POST['predchozi_vysilac'] ?? null;

    if ($nazev === '') {
        $vypis_error = "Vyplň název.";
    }

    else {
        $insert = $db->prepare("
            INSERT INTO vysilace (nazev_vysilace, predchozi_vysilac)
            VALUES (:nazev, :predchozi)
        ");

        if (!$insert->execute([
            'nazev' => $nazev,
            'predchozi' => $predchozi
        ])) {
            $vypis_error = "Chyba při ukládání vysílače.";
        } else {
            $nove_id = $db->lastInsertId();

            $treti_oktet = 100 + (int)$nove_id;
            $ctvrty_oktet = 1;

            $ip_adresa = "10.0.$treti_oktet.$ctvrty_oktet";

            $update = $db->prepare("
                UPDATE vysilace
                SET ip_rozsah = :ip
                WHERE id = :id
            ");

            if (!$update->execute([
                'ip' => $ip_adresa,
                'id' => $nove_id
            ])) {

                $vypis_error = "Chyba při ukládání IP adresy.";

            } else {

                $vypis_ok = "Vysílač byl vytvořen: $nazev ($ip_adresa)";

            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Přidat vysílač</title>
    <link rel="stylesheet" href="vysilac.css">
</head>
<body>

<h1>Přidat vysílač</h1>

<?php if ($vypis_error): ?>
    <p style="color:red;"><?= htmlspecialchars($vypis_error) ?></p>
<?php endif; ?>

<?php if ($vypis_ok): ?>
    <p style="color:green;"><?= htmlspecialchars($vypis_ok) ?></p>
<?php endif; ?>


<form method="post">

    <label>Název vysílače</label>
    <input type="text" name="nazev_vysilace" required>

    <label>Předchozí vysílač</label>
    <select name="predchozi_vysilac" required>
        <option value="">--</option>
        <?php foreach ($vysilace as $v): ?>
            <option value="<?= $v['id'] ?>">
                <?= htmlspecialchars($v['nazev_vysilace']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Vytvořit vysílač</button>
</form>

<a class="back" href="../index.php">◄ Zpět na hlavní stránku</a>

</body>
</html>
