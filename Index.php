<?php
session_start();
require_once "config/db.php";

$user = $_SESSION["user"] ?? null;
$role = $user["role"] ?? null;
$nom = $user["nom"] ?? "Visiteur";

/* =========================
   Filtres
========================= */
$search = trim($_GET["search"] ?? "");
$date_depart_filter = trim($_GET["date_depart"] ?? "");
$prix_max = trim($_GET["prix_max"] ?? "");
$tri = trim($_GET["tri"] ?? "");

$sql = "SELECT * FROM voyage WHERE 1=1";
$params = [];

/* Recherche destination */
if (!empty($search)) {
    $sql .= " AND destination LIKE ?";
    $params[] = "%" . $search . "%";
}

/* Filtre date départ */
if (!empty($date_depart_filter)) {
    $sql .= " AND date_depart >= ?";
    $params[] = $date_depart_filter;
}

/* Filtre prix max */
if (!empty($prix_max) && is_numeric($prix_max)) {
    $sql .= " AND prix <= ?";
    $params[] = $prix_max;
}

/* Tri */
switch ($tri) {
    case "prix_asc":
        $sql .= " ORDER BY prix ASC";
        break;
    case "prix_desc":
        $sql .= " ORDER BY prix DESC";
        break;
    case "date_asc":
        $sql .= " ORDER BY date_depart ASC";
        break;
    case "date_desc":
        $sql .= " ORDER BY date_depart DESC";
        break;
    default:
        $sql .= " ORDER BY id_voyage DESC";
        break;
}

try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $voyages = $stmt->fetchAll();
} catch (PDOException $e) {
    $voyages = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Voyage</title>
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial, sans-serif;
        }

        body{
            background:#f8fafc;
            color:#1e293b;
        }

        .navbar{
            background:#0f172a;
            color:white;
            padding:15px 30px;
            display:flex;
            justify-content:space-between;
            align-items:center;
            flex-wrap:wrap;
            gap:15px;
        }

        .navbar h2{
            font-size:24px;
        }

        .nav-links{
            display:flex;
            gap:10px;
            flex-wrap:wrap;
        }

        .nav-links a{
            text-decoration:none;
            color:white;
            background:#1e293b;
            padding:10px 14px;
            border-radius:8px;
            transition:0.3s;
        }

        .nav-links a:hover{
            background:#334155;
        }

        .hero{
            background:linear-gradient(135deg, #2563eb, #1d4ed8);
            color:white;
            padding:50px 20px;
            text-align:center;
        }

        .hero h1{
            font-size:36px;
            margin-bottom:10px;
        }

        .hero p{
            font-size:18px;
            opacity:0.95;
        }

        .container{
            width:90%;
            max-width:1250px;
            margin:35px auto;
        }

        .welcome-box,
        .filter-box,
        .empty{
            background:white;
            padding:20px;
            border-radius:14px;
            box-shadow:0 4px 12px rgba(0,0,0,0.08);
            margin-bottom:25px;
        }

        .welcome-box p{
            color:#475569;
        }

        .filter-box h2{
            margin-bottom:18px;
            color:#0f172a;
        }

        .filter-grid{
            display:grid;
            grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));
            gap:15px;
        }

        input, select{
            width:100%;
            padding:12px;
            border:1px solid #cbd5e1;
            border-radius:8px;
            outline:none;
            background:white;
        }

        input:focus, select:focus{
            border-color:#2563eb;
        }

        .filter-actions{
            margin-top:15px;
            display:flex;
            gap:10px;
            flex-wrap:wrap;
        }

        .btn{
            display:inline-block;
            text-decoration:none;
            border:none;
            padding:11px 16px;
            border-radius:8px;
            color:white;
            cursor:pointer;
            transition:0.3s;
        }

        .btn-primary{
            background:#2563eb;
        }

        .btn-primary:hover{
            background:#1d4ed8;
        }

        .btn-secondary{
            background:#64748b;
        }

        .btn-secondary:hover{
            background:#475569;
        }

        .section-title{
            margin-bottom:20px;
            font-size:28px;
            color:#0f172a;
        }

        .cards{
            display:grid;
            grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));
            gap:20px;
        }

        .card{
            background:white;
            border-radius:14px;
            padding:20px;
            box-shadow:0 4px 12px rgba(0,0,0,0.08);
            transition:0.3s;
        }

        .card:hover{
            transform:translateY(-4px);
        }

        .card h3{
            margin-bottom:12px;
            color:#1d4ed8;
            font-size:22px;
        }

        .card p{
            margin-bottom:10px;
            color:#475569;
            line-height:1.5;
        }

        .card .description{
            background:#f8fafc;
            border-left:4px solid #2563eb;
            padding:12px;
            border-radius:8px;
            margin:10px 0 15px;
        }

        .card a{
            display:inline-block;
            margin-top:10px;
            text-decoration:none;
            background:#2563eb;
            color:white;
            padding:10px 16px;
            border-radius:8px;
            transition:0.3s;
        }

        .card a:hover{
            background:#1d4ed8;
        }

        .empty{
            text-align:center;
            color:#64748b;
        }

        .footer{
            text-align:center;
            padding:20px;
            margin-top:40px;
            color:#64748b;
        }
    </style>
