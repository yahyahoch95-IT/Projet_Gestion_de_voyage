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

$nom = $_SESSION["user"]["nom"];
$email = $_SESSION["user"]["email"];
$role = $_SESSION["user"]["role"];

/* =========================
   Statistiques
========================= */
$total_utilisateurs = 0;
$total_clients = 0;
$total_admins = 0;
$total_voyages = 0;
$total_reservations = 0;
$reservations_en_attente = 0;
$reservations_validees = 0;
$reservations_annulees = 0;

try {
    $stmt = $conn->query("SELECT COUNT(*) AS total FROM utilisateur");
    $row = $stmt->fetch();
    $total_utilisateurs = (int) ($row["total"] ?? 0);

    $stmt = $conn->query("SELECT COUNT(*) AS total FROM utilisateur WHERE role = 'client'");
    $row = $stmt->fetch();
    $total_clients = (int) ($row["total"] ?? 0);

    $stmt = $conn->query("SELECT COUNT(*) AS total FROM utilisateur WHERE role = 'admin'");
    $row = $stmt->fetch();
    $total_admins = (int) ($row["total"] ?? 0);

    $stmt = $conn->query("SELECT COUNT(*) AS total FROM voyage");
    $row = $stmt->fetch();
    $total_voyages = (int) ($row["total"] ?? 0);

    $stmt = $conn->query("SELECT COUNT(*) AS total FROM reservation");
    $row = $stmt->fetch();
    $total_reservations = (int) ($row["total"] ?? 0);

    $stmt = $conn->query("
        SELECT 
            SUM(CASE WHEN LOWER(statut) = 'en attente' THEN 1 ELSE 0 END) AS en_attente,
            SUM(CASE WHEN LOWER(statut) IN ('validée', 'validee') THEN 1 ELSE 0 END) AS validees,
            SUM(CASE WHEN LOWER(statut) IN ('annulée', 'annulee') THEN 1 ELSE 0 END) AS annulees
        FROM reservation
    ");
    $statsReservation = $stmt->fetch();

    if ($statsReservation) {
        $reservations_en_attente = (int) ($statsReservation["en_attente"] ?? 0);
        $reservations_validees = (int) ($statsReservation["validees"] ?? 0);
        $reservations_annulees = (int) ($statsReservation["annulees"] ?? 0);
    }

} catch (PDOException $e) {
    // En cas d'erreur, les valeurs restent à 0
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f6f9;
            color: #1e293b;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            background: #1e293b;
            color: white;
            position: fixed;
            top: 0;
            left: 0;
            padding: 20px;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #38bdf8;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 12px;
            margin: 10px 0;
            border-radius: 8px;
            transition: 0.3s;
        }

        .sidebar a:hover {
            background: #334155;
        }

        .main {
            margin-left: 250px;
            padding: 25px;
        }

        .topbar {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
            margin-bottom: 20px;
        }

        .topbar h1 {
            color: #1e293b;
            margin-bottom: 8px;
            font-size: 28px;
        }

        .topbar p {
            color: #64748b;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
        }

        .card h3 {
            color: #475569;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .card p {
            font-size: 28px;
            font-weight: bold;
            color: #0f172a;
        }

        .info-box {
            margin-top: 5px;
            background: white;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.08);
        }

        .info-box h2 {
            margin-bottom: 15px;
            color: #1e293b;
        }

        .info-box p {
            margin: 8px 0;
            color: #334155;
        }

        .btns {
            margin-top: 20px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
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
            background: #2563eb;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-success {
            background: #16a34a;
        }

        .btn-success:hover {
            background: #15803d;
        }

        .btn-danger {
            background: #ef4444;
        }

        .btn-danger:hover {
            background: #dc2626;
        }

        @media (max-width: 900px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Admin Panel</h2>
        <a href="dashboard.php">Tableau de bord</a>
        <a href="ajouter_voyage.php">Gestion des voyages</a>
        <a href="reservations.php">Réservations</a>
        <a href="../index.php">Voir le site</a>
        <a href="utilisateurs.php">Gestion des utilisateurs</a>
        <a href="../logout.php">Déconnexion</a>
    </div>

    <div class="main">
        <div class="topbar">
            <h1>Bienvenue, <?= htmlspecialchars($nom); ?> 👋</h1>
            <p>Espace administrateur - gestion complète du système de voyage</p>
        </div>

        <div class="cards">
            <div class="card">
                <h3>Total utilisateurs</h3>
                <p><?= htmlspecialchars($total_utilisateurs); ?></p>
            </div>

            <div class="card">
                <h3>Clients</h3>
                <p><?= htmlspecialchars($total_clients); ?></p>
            </div>

            <div class="card">
                <h3>Administrateurs</h3>
                <p><?= htmlspecialchars($total_admins); ?></p>
            </div>

            <div class="card">
                <h3>Voyages</h3>
                <p><?= htmlspecialchars($total_voyages); ?></p>
            </div>

            <div class="card">
                <h3>Réservations</h3>
                <p><?= htmlspecialchars($total_reservations); ?></p>
            </div>

            <div class="card">
                <h3>En attente</h3>
                <p><?= htmlspecialchars($reservations_en_attente); ?></p>
            </div>

            <div class="card">
                <h3>Validées</h3>
                <p><?= htmlspecialchars($reservations_validees); ?></p>
            </div>

            <div class="card">
                <h3>Annulées</h3>
                <p><?= htmlspecialchars($reservations_annulees); ?></p>
            </div>
        </div>

        <div class="info-box">
            <h2>Informations du compte</h2>
            <p><strong>Nom :</strong> <?= htmlspecialchars($nom); ?></p>
            <p><strong>Email :</strong> <?= htmlspecialchars($email); ?></p>
            <p><strong>Rôle :</strong> <?= htmlspecialchars($role); ?></p>

            <div class="btns">
                <a class="btn btn-primary" href="ajouter_voyage.php">Gérer les voyages</a>
                <a class="btn btn-success" href="reservations.php">Gérer les réservations</a>
                <a class="btn btn-danger" href="../logout.php">Se déconnecter</a>
            </div>
        </div>
    </div>

</body>
</html>