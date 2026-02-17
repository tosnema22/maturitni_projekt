<?php

session_start();

if (!isset($_SESSION['uzivatel_id'])) {
    header("Location: ../prihlaseni.php");
    exit;
}

require '../db.php';

$chyba = null;
$vystup = null;

$uzivatele = $db->query("
    SELECT Id, jmeno, prijmeni, email
    FROM uzivatele
    ORDER BY prijmeni, jmeno
")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['vytvorit'])) {

    $uid = (int)($_POST['uzivatel'] ?? 0);
    $heslo = trim($_POST['heslo'] ?? '');

    if (!$uid || !$heslo) {
        $chyba = "Vyplň všechna pole.";
        goto konec;
    }

    $stmt = $db->prepare("
        SELECT email
        FROM uzivatele
        WHERE Id = ?
    ");
    $stmt->execute([$uid]);

    $uzivatel = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$uzivatel) {
        $chyba = "Uživatel nenalezen.";
        goto konec;
    }

    $email = $uzivatel['email'];

    $login = explode('@', $email)[0];

    $stmt = $db->prepare("
        SELECT id
        FROM samba
        WHERE id_uzivatele = ?
    ");

    $stmt->execute([$uid]);

    if ($stmt->fetch()) {
        $chyba = "Tento uživatel už Samba účet má.";
        goto konec;
    }

    $hash = hash('sha256', $heslo);

    $stmt = $db->prepare("
        INSERT INTO samba (id_uzivatele, heslo)
        VALUES (?, ?)
    ");

    $stmt->execute([$uid, $hash]);

    $cmd = "
# === VYTVOŘENÍ UŽIVATELE ===

sudo useradd -m $login
poté zadáte heslo pro admina

sudo passwd $login


# === SAMBA ===

sudo smbpasswd -a $login


# === SLOŽKA ===

sudo mkdir -p /srv/samba/$login

sudo chown $login:$login /srv/samba/$login

sudo chmod 700 /srv/samba/$login


# === PŘIDAT SDÍLENÍ ===

sudo nano /etc/samba/smb.conf


# PŘIDEJ NA KONEC:

[$login]
path = /srv/samba/$login
valid users = $login
read only = no
browseable = no


# === RESTART ===

sudo systemctl restart smbd
";



    $vystup = "
Samba účet připraven

Login: $login
Heslo: $heslo


ZKOPÍRUJ A VLOŽ NA SERVER:


$cmd
";

}

if (isset($_POST['smazat'])) {

    $uid = (int)($_POST['smazat_uzivatel'] ?? 0);

    if (!$uid) {
        $chyba = "Vyber uživatele.";
        goto konec;
    }

    $stmt = $db->prepare("
        SELECT u.email
        FROM samba s
        JOIN uzivatele u ON u.Id=s.id_uzivatele
        WHERE s.id_uzivatele=?
    ");

    $stmt->execute([$uid]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);


    if (!$row) {
        $chyba = "Tento uživatel nemá Samba účet.";
        goto konec;
    }


    $login = explode('@', $row['email'])[0];

    $stmt = $db->prepare("
        DELETE FROM samba
        WHERE id_uzivatele=?
    ");

    $stmt->execute([$uid]);

    $cmd = "
# === SMAZÁNÍ UŽIVATELE ===

sudo smbpasswd -x $login

sudo rm -rf /srv/samba/$login

Běž do:
sudo nano /etc/samba/smb.conf
a smaž daného uživatele. (najdeš ho úplňě dole v souboru)

sudo systemctl restart smbd
";


    $vystup = "
Samba účet smazán

Login: $login


ZKOPÍRUJ NA SERVER:


$cmd
";

}

konec:
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <title>Samba správa</title>
    <link rel="stylesheet" href="samba.css">

</head>
<body>

<h1>Správa Samba</h1>

<table>
    <tr>
        <td bgcolor="white">

            <h3>Vytvořit účet</h3>
            <form method="post">
                <select name="uzivatel" required>
                    <option value="">-- vyber --</option>

                    <?php foreach ($uzivatele as $u): ?>

                        <option value="<?= $u['Id'] ?>">
                            <?= htmlspecialchars(
                                $u['jmeno'] . ' ' .
                                $u['prijmeni'] . ' (' .
                                $u['email'] . ')'
                            ) ?>
                        </option>

                    <?php endforeach; ?>
                </select><br><br>

                <input
                    type="password"
                    name="heslo"
                    placeholder="Heslo"
                    required
                ><br><br>

                <button name="vytvorit">
                    Vytvořit
                </button>
            </form>
        </td>

        <td bgcolor="white">
            <h3>Smazat účet</h3>
            <form method="post">
                <select name="smazat_uzivatel" required>

                    <option value="">-- vyber --</option>

                    <?php foreach ($uzivatele as $u): ?>

                        <option value="<?= $u['Id'] ?>">
                            <?= htmlspecialchars(
                                $u['jmeno'] . ' ' .
                                $u['prijmeni'] . ' (' .
                                $u['email'] . ')'
                            ) ?>
                        </option>

                    <?php endforeach; ?>

                </select><br><br>

                <button name="smazat">
                    Smazat
                </button>
            </form>
        </td>
    </tr>
</table>

<?php if ($chyba): ?>

    <p style="color: red; text-align: center;">
        <?= htmlspecialchars($chyba) ?>
    </p>

<?php endif; ?>

<?php if ($vystup): ?>

    <pre>
<?= htmlspecialchars($vystup) ?>
    </pre>

<?php endif; ?>

<p>
    <a href="../index.php">◄ Zpět</a>
</p>

</body>
</html>