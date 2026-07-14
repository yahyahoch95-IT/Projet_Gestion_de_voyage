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
    header("Location: ../index.php");
    exit;
}

/* =========================
   Variables
========================= */
$message = "";
$type = "";
$mode = "add";

$id_user = "";
$nom = "";
$email = "";
$role = "client";

/* =========================
   Suppression
========================= */
if (isset($_GET["delete"])) {
    $delete_id = (int) $_GET["delete"];

    if ($delete_id > 0) {
        if ($delete_id === (int) $_SESSION["user"]["id_user"]) {
            $message = "Vous ne pouvez pas supprimer votre propre compte.";
            $type = "error";
        } else {
            try {
                $stmt = $conn->prepare("DELETE FROM utilisateur WHERE id_user = ?");
                $stmt->execute([$delete_id]);

                $message = "Utilisateur supprimé avec succès.";
                $type = "success";
            } catch (PDOException $e) {
                $message = "Erreur lors de la suppression.";
                $type = "error";
            }
        }
    }
}

/* =========================
   Chargement pour modification
========================= */
if (isset($_GET["edit"])) {
    $edit_id = (int) $_GET["edit"];

    if ($edit_id > 0) {
        try {
            $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE id_user = ?");
            $stmt->execute([$edit_id]);
            $userEdit = $stmt->fetch();

            if ($userEdit) {
                $mode = "edit";
                $id_user = $userEdit["id_user"];
                $nom = $userEdit["nom"];
                $email = $userEdit["email"];
                $role = $userEdit["role"];
            }
        } catch (PDOException $e) {
            $message = "Erreur lors du chargement de l'utilisateur.";
            $type = "error";
        }
    }
}

