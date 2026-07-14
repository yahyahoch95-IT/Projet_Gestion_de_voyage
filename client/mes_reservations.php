<?php
session_start();
require_once "../config/db.php";

/* =========================
   Sécurité : client uniquement
========================= */
if (!isset($_SESSION["user"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION["user"]["role"] !== "client") {
    header("Location: ../index.php");
    exit;
}

$id_user = $_SESSION["user"]["id_user"];
$message = "";
$type = "";

/* =========================
   Annulation d'une réservation
========================= */
if (isset($_GET["cancel"])) {
    $id_reservation = (int) $_GET["cancel"];

    if ($id_reservation > 0) {
        try {
            $check = $conn->prepare("
                SELECT * FROM reservation
                WHERE id_reservation = ? AND id_user = ?
            ");
            $check->execute([$id_reservation, $id_user]);
            $reservation = $check->fetch();

            if ($reservation) {
                $stmt = $conn->prepare("
                    UPDATE reservation
                    SET statut = 'annulée'
                    WHERE id_reservation = ? AND id_user = ?
                ");
                $stmt->execute([$id_reservation, $id_user]);

                $message = "Réservation annulée avec succès.";
                $type = "success";
            } else {
                $message = "Réservation introuvable.";
                $type = "error";
            }
        } catch (PDOException $e) {
            $message = "Erreur lors de l'annulation.";
            $type = "error";
        }
    }
}

/* =========================
   Charger les réservations du client
========================= */
try {
    $stmt = $conn->prepare("
        SELECT 
            r.id_reservation,
            r.date_reservation,
            r.statut,
            v.destination,
            v.prix,
            v.date_depart,
            v.date_retour,
            v.description
        FROM reservation r
        INNER JOIN voyage v ON r.id_voyage = v.id_voyage
        WHERE r.id_user = ?
        ORDER BY r.id_reservation DESC
    ");
    $stmt->execute([$id_user]);
    $reservations = $stmt->fetchAll();
} catch (PDOException $e) {
    $reservations = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes réservations</title>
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
            width:95%;
            max-width:1200px;
            margin:30px auto;
        }

        .header{
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
            gap:15px;
            margin-bottom:20px;
        }

        .header h1{
            font-size:30px;
            color:#0f172a;
        }

        .btn{
            display:inline-block;
            text-decoration:none;
            padding:10px 16px;
            border:none;
            border-radius:8px;
            color:white;
            cursor:pointer;
            transition:0.3s;
        }

        .btn-back{
            background:#2563eb;
        }

        .btn-back:hover{
            background:#1d4ed8;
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

        .cards{
            display:grid;
            grid-template-columns:repeat(auto-fit, minmax(320px, 1fr));
            gap:20px;
        }

        .card{
            background:white;
            border-radius:14px;
            padding:22px;
            box-shadow:0 4px 14px rgba(0,0,0,0.08);
        }

        .card h2{
            margin-bottom:12px;
            color:#2563eb;
            font-size:22px;
        }

        .info{
            margin-bottom:10px;
            color:#475569;
            line-height:1.5;
        }

        .description{
            background:#f8fafc;
            border-left:4px solid #2563eb;
            padding:12px;
            border-radius:8px;
            margin-top:12px;
            color:#475569;
        }

        .badge{
            display:inline-block;
            padding:6px 12px;
            border-radius:20px;
            font-size:13px;
            font-weight:bold;
            color:white;
            margin-top:10px;
            margin-bottom:15px;
        }

        .pending{
            background:#f59e0b;
        }

        .validated{
            background:#16a34a;
        }

        .cancelled{
            background:#ef4444;
        }

        .card-actions{
            margin-top:15px;
        }

        .btn-cancel{
            background:#ef4444;
        }

        .btn-cancel:hover{
            background:#dc2626;
        }

        .empty{
            background:white;
            border-radius:14px;
            padding:30px;
            text-align:center;
            color:#64748b;
            box-shadow:0 4px 14px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <h1>Mes réservations</h1>
        <a href="dashboard.php" class="btn btn-back">Retour au dashboard</a>
    </div>

    <?php if (!empty($message)) : ?>
        <div class="message <?= htmlspecialchars($type) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($reservations)): ?>
        <div class="cards">
            <?php foreach ($reservations as $row): ?>
                <?php
                    $statut = strtolower(trim($row["statut"]));
                    $badgeClass = "pending";

                    if ($statut === "validée" || $statut === "validee") {
                        $badgeClass = "validated";
                    } elseif ($statut === "annulée" || $statut === "annulee") {
                        $badgeClass = "cancelled";
                    }
                ?>
                <div class="card">
                    <h2><?= htmlspecialchars($row["destination"]) ?></h2>

                    <div class="info"><strong>ID Réservation :</strong> <?= htmlspecialchars($row["id_reservation"]) ?></div>
                    <div class="info"><strong>Date réservation :</strong> <?= htmlspecialchars($row["date_reservation"]) ?></div>
                    <div class="info"><strong>Prix :</strong> <?= htmlspecialchars($row["prix"]) ?> €</div>
                    <div class="info"><strong>Date départ :</strong> <?= htmlspecialchars($row["date_depart"]) ?></div>
                    <div class="info"><strong>Date retour :</strong> <?= htmlspecialchars($row["date_retour"]) ?></div>

                    <div class="badge <?= $badgeClass ?>">
                        <?= htmlspecialchars($row["statut"]) ?>
                    </div>

                    <?php if (!empty($row["description"])): ?>
                        <div class="description">
                            <strong>Description :</strong><br>
                            <?= nl2br(htmlspecialchars($row["description"])) ?>
                        </div>
                    <?php endif; ?>

                    <div class="card-actions">
                        <?php if ($statut !== "annulée" && $statut !== "annulee"): ?>
                            <a class="btn btn-cancel"
                               href="mes_reservations.php?cancel=<?= urlencode($row["id_reservation"]) ?>"
                               onclick="return confirm('Voulez-vous vraiment annuler cette réservation ?');">
                                Annuler
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty">
            <p>Vous n'avez encore effectué aucune réservation.</p>
        </div>
    <?php endif; ?>

</div>

</body>
</html>