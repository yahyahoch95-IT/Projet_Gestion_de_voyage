<?php
session_start();
require_once "config/db.php";

/* =========================
   Sécurité : client uniquement
========================= */
if (!isset($_SESSION["user"])) {
    header("Location: auth/login.php");
    exit;
}

if ($_SESSION["user"]["role"] !== "client") {
    header("Location: index.php");
    exit;
}

/* =========================
   Vérification de l'ID voyage
========================= */
$id_voyage = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id_voyage <= 0) {
    header("Location: index.php");
    exit;
}

/* =========================
   Charger le voyage
========================= */
$message = "";
$type = "";

try {
    $stmt = $conn->prepare("SELECT * FROM voyage WHERE id_voyage = ?");
    $stmt->execute([$id_voyage]);
    $voyage = $stmt->fetch();

    if (!$voyage) {
        header("Location: index.php");
        exit;
    }
} catch (PDOException $e) {
    die("Erreur lors du chargement du voyage.");
}

/* =========================
   Traitement réservation
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_user = $_SESSION["user"]["id_user"];
    $date_reservation = date("Y-m-d");
    $statut = "en attente";

    try {
        // Vérifier si ce client a déjà réservé ce voyage
        $check = $conn->prepare("
            SELECT id_reservation 
            FROM reservation 
            WHERE id_user = ? AND id_voyage = ?
        ");
        $check->execute([$id_user, $id_voyage]);

        if ($check->fetch()) {
            $message = "Vous avez déjà réservé ce voyage.";
            $type = "error";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO reservation (date_reservation, statut, id_user, id_voyage)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$date_reservation, $statut, $id_user, $id_voyage]);

            $message = "Votre réservation a été enregistrée avec succès.";
            $type = "success";
        }
    } catch (PDOException $e) {
        $message = "Erreur lors de la réservation.";
        $type = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réserver un voyage</title>
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial, sans-serif;
        }

        body{
            background:#f1f5f9;
            color:#1e293b;
        }

        .container{
            width:90%;
            max-width:900px;
            margin:40px auto;
        }

        .card{
            background:white;
            border-radius:16px;
            padding:30px;
            box-shadow:0 6px 18px rgba(0,0,0,0.08);
        }

        .title{
            margin-bottom:20px;
            color:#0f172a;
        }

        .message{
            padding:12px;
            border-radius:8px;
            margin-bottom:20px;
            text-align:center;
            font-weight:bold;
        }

        .success{
            background:#dcfce7;
            color:#15803d;
        }

        .error{
            background:#fee2e2;
            color:#b91c1c;
        }

        .info{
            margin-bottom:14px;
            font-size:16px;
            color:#334155;
        }

        .description{
            background:#f8fafc;
            border-left:4px solid #2563eb;
            padding:15px;
            border-radius:8px;
            margin:20px 0;
            color:#475569;
        }

        .buttons{
            display:flex;
            gap:12px;
            flex-wrap:wrap;
            margin-top:25px;
        }

        .btn{
            display:inline-block;
            text-decoration:none;
            padding:12px 18px;
            border:none;
            border-radius:8px;
            color:white;
            cursor:pointer;
            transition:0.3s;
            font-size:15px;
        }

        .btn-primary{
            background:#16a34a;
        }

        .btn-primary:hover{
            background:#15803d;
        }

        .btn-secondary{
            background:#2563eb;
        }

        .btn-secondary:hover{
            background:#1d4ed8;
        }

        .btn-dark{
            background:#475569;
        }

        .btn-dark:hover{
            background:#334155;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">
        <h1 class="title">Réserver un voyage</h1>

        <?php if (!empty($message)) : ?>
            <div class="message <?= $type ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <div class="info"><strong>Destination :</strong> <?= htmlspecialchars($voyage["destination"]) ?></div>
        <div class="info"><strong>Prix :</strong> <?= htmlspecialchars($voyage["prix"]) ?> €</div>
        <div class="info"><strong>Date de départ :</strong> <?= htmlspecialchars($voyage["date_depart"]) ?></div>
        <div class="info"><strong>Date de retour :</strong> <?= htmlspecialchars($voyage["date_retour"]) ?></div>

        <?php if (!empty($voyage["description"])) : ?>
            <div class="description">
                <strong>Description :</strong><br>
                <?= nl2br(htmlspecialchars($voyage["description"])) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="buttons">
                <button type="submit" class="btn btn-primary">Confirmer la réservation</button>
                <a href="index.php" class="btn btn-secondary">Retour à l'accueil</a>
                <a href="client/dashboard.php" class="btn btn-dark">Mon espace</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>