<?php
session_start();

if (!isset($_SESSION['uzivatel_id'])) {
    header("Location: ../prihlaseni.php");
    exit;
}

include '../db.php';

$vysledek = null;
$vybrany_vysilac = null;

$ptp_odchod = $db->query("
    SELECT id, nazev, ip_adresa, id_vysilace
    FROM vysilac_jednotky
    WHERE ptp = 1
      AND nazev LIKE '%_PTP_odchod'
    ORDER BY nazev
")->fetchAll(PDO::FETCH_ASSOC);

$ptp_prichod = $db->query("
    SELECT id, nazev, ip_adresa, id_vysilace
    FROM vysilac_jednotky
    WHERE ptp = 1
      AND nazev LIKE '%_PTP_prichod'
    ORDER BY nazev
")->fetchAll(PDO::FETCH_ASSOC);

$vybrany_switch = (int)($_POST['ptp_switch'] ?? 0);

if ($vybrany_switch) {

    $stmt = $db->prepare("
        SELECT id_vysilace
        FROM vysilac_jednotky
        WHERE id = ?
    ");
    $stmt->execute([$vybrany_switch]);

    $vybrany_vysilac = $stmt->fetchColumn();
}

if (isset($_POST['generuj'])) {
    $ptp_switch   = (int)($_POST['ptp_switch'] ?? 0);
    $ptp_jednotka = (int)($_POST['ptp_jednotka'] ?? 0);

    if ($ptp_switch && $ptp_jednotka) {

        $stmt = $db->prepare("
            SELECT *
            FROM vysilac_jednotky
            WHERE id=?
        ");
        $stmt->execute([$ptp_switch]);
        $sw = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt->execute([$ptp_jednotka]);
        $j = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($sw['id_vysilace'] == $j['id_vysilace']) {
            $vysledek = "Nelze použít stejný vysílač.";
        } else {

            $s = explode('.', $sw['ip_adresa']);

            $ip_switch =
                $s[0].'.'.
                $s[1].'.'.
                $s[2].'.'.
                ((int)$s[3] - 200);

            $v = explode('.', $j['ip_adresa']);

            $ip_plus_200 =
                $v[0].'.'.
                $v[1].'.'.
                $v[2].'.'.
                ((int)$v[3] + 200);

            $ip_vysilac = $j['ip_adresa'];

$vysledek = "
NOVÁ JEDNOTKA
============


SWITCH:
--------
IP = $ip_switch


ODESÍLACÍ JEDNOTKA:
------------------
{$j['nazev']}


jednotka na vysílači:
-------------------
port 1 ke switchi = $ip_plus_200
port 2 k PTP = $ip_vysilac


PTP SPOJ:
---------
port 1 = {$sw['ip_adresa']}
port 2 = $ip_switch
";

        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
<meta charset="UTF-8">
<title>Nová jednotka</title>
<link rel="stylesheet" href="skripty.css">
</head>
<body>
<h1>Generátor nové jednotky</h1>

<div>
    <div class="box">
        <form method="post">
            <h3>PTP ODCHOD (pro switch)</h3>

            <select name="ptp_switch" onchange="this.form.submit()" required>
                <option value="">-- vyber --</option>
                <?php foreach($ptp_odchod as $p): ?>
                    <option value="<?= $p['id'] ?>"
                        <?= ($p['id'] == $vybrany_switch ? 'selected' : '') ?>
                    >
                        <?= htmlspecialchars($p['nazev']) ?> (<?= $p['ip_adresa'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <h3>PTP PŘÍCHOD (pro jednotku)</h3>

            <select name="ptp_jednotka" required>
                <option value="">-- vyber --</option>

                <?php foreach($ptp_prichod as $p): ?>

                    <?php
                    if ($vybrany_vysilac && $p['id_vysilace'] == $vybrany_vysilac) {
                        continue;
                    }
                    ?>

                    <option value="<?= $p['id'] ?>">
                        <?= htmlspecialchars($p['nazev']) ?> (<?= $p['ip_adresa'] ?>)
                    </option>

                <?php endforeach; ?>

            </select><br><br>

            <button name="generuj">
                Generovat
            </button>
        </form>
    </div>

    <?php if($vysledek): ?>
        <div class="box">
            <textarea rows="20" readonly><?= trim($vysledek) ?></textarea>
        </div>
    <?php endif; ?>
</div>

<div>
    <a href="skript.php" class="btn">◄ Zpět</a>
</div>

</body>
</html>