</head>
<body>

    <div class="navbar">
        <h2>Gestion Voyage</h2>

        <div class="nav-links">
            <a href="index.php">Accueil</a>

            <?php if ($user): ?>
                <?php if ($role === "admin"): ?>
                    <a href="admin/dashboard.php">Dashboard Admin</a>
                <?php elseif ($role === "client"): ?>
                    <a href="client/dashboard.php">Mon espace</a>
                <?php endif; ?>

                <a href="logout.php">Déconnexion</a>
            <?php else: ?>
                <a href="auth/login.php">Connexion</a>
                <a href="auth/registre.php">Inscription</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="hero">
        <h1>Bienvenue <?= htmlspecialchars($nom); ?> 👋</h1>
        <p>Recherchez, filtrez et trouvez votre prochain voyage facilement.</p>
    </div>

    <div class="container">

        <?php if ($user): ?>
            <div class="welcome-box">
                <p>
                    <strong>Utilisateur connecté :</strong>
                    <?= htmlspecialchars($user["nom"]); ?> |
                    <strong>Email :</strong>
                    <?= htmlspecialchars($user["email"]); ?> |
                    <strong>Rôle :</strong>
                    <?= htmlspecialchars($user["role"]); ?>
                </p>
            </div>
        <?php endif; ?>

        <div class="filter-box">
            <h2>Recherche et filtrage</h2>

            <form method="GET">
                <div class="filter-grid">
                    <input type="text" name="search" placeholder="Rechercher une destination..." value="<?= htmlspecialchars($search) ?>">

                    <input type="date" name="date_depart" value="<?= htmlspecialchars($date_depart_filter) ?>">

                    <input type="number" name="prix_max" step="0.01" min="0" placeholder="Prix maximum" value="<?= htmlspecialchars($prix_max) ?>">

                    <select name="tri">
                        <option value="">Trier par</option>
                        <option value="prix_asc" <?= $tri === "prix_asc" ? "selected" : "" ?>>Prix croissant</option>
                        <option value="prix_desc" <?= $tri === "prix_desc" ? "selected" : "" ?>>Prix décroissant</option>
                        <option value="date_asc" <?= $tri === "date_asc" ? "selected" : "" ?>>Date départ croissante</option>
                        <option value="date_desc" <?= $tri === "date_desc" ? "selected" : "" ?>>Date départ décroissante</option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Filtrer</button>
                    <a href="index.php" class="btn btn-secondary">Réinitialiser</a>
                </div>
            </form>
        </div>

        <h2 class="section-title">Liste des voyages</h2>

        <?php if (!empty($voyages)): ?>
            <div class="cards">
                <?php foreach ($voyages as $row): ?>
                    <div class="card">
                        <h3><?= htmlspecialchars($row['destination']); ?></h3>

                        <p><strong>Prix :</strong> <?= htmlspecialchars($row['prix']); ?> €</p>
                        <p><strong>Date de départ :</strong> <?= htmlspecialchars($row['date_depart']); ?></p>
                        <p><strong>Date de retour :</strong> <?= htmlspecialchars($row['date_retour']); ?></p>

                        <?php if (!empty($row['description'])): ?>
                            <div class="description">
                                <strong>Description :</strong><br>
                                <?= nl2br(htmlspecialchars($row['description'])); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($user && $role === "client"): ?>
                            <a href="reservation.php?id=<?= urlencode($row['id_voyage']); ?>">Réserver</a>
                        <?php elseif ($user && $role === "admin"): ?>
                            <a href="admin/ajouter_voyage.php">Gérer</a>
                        <?php else: ?>
                            <a href="auth/login.php">Se connecter pour réserver</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty">
                <p>Aucun voyage ne correspond à votre recherche.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="footer">
        <p>&copy; <?= date("Y"); ?> Gestion Voyage - Tous droits réservés.</p>
    </div>

</body>
</html>