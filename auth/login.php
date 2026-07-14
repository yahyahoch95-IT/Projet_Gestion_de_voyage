<?php
session_start();
require_once "../config/db.php";

if (isset($_SESSION["user"])) {
    if ($_SESSION["user"]["role"] === "admin") {
        header("Location: ../admin/dashboard.php");
        exit;
    } elseif ($_SESSION["user"]["role"] === "client") {
        header("Location: ../client/dashboard.php");
        exit;
    }
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {
        $message = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Adresse email invalide.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM utilisateur WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user["mot_de_passe"])) {
            $_SESSION["user"] = [
                "id_user" => $user["id_user"],
                "nom" => $user["nom"],
                "email" => $user["email"],
                "role" => $user["role"]
            ];

            if ($user["role"] === "admin") {
                header("Location: ../admin/dashboard.php");
                exit;
            } elseif ($user["role"] === "client") {
                header("Location: ../client/dashboard.php");
                exit;
            } else {
                $message = "Rôle utilisateur inconnu.";
            }
        } else {
            $message = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion</title>
    <style>
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
            font-family:Arial, sans-serif;
        }
        body{
            background:linear-gradient(135deg, #0f172a, #1e3a8a);
            min-height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
        }
        .container{
            width:100%;
            max-width:400px;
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
            background:#fee2e2;
            color:#b91c1c;
            padding:10px;
            border-radius:8px;
            margin-bottom:15px;
            text-align:center;
        }
        input{
            width:100%;
            padding:12px;
            margin-bottom:15px;
            border:1px solid #cbd5e1;
            border-radius:8px;
            outline:none;
        }
        input:focus{
            border-color:#2563eb;
        }
        button{
            width:100%;
            padding:12px;
            background:#2563eb;
            color:white;
            border:none;
            border-radius:8px;
            cursor:pointer;
            font-size:16px;
        }
        button:hover{
            background:#1d4ed8;
        }
        .link{
            text-align:center;
            margin-top:15px;
        }
        .link a{
            color:#2563eb;
            text-decoration:none;
        }
        .link a:hover{
            text-decoration:underline;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Connexion</h1>

    <?php if (!empty($message)) : ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Mot de passe" required>
        <button type="submit">Se connecter</button>
    </form>

    <div class="link">
        <p>Pas encore de compte ? <a href="registre.php">S'inscrire</a></p>
    </div>
</div>

</body>
</html>