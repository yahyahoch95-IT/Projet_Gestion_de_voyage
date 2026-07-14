<?php
session_start();
require_once "../config/db.php";

/* =========================
   Sécurité admin
========================= */
if (!isset($_SESSION["user"])) {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SESSION["user"]["role"] !== "admin") {
    header("Location: ../auth/login.php");
    exit;
}

/* =========================
   Variables
========================= */
$message = "";
$type = "";
$mode = "add";

$id_voyage = "";
$destination = "";
$prix = "";
$date_depart = "";
$date_retour = "";

/* =========================
   Supprimer un voyage
========================= */
if (isset($_GET["delete"])) {
    $delete_id = (int) $_GET["delete"];

    if ($delete_id > 0) {
        try {
            $stmt = $conn->prepare("DELETE FROM voyage WHERE id_voyage = ?");
            $stmt->execute([$delete_id]);
            $message = "Voyage supprimé avec succès.";
            $type = "success";
        } catch (PDOException $e) {
            $message = "Erreur lors de la suppression.";
            $type = "error";
        }
    }
}

/* =========================
   Charger un voyage à modifier
========================= */
if (isset($_GET["edit"])) {
    $edit_id = (int) $_GET["edit"];

    if ($edit_id > 0) {
        try {
            $stmt = $conn->prepare("SELECT * FROM voyage WHERE id_voyage = ?");
            $stmt->execute([$edit_id]);
            $voyage = $stmt->fetch();

            if ($voyage) {
                $mode = "edit";
                $id_voyage = $voyage["id_voyage"];
                $destination = $voyage["destination"];
                $prix = $voyage["prix"];
                $date_depart = $voyage["date_depart"];
                $date_retour = $voyage["date_retour"];
            } else {
                $message = "Voyage introuvable.";
                $type = "error";
            }
        } catch (PDOException $e) {
            $message = "Erreur lors du chargement du voyage.";
            $type = "error";
        }
    }
}

