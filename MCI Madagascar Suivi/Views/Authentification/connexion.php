

<?php
session_start();

// ======================================
// CONNEXION A LA BASE DE DONNEES
// ======================================

$serveur = "localhost";
$utilisateur = "root";
$mot_de_passe = "root";
$base = "mci_mada";

// ======================================
// TRAITEMENT DU FORMULAIRE
// ======================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $conn = new mysqli($serveur, $utilisateur, $mot_de_passe, $base);

    if ($conn->connect_error) {
        die("Erreur de connexion à la base de données.");
    }

    $conn->set_charset("utf8mb4");

    $username = isset($_POST["Username"])
        ? trim($_POST["Username"])
        : "";

    $password = isset($_POST["Mot_de_passe"])
        ? $_POST["Mot_de_passe"]
        : "";

    // Vérification des champs
    if ($username === "" || $password === "") {

        $conn->close();

        $_SESSION["login_error"] = "Veuillez remplir tous les champs.";

        header("Location: connexion.php");
        exit();
    }

    // ======================================
    // RECHERCHER L'UTILISATEUR
    // ======================================

    $sql = "SELECT id_U, Username, Mot_de_passe, Fonction, Photos
            FROM utilisateur
            WHERE Username = ?
            LIMIT 1";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        $conn->close();
        die("Erreur lors de la préparation de la requête.");
    }

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $stmt->bind_result(
        $id_U,
        $db_username,
        $db_password,
        $fonction,
        $photos
    );

    if (!$stmt->fetch()) {

        $stmt->close();
        $conn->close();

        $_SESSION["login_error"] = "Nom d'utilisateur ou mot de passe incorrect.";

        header("Location: connexion.php");
        exit();
    }

    $stmt->close();

    // ======================================
    // VERIFICATION DU MOT DE PASSE
    // ======================================

    $passwordCorrect = password_verify($password, $db_password);

    // Compatibilité avec les anciens mots de passe en texte brut
    if (!$passwordCorrect && hash_equals((string)$db_password, $password)) {

        $passwordCorrect = true;

        // Conversion vers un hash sécurisé
        $newHash = password_hash($password, PASSWORD_DEFAULT);

        $update = $conn->prepare(
            "UPDATE utilisateur
             SET Mot_de_passe = ?
             WHERE id_U = ?"
        );

        if ($update) {
            $update->bind_param("si", $newHash, $id_U);
            $update->execute();
            $update->close();
        }
    }

    if (!$passwordCorrect) {

        $conn->close();

        $_SESSION["login_error"] = "Nom d'utilisateur ou mot de passe incorrect.";

        header("Location: connexion.php");
        exit();
    }

    // ======================================
    // OUVERTURE DE LA SESSION
    // ======================================

    session_regenerate_id(true);

    $_SESSION["id_U"] = $id_U;
    $_SESSION["Username"] = $db_username;
    $_SESSION["Fonction"] = $fonction;
    $_SESSION["Photos"] = $photos;

    $conn->close();

    // ======================================
    // REDIRECTION SELON LA FONCTION
    // ======================================

    switch ($fonction) {

        case "Reception":
            header("Location: ../Reception/Reception.php");
            break;

        case "Medecin conseil":
            header("Location: ../Medecin_Conseil/Medecin_Conseil_tache.php");
            break;

        case "Compta":
            header("Location: ../Compta/Compta.php");
            break;

        case "GP":
            header("Location: ../GP/GP.php");
            break;

        case "PROD":
            header("Location: ../PROD/PROD.php");
            break;

        case "MEDICAL":
            header("Location: ../MEDICAL/MEDICAL.php");
            break;

        case "SinistreTP":
            header("Location: ../Sinistre/Sinistre_TP.php");
            break;

        case "sinistre_RD":
            header("Location: ../Sinistre_RD/Sinistre_RD.php");
            break;

        case "Chargee sinistre":
            header("Location: ../Chargee_sinistre/Dispatch.php");
            break;

        default:

            // Fonction non reconnue
            $_SESSION = array();
            session_destroy();

            session_start();

            $_SESSION["login_error"] = "Votre fonction n'est pas reconnue. Veuillez contacter l'administrateur.";

            header("Location: connexion.php");
            break;
    }

    exit();
}

// ======================================
// RECUPERATION DU MESSAGE D'ERREUR
// ======================================

$login_error = isset($_SESSION["login_error"])
    ? $_SESSION["login_error"]
    : "";

unset($_SESSION["login_error"]);

?>




