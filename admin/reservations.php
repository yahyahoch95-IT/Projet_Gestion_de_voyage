<?php
session_start();
require_once "../config/db.php";

/* =========================
   Sécurité : admin uniquement
========================= */
if (!isset($_SESSION["user"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION["user"]["role"] !== "admin") {
    header("Location: ../index.php");
    exit;
}

$message = "";
$type = "";

/* =========================
   Mise à jour du statut
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_statut"])) {
    $id_reservation = (int) ($_POST["id_reservation"] ?? 0);
    $statut = trim($_POST["statut"] ?? "");

    $statuts_autorises = ["en attente", "validée", "annulée"];

    if ($id_reservation <= 0 || !in_array($statut, $statuts_autorises, true)) {
        $message = "Données invalides pour la mise à jour.";
        $type = "error";
    } else {
        try {
            $stmt = $conn->prepare("
                UPDATE reservation
                SET statut = ?
                WHERE id_reservation = ?
            ");
            $stmt->execute([$statut, $id_reservation]);

            $message = "Statut mis à jour avec succès.";
            $type = "success";
        } catch (PDOException $e) {
            $message = "Erreur lors de la mise à jour du statut.";
            $type = "error";
        }
    }
}

/* =========================
   Charger toutes les réservations
========================= */
try {
    $stmt = $conn->query("
        SELECT 
            r.id_reservation,
            r.date_reservation,
            r.statut,
            u.nom AS client_nom,
            u.email AS client_email,
            v.destination,
            v.prix,
            v.date_depart,
            v.date_retour
        FROM reservation r
        INNER JOIN utilisateur u ON r.id_user = u.id_user
        INNER JOIN voyage v ON r.id_voyage = v.id_voyage
        ORDER BY r.id_reservation DESC
    ");
    $reservations = $stmt->fetchAll();
} catch (PDOException $e) {
    $reservations = [];
    $message = "Impossible de charger les réservations.";
    $type = "error";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des réservations</title>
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
            max-width:1300px;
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

        .table-box{
            background:white;
            border-radius:14px;
            box-shadow:0 4px 14px rgba(0,0,0,0.08);
            overflow-x:auto;
        }

        table{
            width:100%;
            border-collapse:collapse;
            min-width:1100px;
        }

        th, td{
            padding:14px;
            text-align:left;
            border-bottom:1px solid #e2e8f0;
            vertical-align:middle;
        }

        th{
            background:#0f172a;
            color:white;
            font-size:15px;
        }

        tr:hover{
            background:#f8fafc;
        }

        .badge{
            display:inline-block;
            padding:6px 12px;
            border-radius:20px;
            color:white;
            font-size:12px;
            font-weight:bold;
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

        .status-form{
            display:flex;
            gap:8px;
            align-items:center;
            flex-wrap:wrap;
        }

        select{
            padding:9px 10px;
            border:1px solid #cbd5e1;
            border-radius:8px;
            outline:none;
            background:white;
        }

        select:focus{
            border-color:#2563eb;
        }

        .btn-save{
            background:#16a34a;
            padding:9px 12px;
            font-size:14px;
        }

        .btn-save:hover{
            background:#15803d;
        }

        .empty{
            background:white;
            border-radius:14px;
            padding:30px;
            text-align:center;
            color:#64748b;
            box-shadow:0 4px 14px rgba(0,0,0,0.08);
        }

        .small{
            font-size:14px;
            color:#64748b;
            margin-top:4px;
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <h1>Gestion des réservations</h1>
        <a href="dashboard.php" class="btn btn-back">Retour au dashboard</a>
    </div>

    <?php if (!empty($message)) : ?>
        <div class="message <?= htmlspecialchars($type) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($reservations)): ?>
        <div class="table-box">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Client</th>
                        <th>Voyage</th>
                        <th>Prix</th>
                        <th>Date réservation</th>
                        <th>Départ</th>
                        <th>Retour</th>
                        <th>Statut actuel</th>
                        <th>Changer le statut</th>
                    </tr>
                </thead>
                <tbody>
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
                        <tr>
                            <td><?= htmlspecialchars($row["id_reservation"]) ?></td>

                            <td>
                                <strong><?= htmlspecialchars($row["client_nom"]) ?></strong>
                                <div class="small"><?= htmlspecialchars($row["client_email"]) ?></div>
                            </td>

                            <td><?= htmlspecialchars($row["destination"]) ?></td>
                            <td><?= htmlspecialchars($row["prix"]) ?> €</td>
                            <td><?= htmlspecialchars($row["date_reservation"]) ?></td>
                            <td><?= htmlspecialchars($row["date_depart"]) ?></td>
                            <td><?= htmlspecialchars($row["date_retour"]) ?></td>

                            <td>
                                <span class="badge <?= $badgeClass ?>">
                                    <?= htmlspecialchars($row["statut"]) ?>
                                </span>
                            </td>

                            <td>
                                <form method="POST" class="status-form">
                                    <input type="hidden" name="id_reservation" value="<?= htmlspecialchars($row["id_reservation"]) ?>">

                                    <select name="statut" required>
                                        <option value="en attente" <?= $row["statut"] === "en attente" ? "selected" : "" ?>>
                                            En attente
                                        </option>
                                        <option value="validée" <?= ($row["statut"] === "validée" || $row["statut"] === "validee") ? "selected" : "" ?>>
                                            Validée
                                        </option>
                                        <option value="annulée" <?= ($row["statut"] === "annulée" || $row["statut"] === "annulee") ? "selected" : "" ?>>
                                            Annulée
                                        </option>
                                    </select>

                                    <button type="submit" name="update_statut" class="btn btn-save">
                                        Enregistrer
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty">
            <p>Aucune réservation trouvée.</p>
        </div>
    <?php endif; ?>

</div>

</body>
</html>