<?php
session_start();

if (!isset($_SESSION['uzivatel_id'])) {
    header("Location: ../prihlaseni.php");
    exit;
}

include '../db.php';

$rezim = $_POST['rezim'] ?? null;
$vysledek = null;
$chyba = null;

function fetchOne($db, $sql, $params = [])
{
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

$jednotky = $db->query("
    SELECT Id, nazev, ip_adresa
    FROM vysilac_jednotky
    WHERE ptp = 0
    ORDER BY nazev
")->fetchAll(PDO::FETCH_ASSOC);

$klienti = $db->query("
    SELECT Id, ip_adresa
    FROM klientske_jednotky
    ORDER BY ip_adresa
")->fetchAll(PDO::FETCH_ASSOC);

$vysilace = $db->query("
    SELECT Id, nazev_vysilace
    FROM vysilace
    ORDER BY nazev_vysilace
")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['generuj'])) {

    if (!$rezim) {
        $chyba = "Vyber jednu možnost.";
    }

    elseif ($rezim === 'jednotka') {

        $jednotka_id = (int)($_POST['jednotka'] ?? 0);

        if (!$jednotka_id) {
            $chyba = "Nevybral jsi jednotku.";
        } else {

            $j = fetchOne($db,
                "SELECT * FROM vysilac_jednotky WHERE id = ?",
                [$jednotka_id]
            );

            if (!$j) {
                $chyba = "Jednotka neexistuje.";
            } else {

                $c = explode('.', $j['ip_adresa']);

                if (count($c) === 4) {

                    $switch = "{$c[0]}.{$c[1]}.{$c[2]}." . ($c[3] + 200);
                    $port1  = "{$c[0]}.{$c[1]}.{$c[2]}." . ($c[3] + 100);

                    $vysledek = "
JEDNOTKA NA VYSÍLAČI
------------------
{$j['nazev']}

Switch: $switch
Port1: $port1
";
                } else {
                    $chyba = "Neplatná IP adresa.";
                }
            }
        }
    }

    elseif ($rezim === 'klient') {

        $klient_id = (int)($_POST['klient'] ?? 0);

        if (!$klient_id) {
            $chyba = "Nevybral jsi klienta.";
        } else {

            $k = fetchOne($db,
                "SELECT * FROM klientske_jednotky WHERE id = ?",
                [$klient_id]
            );

            if (!$k) {
                $chyba = "Klient neexistuje.";
            } else {

                $c = explode('.', $k['ip_adresa']);

                if (count($c) === 4) {

                    $domu = "{$c[0]}.{$c[1]}.{$c[2]}." . ($c[3] - 100);

                    $vysledek = "
KLIENTSKÁ JEDNOTKA (KLJ)
-----------------
na odesílací jednotce přidej bridge na port do ktereho jste zapojil kabel směr KLJ

IP adresa pro správu KLJ: {$k['ip_adresa']}
Vytvoř bridge a přidej do něj port 1 a 2

IP routeru u klienta: $domu
";
                } else {
                    $chyba = "Neplatná IP adresa.";
                }
            }
        }
    }

    elseif ($rezim === 'novy') {

        $vysilac_id = (int)($_POST['novy_vysilac'] ?? 0);

        if (!$vysilac_id) {
            $chyba = "Nevybral jsi vysílač.";
        } else {

            $j = fetchOne($db,
                "SELECT * 
                 FROM vysilac_jednotky 
                 WHERE id_vysilace = ?
                 ORDER BY id",
                [$vysilac_id]
            );

            if (!$j) {
                $chyba = "Vybraný vysílač nemá jednotku.";
            } else {

                $c = explode('.', $j['ip_adresa']);

                if (count($c) === 4) {

                    $base = "{$c[0]}.{$c[1]}.{$c[2]}";

                    $vysledek = "
VYSÍLAČ (PTP)
============

ZÁKLADNÍ SÍŤ: $base.0/24

port na switchi starého vysílače: $base.240
port na odesilaci antene na starem vysilaci smer switch: $base.241
port na odesilaci antene na starem vysilaci smer novou antenu: $base.249

port na prijimaci antene na novem vysilaci smer novou antenu: $base.250
port na switchi noveého vysílače: $base.253

SWITCH
------
IP: $base.254
";
                } else {
                    $chyba = "Neplatná IP adresa.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="cs">
<head>
<meta charset="UTF-8">
<title>Zjisti jakou IP kde nastavit</title>
<link rel="stylesheet" href="skript.css">
</head>
<body>

<h1>Zjisti jakou IP kam nastavit</h1>

<div>
    <form method="post" class="box">
        <h3>Vyber režim</h3>

        <label><input type="radio" name="rezim" value="jednotka"> Jednotka</label><br>
        <label><input type="radio" name="rezim" value="klient"> Klient</label><br>
        <label><input type="radio" name="rezim" value="novy"> Nový vysílač (PTP)</label><br><br>
        <button name="vybrat">Vybrat</button>
    </form>

    <?php if ($rezim): ?>
        <div class="box">
            <form method="post">
                <input type="hidden" name="rezim" value="<?= $rezim ?>">

                <?php if ($rezim === "jednotka"): ?>
                    <select name="jednotka" required>
                        <option value="">-- vyber --</option>
                        <?php foreach ($jednotky as $j): ?>
                            <option value="<?= $j['Id'] ?>">
                                <?= $j['nazev'] ?> (<?= $j['ip_adresa'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php elseif ($rezim === "klient"): ?>

                    <select name="klient" required>
                        <option value="">-- vyber --</option>

                        <?php foreach ($klienti as $k): ?>
                            <option value="<?= $k['Id'] ?>">
                                <?= $k['ip_adresa'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php elseif ($rezim === "switch"): ?>

                    <select name="vysilac" required>
                        <option value="">-- vyber --</option>

                        <?php foreach ($vysilace as $v): ?>
                            <option value="<?= $v['Id'] ?>">
                                <?= $v['nazev_vysilace'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php elseif ($rezim === "novy"): ?>

                    <select name="novy_vysilac" required>
                        <option value="">-- vyber vysílač --</option>

                        <?php foreach ($vysilace as $v): ?>
                            <option value="<?= $v['Id'] ?>">
                                <?= $v['nazev_vysilace'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                <?php endif; ?>
                
                <br><br><button name="generuj">Generovat</button>
            </form>
        </div>

    <?php endif; ?>

    <?php if ($chyba): ?>
        <div class="box chyba">
            <?= htmlspecialchars($chyba) ?>
        </div>
    <?php endif; ?>

    <?php if ($vysledek): ?>
        <div class="box">
            <textarea rows="20" readonly><?= trim($vysledek) ?></textarea>

        </div>
    <?php endif; ?>
</div>

<div>
    <a href="../index.php" class="tlacitko">◄ Zpět</a>
</div>

</body>
</html>