/* =========================
   Ajout / Modification
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_user = trim($_POST["id_user"] ?? "");
    $nom = trim($_POST["nom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = trim($_POST["role"] ?? "client");
    $action = $_POST["action"] ?? "add";

    if (empty($nom) || empty($email) || empty($role)) {
        $message = "Les champs nom, email et rôle sont obligatoires.";
        $type = "error";
        $mode = ($action === "edit") ? "edit" : "add";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Adresse email invalide.";
        $type = "error";
        $mode = ($action === "edit") ? "edit" : "add";
    } elseif (!in_array($role, ["admin", "client"], true)) {
        $message = "Rôle invalide.";
        $type = "error";
        $mode = ($action === "edit") ? "edit" : "add";
    } else {
        try {
            if ($action === "edit" && !empty($id_user)) {
                $check = $conn->prepare("SELECT id_user FROM utilisateur WHERE email = ? AND id_user != ?");
                $check->execute([$email, $id_user]);

                if ($check->fetch()) {
                    $message = "Cet email est déjà utilisé par un autre utilisateur.";
                    $type = "error";
                    $mode = "edit";
                } else {
                    if (!empty($password)) {
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                        $stmt = $conn->prepare("
                            UPDATE utilisateur
                            SET nom = ?, email = ?, mot_de_passe = ?, role = ?
                            WHERE id_user = ?
                        ");
                        $stmt->execute([$nom, $email, $passwordHash, $role, $id_user]);
                    } else {
                        $stmt = $conn->prepare("
                            UPDATE utilisateur
                            SET nom = ?, email = ?, role = ?
                            WHERE id_user = ?
                        ");
                        $stmt->execute([$nom, $email, $role, $id_user]);
                    }

                    $message = "Utilisateur modifié avec succès.";
                    $type = "success";
                    $mode = "add";

                    $id_user = "";
                    $nom = "";
                    $email = "";
                    $role = "client";
                }
            } else {
                if (empty($password)) {
                    $message = "Le mot de passe est obligatoire pour ajouter un utilisateur.";
                    $type = "error";
                } else {
                    $check = $conn->prepare("SELECT id_user FROM utilisateur WHERE email = ?");
                    $check->execute([$email]);

                    if ($check->fetch()) {
                        $message = "Cet email existe déjà.";
                        $type = "error";
                    } else {
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                        $stmt = $conn->prepare("
                            INSERT INTO utilisateur (nom, email, mot_de_passe, role)
                            VALUES (?, ?, ?, ?)
                        ");
                        $stmt->execute([$nom, $email, $passwordHash, $role]);

                        $message = "Utilisateur ajouté avec succès.";
                        $type = "success";

                        $nom = "";
                        $email = "";
                        $role = "client";
                    }
                }
            }
        } catch (PDOException $e) {
            $message = "Erreur lors de l'enregistrement.";
            $type = "error";
            $mode = ($action === "edit") ? "edit" : "add";
        }
    }
}

/* =========================
   Liste des utilisateurs
========================= */
try {
    $stmt = $conn->query("SELECT id_user, nom, email, role FROM utilisateur ORDER BY id_user DESC");
    $utilisateurs = $stmt->fetchAll();
} catch (PDOException $e) {
    $utilisateurs = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des utilisateurs</title>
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
            grid-template-columns:1fr 1.6fr;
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

        label{
            display:block;
            margin-bottom:6px;
            margin-top:12px;
            font-weight:bold;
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

        .small-note{
            margin-top:8px;
            font-size:13px;
            color:#64748b;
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

        .role-badge{
            display:inline-block;
            padding:5px 10px;
            border-radius:20px;
            color:white;
            font-size:12px;
            font-weight:bold;
        }

        .role-admin{
            background:#2563eb;
        }

        .role-client{
            background:#16a34a;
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

        @media (max-width: 900px){
            .layout{
                grid-template-columns:1fr;
            }
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <h1>Gestion des utilisateurs</h1>
        <a href="dashboard.php" class="btn btn-back">Retour au dashboard</a>
    </div>

    <?php if (!empty($message)) : ?>
        <div class="message <?= $type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="layout">

        <div class="card">
            <h2><?= $mode === "edit" ? "Modifier un utilisateur" : "Ajouter un utilisateur" ?></h2>

            <div class="badge <?= $mode === "edit" ? "badge-edit" : "badge-add" ?>">
                <?= $mode === "edit" ? "Mode modification" : "Mode ajout" ?>
            </div>

            <form method="POST">
                <input type="hidden" name="id_user" value="<?= htmlspecialchars($id_user) ?>">
                <input type="hidden" name="action" value="<?= $mode === "edit" ? "edit" : "add" ?>">

                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($nom) ?>" required>

                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" required>

                <label for="password">
                    <?= $mode === "edit" ? "Nouveau mot de passe (optionnel)" : "Mot de passe" ?>
                </label>
                <input type="password" id="password" name="password" <?= $mode === "add" ? "required" : "" ?>>

                <?php if ($mode === "edit"): ?>
                    <div class="small-note">Laisse ce champ vide si tu ne veux pas changer le mot de passe.</div>
                <?php endif; ?>

                <label for="role">Rôle</label>
                <select id="role" name="role" required>
                    <option value="client" <?= $role === "client" ? "selected" : "" ?>>Client</option>
                    <option value="admin" <?= $role === "admin" ? "selected" : "" ?>>Admin</option>
                </select>

                <div class="form-buttons">
                    <button type="submit" class="btn btn-save">
                        <?= $mode === "edit" ? "Mettre à jour" : "Ajouter" ?>
                    </button>
                    <a href="utilisateurs.php" class="btn btn-reset">Réinitialiser</a>
                </div>
            </form>
        </div>

        <div class="card">
            <h2>Liste des utilisateurs</h2>

            <div class="table-box">
                <?php if (!empty($utilisateurs)): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom</th>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($utilisateurs as $u): ?>
                                <tr>
                                    <td><?= htmlspecialchars($u["id_user"]) ?></td>
                                    <td><?= htmlspecialchars($u["nom"]) ?></td>
                                    <td><?= htmlspecialchars($u["email"]) ?></td>
                                    <td>
                                        <span class="role-badge <?= $u["role"] === "admin" ? "role-admin" : "role-client" ?>">
                                            <?= htmlspecialchars($u["role"]) ?>
                                        </span>
                                    </td>
                                    <td class="action-links">
                                        <a class="edit" href="utilisateurs.php?edit=<?= urlencode($u["id_user"]) ?>">Modifier</a>

                                        <?php if ((int)$u["id_user"] !== (int)$_SESSION["user"]["id_user"]): ?>
                                            <a class="delete"
                                               href="utilisateurs.php?delete=<?= urlencode($u["id_user"]) ?>"
                                               onclick="return confirm('Voulez-vous vraiment supprimer cet utilisateur ?');">
                                                Supprimer
                                            </a>
                                        <?php else: ?>
                                            <span style="color:#64748b;font-size:13px;">Compte connecté</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty">Aucun utilisateur trouvé.</div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

</body>
</html>