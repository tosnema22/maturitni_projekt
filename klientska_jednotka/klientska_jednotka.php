<?php
session_start();

if (!isset($_SESSION['uzivatel_id'])) {
    header("Location: ../prihlaseni.php");
    exit;
}

include '../db.php';

$klienti = $db->query("
    SELECT id, jmeno, prijmeni
    FROM klienti
    WHERE klientska_jednotka IS NULL
")->fetchAll(PDO::FETCH_ASSOC);

$vysilaci_jednotky = $db->query("
    SELECT id, nazev, ip_adresa
    FROM vysilac_jednotky
    WHERE  ptp = 0
    ORDER BY nazev
")->fetchAll(PDO::FETCH_ASSOC);

$zacatek_ip = 200;

$pouzite_ip = $db->query("
    SELECT ip_adresa
    FROM klientske_jednotky
")->fetchAll(PDO::FETCH_COLUMN);

$volne_ip = null;

for ($i = $zacatek_ip; $i >= 1; $i--) {

    $ip = "10.0.50.$i";

    if (!in_array($ip, $pouzite_ip)) {
        $volne_ip = $ip;
        break;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $klient_id   = (int)$_POST['klient'];
    $jednotka_id = (int)$_POST['jednotka'];
    $rychlost    = $_POST['rychlost'];

    $stmt = $db->prepare("
        SELECT prijmeni
        FROM klienti
        WHERE id = ?
    ");
    $stmt->execute([$klient_id]);
    $prijmeni = $stmt->fetchColumn();

    $nazev = preg_replace('/[^A-Za-z0-9]/', '', $prijmeni) . '_KLJ';

    $stmt = $db->prepare("
        INSERT INTO klientske_jednotky
        (nazev, kam_je_pripojena, rychlost, ip_adresa)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([
        $nazev,
        $jednotka_id,
        $rychlost,
        $volne_ip
    ]);

    $klientska_jednotka_id = $db->lastInsertId();

    $stmt = $db->prepare("
        UPDATE klienti
        SET 
            klientsky_vysilac = ?,
            klientska_jednotka = ?
        WHERE id = ?
    ");

    $stmt->execute([
        $jednotka_id,
        $klientska_jednotka_id,
        $klient_id
    ]);

    $ulozena_ip = $volne_ip;

    header("Location: klientska_jednotka.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Přidat klientskou jednotku</title>
    <link rel="stylesheet" href="vzhled.css">
</head>
<body>

<h1>Přidat klientskou jednotku</h1>

<form method="post">

    <label>Klient</label>
    <select name="klient" required>

        <?php foreach ($klienti as $k): ?>
            <option value="<?= $k['id'] ?>">
                <?= htmlspecialchars($k['jmeno'] . " " . $k['prijmeni']) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <label>Vysílací jednotka</label>
    <select name="jednotka" required>

        <?php foreach ($vysilaci_jednotky as $v): ?>
            <option value="<?= $v['id'] ?>">
                <?= htmlspecialchars($v['nazev']) ?> (<?= $v['ip_adresa'] ?>)
            </option>
        <?php endforeach; ?>

    </select>

    <label>Rychlost</label>
    <select name="rychlost">
        <option>50/20</option>
        <option>100/50</option>
        <option>200/100</option>
    </select>

    <button type="submit">Přidat klientskou jednotku</button>
</form>

<?php if (isset($ulozena_ip)): ?>
    <p><strong>IP adresa klienta:</strong> <?= htmlspecialchars($ulozena_ip) ?></p>
<?php endif; ?>

<br>
<a href="../index.php">◄ Zpět</a>

</body>
</html>