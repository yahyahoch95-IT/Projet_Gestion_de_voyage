<?php
session_start();
require_once "../config/db.php";

if (!isset($_SESSION["user"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION["user"]["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

try {
    $stmt = $conn->query("SELECT * FROM voyage ORDER BY id_voyage DESC");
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
    <title>Gestion des voyages</title>
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial, sans-serif;
        }

        body{
            background:#f1f5f9;
        }

        .container{
            width:90%;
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
            color:#0f172a;
        }

        .btn{
            display:inline-block;
            text-decoration:none;
            padding:10px 16px;
            border-radius:8px;
            color:white;
            transition:0.3s;
        }

        .btn-add{
            background:#16a34a;
        }

        .btn-add:hover{
            background:#15803d;
        }

        .btn-back{
            background:#2563eb;
        }

        .btn-back:hover{
            background:#1d4ed8;
        }

        .table-box{
            background:white;
            border-radius:12px;
            box-shadow:0 4px 12px rgba(0,0,0,0.08);
            overflow:hidden;
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        th, td{
            padding:14px;
            text-align:left;
            border-bottom:1px solid #e2e8f0;
        }

        th{
            background:#0f172a;
            color:white;
        }

        tr:hover{
            background:#f8fafc;
        }

        .actions a{
            text-decoration:none;
            padding:8px 12px;
            border-radius:6px;
            color:white;
            margin-right:5px;
            font-size:14px;
        }

        .edit{
            background:#f59e0b;
        }

        .edit:hover{
            background:#d97706;
        }

        .delete{
            background:#ef4444;
        }

        .delete:hover{
            background:#dc2626;
        }

        .empty{
            padding:20px;
            text-align:center;
            color:#64748b;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>Gestion des voyages</h1>
        <div>
            <a href="dashboard.php" class="btn btn-back">Retour dashboard</a>
            <a href="ajouter_voyage.php" class="btn btn-add">Ajouter un voyage</a>
        </div>
    </div>

    <div class="table-box">
        <?php if (!empty($voyages)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Destination</th>
                        <th>Prix</th>
                        <th>Date départ</th>
                        <th>Date retour</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($voyages as $voyage): ?>
                        <tr>
                            <td><?= htmlspecialchars($voyage["id_voyage"]) ?></td>
                            <td><?= htmlspecialchars($voyage["destination"]) ?></td>
                            <td><?= htmlspecialchars($voyage["prix"]) ?> €</td>
                            <td><?= htmlspecialchars($voyage["date_depart"]) ?></td>
                            <td><?= htmlspecialchars($voyage["date_retour"]) ?></td>
                            <td class="actions">
                                <a class="edit" href="modifier_voyage.php?id=<?= urlencode($voyage["id_voyage"]) ?>">Modifier</a>
                                <a class="delete" href="supprimer_voyage.php?id=<?= urlencode($voyage["id_voyage"]) ?>" onclick="return confirm('Voulez-vous vraiment supprimer ce voyage ?');">Supprimer</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty">
                Aucun voyage trouvé.
            </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>