/* =========================
   Ajouter ou modifier
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_voyage = trim($_POST["id_voyage"] ?? "");
    $destination = trim($_POST["destination"] ?? "");
    $prix = trim($_POST["prix"] ?? "");
    $date_depart = trim($_POST["date_depart"] ?? "");
    $date_retour = trim($_POST["date_retour"] ?? "");
    $action = $_POST["action"] ?? "add";

    if (empty($destination) || empty($prix) || empty($date_depart) || empty($date_retour)) {
        $message = "Tous les champs sont obligatoires.";
        $type = "error";
        $mode = ($action === "edit") ? "edit" : "add";
    } elseif (!is_numeric($prix) || $prix <= 0) {
        $message = "Le prix doit être un nombre valide supérieur à 0.";
        $type = "error";
        $mode = ($action === "edit") ? "edit" : "add";
    } elseif ($date_retour < $date_depart) {
        $message = "La date de retour doit être postérieure ou égale à la date de départ.";
        $type = "error";
        $mode = ($action === "edit") ? "edit" : "add";
    } else {
        try {
            if ($action === "edit" && !empty($id_voyage)) {
                $stmt = $conn->prepare("
                    UPDATE voyage
                    SET destination = ?, prix = ?, date_depart = ?, date_retour = ?
                    WHERE id_voyage = ?
                ");
                $stmt->execute([$destination, $prix, $date_depart, $date_retour, $id_voyage]);

                $message = "Voyage modifié avec succès.";
                $type = "success";
                $mode = "add";

                $id_voyage = "";
                $destination = "";
                $prix = "";
                $date_depart = "";
                $date_retour = "";
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO voyage (destination, prix, date_depart, date_retour)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$destination, $prix, $date_depart, $date_retour]);

                $message = "Voyage ajouté avec succès.";
                $type = "success";

                $destination = "";
                $prix = "";
                $date_depart = "";
                $date_retour = "";
            }
        } catch (PDOException $e) {
            $message = "Erreur lors de l'enregistrement.";
            $type = "error";
            $mode = ($action === "edit") ? "edit" : "add";
        }
    }
}

/* =========================
   Récupérer tous les voyages
========================= */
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
            color:#1e293b;
        }

        .container{
            width:95%;
            max-width:1250px;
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

        .layout{
            display:grid;
            grid-template-columns: 1fr 1.5fr;
            gap:25px;
        }

        .card{
            background:white;
            border-radius:14px;
            padding:25px;
            box-shadow:0 4px 14px rgba(0,0,0,0.08);
        }

        .card h2{
            margin-bottom:20px;
            color:#0f172a;
        }

        .message{
            padding:12px;
            border-radius:8px;
            margin-bottom:15px;
            text-align:center;
            font-weight:bold;
        }

        .error{
            background:#fee2e2;
            color:#b91c1c;
        }

        .success{
            background:#dcfce7;
            color:#15803d;
        }

        label{
            display:block;
            margin-bottom:6px;
            margin-top:12px;
            font-weight:bold;
        }

        input{
            width:100%;
            padding:12px;
            border:1px solid #cbd5e1;
            border-radius:8px;
            outline:none;
        }

        input:focus{
            border-color:#2563eb;
        }

        .form-buttons{
            display:flex;
            gap:10px;
            margin-top:20px;
            flex-wrap:wrap;
        }

        .btn-save{
            background:#16a34a;
        }

        .btn-save:hover{
            background:#15803d;
        }

        .btn-reset{
            background:#64748b;
        }

        .btn-reset:hover{
            background:#475569;
        }

        .table-box{
            overflow-x:auto;
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        th, td{
            padding:12px;
            border-bottom:1px solid #e2e8f0;
            text-align:left;
        }

        th{
            background:#0f172a;
            color:white;
        }

        tr:hover{
            background:#f8fafc;
        }

        .action-links a{
            text-decoration:none;
            padding:7px 10px;
            border-radius:6px;
            color:white;
            font-size:14px;
            margin-right:5px;
            display:inline-block;
            margin-bottom:5px;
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

        .badge{
            display:inline-block;
            padding:6px 12px;
            border-radius:20px;
            font-size:13px;
            font-weight:bold;
            color:white;
            margin-bottom:15px;
        }

        .badge-add{
            background:#16a34a;
        }

        .badge-edit{
            background:#f59e0b;
        }

        @media (max-width: 900px){
            .layout{
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <h1>Gestion des voyages</h1>
        <a href="dashboard.php" class="btn btn-back">Retour au dashboard</a>
    </div>

    <?php if (!empty($message)) : ?>
        <div class="message <?= $type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="layout">

        <div class="card">
            <h2><?= $mode === "edit" ? "Modifier un voyage" : "Ajouter un voyage" ?></h2>

            <div class="badge <?= $mode === "edit" ? "badge-edit" : "badge-add" ?>">
                <?= $mode === "edit" ? "Mode modification" : "Mode ajout" ?>
            </div>

            <form method="POST">
                <input type="hidden" name="id_voyage" value="<?= htmlspecialchars($id_voyage) ?>">
                <input type="hidden" name="action" value="<?= $mode === "edit" ? "edit" : "add" ?>">

                <label for="destination">Destination</label>
                <input type="text" id="destination" name="destination" value="<?= htmlspecialchars($destination) ?>" required>

                <label for="prix">Prix (€)</label>
                <input type="number" id="prix" name="prix" step="0.01" min="1" value="<?= htmlspecialchars($prix) ?>" required>

                <label for="date_depart">Date de départ</label>
                <input type="date" id="date_depart" name="date_depart" value="<?= htmlspecialchars($date_depart) ?>" required>

                <label for="date_retour">Date de retour</label>
                <input type="date" id="date_retour" name="date_retour" value="<?= htmlspecialchars($date_retour) ?>" required>

                <div class="form-buttons">
                    <button type="submit" class="btn btn-save">
                        <?= $mode === "edit" ? "Mettre à jour" : "Ajouter" ?>
                    </button>

                    <a href="ajouter_voyage.php" class="btn btn-reset">Réinitialiser</a>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Liste des voyages</h2>

            <div class="table-box">
                <?php if (!empty($voyages)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Destination</th>
                                <th>Prix</th>
                                <th>Départ</th>
                                <th>Retour</th>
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
                                    <td class="action-links">
                                        <a class="edit" href="ajouter_voyage.php?edit=<?= urlencode($voyage["id_voyage"]) ?>">
                                            Modifier
                                        </a>
                                        <a class="delete"
                                           href="ajouter_voyage.php?delete=<?= urlencode($voyage["id_voyage"]) ?>"
                                           onclick="return confirm('Voulez-vous vraiment supprimer ce voyage ?');">
                                            Supprimer
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty">
                        Aucun voyage disponible.
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

</body>
</html>