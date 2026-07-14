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

$nom = $_SESSION["user"]["nom"];
$email = $_SESSION["user"]["email"];
$role = $_SESSION["user"]["role"];
$id_user = $_SESSION["user"]["id_user"];

/* =========================
   Statistiques du client
========================= */
$total_reservations = 0;
$reservations_en_attente = 0;
$reservations_validees = 0;
$reservations_annulees = 0;

try {
    $stmt = $conn->prepare("
        SELECT 
            COUNT(*) AS total_reservations,
            SUM(CASE WHEN LOWER(statut) = 'en attente' THEN 1 ELSE 0 END) AS en_attente,
            SUM(CASE WHEN LOWER(statut) IN ('validée', 'validee') THEN 1 ELSE 0 END) AS validees,
            SUM(CASE WHEN LOWER(statut) IN ('annulée', 'annulee') THEN 1 ELSE 0 END) AS annulees
        FROM reservation
        WHERE id_user = ?
    ");
    $stmt->execute([$id_user]);
    $stats = $stmt->fetch();

    if ($stats) {
        $total_reservations = (int) ($stats["total_reservations"] ?? 0);
        $reservations_en_attente = (int) ($stats["en_attente"] ?? 0);
        $reservations_validees = (int) ($stats["validees"] ?? 0);
        $reservations_annulees = (int) ($stats["annulees"] ?? 0);
    }
} catch (PDOException $e) {
    // On garde les valeurs à 0 en cas d'erreur
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Client</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f8fafc;
            color: #1e293b;
        }

        .header {
            background: linear-gradient(135deg, #0f766e, #115e59);
            color: white;
            padding: 25px 30px;
        }

        .header h1 {
            margin-bottom: 6px;
            font-size: 28px;
        }

        .header p {
            opacity: 0.95;
        }

        .container {
            width: 90%;
            max-width: 1100px;
            margin: 30px auto;
        }

        .welcome-box,
        .profile-box {
            margin-bottom: 25px;
            background: white;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
        }

        .welcome-box h2,
        .profile-box h2 {
            color: #0f172a;
            margin-bottom: 10px;
        }

        .welcome-box p,
        .profile-box p {
            color: #475569;
            margin: 8px 0;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
        }

        .card h3 {
            color: #334155;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .card p {
            font-size: 28px;
            font-weight: bold;
            color: #0f172a;
        }

        .btns {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            text-decoration: none;
            padding: 12px 18px;
            border-radius: 8px;
            color: white;
            transition: 0.3s;
        }

        .btn-primary {
            background: #0f766e;
        }

        .btn-primary:hover {
            background: #115e59;
        }

        .btn-secondary {
            background: #2563eb;
        }

        .btn-secondary:hover {
            background: #1d4ed8;
        }

        .btn-dark {
            background: #475569;
        }

        .btn-dark:hover {
            background: #334155;
        }

        .btn-danger {
            background: #ef4444;
        }

        .btn-danger:hover {
            background: #dc2626;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>Dashboard Client</h1>
        <p>Bienvenue dans votre espace personnel</p>
    </div>

    <div class="container">

        <div class="welcome-box">
            <h2>Bonjour, <?= htmlspecialchars($nom); ?> 👋</h2>
            <p>Vous êtes connecté en tant que client.</p>
            <p>Depuis cet espace, vous pouvez consulter vos réservations et suivre leur statut.</p>
        </div>

        <div class="cards">
            <div class="card">
                <h3>Total des réservations</h3>
                <p><?= htmlspecialchars($total_reservations); ?></p>
            </div>

            <div class="card">
                <h3>Réservations en attente</h3>
                <p><?= htmlspecialchars($reservations_en_attente); ?></p>
            </div>

            <div class="card">
                <h3>Réservations validées</h3>
                <p><?= htmlspecialchars($reservations_validees); ?></p>
            </div>

            <div class="card">
                <h3>Réservations annulées</h3>
                <p><?= htmlspecialchars($reservations_annulees); ?></p>
            </div>
        </div>

        <div class="profile-box">
            <h2>Mon profil</h2>
            <p><strong>Nom :</strong> <?= htmlspecialchars($nom); ?></p>
            <p><strong>Email :</strong> <?= htmlspecialchars($email); ?></p>
            <p><strong>Rôle :</strong> <?= htmlspecialchars($role); ?></p>

            <div class="btns">
                <a href="mes_reservations.php" class="btn btn-primary">Mes réservations</a>
                <a href="../index.php" class="btn btn-secondary">Voir les voyages</a>
                <a href="../logout.php" class="btn btn-danger">Déconnexion</a>
            </div>
        </div>

    </div>

</body>
</html>