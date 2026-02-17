<?php
session_start();

if (!isset($_SESSION['uzivatel_id'])) {
    header("Location: prihlaseni.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Nástroje</title>
    <link rel="stylesheet" href="css/vzhled.css">
</head>
<body>

<div class="header">
    <h1>Nástroje</h1>

    <div class="user-box">
        <span>
            Přihlášen jako: 
            <?= htmlspecialchars($_SESSION['uzivatel_jmeno'] . ' ' . $_SESSION['uzivatel_prijmeni']) ?>
        </span>
        <form action="odhlasit/odhlasit.php" method="post">
            <button type="submit">Odhlásit</button>
        </form>
    </div>
</div>

<ul>
    <li><a href="vysilac/vysilac.php">Přidat vysílač</a></li>
    <li><a href="vysilac_jednotka/pridat.php">Přidat jednotku na vysílač</a></li><br>
    <li><a href="klient/klient.php">Přidat klienta</a></li>
    <li><a href="klientska_jednotka/klientska_jednotka.php">Přidat klientskou jednotku</a></li><br>
    <li><a href="seznam/seznam.php">Seznam</a></li><br>

    <?php if ($_SESSION['role_id'] == 1): ?>
        <li><a href="pridat_uzivatele/pridat.php">Přidat uživatele</a></li>
        <li><a href="vpn/vpn.php">Přidej uživatele na VPN</a>
        <li><a href="samba/samba.php">Přidej uživatele na sambu</a></li></li><br><br><br>
    <?php endif; ?>
    <li><a href="omezit/omezit.php">Omezit rychlost</a></li>
    <li><a href="skript/skript.php">Zjisti jakou IP kam nastavit</a></li>
</ul>


</body>
</html>