<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MCI Care | Mada </title>
    <link rel="stylesheet" href="../../Include/css2.css">
    <link rel="stylesheet" href="../../Include/style.css">

    <style>
        /* @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap'); */

        :root {
            --primary: #0879bd;
            --primary-dark: #07538a;
            --secondary: #12a879;
            --text: #172b4d;
            --muted: #8291a8;
            --border: #e4eaf1;
            --background: #f4f8fc;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            background: var(--background);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
            color: var(--text);
        }

        .login-container {
            width: 100%;
            max-width: 1120px;
            min-height: 650px;
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 25px 70px rgba(19, 57, 91, 0.12);
        }

        /* PANNEAU GAUCHE */

        .brand-panel {
            position: relative;
            overflow: hidden;
            background: linear-gradient(
                145deg,
                #07538a 0%,
                #0879bd 55%,
                #12a879 130%
            );
            padding: 55px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: white;
        }

        .brand-panel::before,
        .brand-panel::after {
            content: "";
            position: absolute;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,0.12);
            pointer-events: none;
        }

        .brand-panel::before {
            width: 480px;
            height: 480px;
            right: -230px;
            top: -160px;
        }

        .brand-panel::after {
            width: 350px;
            height: 350px;
            left: -180px;
            bottom: -150px;
        }

        .brand-content {
            position: relative;
            z-index: 2;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 75px;
        }

        .logo-area img {
            width: 175px;
            max-height: 75px;
            object-fit: contain;
            object-position: left center;
            background: white;
            padding: 8px 12px;
            border-radius: 10px;
        }

        .brand-title {
            font-size: 36px;
            font-weight: 800;
            line-height: 1.25;
            letter-spacing: -1px;
            margin-bottom: 22px;
        }

        .brand-description {
            font-size: 14px;
            line-height: 1.9;
            color: rgba(255,255,255,0.82);
            max-width: 390px;
        }

        .brand-highlight {
            margin-top: 45px;
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.15);
            padding: 17px;
            border-radius: 14px;
            backdrop-filter: blur(8px);
            max-width: 390px;
        }

        .highlight-icon {
            width: 43px;
            height: 43px;
            border-radius: 12px;
            background: rgba(255,255,255,0.18);
            display: grid;
            place-items: center;
            font-size: 21px;
            flex-shrink: 0;
        }

        .highlight-text strong {
            display: block;
            font-size: 13px;
            margin-bottom: 5px;
        }

        .highlight-text span {
            font-size: 11px;
            color: rgba(255,255,255,0.75);
        }

        .brand-footer {
            position: relative;
            z-index: 2;
            font-size: 11px;
            color: rgba(255,255,255,0.65);
            margin-top: 50px;
        }

        /* PANNEAU DROIT */

        .form-panel {
            padding: 65px 65px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .form-content {
            width: 100%;
            max-width: 370px;
        }

        .form-heading {
            margin-bottom: 40px;
        }

        .welcome-label {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.6px;
            text-transform: uppercase;
            color: var(--secondary);
            margin-bottom: 14px;
        }

        .form-heading h1 {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -1px;
            margin-bottom: 12px;
        }

        .form-heading p {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.7;
        }

        .form-group {
            margin-bottom: 23px;
        }

        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            margin-bottom: 10px;
            color: #34445c;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper input {
            width: 100%;
            height: 53px;
            border: 1.5px solid var(--border);
            border-radius: 11px;
            outline: none;
            padding: 0 48px 0 16px;
            font-size: 13px;
            font-family: inherit;
            color: var(--text);
            background: #fbfcfe;
            transition: 0.25s ease;
        }

        .input-wrapper input::placeholder {
            color: #aab5c4;
        }

        .input-wrapper input:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 4px rgba(8,121,189,0.09);
        }

        .input-icon {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 18px;
            pointer-events: none;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #8795a8;
            cursor: pointer;
            font-size: 17px;
            padding: 5px;
        }

        .toggle-password:hover {
            color: var(--primary);
        }

        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin: 5px 0 30px;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 11px;
            color: #68778d;
            cursor: pointer;
        }

        .remember input {
            accent-color: var(--primary);
            width: 15px;
            height: 15px;
            cursor: pointer;
        }

        .forgot-password {
            font-size: 11px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .forgot-password:hover {
            text-decoration: underline;
        }

        .login-button {
            width: 100%;
            height: 54px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(110deg, var(--primary-dark), var(--primary));
            color: white;
            font-size: 13px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: 0.3s ease;
            box-shadow: 0 8px 18px rgba(8,121,189,0.20);
        }

        .login-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 23px rgba(8,121,189,0.28);
        }

        .login-button:active {
            transform: translateY(0);
        }

        .security-note {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin-top: 27px;
            font-size: 10px;
            color: #9aa7b8;
        }

        .security-note span {
            color: var(--secondary);
            font-size: 14px;
        }

        .form-bottom {
            margin-top: 55px;
            padding-top: 20px;
            border-top: 1px solid #edf0f5;
            text-align: center;
            color: #a1acbb;
            font-size: 10px;
            line-height: 1.8;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {
            body {
                padding: 20px;
            }

            .login-container {
                max-width: 520px;
                grid-template-columns: 1fr;
            }

            .brand-panel {
                padding: 35px;
                min-height: 250px;
            }

            .logo-area {
                margin-bottom: 30px;
            }

            .brand-title {
                font-size: 25px;
                margin-bottom: 10px;
            }

            .brand-description {
                font-size: 12px;
            }

            .brand-highlight,
            .brand-footer {
                display: none;
            }

            .form-panel {
                padding: 45px 35px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }

            .login-container {
                border-radius: 17px;
            }

            .brand-panel {
                padding: 27px;
            }

            .form-panel {
                padding: 38px 25px;
            }

            .form-heading h1 {
                font-size: 26px;
            }

            .form-options {
                align-items: flex-start;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <!-- PANNEAU DE PRESENTATION -->
    <section class="brand-panel">

        <div class="brand-content">

            <div class="logo-area">
                <img src="../../img/logo.png"
                     alt="Logo MCI Care Madagascar">
            </div>

            <h2 class="brand-title">
                Bienvenue dans<br>
                votre espace<br>
                professionnel.
            </h2>

            <p class="brand-description">
                Une plateforme dédiée à la gestion, au suivi
                et à la coordination de nos activités.
                Connectez-vous pour accéder à votre espace
                de travail MCI Care Madagascar.
            </p>

            <div class="brand-highlight">
                <div class="highlight-icon">✦</div>

                <div class="highlight-text">
                    <strong>Esprit d'équipe et collaboration</strong>
                    <span>Ensemble, pour un meilleur accompagnement.</span>
                </div>
            </div>

        </div>

        <div class="brand-footer">
            © 2026 MCI Care Madagascar. Tous droits réservés.
        </div>

    </section>

<style>

.login-error {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 13px 15px;
    margin-bottom: 22px;
    border: 1px solid #fecaca;
    border-left: 4px solid #dc2626;
    border-radius: 10px;
    background: #fff1f2;
    color: #b91c1c;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.5;
    animation: errorAppear 0.3s ease;
}

.error-icon {
    width: 21px;
    height: 21px;
    min-width: 21px;
    display: flex;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    background: #dc2626;
    color: white;
    font-weight: 800;
}

@keyframes errorAppear {
    from {
        opacity: 0;
        transform: translateY(-7px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

</style>
    <!-- FORMULAIRE DE CONNEXION -->
    <section class="form-panel">

        <div class="form-content">

            <div class="form-heading">
                <span class="welcome-label">Espace sécurisé</span>

                <h1>Connexion</h1>

                <p>
                    Veuillez saisir vos identifiants pour accéder
                    à votre espace professionnel.
                </p>
            </div>

            <form action="connexion.php" method="POST">

                <div class="form-group">

                    <label for="username">Nom d'utilisateur</label>

                    <div class="input-wrapper">
                        <input
                            type="text"
                            id="username"
                            name="Username"
                            placeholder="Saisissez votre nom d'utilisateur"
                            autocomplete="username"
                            required>

                        <span class="input-icon">♙</span>
                    </div>

                </div>


                <div class="form-group">

                    <label for="password">Mot de passe</label>

                    <div class="input-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="Mot_de_passe"
                            placeholder="Saisissez votre mot de passe"
                            autocomplete="current-password"
                            required>

                        <button
                            type="button"
                            class="toggle-password"
                            id="togglePassword"
                            aria-label="Afficher le mot de passe">
                            ◉
                        </button>
                    </div>

                </div>


                <div class="form-options">

                    <label class="remember">
                        <input type="checkbox" name="remember">
                        Se souvenir de moi
                    </label>

                    <a href="#" class="forgot-password">
                        Mot de passe oublié ?
                    </a>

                </div>


                <button type="submit" class="login-button">
                    Se connecter &nbsp; →
                </button>

            </form>

<?php if (!empty($login_error)): ?>
    <div class="login-error">
        <span class="error-icon">!</span>
        <span><?= htmlspecialchars($login_error, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>



            <div class="security-note">
                <span>●</span>
                Connexion sécurisée · Accès réservé au personnel
            </div>


            <div class="form-bottom">
                MCI Care Madagascar<br>
                Nous prenons soin de vous.
            </div>

        </div>

    </section>

</div>


<script>
    // Afficher / masquer le mot de passe

    const passwordInput = document.getElementById("password");
    const togglePassword = document.getElementById("togglePassword");

    togglePassword.addEventListener("click", function () {

        const isPassword = passwordInput.type === "password";

        passwordInput.type = isPassword ? "text" : "password";

        togglePassword.textContent = isPassword ? "⊘" : "◉";

        togglePassword.setAttribute(
            "aria-label",
            isPassword ? "Masquer le mot de passe" : "Afficher le mot de passe"
        );

    });
</script>

</body>
</html>
