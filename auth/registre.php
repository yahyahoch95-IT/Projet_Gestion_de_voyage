<?php
require_once "../config/db.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom = trim($_POST["nom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "client";

    if (empty($nom) || empty($email) || empty($password) || empty($role)) {
        $message = "Tous les champs sont obligatoires.";
        $messageType = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Email invalide.";
        $messageType = "error";
    } elseif (strlen($password) < 4) {
        $message = "Le mot de passe doit contenir au moins 4 caractères.";
        $messageType = "error";
    } elseif (!in_array($role, ["admin", "client"])) {
        $message = "Rôle invalide.";
        $messageType = "error";
    } else {
        $check = $conn->prepare("SELECT id_user FROM utilisateur WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $message = "Cet email existe déjà.";
            $messageType = "error";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO utilisateur (nom, email, mot_de_passe, role)
                VALUES (?, ?, ?, ?)
            ");

            if ($stmt->execute([$nom, $email, $passwordHash, $role])) {
                $message = "Compte créé avec succès. Vous pouvez maintenant vous connecter.";
                $messageType = "success";
            } else {
                $message = "Erreur lors de la création du compte.";
                $messageType = "error";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription</title>
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial, sans-serif;
        }
        body{
            background:linear-gradient(135deg, #0f766e, #115e59);
            min-height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
        }
        .container{
            width:100%;
            max-width:420px;
            background:#fff;
            padding:30px;
            border-radius:15px;
            box-shadow:0 10px 25px rgba(0,0,0,0.2);
        }
        h1{
            text-align:center;
            margin-bottom:25px;
            color:#1e293b;
        }
        .message{
            padding:10px;
            border-radius:8px;
            margin-bottom:15px;
            text-align:center;
        }
        .error{
            background:#fee2e2;
            color:#b91c1c;
        }
        .success{
            background:#dcfce7;
            color:#15803d;
        }
        input, select{
            width:100%;
            padding:12px;
            margin-bottom:15px;
            border:1px solid #cbd5e1;
            border-radius:8px;
            outline:none;
        }
        input:focus, select:focus{
            border-color:#0f766e;
        }
        button{
            width:100%;
            padding:12px;
            background:#0f766e;
            color:white;
            border:none;
            border-radius:8px;
            cursor:pointer;
            font-size:16px;
        }
        button:hover{
            background:#115e59;
        }
        .link{
            text-align:center;
            margin-top:15px;
        }
        .link a{
            color:#0f766e;
            text-decoration:none;
        }
        .link a:hover{
            text-decoration:underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Inscription</h1>

    <?php if (!empty($message)) : ?>
        <div class="message <?= $messageType === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="text" name="nom" placeholder="Nom complet" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Mot de passe" required>

        <select name="role" required>
            <option value="client">Client</option>
            <option value="admin">Admin</option>
        </select>

        <button type="submit">Créer un compte</button>
    </form>

    <div class="link">
        <p>Vous avez déjà un compte ? <a href="login.php">Se connecter</a></p>
    </div>
</div>

</body>
</html>