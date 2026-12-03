<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Déconnexion : la session est démarrée avant toute utilisation de $_SESSION.
if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['action_compte'])
    && $_POST['action_compte'] === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ../Authentification/connexion.php');
    exit();
}

if (!isset($_SESSION['id_U']) ||
    !isset($_SESSION['Fonction']) ||
    $_SESSION['Fonction'] !== 'Chargee sinistre') {
    session_destroy();
    header('Location: ../Authentification/connexion.php');
    exit();
}

$serveur = 'localhost';
$utilisateur = 'root';
$mot_de_passe = 'root';
$base = 'mci_mada';
$connexion = new mysqli($serveur, $utilisateur, $mot_de_passe, $base);
if ($connexion->connect_error) {
    error_log('Connexion page chargé(e) sinistre : ' . $connexion->connect_error);
    http_response_code(500);
    die('Connexion à la base de données impossible.');
}
$connexion->set_charset('utf8mb4');


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_compte'])) {

    $id_U = (int) $_SESSION['id_U'];

    // =========================================
    // DECONNEXION
    // =========================================

    if ($_POST['action_compte'] === 'logout') {

        $_SESSION = array();

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();

        header("Location: ../Authentification/connexion.php");
        exit();
    }


    // =========================================
    // CHANGEMENT DU NOM D'UTILISATEUR
    // =========================================

    if ($_POST['action_compte'] === 'change_username') {

        $nouveauUsername = trim($_POST['nouveau_username']);

        if ($nouveauUsername === '') {
            die("Le nom d'utilisateur est obligatoire.");
        }

        // Vérifier si le nom est déjà utilisé
        $stmt = $connexion->prepare(
            "SELECT id_U FROM utilisateur
             WHERE Username = ? AND id_U != ?"
        );

        $stmt->bind_param("si", $nouveauUsername, $id_U);
        $stmt->execute();

        $resultat = $stmt->get_result();

        if ($resultat->num_rows > 0) {
            die("Ce nom d'utilisateur est déjà utilisé.");
        }

        // Modifier le nom d'utilisateur
        $stmt = $connexion->prepare(
            "UPDATE utilisateur SET Username = ? WHERE id_U = ?"
        );

        $stmt->bind_param("si", $nouveauUsername, $id_U);

        if ($stmt->execute()) {

            $_SESSION['Username'] = $nouveauUsername;

            header("Location: Dispatch.php?message=username_updated");
            exit();

        } else {
            die("Erreur lors de la modification du nom d'utilisateur.");
        }
    }


    // =========================================
    // CHANGEMENT DU MOT DE PASSE
    // =========================================

    if ($_POST['action_compte'] === 'change_password') {

        $ancienMotDePasse = $_POST['ancien_mot_de_passe'];
        $nouveauMotDePasse = $_POST['nouveau_mot_de_passe'];
        $confirmation = $_POST['confirmation_mot_de_passe'];

        if ($nouveauMotDePasse !== $confirmation) {
            die("Les deux nouveaux mots de passe ne correspondent pas.");
        }

        if (strlen($nouveauMotDePasse) < 4) {
            die("Le nouveau mot de passe doit contenir au moins 4 caractères.");
        }

        // Récupérer le mot de passe actuel
        $stmt = $connexion->prepare(
            "SELECT Mot_de_passe FROM utilisateur WHERE id_U = ?"
        );

        $stmt->bind_param("i", $id_U);
        $stmt->execute();

        $resultat = $stmt->get_result();
        $utilisateur = $resultat->fetch_assoc();

        if (!$utilisateur) {
            die("Utilisateur introuvable.");
        }

        $motDePasseEnregistre = $utilisateur['Mot_de_passe'];

        // Vérification compatible avec les anciens mots de passe
        // en texte brut et les mots de passe déjà hachés.
        $estValide = password_verify($ancienMotDePasse, $motDePasseEnregistre)
            || $ancienMotDePasse === $motDePasseEnregistre;

        if (!$estValide) {
            die("Le mot de passe actuel est incorrect.");
        }

        // Hacher le nouveau mot de passe
        $nouveauHash = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);

        $stmt = $connexion->prepare(
            "UPDATE utilisateur SET Mot_de_passe = ? WHERE id_U = ?"
        );

        $stmt->bind_param("si", $nouveauHash, $id_U);

        if ($stmt->execute()) {

            header("Location: Dispatch.php?message=password_updated");
            exit();

        } else {
            die("Erreur lors de la modification du mot de passe.");
        }
    }
}


?>


<?php
// session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["id_U"])) {
    header("Location: ../Authentification/connexion.php");
    exit();
}

// Vérifier sa fonction
if ($_SESSION["Fonction"] !== "Chargee sinistre") {
    session_destroy();
    header("Location: ../Authentification/connexion.php");
    exit();
}


// Connexion à la base de données
$serveur = "localhost";
$utilisateur = "root";
$mot_de_passe = "root";
$base = "mci_mada";

$connexion = new mysqli(
    $serveur,
    $utilisateur,
    $mot_de_passe,
    $base
);

if ($connexion->connect_error) {
    die("Erreur de connexion : " . $connexion->connect_error);
}

$connexion->set_charset("utf8mb4");
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">

	<!-- Boxicons -->
	<link rel='stylesheet' href='../../boxicons/specimen_files/css/boxicons.min.css' >
    <link rel="stylesheet" href="../../Include/css2.css">
	<!-- My CSS -->
	<link rel="stylesheet" href="../../Include/style.css">
    <link rel="stylesheet" href="chargee_sinistre.css">
	

	<title>MCI Care | Mada</title>
</head>
<body>


	<!-- SIDEBAR -->
	<section id="sidebar">
		

<a href="#" class="brand">
    <img
        src="../../img/logo.png"
        class="brand-logo"
        alt="Logo MCI Care"
    >

    <div class="brand-collaboration">
        <img
            src="../../img/Esprit d’équipe et collaboration.png"
            alt="Esprit d’équipe et collaboration"
            class="collaboration-img"
        >
    </div>
</a>
<style>
:root {
    --mci-blue: #0879bd;
    --mci-dark: #07538a;
    --mci-cyan: #25c3eb;
    --mci-green: #12a879;
    --mci-red: #dc3545;
    --mci-text: #183451;
    --mci-muted: #8492a5;
    --mci-border: #e5ebf2;
    --mci-bg: #f5f8fc;
}

/* =================================
   PAGE PRINCIPALE
================================= */

#content main.dashboard {
    padding: 25px 28px 90px;
    min-height: calc(100vh - 70px);
    box-sizing: border-box;
}

.page-heading {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 25px;
}

.heading-icon {
    width: 54px;
    height: 54px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 28px;
    border-radius: 14px;
    background: linear-gradient(135deg, #0878bd, #25c3eb);
    box-shadow: 0 5px 12px #25c3eb35;
}

.page-heading h1 {
    margin: 0 0 7px;
    color: var(--mci-text);
    font-size: 25px;
    font-weight: 750;
}

.breadcrumb {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 13px;
    color: #8191a5;
}

.breadcrumb b {
    color: #0c9fca;
}

/* =================================
   CARTES DES TROIS CATÉGORIES
================================= */

.category-cards {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}


.category-card {
    --accent: #1d4ed8;
    --soft: #dbeafe;

    position: relative;
    display: flex;
    align-items: center;
    gap: 13px;
    width: 100%;
    min-width: 0;
    padding: 16px;
    border: 1px solid #dce6f0;
    border-left: 4px solid var(--accent);
    border-radius: 16px;
    background: linear-gradient(135deg, #fff, var(--soft));
    cursor: pointer;
    text-align: left;
    box-shadow: 0 4px 14px #0f172a08;
    transition: .25s;
}
.category-card img{
    width: 50px;
}

.category-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 24px #0f172a12;
}

.category-card.active {
    outline: 2px solid var(--accent);
    box-shadow: 0 7px 20px #0f172a12;
}

.category-card.rd {
    --accent: #047857;
    --soft: #d1fae5;
}

.category-card.urgent {
    --accent: #b91c1c;
    --soft: #fee2e2;
}

.cat-icon {
    width: 53px;
    height: 53px;
    flex: 0 0 53px;
    display: grid;
    place-items: center;
    background: #ffffffdf;
    border-radius: 13px;
    color: var(--accent);
    font-size: 28px;
}

.cat-copy {
    display: flex;
    flex-direction: column;
    gap: 5px;
    min-width: 0;
}

.cat-copy small {
    color: var(--accent);
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .7px;
}

.cat-copy strong {
    color: #1e293b;
    font-size: 17px;
}

.cat-count {
    margin-left: auto;
    min-width: 28px;
    height: 28px;
    padding: 0 6px;
    display: grid;
    place-items: center;
    background: white;
    color: var(--accent);
    border-radius: 30px;
    font-size: 12px;
    font-weight: 800;
}

/* =================================
   PANNEAUX
================================= */

.panel {
    margin-top: 18px;
    overflow: hidden;
    background: white;
    border: 1px solid var(--mci-border);
    border-radius: 16px;
    box-shadow: 0 5px 20px #16345108;
}

.panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    padding: 20px 22px;
    border-bottom: 1px solid #edf1f6;
    flex-wrap: wrap;
}

.panel-title {
    display: flex;
    align-items: center;
    gap: 11px;
}

.panel-title .title-icon {
    width: 40px;
    height: 40px;
    display: grid;
    place-items: center;
    color: var(--mci-blue);
    background: #e8f4fc;
    border-radius: 11px;
    font-size: 22px;
}

.panel-title h2 {
    margin: 0;
    color: var(--mci-text);
    font-size: 17px;
}

.panel-title p {
    margin: 4px 0 0;
    color: var(--mci-muted);
    font-size: 12px;
}

/* =================================
   BOUTONS
================================= */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 10px 14px;
    border: none;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.btn:hover {
    transform: translateY(-2px);
}

.btn-primary {
    background: linear-gradient(135deg, #0879bd, #159bd0);
    color: white;
    box-shadow: 0 4px 10px #0879bd25;
}

.btn-green {
    color: #087d52;
    background: #e5f7ef;
    border: 1px solid #c7efdc;
}

.btn-red {
    color: #c62828;
    background: #fff0f0;
    border: 1px solid #ffd6d6;
}

.btn-light {
    color: #475569;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
}

.btn-small {
    padding: 7px 9px;
    font-size: 12px;
}

/* =================================
   RECHERCHE
================================= */

.toolbar {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 16px 22px;
    flex-wrap: wrap;
}

.search-box {
    position: relative;
    flex: 1 1 220px;
    max-width: 350px;
}

.search-box i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #91a0b2;
    font-size: 19px;
}

.search-box input,
.filter-date {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 12px 11px 38px;
    border: 1px solid #dce5ef;
    border-radius: 9px;
    outline: none;
    font-size: 13px;
}

.filter-date {
    width: auto;
    min-width: 160px;
    padding-left: 12px;
}

.search-box input:focus,
.filter-date:focus {
    border-color: var(--mci-blue);
    box-shadow: 0 0 0 3px #0879bd14;
}

/* =================================
   TABLEAUX
================================= */

.table-wrap {
    width: 100%;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

thead {
    background: #f6f9fc;
}

th {
    padding: 14px;
    text-align: left;
    color: #64748b;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .4px;
    white-space: nowrap;
}

td {
    padding: 14px;
    border-top: 1px solid #edf1f5;
    color: #334155;
    font-size: 13px;
    vertical-align: middle;
}

tbody tr:hover {
    background: #f9fcff;
}

.cell-main {
    color: #173b5c;
    font-weight: 750;
}

.cell-sub {
    display: block;
    margin-top: 4px;
    color: #8a98a9;
    font-size: 11px;
}

.status-pill {
    display: inline-flex;
    padding: 5px 9px;
    border-radius: 20px;
    background: #e8f4fc;
    color: #0879bd;
    font-size: 11px;
    font-weight: 800;
}

.sent-pill {
    background: #e6f7ef;
    color: #087d52;
}

.pending-pill {
    background: #fff6df;
    color: #9a6700;
}

.action-group {
    display: flex;
    align-items: center;
    gap: 6px;
}

.icon-btn {
    width: 33px;
    height: 33px;
    display: grid;
    place-items: center;
    border: 1px solid #e3eaf1;
    border-radius: 8px;
    background: white;
    color: #64748b;
    cursor: pointer;
    font-size: 18px;
}

.icon-btn:hover {
    color: var(--mci-blue);
    background: #edf6fd;
}

.icon-btn.delete:hover {
    color: #c62828;
    background: #fff0f0;
}

.empty-state {
    padding: 42px 15px;
    text-align: center;
    color: #8a98a9;
}

.empty-state i {
    font-size: 40px;
    color: #b7c7d8;
}

.empty-state strong {
    display: block;
    margin: 8px 0 4px;
    color: #526579;
}

.pagination-info {
    padding: 13px 22px;
    color: #8191a5;
    font-size: 12px;
    border-top: 1px solid #edf1f5;
}

/* =================================
   MODALES
================================= */

.modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 100000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 18px;
    background: #10233880;
    overflow-y: auto;
  
}

.modal-backdrop.show {
    display: flex;
}

.modal {
    width: min(760px, 100%);
    max-height: calc(100vh - 36px);
    overflow: auto;
    background: white;
    border-radius: 17px;
    box-shadow: 0 25px 70px #0003;
}

.modal.wide {
    width: min(1150px, 100%);
}

.modal-head {
    position: sticky;
    top: 0;
    z-index: 2;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 22px;
    background: white;
    border-bottom: 1px solid #edf1f5;
}

.modal-head h3 {
    margin: 0;
    color: var(--mci-text);
    font-size: 18px;
}

.modal-close {
    width: 35px;
    height: 35px;
    border: none;
    border-radius: 9px;
    background: #f1f5f9;
    color: #64748b;
    font-size: 22px;
    cursor: pointer;
}

.modal-body {
    padding: 21px 22px;
    /* width: 100%; */
}

.modal-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    padding: 15px 22px;
    border-top: 1px solid #edf1f5;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2,minmax(0,1fr));
    gap: 15px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.field.full {
    grid-column: 1/-1;
}

.field label {
    color: #526579;
    font-size: 12px;
    font-weight: 750;
}

.required {
    color: #dc3545;
}

.field input,
.field select,
.field textarea {
    width: 100%;
    box-sizing: border-box;
    padding: 11px 12px;
    border: 1px solid #dce5ef;
    border-radius: 9px;
    outline: none;
    font-size: 13px;
    color: #243b53;
    background: white;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
    border-color: var(--mci-blue);
    box-shadow: 0 0 0 3px #0879bd14;
}

.field input:disabled {
    background: #f1f5f9;
    color: #748397;
}

.field textarea {
    min-height: 75px;
    resize: vertical;
}

.field-hint {
    color: #8a98a9;
    font-size: 11px;
}

.wizard-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    margin-bottom: 17px;
    background: #f3f8fc;
    border-radius: 11px;
}

.step-counter {
    color: #526579;
    font-size: 12px;
    font-weight: 700;
}

.step-counter strong {
    color: var(--mci-blue);
    font-size: 17px;
}

.fixed-summary {
    display: none;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 10px;
    margin-bottom: 17px;
}

.summary-chip {
    padding: 10px 12px;
    border: 1px solid #e4edf5;
    border-radius: 10px;
    background: #fbfdff;
    min-width: 0;
}

.summary-chip small {
    display: block;
    margin-bottom: 4px;
    color: #8a98a9;
    font-size: 10px;
}

.summary-chip strong {
    display: block;
    color: #26445f;
    font-size: 12px;
    overflow-wrap: anywhere;
}

.details-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-bottom: 16px;
}

/* Toast */
.toast-area {
    position: fixed;
    top: 22px;
    right: 22px;
    z-index: 110000;
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.toast {
    max-width: 360px;
    padding: 12px 16px;
    border-radius: 10px;
    background: #173b5c;
    color: white;
    box-shadow: 0 8px 25px #0002;
    font-size: 13px;
}

.toast.success {background:#087d52}
.toast.error {background:#b42332}


@media(max-width:900px) {
    #content main.dashboard {padding:18px 15px 90px}
    .category-cards {gap:10px}
    .category-card {padding:11px;gap:8px}
    .cat-copy strong {font-size:14px}
}

@media(max-width:650px) {
    .category-cards {grid-template-columns:1fr}
    .form-grid {grid-template-columns:1fr}
    .field.full {grid-column:auto}
    .fixed-summary {grid-template-columns:1fr}
    .panel-head {padding:15px}
    .toolbar {padding:13px}
    .mci-footer-content {justify-content:center}
    .mci-footer {padding:10px}
}

/* ========================================
   IDENTITE VISUELLE - SIDEBAR MCI CARE
   Identique à Sinistres TP.html
======================================== */

#sidebar .brand {
    width: 98%;
    height: 115px;
    min-height: 115px;
    padding: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border-radius: 14px;
    box-sizing: border-box;
    overflow: hidden;

    background: linear-gradient(
        135deg,
        #ffffff 0%,
        #f0f7ff 100%
    );

    border-bottom: 1px solid rgba(60, 145, 230, 0.15);
}

/* Logo à gauche */
#sidebar .brand .brand-logo {
    display: block;
    flex: 0 0 58px;
    width: 58px;
    height: 58px;
    object-fit: contain;
    margin: 0;
    transition: transform 0.3s ease;
}

/* Espace de collaboration à droite */
#sidebar .brand .brand-collaboration {
    position: relative;
    flex: 1 1 auto;
    min-width: 0;
    height: 91px;

    display: flex;
    align-items: center;
    justify-content: center;

    overflow: hidden;
    border-radius: 14px;
    padding: 5px;

    background: linear-gradient(
        145deg,
        #e8f3ff,
        #ffffff 55%,
        #d9ecff
    );

    border: 1px solid rgba(60, 145, 230, 0.25);

    box-shadow:
        0 4px 12px rgba(35, 94, 160, 0.10),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);

    transition: all 0.3s ease;
}

/* Image de collaboration */
#sidebar .brand .collaboration-img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;

    margin: 0;
    border-radius: 9px;

    transition: transform 0.35s ease;
}

/* Effets au survol */
#sidebar .brand:hover .brand-logo {
    transform: scale(1.06);
}

#sidebar .brand:hover .brand-collaboration {
    border-color: #3c91e6;

    box-shadow:
        0 6px 18px rgba(60, 145, 230, 0.18),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
}

#sidebar .brand:hover .collaboration-img {
    transform: scale(1.04);
}

/* Sidebar réduite */
#sidebar.hide .brand {
    width: 60px;
    min-height: 70px;
    height: 70px;
    justify-content: center;
}

#sidebar.hide .brand .brand-logo {
    flex: 0 0 42px;
    width: 42px;
    height: 42px;
}

#sidebar.hide .brand .brand-collaboration {
    display: none;
}

/* Accessibilité */
@media (prefers-reduced-motion: reduce) {
    #sidebar .brand *,
    #sidebar .brand *::before,
    #sidebar .brand *::after {
        transition: none !important;
    }
}
</style>
<style>
	
/* ========================================
   IDENTITE VISUELLE - SIDEBAR MCI CARE
======================================== */

#sidebar .brand {
    width: 98%;

    height: 115px;
    min-height: 115px;
    padding: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
border-radius: 14px;
    box-sizing: border-box;
    overflow: hidden;
    background: linear-gradient(
        135deg,
        #ffffff 0%,
        #f0f7ff 100%
    );

    border-bottom: 1px solid rgba(60, 145, 230, 0.15);
}

/* Logo à gauche */
#sidebar .brand .brand-logo {
    display: block;
    flex: 0 0 58px;
    width: 58px;
    height: 58px;
    object-fit: contain;
    margin: 0;
    transition: transform 0.3s ease;
}

/* Espace de collaboration à droite */
#sidebar .brand .brand-collaboration {
    position: relative;
    flex: 1 1 auto;
    min-width: 0;
    height: 91px;

    display: flex;
    align-items: center;
    justify-content: center;

    overflow: hidden;
    border-radius: 14px;
    padding: 5px;

    background: linear-gradient(
        145deg,
        #e8f3ff,
        #ffffff 55%,
        #d9ecff
    );

    border: 1px solid rgba(60, 145, 230, 0.25);

    box-shadow:
        0 4px 12px rgba(35, 94, 160, 0.10),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);

    transition: all 0.3s ease;
}

/* Image : utilise tout l'espace disponible */
#sidebar .brand .collaboration-img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;

    margin: 0;
    border-radius: 9px;

    transition: transform 0.35s ease;
}

/* Effet au survol */
#sidebar .brand:hover .brand-logo {
    transform: scale(1.06);
}

#sidebar .brand:hover .brand-collaboration {
    border-color: #3c91e6;

    box-shadow:
        0 6px 18px rgba(60, 145, 230, 0.18),
        inset 0 1px 0 rgba(255, 255, 255, 0.9);
}

#sidebar .brand:hover .collaboration-img {
    transform: scale(1.04);
}

/* Sidebar réduite */
#sidebar.hide .brand {
    width: 60px;
    min-height: 70px;
    height: 70px;
    /* padding: 8px 5px; */
    justify-content: center;
}

#sidebar.hide .brand .brand-logo {
    flex: 0 0 42px;
    width: 42px;
    height: 42px;
}

#sidebar.hide .brand .brand-collaboration {
    display: none;
}

/* Respect des préférences d'accessibilité */
@media (prefers-reduced-motion: reduce) {
    #sidebar .brand *,
    #sidebar .brand *::before,
    #sidebar .brand *::after {
        transition: none !important;
    }
}

</style>

		<ul class="side-menu top">
			
			
<li class="sla-menu active">
    <a href="#" class="sla-toggle">
        <i class="bx bx-briefcase"></i>
        <span class="text">Espace de Travail</span>
        <!-- <i class="bx bx-chevron-down sla-arrow"></i> -->
    </a>

    <ul class="sla-options">
        <li class="active">
            <a href="Production_carte.html" data-value="reception" title="Suivis dossiers reçus">
               <!-- <i class="bx bx-git-branch" s></i> -->
               <i class="bx bx-folder-open" style="color: #2563eb;"></i>
                <span>Suivis dossiers reçus</span>
            </a>
        </li>
        <li >
            <a href="#" data-value="medecin-conseil" title="Dossier à valider"   style="color: black;">
                <i class="bx bx-check-circle"></i>
                <span>Dossier à valider</span>
            </a>
        </li>
        <!-- <li>
            <a href="#" data-value="charge-sinistre" title="Communiquer" style="color: black;">
                <i class="bx bx-envelope"></i>
                <span>Communiquer</span>
            </a>
        </li> -->
        <li>
            <a href="Renouvellement-resiliation.html" data-value="sinistre" title="Renouvellement/Résiliation Contrat" style="color: black;">
                <i class="bx bx-x-circle"></i>
                <span>Annulation</span>
            </a>
        </li>
        <li>
            <a href="Autre.html" data-value="prod" title="Autres Tâche(s)"style="color: black;">
                <i class="bx bx-grid"></i>
                <span>Autres</span>
            </a>
        </li>
      
    </ul>
</li>


<style>
	
/* ===== MENU SLA ===== */
#sidebar .sla-menu {
    position: relative;
}

/* Élément principal */
/* #sidebar .sla-toggle {
    display: flex;
    align-items: center;
    gap: 12px;
    cursor: pointer;
} */

#sidebar .sla-toggle .text {
    flex: 1;
    min-width: 0;
    white-space: nowrap;
}

#sidebar .sla-arrow {
    font-size: 18px;
    transition: transform 0.25s ease;
}

/* Rotation de la flèche */
#sidebar .sla-menu.open .sla-arrow {
    transform: rotate(180deg);
}

/* Liste déroulante */
#sidebar .sla-options {
    display: none;
    list-style: none;
    margin: 8px 10px 10px 42px;
    padding: 6px;
    background: var(--light);
    border: 1px solid rgba(128, 128, 128, 0.16);
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
    animation: slaFadeIn 0.2s ease;
}

/* Ouverture du menu */
#sidebar .sla-menu.open .sla-options {
    display: block;
}

/* Options */
#sidebar .sla-options li {
    margin: 2px 0;
}

#sidebar .sla-options li a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 8px;
    color: var(--dark);
    font-family: var(--lato);
    font-size: 13px;
    font-weight: 500;
    text-decoration: none;
    transition:
        background 0.2s ease,
        color 0.2s ease,
        transform 0.2s ease;
        
}

/* Icônes des options */
#sidebar .sla-options li a i {
    font-size: 17px;
    min-width: 18px;
    color: #64748b;
    transition: color 0.2s ease;
}

/* Survol */
#sidebar .sla-options li a:hover {
    background: rgba(59, 130, 246, 0.10);
    color: #2563eb;
    transform: translateX(3px);
}

#sidebar .sla-options li a:hover i {
    color: #2563eb;
}

/* Option sélectionnée */
#sidebar .sla-options li a.active {
    background: rgba(59, 130, 246, 0.12);
    color: #2563eb;
    font-weight: 700;
}

#sidebar .sla-options li a.active i {
    color: #2563eb;
}

/* Animation */
@keyframes slaFadeIn {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Sidebar réduite */
#sidebar.hide .sla-menu {
    position: relative;
}

/* Icône SLA cliquable */
#sidebar.hide .sla-menu > .sla-toggle {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    cursor: pointer;
}

/* Masquer uniquement le texte du menu */
#sidebar.hide .sla-menu > .sla-toggle .text,
#sidebar.hide .sla-menu > .sla-toggle .sla-arrow {
    display: none;
}

/* Icône principale */
#sidebar.hide .sla-menu > .sla-toggle > i {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
    min-width: 24px;
}

/* Panneau flottant fermé par défaut */
#sidebar.hide .sla-menu > .sla-options {
    display: none;
    position: fixed;

    /* Position calculée par JavaScript */
    top: 100px;
    left: 85px;

    width: 355px;
    max-width: calc(100vw - 100px);
    max-height: calc(100vh - 30px);
    overflow-x: hidden;
    overflow-y: auto;
    box-sizing: border-box;

    margin: 0;
    padding: 8px;
    list-style: none;

    background: var(--light, #ffffff);
    border: 1px solid rgba(128, 128, 128, 0.18);
    border-radius: 12px;
    box-shadow: 0 12px 32px rgba(0, 0, 0, 0.16);

    z-index: 99999;
    animation: slaFadeIn 0.2s ease;
}

/* Affichage lorsque l'on clique sur l'icône */
#sidebar.hide .sla-menu.open > .sla-options {
    display: block;
}

/* Options lisibles */
#sidebar.hide .sla-options li {
    display: block;
    margin: 2px 0;
}

#sidebar.hide .sla-options li a {
    display: flex;
    align-items: center;
    gap: 10px;

    width: 100%;
    min-height: 42px;
    box-sizing: border-box;
    padding: 10px 12px;

    white-space: normal;
    overflow-wrap: anywhere;

    color: var(--dark, #263445);
    border-radius: 8px;
    text-decoration: none;
}

/* Icônes des options toujours visibles */
#sidebar.hide .sla-options li a i {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    min-width: 20px;
    font-size: 18px;
}

/* Texte des options */
#sidebar.hide .sla-options li a span {
    display: inline;
    white-space: normal;
}

/* Hover */
#sidebar.hide .sla-options li a:hover {
    background: rgba(59, 130, 246, 0.10);
    color: #2563eb;
}

/* Option sélectionnée */
#sidebar.hide .sla-options li a.active {
    background: rgba(59, 130, 246, 0.12);
    color: #2563eb;
    font-weight: 700;
}


    .options-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    width: 40px;
    height: 40px;

    border: 1px solid transparent;
    border-radius: 12px;

    background: transparent;
    color: #64748b;

    font-size: 24px;
    cursor: pointer;

    transition: all 0.25s ease;
}

/* Survol */
.options-btn:hover {
    background: #eaf2fc;
    color: #3c91e6;
    border-color: #d5e6fa;
    box-shadow: 0 4px 12px rgba(60, 145, 230, 0.12);
    transform: translateY(-2px);
}

/* Clic */
.options-btn:active {
    transform: scale(0.94);
}

/* Accessibilité clavier */
.options-btn:focus-visible {
    outline: 2px solid #3c91e6;
    outline-offset: 3px;
}

</style>

</style>
<script>
	


document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.querySelector("#sidebar");
    const slaMenu = sidebar?.querySelector(".sla-menu");
    const slaToggle = slaMenu?.querySelector(".sla-toggle");
    const slaOptions = slaMenu?.querySelector(".sla-options");

    if (!sidebar || !slaMenu || !slaToggle || !slaOptions) return;

    slaToggle.setAttribute("role", "button");
    slaToggle.setAttribute("tabindex", "0");
    slaToggle.setAttribute("aria-expanded", "false");

    // Positionner le panneau selon la position réelle de l'icône
    function positionSlaOptions() {
        if (!sidebar.classList.contains("hide")) return;
        if (!slaMenu.classList.contains("open")) return;

        const iconRect = slaToggle.getBoundingClientRect();
        const panelWidth = slaOptions.offsetWidth;
        const panelHeight = slaOptions.offsetHeight;

        const gap = 10;
        const margin = 12;

        // À droite de la sidebar
        let left = sidebar.getBoundingClientRect().right + gap;

        // Empêcher le panneau de dépasser à droite
        if (left + panelWidth > window.innerWidth - margin) {
            left = window.innerWidth - panelWidth - margin;
        }

        // Aligner le haut du panneau avec l'icône
        let top = iconRect.top;

        // Garder le panneau entièrement visible verticalement
        if (top + panelHeight > window.innerHeight - margin) {
            top = window.innerHeight - panelHeight - margin;
        }

        top = Math.max(margin, top);

        slaOptions.style.left = `${Math.max(margin, left)}px`;
        slaOptions.style.top = `${top}px`;
    }

    function closeSlaMenu() {
        slaMenu.classList.remove("open");
        slaToggle.setAttribute("aria-expanded", "false");
    }

    function toggleSlaMenu() {
        const isOpening = !slaMenu.classList.contains("open");

        // Fermer les autres menus SLA éventuels
        document.querySelectorAll("#sidebar .sla-menu.open")
            .forEach(function (menu) {
                menu.classList.remove("open");
                menu.querySelector(".sla-toggle")
                    ?.setAttribute("aria-expanded", "false");
            });

        if (isOpening) {
            slaMenu.classList.add("open");
            slaToggle.setAttribute("aria-expanded", "true");

            // Mesurer le panneau une fois affiché
            requestAnimationFrame(positionSlaOptions);
        }
    }

    // Clic sur l'icône SLA
    slaToggle.addEventListener("click", function (event) {
        event.preventDefault();
        event.stopPropagation();
        toggleSlaMenu();
    });

    // Accessibilité clavier
    slaToggle.addEventListener("keydown", function (event) {
        if (event.key === "Enter" || event.key === " ") {
            event.preventDefault();
            toggleSlaMenu();
        }

        if (event.key === "Escape") {
            closeSlaMenu();
        }
    });

    // Sélection d'un service
   
slaOptions.querySelectorAll("a[data-value]")
    .forEach(function (option) {

        option.addEventListener("click", function (event) {

            const href = this.getAttribute("href");

            // Si le lien mène vers une vraie page,
            // laisser le navigateur effectuer la navigation.
            if (href && href !== "#") {
                return;
            }

            // Pour les options sans navigation
            event.preventDefault();
            event.stopPropagation();

            slaOptions.querySelectorAll("a[data-value]")
                .forEach(function (item) {
                    item.classList.remove("active");
                });

            this.classList.add("active");

            const selectedValue = this.dataset.value;

            console.log("Option sélectionnée :", selectedValue);

            closeSlaMenu();
        });
    });

    // Fermer en cliquant en dehors
    document.addEventListener("click", function (event) {
        if (!slaMenu.contains(event.target)) {
            closeSlaMenu();
        }
    });

    // Repositionner si la fenêtre change de taille
    window.addEventListener("resize", positionSlaOptions);

    // Repositionner pendant le défilement
    window.addEventListener("scroll", positionSlaOptions, true);

    // Fermer le panneau lorsque la sidebar est rouverte
    const observer = new MutationObserver(function () {
        if (!sidebar.classList.contains("hide")) {
            closeSlaMenu();
        } else if (slaMenu.classList.contains("open")) {
            requestAnimationFrame(positionSlaOptions);
        }
    });

    observer.observe(sidebar, {
        attributes: true,
        attributeFilter: ["class"]
    });
});


</script>
			<li>
				<a href="#">
				<i class="bx bx-folder"></i>
					<span class="text">Dossier à Problème</span>
				</a>
			</li>

            <li>
				<a href="#">
				<i class="bx bx-trending-up"></i>
					<span class="text">Mon SLA</span>
				</a>
			</li>

            <li>
				<a href="#">
				<i class="bx bx-stopwatch"></i>
					<span class="text">SLA de mon équipe</span>
				</a>
			</li>
			<li>
				<a href="#">
					<i class="bx bx-history"></i>
					<span class="text">Historiques</span>
				</a>
			</li>
			<!-- <li>
				<a href="#">
					<i class='bx bxs-group' ></i>
					<span class="text">Team</span>
				</a>
			</li> -->
		</ul>
		
	</section>
	<!-- SIDEBAR -->



	<!-- CONTENT -->
	<section id="content">
		<!-- NAVBAR -->
		<nav>
			<i class="bx bx-menu"></i>
			
			<a href="#" class="nav-link"><h3>Chargé(e) Sinistre</h3></a>
			<form action="#">
				<div class="form-input">
					<!-- <input type="search" placeholder="Search...">
					<button type="submit" class="search-btn"><i class='bx bx-search' ></i></button> -->
				</div>
			</form>
			<!-- <input type="checkbox" id="switch-mode" hidden>
			<label for="switch-mode" class="switch-mode"></label> -->
			
			<a href="#" class="profile">
				<img src="../../img/avatar.jpg">
			</a>
		  <?php
// Récupérer le nom de l'utilisateur connecté
$id_U = (int) $_SESSION['id_U'];

$sqlUtilisateur = "SELECT Username
                   FROM utilisateur
                   WHERE id_U = ?";

$stmtUtilisateur = $connexion->prepare($sqlUtilisateur);
$stmtUtilisateur->bind_param("i", $id_U);
$stmtUtilisateur->execute();

$resultatUtilisateur = $stmtUtilisateur->get_result();
$utilisateurConnecte = $resultatUtilisateur->fetch_assoc();

$nomUtilisateur = $utilisateurConnecte
    ? $utilisateurConnecte['Username']
    : 'Utilisateur';
?>
        <label>
    <?php echo htmlspecialchars($nomUtilisateur, ENT_QUOTES, 'UTF-8'); ?>
</label>
			<i class="bx bx-wifi" style="color: #22c55e;"></i>
			<a href="#" class="notification">
				<i class='bx bxs-bell' ></i>
				<span class="num">8</span>
			</a>
			

  <!-- deconnexion -->
       <div class="user-options-container">

    <button type="button"
            class="options-btn"
            id="optionsBtn"
            title="Plus d'options">
        <i class="bx bx-dots-horizontal-rounded"></i>
    </button>

    <div class="options-dropdown" id="optionsDropdown">

        <button type="button" onclick="openModal('usernameModal')">
            <i class="bx bx-user"></i>
            Changer le nom d'utilisateur
        </button>

        <button type="button" onclick="openModal('passwordModal')">
            <i class="bx bx-lock-alt"></i>
            Changer le mot de passe
        </button>

        <div class="dropdown-divider"></div>

        <form method="POST" action="Dispatch.php">
            <input type="hidden" name="action_compte" value="logout">

            <button type="submit" class="logout-option">
                <i class="bx bx-log-out"></i>
                Déconnexion
            </button>
        </form>

    </div>

</div>
<style>
	
/* Bouton options */
.options-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    width: 40px;
    height: 40px;

    border: 1px solid transparent;
    border-radius: 12px;

    background: transparent;
    color: #64748b;

    font-size: 24px;
    cursor: pointer;

    transition: all 0.25s ease;
}

/* Survol */
.options-btn:hover {
    background: #eaf2fc;
    color: #3c91e6;
    border-color: #d5e6fa;
    box-shadow: 0 4px 12px rgba(60, 145, 230, 0.12);
    transform: translateY(-2px);
}

/* Clic */
.options-btn:active {
    transform: scale(0.94);
}

/* Accessibilité clavier */
.options-btn:focus-visible {
    outline: 2px solid #3c91e6;
    outline-offset: 3px;
}

</style>

		</nav>
		<!-- NAVBAR -->

		<!-- MAIN -->
	 <main class="dashboard">

        <!-- TITRE -->
        <div class="page-heading">
            <span class="heading-icon">
                <i class="bx bx-folder-open"></i>
            </span>
            <div>
                <h1>Dossiers reçus</h1>
                <div class="breadcrumb">
                    Chargé(e) Sinistre
                    <i class="bx bx-chevron-right"></i>
                    <b>Gestion des factures</b>
                </div>
            </div>
        </div>

        <!-- TROIS CATÉGORIES -->
        <div class="category-cards" id="categoryCards">

            <button class="category-card tp active"
                    data-status="TP" type="button">
                <span class="cat-icon"><img src="../../img/TP.jpg" alt=""></span>
                <span class="cat-copy">
                    <small>INSERTION TP</small>
                    <strong>Tiers Payant</strong>
                </span>
                <span class="cat-count" id="countTP">0</span>
            </button>

            <button class="category-card rd"
                    data-status="RD" type="button">
                <span class="cat-icon"><img src="../../img/RD.jpg" alt=""></span>
                <span class="cat-copy">
                    <small>INSERTION RD</small>
                    <strong>Remboursement Direct</strong>
                </span>
                <span class="cat-count" id="countRD">0</span>
            </button>

            <button class="category-card urgent"
                    data-status="URGENT" type="button">
                <span class="cat-icon"><img src="../../img/URGENT.png"></span>
                <span class="cat-copy">
                    <small>INSERTION URGENT</small>
                    <strong>Urgent</strong>
                </span>
                <span class="cat-count" id="countURGENT">0</span>
            </button>

        </div>

        <!-- TABLEAU RÉCAPITULATIF -->
        <section class="panel">

            <div class="panel-head">
                <div class="panel-title">
                  <span class="title-icon">
                        <img
                            id="tableCategoryImage"
                            src="../../img/TP.jpg"
                            alt="Tiers Payant"
                        >
                    </span>
                    <style>
                        .panel-title .title-icon {
                        width: 54px;
                        height: 54px;
                        flex: 0 0 54px;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        background: #e8f4fc;
                        border-radius: 11px;
                    }

                    .panel-title .title-icon img {
                        width: 50px;
                        height: 50px;
                        object-fit: contain;
                    }
                    </style>
                    <div>
                        <h2 id="tableTitle">Dossiers – Tiers Payant</h2>
                        <!-- <p>Une ligne par combinaison Numéro TP et prestataire</p> -->
                    </div>
                </div>

                <button class="btn btn-primary" id="newFileBtn">
                    <i class="bx bx-plus"></i>
                    Nouvelle insertion
                </button>
            </div>

            <div class="toolbar">
                <div class="search-box">
                    <i class="bx bx-search"></i>
                    <input type="search" id="searchInput"
                           placeholder="Rechercher N° TP ou prestataire...">
                </div>

                <input type="date" class="filter-date"
                       id="dateFilter" title="Date de réception">

                <button class="btn btn-light" id="resetFilters">
                    <i class="bx bx-refresh"></i>
                    Réinitialiser
                </button>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Numéro TP</th>
                            <th>Nom prestataire</th>
                            <th>Date réception</th>
                            <th>Total factures</th>
                            <th>Médecin conseil</th>
                            <th>Observation</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="summaryBody"></tbody>
                </table>
            </div>

            <div class="pagination-info" id="resultInfo">
                0 dossier
            </div>

        </section>

    </main>

 <footer class="mci-footer">
    <div class="mci-footer-line"></div>

    <div class="mci-footer-content">
        <span class="footer-copyright">
            <i class="bx bx-copyright"></i>
            <span id="footerYear"></span> MCI Care Madagascar
        </span>

        <span class="footer-author">
            Réalisé par
            <strong>
                <i class="bx bx-code-alt"></i>
                Lova Ramarokoto
            </strong>
        </span>
    </div>
</footer>

</section>

<!-- =================================
     MODAL INSERTION / MODIFICATION
================================= -->

<div class="modal-backdrop" id="entryModal" >

    <div class="modal">

        <div class="modal-head">
            <h3 id="entryTitle">Nouvelle insertion</h3>
            <button class="modal-close" data-close="entryModal"
                    type="button">&times;</button>
        </div>

        <div class="modal-body">

            <div class="wizard-top">
                <span class="step-counter">
                    Facture <strong id="stepNumber">1</strong>
                    <span id="stepOf"></span>
                </span>

                <span class="status-pill" id="wizardStatus">
                    Tiers Payant
                </span>
            </div>

            <div class="fixed-summary" id="fixedSummary"></div>

            <form id="invoiceForm">

    <!-- ==========================================
         CHAMPS TP ET URGENT
    =========================================== -->
    <div class="form-grid" id="standardFields">

        <div class="form-group">
         <label for="tpNumber">
    Numéro TP <span class="required">*</span>
</label>
            <input
                type="text"
                id="tpNumber"
                name="tpNumber"
                placeholder="Ex : TP6580"
                required
            >
        </div>

        <div class="form-group">
            <label for="providerName">Nom du prestataire</label>
            <input
                type="text"
                id="providerName"
                name="providerName"
                placeholder="Nom du prestataire"
                required
            >
        </div>

        <div class="form-group">
            <label for="companyName">Société</label>
            <input
                type="text"
                id="companyName"
                name="companyName"
                placeholder="Nom de la société"
                required
            >
        </div>

        <div class="form-group">
            <label for="invoiceNumber">Numéro de facture</label>
            <input
                type="text"
                id="invoiceNumber"
                name="invoiceNumber"
                placeholder="Ex : FAC-2026-001"
                required
            >
        </div>

        <div class="form-group">
            <label for="amount">Montant (Ar)</label>
            <input
                type="number"
                id="amount"
                name="amount"
                min="0"
                step="1"
                placeholder="Ex : 150000"
                required
            >
        </div>

        <div class="form-group">
            <label for="receivedDate">Date de réception</label>
            <input
                type="date"
                id="receivedDate"
                name="receivedDate"
                required
            >
        </div>

        <div class="form-group">
            <label for="invoiceCount">Nombre de factures</label>
            <input
                type="number"
                id="invoiceCount"
                name="invoiceCount"
                min="1"
                value="1"
                required
            >
        </div>

       <div class="form-group">
    <label for="doctor">
        Médecin conseil <span class="required">*</span>
    </label>

    <select id="doctor" name="doctor" required>
        <option value="">-- Sélectionner un médecin --</option>
        <option value="Dr Andry">Dr Andry</option>
        <option value="Dr Hery">Dr Hery</option>
        <option value="Dr Fara">Dr Fara</option>
        <option value="Dr Miora">Dr Miora</option>
        <option value="Dr Tahina">Dr Tahina</option>
        <option value="Dr Nantenaina">Dr Nantenaina</option>
    </select>
</div>

        <div class="form-group full-width">
            <label for="observation">Observation</label>
            <textarea
                id="observation"
                name="observation"
                rows="3"
                placeholder="Ajouter une observation..."
            ></textarea>
        </div>

    </div>


    <!-- ==========================================
         CHAMPS RD : REMBOURSEMENT
    =========================================== -->
    <div class="form-grid" id="rdFields" style="display:none;">

        <div class="form-group">
            <label for="rdRequestDate">Date de demande</label>
            <input
                type="date"
                id="rdRequestDate"
                name="rdRequestDate"
            >
        </div>

        <div class="form-group">
            <label for="rdRequestNumber">Numéro de demande</label>
            <input
                type="text"
                id="rdRequestNumber"
                name="rdRequestNumber"
                placeholder="Ex : RD6580"
            >
        </div>
        <div class="form-group">
    <label for="rdInvoiceNumber">
        Numéro de facture <span class="required">*</span>
    </label>
    <input
        type="text"
        id="rdInvoiceNumber"
        name="rdInvoiceNumber"
        placeholder="Ex : FAC-RD-001"
    >
</div>

        <div class="form-group">
            <label for="rdInsuredName">Nom de l'assuré principal</label>
            <input
                type="text"
                id="rdInsuredName"
                name="rdInsuredName"
                placeholder="Nom de l'assuré principal"
            >
        </div>

        <div class="form-group">
            <label for="rdCompanyName">Société</label>
            <input
                type="text"
                id="rdCompanyName"
                name="rdCompanyName"
                placeholder="Nom de la société"
            >
        </div>

        <div class="form-group">
            <label for="rdAmount">Montant (Ar)</label>
            <input
                type="number"
                id="rdAmount"
                name="rdAmount"
                min="0"
                step="1"
                placeholder="Ex : 150000"
            >
        </div>

        <div class="form-group">
            <label for="rdPatientNumber">Matricule du patient</label>
            <input
                type="text"
                id="rdPatientNumber"
                name="rdPatientNumber"
                placeholder="Matricule du patient"
            >
        </div>

        <div class="form-group">
            <label for="rdPieceCount">Nombre de pièces</label>
            <input
                type="number"
                id="rdPieceCount"
                name="rdPieceCount"
                min="1"
                placeholder="Ex : 3"
            >
        </div>

        <div class="form-group">
            <label for="rdPiece">Pièce</label>
            <input
                type="text"
                id="rdPiece"
                name="rdPiece"
                placeholder="Ex : Ordonnance, facture..."
            >
        </div>

        <div class="form-group">
            <label for="rdInsertionDate">Date d'insertion</label>
            <input
                type="date"
                id="rdInsertionDate"
                name="rdInsertionDate"
                disabled
            >
        </div>

      <div class="form-group">
    <label for="rdDoctor">
        Médecin conseil <span class="required">*</span>
    </label>

    <select id="rdDoctor" name="rdDoctor">
        <option value="">-- Sélectionner un médecin --</option>
        <option value="Dr Andry">Dr Andry</option>
        <option value="Dr Hery">Dr Hery</option>
        <option value="Dr Fara">Dr Fara</option>
        <option value="Dr Miora">Dr Miora</option>
        <option value="Dr Tahina">Dr Tahina</option>
        <option value="Dr Nantenaina">Dr Nantenaina</option>
    </select>
</div>

        <div class="form-group full-width">
            <label for="rdObservation">Observation</label>
            <textarea
                id="rdObservation"
                name="rdObservation"
                rows="3"
                placeholder="Ajouter une observation..."
            ></textarea>
        </div>

    </div>

</form>



        </div>

        <div class="modal-foot">

            <button class="btn btn-light" id="cancelEntry" type="button">
                <i class="bx bx-x"></i>
                Annuler
            </button>

            <div style="display:flex;gap:8px;flex-wrap:wrap">

              <button class="btn btn-green" id="nextInvoice" type="button">
    <i class="bx bx-plus"></i>
    Facture suivante
</button>

<button class="btn btn-primary" id="validateBatch" type="button">
    <i class="bx bx-check-circle"></i>
    Valider le dossier
</button>

            </div>

        </div>

    </div>

</div>

<!-- =================================
     MODAL DÉTAIL DES FACTURES
================================= -->

<div class="modal-backdrop" id="detailsModal">

    <div class="modal wide">

        <div class="modal-head">
            <h3 id="detailsTitle">Détail du dossier</h3>
            <button class="modal-close" data-close="detailsModal"
                    type="button">&times;</button>
        </div>

        <div class="modal-body">

            <div class="details-meta" id="detailsMeta"></div>

         
                <div class="details-toolbar">

                    <div class="search-modification">
                        <i class='bx bx-search'></i>
                        <input
                            type="search"
                            id="searchModification"
                            placeholder="Rechercher uniquement par société..."
                        >
                        <span class="search-label">SOCIÉTÉ</span>
                    </div>

                    <button class="btn btn-primary" id="addMissingInvoice">
                        <i class="bx bx-plus"></i>
                        Insérer une facture
                    </button>

                </div>

                <style>
                    

                </style>


            <div class="table-wrap">

                <table id="detailsBodyTable" style="min-width:1050px">

                    <thead>
                        <tr>
                            <th>Numéro TP</th>
                            <th>Nom prestataire</th>
                            <th>Société</th>
                            <th>Numéro facture</th>
                            <th>Date réception</th>
                            <th>Nombre facture</th>
                            <th>Médecin conseil</th>
                            <th>Observation</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody id="detailsBody"></tbody>

                </table>

            </div>

        </div>

        <div class="modal-foot">

            <button class="btn btn-light" id="backToSummary">
                <i class="bx bx-arrow-back"></i>
                Retour au récapitulatif
            </button>

            <button class="btn btn-green" id="sendFromDetails">
                <i class="bx bx-send"></i>
                Envoyer le dossier
            </button>

        </div>

    </div>

</div>


<!-- MENU FILTRE TYPE EXCEL -->
<div class="excel-filter-menu" id="excelFilterMenu">

    <div class="excel-filter-header">
        <strong id="excelFilterTitle">Filtrer la colonne</strong>

        <input
            type="search"
            id="excelFilterSearch"
            class="excel-filter-search"
            placeholder="Rechercher une valeur..."
        >
    </div>

    <div class="excel-filter-sort">
        <button type="button" id="excelSortAsc">
            <i class="bx bx-sort-a-z"></i>
            A à Z
        </button>

        <button type="button" id="excelSortDesc">
            <i class="bx bx-sort-z-a"></i>
            Z à A
        </button>
    </div>

    <div class="excel-filter-options" id="excelFilterOptions"></div>

    <div class="excel-filter-actions">
        <button type="button" class="excel-filter-clear" id="excelFilterClear">
            Effacer
        </button>

        <button type="button" class="excel-filter-apply" id="excelFilterApply">
            Appliquer
        </button>
    </div>

</div>
<div class="modal-backdrop" id="medicalModal">
    <div class="modal">
        <div class="modal-head">
            <h3 id="medicalTitle">Suivi médical de la facture</h3>
            <button class="modal-close" type="button" data-close="medicalModal">&times;</button>
        </div>

        <div class="modal-body">
            <div id="medicalInvoiceInfo" class="details-meta"></div>

            <div class="form-grid">
                <div class="field full">
                    <label for="medicalObservation">Observation médicale</label>
                    <textarea id="medicalObservation"
                        placeholder="Ajouter une observation médicale..."></textarea>
                </div>

                <div class="field full">
                    <label for="medicalAction">Action à effectuer</label>
                    <select id="medicalAction">
                        <option value="TRAITEMENT">En traitement</option>
                        <option value="EXCLUE">Montant exclus</option>
                        <option value="DIC">Demande d'information complémentaire (DIC)</option>
                        <option value="VALIDEE">Valider la facture</option>
                    </select>
                </div>

                <div class="field full" id="exclusionBlock" style="display:none;">
                    <label for="exclusionReason">Motif de l'exclusion <span class="required">*</span></label>
                    <textarea id="exclusionReason"
                        placeholder="Préciser le motif de l'exclusion..."></textarea>
                </div>

                <div class="field full" id="dicBlock" style="display:none;">
                    <label for="dicDestination">Destinataire de la DIC <span class="required">*</span></label>
                    <select id="dicDestination">
                        <option value="">Sélectionner le destinataire</option>
                        <option value="MEDICAL">Médical</option>
                        <option value="DIRECTEUR_MEDICAL">Directeur Médical</option>
                        <option value="GESTIONNAIRE_PORTEFEUILLE">Gestionnaire de portefeuille</option>
                    </select>
                </div>

                <div class="field full" id="dicExplanationBlock" style="display:none;">
                    <label for="dicExplanation">Explication de la DIC <span class="required">*</span></label>
                    <textarea id="dicExplanation"
                        placeholder="Expliquer les informations complémentaires demandées..."></textarea>
                </div>
            </div>
        </div>

        <div class="modal-foot">
            <button class="btn btn-light" type="button" data-close="medicalModal">
                Annuler
            </button>
            <button class="btn btn-primary" type="button" id="saveMedicalAction">
                <i class="bx bx-save"></i> Enregistrer
            </button>
        </div>
    </div>
</div>
<style>
    .success-message {
    background: #e8f8ef;
    color: #16834a;
    padding: 13px 18px;
    border-radius: 8px;
    margin: 15px 0;
    font-size: 13px;
}

        .btn-danger {
            background: #c62828;
            color: #fff;
            border: 1px solid #b71c1c;
        }
        .btn-danger:hover {
            background: #a91f1f;
        }
        .btn-small {
            padding: 7px 10px;
            font-size: 12px;
        }
</style>


<div class="toast-area" id="toastArea"></div>

<!-- =================================
     JAVASCRIPT
================================= -->


<script>
document.addEventListener('DOMContentLoaded', function () {

    'use strict';

    /* =====================================================
       CONFIGURATION GÉNÉRALE
    ===================================================== */

    const STORAGE_KEY = 'mci_reception_factures_v1';
    const ACTIVE_CATEGORY_KEY = 'mci_reception_active_category';

    const $ = id => document.getElementById(id);

    const statusNames = {
        TP: 'Tiers Payant',
        RD: 'Remboursement Direct',
        URGENT: 'Urgent'
    };

    const workflowNames = {
        A_TRAITER: 'À traiter',
        TRAITEMENT: 'En traitement',
        DIC: 'Suspendue – DIC',
        EXCLUE: 'Exclue',
        VALIDEE: 'Validée',
        TRANSMISE: 'Transmise'
    };

    const workflowClasses = {
        A_TRAITER: 'workflow-pending',
        TRAITEMENT: 'workflow-treatment',
        DIC: 'workflow-dic',
        EXCLUE: 'workflow-excluded',
        VALIDEE: 'workflow-validated',
        TRANSMISE: 'workflow-transmitted'
    };

    let records = loadRecords();

    let currentStatus =
        localStorage.getItem(ACTIVE_CATEGORY_KEY) || 'TP';

    if (!['TP', 'RD', 'URGENT'].includes(currentStatus)) {
        currentStatus = 'TP';
    }

    let batch = [];
    let batchStatus = 'TP';
    let batchFixed = null;

    let editingInvoiceId = null;
    let activeGroupId = null;
    let medicalInvoiceId = null;


    /* =====================================================
       OUTILS GÉNÉRAUX
    ===================================================== */

    function uid() {
        return 'invoice-' +
            Date.now().toString(36) +
            '-' +
            Math.random().toString(36).slice(2, 9);
    }

    function today() {
        const d = new Date();

        return [
            d.getFullYear(),
            String(d.getMonth() + 1).padStart(2, '0'),
            String(d.getDate()).padStart(2, '0')
        ].join('-');
    }

    function normalize(value) {
        return String(value ?? '').trim().toLowerCase();
    }

    function escapeHTML(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;'
        })[char]);
    }

    function money(value) {
        return Number(value || 0).toLocaleString('fr-FR') + ' Ar';
    }

    function formatDate(value) {
        if (!value) return '—';

        const parts = String(value).split('-');

        if (parts.length === 3) {
            return `${parts[2]}/${parts[1]}/${parts[0]}`;
        }

        return value;
    }

    function toast(message, type = 'success') {
        const area = $('toastArea');

        if (!area) {
            console.warn(message);
            return;
        }

        const element = document.createElement('div');

        element.className = 'toast ' + type;
        element.textContent = message;

        area.appendChild(element);

        setTimeout(() => element.remove(), 3500);
    }

    function showModal(id, zIndex) {
        const modal = $(id);

        if (!modal) return;

        modal.style.zIndex = zIndex;
        modal.classList.add('show');
    }

    function hideModal(id) {
        const modal = $(id);

        if (!modal) return;

        modal.classList.remove('show');
    }

    function isModalOpen(id) {
        return $(id)?.classList.contains('show') || false;
    }

    function workflowBadge(item) {
        const status = item.workflowStatus || 'A_TRAITER';

        return `
            <span class="workflow-status ${workflowClasses[status] || ''}">
                ${escapeHTML(workflowNames[status] || status)}
            </span>
        `;
    }


    /* =====================================================
       STOCKAGE LOCAL
    ===================================================== */

    function loadRecords() {
        try {
            const stored = JSON.parse(
                localStorage.getItem(STORAGE_KEY) || '[]'
            );

            if (!Array.isArray(stored)) return [];

            return stored.map(item => {

                /*
                 * Compatibilité avec les anciennes données.
                 * Ne jamais utiliser sentAt seul pour identifier
                 * une transmission Réception -> Médecin Conseil.
                 */
                const receptionSentAt =
                    item.receptionSentAt ||
                    item.sentToMedicalAt ||
                    null;

                const medicalSentAt =
                    item.medicalSentAt ||
                    null;

                let workflowStatus =
                    item.workflowStatus || 'A_TRAITER';

                /*
                 * Ancienne valeur TRANSMISE :
                 * elle ne doit pas verrouiller automatiquement
                 * une facture reçue par le Médecin Conseil.
                 */
                if (
                    workflowStatus === 'TRANSMISE' &&
                    receptionSentAt &&
                    !medicalSentAt
                ) {
                    workflowStatus = 'A_TRAITER';
                }

                return {
                    ...item,

                    receptionSentAt,
                    medicalSentAt,

                    workflowStatus,

                    medicalObservation:
                        item.medicalObservation || '',

                    excluded: !!item.excluded,
                    exclusionReason:
                        item.exclusionReason || '',

                    dicDestination:
                        item.dicDestination || '',

                    dicExplanation:
                        item.dicExplanation || '',

                    dicDate:
                        item.dicDate || null,

                    validatedAt:
                        item.validatedAt || null,

                    sentAt:
                        item.sentAt || null,

                    transmittedAt:
                        item.transmittedAt || null
                };
            });

        } catch (error) {
            console.error('Erreur de lecture LocalStorage :', error);
            return [];
        }
    }

    function save() {
        try {
            localStorage.setItem(
                STORAGE_KEY,
                JSON.stringify(records)
            );

            return true;

        } catch (error) {
            console.error('Erreur de sauvegarde :', error);

            toast(
                'Impossible d’enregistrer les données dans le navigateur.',
                'error'
            );

            return false;
        }
    }

    /*
     * Réception -> Médecin Conseil
     */
    function isReceptionSent(item) {
        return !!item.receptionSentAt;
    }

    /*
     * Médecin Conseil -> Chargé de sinistre
     */
    function isLocked(item) {
        return !!item.medicalSentAt;
    }

    /*
     * Seules les factures VALIDEE et EXCLUE
     * peuvent être transmises.
     */
    function canBeTransmitted(item) {
        return ['VALIDEE', 'EXCLUE'].includes(
            item.workflowStatus
        );
    }

    function canBeModified(item) {
        return isReceptionSent(item) && !isLocked(item);
    }


    /* =====================================================
       REGROUPEMENT DES DOSSIERS
    ===================================================== */

    function groupKey(status, number, provider) {

        if (status === 'RD') {
            return 'RD|' + normalize(number);
        }

        return [
            status,
            normalize(number),
            normalize(provider)
        ].join('|');
    }

    function getGroups(status) {

        const groupsMap = new Map();

        records
            .filter(item =>
                item.status === status &&
                isReceptionSent(item)
            )
            .forEach(item => {

                const number = status === 'RD'
                    ? (item.requestNumber || item.tpNumber)
                    : item.tpNumber;

                const provider = status === 'RD'
                    ? (item.insuredName || item.providerName)
                    : item.providerName;

                const key = groupKey(
                    status,
                    number,
                    provider
                );

                if (!groupsMap.has(key)) {

                    groupsMap.set(key, {
                        key,
                        status,
                        tpNumber: number || '',
                        providerName: provider || '',
                        items: []
                    });
                }

                groupsMap.get(key).items.push(item);
            });

        return [...groupsMap.values()];
    }

    function findGroup(key) {
        if (!key) return null;

        return getGroups(currentStatus).find(group =>
            group.key === key
        ) || null;
    }

    function findRecord(id) {
        return records.find(item => item.id === id) || null;
    }


    /* =====================================================
       CONFIGURATION DU FORMULAIRE
    ===================================================== */

    function configureForm(status) {

        const isRD = status === 'RD';

        $('standardFields').style.display =
            isRD ? 'none' : 'grid';

        $('rdFields').style.display =
            isRD ? 'grid' : 'none';

        $('wizardStatus').textContent =
            statusNames[status];

        $('wizardStatus').style.display =
            isRD ? 'none' : 'inline-flex';

        const wizardTop = document.querySelector('.wizard-top');

        if (wizardTop) {
            wizardTop.style.display = isRD ? 'none' : 'flex';
        }

        $('nextInvoice').style.display =
            isRD ? 'none' : 'inline-flex';

        $('standardFields')
            .querySelectorAll('input, select, textarea')
            .forEach(element => {
                element.disabled = isRD;
            });

        $('rdFields')
            .querySelectorAll('input, select, textarea')
            .forEach(element => {
                element.disabled = !isRD;
            });

        const standardRequired = [
            'tpNumber',
            'providerName',
            'companyName',
            'invoiceNumber',
            'amount',
            'receivedDate',
            'doctor'
        ];

        const rdRequired = [
            'rdRequestDate',
            'rdRequestNumber',
            'rdInvoiceNumber',
            'rdInsuredName',
            'rdCompanyName',
            'rdAmount',
            'rdPatientNumber',
            'rdPieceCount',
            'rdPiece',
            'rdDoctor'
        ];

        standardRequired.forEach(id => {
            $(id).required = !isRD;
        });

        rdRequired.forEach(id => {
            $(id).required = isRD;
        });

        $('rdInsertionDate').value = today();
    }

    function applyFixedFields() {

        if (!batchFixed) return;

        $('tpNumber').value =
            batchFixed.tpNumber || '';

        $('providerName').value =
            batchFixed.providerName || '';

        $('doctor').value =
            batchFixed.doctor || '';

        ['tpNumber', 'providerName', 'doctor'].forEach(id => {
            $(id).disabled = true;
        });

        $('fixedSummary').style.display = 'grid';

        $('fixedSummary').innerHTML = `
            <div class="summary-chip">
                <small>Numéro TP</small>
                <strong>${escapeHTML(batchFixed.tpNumber)}</strong>
            </div>

            <div class="summary-chip">
                <small>Prestataire</small>
                <strong>${escapeHTML(batchFixed.providerName)}</strong>
            </div>

            <div class="summary-chip">
                <small>Médecin conseil</small>
                <strong>${escapeHTML(batchFixed.doctor)}</strong>
            </div>
        `;
    }


    /* =====================================================
       OUVERTURE D'UNE NOUVELLE SAISIE
    ===================================================== */

    function openEntry(status, group = null) {

        batchStatus = status;
        batch = [];
        batchFixed = null;
        editingInvoiceId = null;

        $('invoiceForm').reset();

        configureForm(status);

        $('entryTitle').textContent =
            'Nouvelle insertion – ' + statusNames[status];

        $('fixedSummary').style.display = 'none';
        $('fixedSummary').innerHTML = '';

        $('stepNumber').textContent = '1';
        $('stepOf').textContent = '';

        $('validateBatch').textContent =
            'Valider le dossier';

        $('nextInvoice').style.display =
            status === 'RD' ? 'none' : 'inline-flex';

        if (status !== 'RD') {

            $('invoiceCount').value = 1;
            $('receivedDate').value = today();
            $('receivedDate').disabled = true;

            if (group) {

                const first = group.items[0];

                batchFixed = {
                    tpNumber: group.tpNumber,
                    providerName: group.providerName,
                    doctor: first.doctor || '',
                    receptionSentAt:
                        first.receptionSentAt || null
                };

                applyFixedFields();
            }

        } else {

            $('rdPieceCount').value = 1;
            $('rdInsertionDate').value = today();
        }

        /*
         * La fenêtre détails reste ouverte derrière.
         */
        showModal('entryModal', 100010);
    }


    /* =====================================================
       COLLECTE DES FACTURES TP / URGENT
    ===================================================== */

    function collectStandard() {

        if (!$('invoiceForm').reportValidity()) {
            return null;
        }

        return {
            id: uid(),

            status: batchStatus,

            tpNumber: $('tpNumber').value.trim(),
            providerName: $('providerName').value.trim(),
            companyName: $('companyName').value.trim(),

            invoiceNumber: $('invoiceNumber').value.trim(),
            amount: Number($('amount').value),

            receivedDate:
                $('receivedDate').value || today(),

            invoiceCount:
                Number($('invoiceCount').value || 1),

            doctor: $('doctor').value,

            observation:
                $('observation').value.trim(),

            createdAt: new Date().toISOString(),

            receptionSentAt:
                batchFixed?.receptionSentAt || null,

            medicalSentAt: null,

            sentAt: null,
            transmittedAt: null,

            workflowStatus: 'A_TRAITER',
            medicalObservation: '',

            excluded: false,
            exclusionReason: '',

            dicDestination: '',
            dicExplanation: '',
            dicDate: null,

            validatedAt: null
        };
    }


    /* =====================================================
       COLLECTE DES FACTURES RD
    ===================================================== */

    function collectRD() {

        if (!$('invoiceForm').reportValidity()) {
            return null;
        }

        return {
            id: uid(),

            status: 'RD',

            requestDate: $('rdRequestDate').value,

            requestNumber:
                $('rdRequestNumber').value.trim(),

            insuredName:
                $('rdInsuredName').value.trim(),

            companyName:
                $('rdCompanyName').value.trim(),

            patientNumber:
                $('rdPatientNumber').value.trim(),

            tpNumber:
                $('rdRequestNumber').value.trim(),

            providerName:
                $('rdInsuredName').value.trim(),

            invoiceNumber:
                $('rdInvoiceNumber').value.trim(),

            amount:
                Number($('rdAmount').value),

            pieceCount:
                Number($('rdPieceCount').value || 1),

            piece:
                $('rdPiece').value.trim(),

            insertionDate: today(),
            receivedDate: today(),

            invoiceCount:
                Number($('rdPieceCount').value || 1),

            doctor: $('rdDoctor').value,

            observation:
                $('rdObservation').value.trim(),

            createdAt: new Date().toISOString(),

            receptionSentAt:
                batchFixed?.receptionSentAt || null,

            medicalSentAt: null,

            sentAt: null,
            transmittedAt: null,

            workflowStatus: 'A_TRAITER',
            medicalObservation: '',

            excluded: false,
            exclusionReason: '',

            dicDestination: '',
            dicExplanation: '',
            dicDate: null,

            validatedAt: null
        };
    }


    /* =====================================================
       AJOUT D'UNE FACTURE À LA SAISIE TP / URGENT
    ===================================================== */

    function clearStandardInvoice() {

        [
            'companyName',
            'invoiceNumber',
            'amount',
            'observation'
        ].forEach(id => {
            $(id).value = '';
        });

        $('invoiceCount').value = 1;
        $('receivedDate').value = today();
    }

    $('nextInvoice').addEventListener('click', function () {

        if (editingInvoiceId) return;

        const item = collectStandard();

        if (!item) return;

        if (!batchFixed) {

            batchFixed = {
                tpNumber: item.tpNumber,
                providerName: item.providerName,
                doctor: item.doctor,
                receptionSentAt: null
            };
        }

        if (
            normalize(item.tpNumber) !==
                normalize(batchFixed.tpNumber) ||

            normalize(item.providerName) !==
                normalize(batchFixed.providerName) ||

            item.doctor !== batchFixed.doctor
        ) {
            toast(
                'Le numéro TP, le prestataire et le médecin doivent rester identiques.',
                'error'
            );

            return;
        }

        const duplicate = batch.some(existing =>
            normalize(existing.invoiceNumber) ===
            normalize(item.invoiceNumber)
        );

        if (duplicate) {
            toast(
                'Cette facture est déjà dans la saisie en cours.',
                'error'
            );

            return;
        }

        batch.push(item);

        clearStandardInvoice();

        $('stepNumber').textContent =
            batch.length + 1;

        $('stepOf').textContent =
            ' · ' + batch.length + ' facture(s) préparée(s)';

        applyFixedFields();

        toast('Facture ajoutée à la saisie.');
    });


    /* =====================================================
       ENREGISTREMENT TP / URGENT
    ===================================================== */

    function finishStandard() {

        const item = collectStandard();

        if (!item) return;

        if (!batchFixed) {

            batchFixed = {
                tpNumber: item.tpNumber,
                providerName: item.providerName,
                doctor: item.doctor,
                receptionSentAt: null
            };
        }

        if (
            normalize(item.tpNumber) !==
                normalize(batchFixed.tpNumber) ||

            normalize(item.providerName) !==
                normalize(batchFixed.providerName) ||

            item.doctor !== batchFixed.doctor
        ) {
            toast(
                'Les informations du dossier doivent rester identiques.',
                'error'
            );

            return;
        }

        const allItems = [...batch, item];

        const invoiceNumbers = allItems.map(invoice =>
            normalize(invoice.invoiceNumber)
        );

        if (new Set(invoiceNumbers).size !== invoiceNumbers.length) {
            toast(
                'Un numéro de facture est présent plusieurs fois.',
                'error'
            );

            return;
        }

        /*
         * Vérifier que le dossier existe réellement
         * et qu'il a été transmis par Réception.
         */
        const existing = records.filter(record =>
            record.status === batchStatus &&
            normalize(record.tpNumber) ===
                normalize(batchFixed.tpNumber) &&
            normalize(record.providerName) ===
                normalize(batchFixed.providerName)
        );

        if (!batchFixed.receptionSentAt) {
            toast(
                'Pour ajouter une facture, ouvrez d’abord un dossier transmis par Réception.',
                'error'
            );

            return;
        }

        const receivedGroup = existing.filter(isReceptionSent);

        if (receivedGroup.length === 0) {
            toast(
                'Ce dossier ne provient pas de Réception.',
                'error'
            );

            return;
        }

        if (receivedGroup.some(isLocked)) {
            toast(
                'Ce dossier contient déjà une facture transmise au service Sinistre.',
                'error'
            );

            return;
        }

        if (allItems.some(newItem =>
            receivedGroup.some(oldItem =>
                normalize(oldItem.invoiceNumber) ===
                normalize(newItem.invoiceNumber)
            )
        )) {
            toast(
                'Une facture avec ce numéro existe déjà dans ce dossier.',
                'error'
            );

            return;
        }

        /*
         * Toutes les factures ajoutées héritent
         * de la date de transmission Réception.
         */
        const dateReception = batchFixed.receptionSentAt;

        const finalItems = allItems.map(invoice => ({
            ...invoice,
            receptionSentAt: dateReception
        }));

        records.push(...finalItems);

        if (!save()) return;

        batch = [];
        batchFixed = null;

        hideModal('entryModal');

        render();

        if (activeGroupId && isModalOpen('detailsModal')) {
            openDetails(activeGroupId);
        }

        toast('Facture(s) ajoutée(s) au dossier avec succès.');
    }


    /* =====================================================
       ENREGISTREMENT RD
    ===================================================== */

    function finishRD() {

        const item = collectRD();

        if (!item) return;

        const duplicate = records.some(record =>
            record.status === 'RD' &&

            normalize(record.requestNumber) ===
                normalize(item.requestNumber) &&

            normalize(record.invoiceNumber) ===
                normalize(item.invoiceNumber) &&

            record.id !== editingInvoiceId
        );

        if (duplicate) {
            toast(
                'Cette facture existe déjà dans cette demande RD.',
                'error'
            );

            return;
        }

        if (editingInvoiceId) {

            const old = findRecord(editingInvoiceId);

            if (!old || !canBeModified(old)) {
                toast(
                    'Cette facture ne peut plus être modifiée.',
                    'error'
                );

                return;
            }

            const updatedItem = {
                ...old,
                ...item,

                id: old.id,
                createdAt: old.createdAt,

                receptionSentAt: old.receptionSentAt,
                medicalSentAt: old.medicalSentAt || null,

                sentAt: old.sentAt || null,
                transmittedAt: old.transmittedAt || null,

                workflowStatus:
                    old.workflowStatus || 'A_TRAITER',

                medicalObservation:
                    old.medicalObservation || '',

                excluded: !!old.excluded,
                exclusionReason:
                    old.exclusionReason || '',

                dicDestination:
                    old.dicDestination || '',

                dicExplanation:
                    old.dicExplanation || '',

                dicDate: old.dicDate || null,

                validatedAt: old.validatedAt || null
            };

            records = records.map(record =>
                record.id === old.id
                    ? updatedItem
                    : record
            );

            editingInvoiceId = null;

        } else {

            if (!batchFixed?.receptionSentAt) {
                toast(
                    'Cette facture doit être ajoutée à une demande RD transmise par Réception.',
                    'error'
                );

                return;
            }

            /*
             * Vérifier que la demande RD existe bien
             * dans les dossiers transmis par Réception.
             */
            const existingGroup = records.filter(record =>
                record.status === 'RD' &&
                normalize(record.requestNumber) ===
                    normalize(item.requestNumber) &&
                isReceptionSent(record)
            );

            if (existingGroup.length === 0) {
                toast(
                    'Cette demande RD n’a pas été transmise par Réception.',
                    'error'
                );

                return;
            }

            if (existingGroup.some(isLocked)) {
                toast(
                    'Cette demande contient déjà une facture transmise au service Sinistre.',
                    'error'
                );

                return;
            }

            item.receptionSentAt =
                batchFixed.receptionSentAt;

            records.push(item);
        }

        if (!save()) return;

        hideModal('entryModal');

        render();

        if (isModalOpen('detailsModal') && activeGroupId) {
            openDetails(activeGroupId);
        }

        toast(
            editingInvoiceId
                ? 'Facture RD modifiée avec succès.'
                : 'Facture ajoutée à la demande RD.'
        );
    }


    /* =====================================================
       OUVERTURE DE LA MODIFICATION
    ===================================================== */

    function openEdit(item) {

        if (!canBeModified(item)) {
            toast(
                'Cette facture ne peut plus être modifiée.',
                'error'
            );

            return;
        }

        editingInvoiceId = item.id;

        batchStatus = item.status;
        batch = [];
        batchFixed = null;

        $('invoiceForm').reset();

        configureForm(item.status);

        $('fixedSummary').style.display = 'none';
        $('fixedSummary').innerHTML = '';

        $('nextInvoice').style.display = 'none';

        $('stepNumber').textContent = 'Modification';
        $('stepOf').textContent = '';

        $('validateBatch').textContent =
            'Enregistrer les modifications';

        if (item.status === 'RD') {

            $('entryTitle').textContent =
                'Modifier la facture RD';

            $('rdRequestDate').value =
                item.requestDate || '';

            $('rdRequestNumber').value =
                item.requestNumber || '';

            $('rdInvoiceNumber').value =
                item.invoiceNumber || '';

            $('rdInsuredName').value =
                item.insuredName || '';

            $('rdCompanyName').value =
                item.companyName || '';

            $('rdAmount').value =
                item.amount ?? '';

            $('rdPatientNumber').value =
                item.patientNumber || '';

            $('rdPieceCount').value =
                item.pieceCount || 1;

            $('rdPiece').value =
                item.piece || '';

            $('rdInsertionDate').value =
                item.insertionDate || today();

            $('rdDoctor').value =
                item.doctor || '';

            $('rdObservation').value =
                item.observation || '';

        } else {

            $('entryTitle').textContent =
                'Modifier la facture';

            $('tpNumber').value =
                item.tpNumber || '';

            $('providerName').value =
                item.providerName || '';

            $('companyName').value =
                item.companyName || '';

            $('invoiceNumber').value =
                item.invoiceNumber || '';

            $('amount').value =
                item.amount ?? '';

            $('receivedDate').value =
                item.receivedDate || today();

            $('invoiceCount').value =
                item.invoiceCount || 1;

            $('doctor').value =
                item.doctor || '';

            $('observation').value =
                item.observation || '';

            $('receivedDate').disabled = true;
        }

        /*
         * On ne ferme PAS detailsModal.
         * entryModal est affichée au-dessus.
         */
        showModal('entryModal', 100010);
    }


    /* =====================================================
       ENREGISTREMENT D'UNE MODIFICATION TP / URGENT
    ===================================================== */

    function saveStandardEdit() {

        const old = findRecord(editingInvoiceId);

        if (!old || !canBeModified(old)) {
            toast(
                'Cette facture ne peut plus être modifiée.',
                'error'
            );

            return;
        }

        const item = collectStandard();

        if (!item) return;

        const duplicate = records.some(record =>
            record.id !== old.id &&
            record.status === old.status &&
            normalize(record.invoiceNumber) ===
                normalize(item.invoiceNumber)
        );

        if (duplicate) {
            toast(
                'Ce numéro de facture existe déjà.',
                'error'
            );

            return;
        }

        const updatedItem = {
            ...old,
            ...item,

            id: old.id,
            createdAt: old.createdAt,

            /*
             * Conserver les informations de transmission
             * et le suivi médical existant.
             */
            receptionSentAt: old.receptionSentAt,
            medicalSentAt: old.medicalSentAt || null,

            sentAt: old.sentAt || null,
            transmittedAt: old.transmittedAt || null,

            workflowStatus:
                old.workflowStatus || 'A_TRAITER',

            medicalObservation:
                old.medicalObservation || '',

            excluded: !!old.excluded,
            exclusionReason:
                old.exclusionReason || '',

            dicDestination:
                old.dicDestination || '',

            dicExplanation:
                old.dicExplanation || '',

            dicDate: old.dicDate || null,

            validatedAt: old.validatedAt || null
        };

        records = records.map(record =>
            record.id === old.id
                ? updatedItem
                : record
        );

        if (!save()) return;

        editingInvoiceId = null;

        hideModal('entryModal');

        render();

        if (isModalOpen('detailsModal') && activeGroupId) {
            openDetails(activeGroupId);
        }

        toast('Facture modifiée avec succès.');
    }


    /* =====================================================
       BOUTON PRINCIPAL DU FORMULAIRE
    ===================================================== */

    $('validateBatch').addEventListener('click', function () {

        if (editingInvoiceId) {

            if (batchStatus === 'RD') {
                finishRD();
            } else {
                saveStandardEdit();
            }

            return;
        }

        if (batchStatus === 'RD') {
            finishRD();
        } else {
            finishStandard();
        }
    });


    /* =====================================================
       ANNULATION DE LA SAISIE
    ===================================================== */

    $('cancelEntry').addEventListener('click', function () {

        batch = [];
        batchFixed = null;
        editingInvoiceId = null;

        hideModal('entryModal');

        /*
         * Si les détails étaient ouverts, ils restent visibles.
         */
        if (isModalOpen('detailsModal') && activeGroupId) {
            openDetails(activeGroupId);
        }
    });


    /* =====================================================
       INTERDICTION DE CRÉER UN NOUVEAU DOSSIER
    ===================================================== */

    $('newFileBtn').addEventListener('click', function () {

        toast(
            'Les dossiers sont créés par Réception. Pour compléter un dossier, ouvrez un dossier transmis puis cliquez sur « Insérer une facture ».',
            'error'
        );
    });


    /* =====================================================
       SUIVI MÉDICAL
    ===================================================== */

    function openMedical(item) {

        if (!item || !canBeModified(item)) {
            toast(
                'Cette facture ne peut plus être traitée.',
                'error'
            );

            return;
        }

        medicalInvoiceId = item.id;

        $('medicalInvoiceInfo').innerHTML = `
            <span class="status-pill">
                ${escapeHTML(statusNames[item.status] || item.status)}
            </span>

            <span class="status-pill">
                Facture : ${escapeHTML(item.invoiceNumber)}
            </span>

            <span class="status-pill">
                ${money(item.amount)}
            </span>

            <span class="status-pill">
                ${escapeHTML(item.companyName)}
            </span>
        `;

        $('medicalObservation').value =
            item.medicalObservation || '';

        $('exclusionReason').value =
            item.exclusionReason || '';

        $('dicExplanation').value =
            item.dicExplanation || '';

        let action =
            item.workflowStatus || 'A_TRAITER';

        if (action === 'A_TRAITER') {
            action = 'TRAITEMENT';
        }

        if (action === 'TRANSMISE') {
            action = 'VALIDEE';
        }

        $('medicalAction').value = action;

        const destination = item.status === 'RD'
            ? 'GESTIONNAIRE_PORTEFEUILLE'
            : (item.dicDestination || '');

        $('dicDestination').value = destination;

        configureMedicalFields();

        showModal('medicalModal', 100020);
    }

    function configureMedicalFields() {

        const action = $('medicalAction').value;

        const isExclusion = action === 'EXCLUE';
        const isDIC = action === 'DIC';

        $('exclusionBlock').style.display =
            isExclusion ? 'block' : 'none';

        $('dicBlock').style.display =
            isDIC ? 'block' : 'none';

        $('dicExplanationBlock').style.display =
            isDIC ? 'block' : 'none';

        $('exclusionReason').required = isExclusion;

        $('dicDestination').required = isDIC;

        $('dicExplanation').required = isDIC;

        const item = findRecord(medicalInvoiceId);

        if (isDIC && item?.status === 'RD') {

            $('dicDestination').value =
                'GESTIONNAIRE_PORTEFEUILLE';

            $('dicDestination').disabled = true;

        } else {

            $('dicDestination').disabled = false;
        }
    }

    $('medicalAction').addEventListener(
        'change',
        configureMedicalFields
    );


    /* =====================================================
       ENREGISTREMENT DU SUIVI MÉDICAL
    ===================================================== */

    $('saveMedicalAction').addEventListener('click', function () {

        const item = findRecord(medicalInvoiceId);

        if (!item || !canBeModified(item)) {
            toast(
                'Cette facture ne peut plus être modifiée.',
                'error'
            );

            return;
        }

        const action = $('medicalAction').value;

        const observation =
            $('medicalObservation').value.trim();

        if (
            action === 'EXCLUE' &&
            !$('exclusionReason').value.trim()
        ) {
            toast(
                'Veuillez préciser le motif de l’exclusion.',
                'error'
            );

            return;
        }

        if (action === 'DIC') {

            if (
                !$('dicDestination').value ||
                !$('dicExplanation').value.trim()
            ) {
                toast(
                    'Veuillez compléter le destinataire et l’explication de la DIC.',
                    'error'
                );

                return;
            }

            if (
                item.status === 'RD' &&
                $('dicDestination').value !==
                    'GESTIONNAIRE_PORTEFEUILLE'
            ) {
                toast(
                    'Pour une demande RD, la DIC doit être adressée au Gestionnaire de portefeuille.',
                    'error'
                );

                return;
            }
        }

        const allowedActions = [
            'TRAITEMENT',
            'DIC',
            'EXCLUE',
            'VALIDEE'
        ];

        if (!allowedActions.includes(action)) {
            toast('Statut médical invalide.', 'error');
            return;
        }

        item.medicalObservation = observation;
        item.workflowStatus = action;

        item.excluded = action === 'EXCLUE';

        item.exclusionReason = action === 'EXCLUE'
            ? $('exclusionReason').value.trim()
            : '';

        item.dicDestination = action === 'DIC'
            ? $('dicDestination').value
            : '';

        item.dicExplanation = action === 'DIC'
            ? $('dicExplanation').value.trim()
            : '';

        item.dicDate = action === 'DIC'
            ? new Date().toISOString()
            : null;

        if (action === 'VALIDEE') {

            item.validatedAt = new Date().toISOString();

            item.excluded = false;
            item.exclusionReason = '';

            item.dicDestination = '';
            item.dicExplanation = '';
            item.dicDate = null;
        }

        if (action === 'EXCLUE') {

            item.validatedAt = null;

            item.dicDestination = '';
            item.dicExplanation = '';
            item.dicDate = null;
        }

        if (action === 'TRAITEMENT') {

            item.validatedAt = null;

            item.excluded = false;
            item.exclusionReason = '';

            item.dicDestination = '';
            item.dicExplanation = '';
            item.dicDate = null;
        }

        if (action === 'DIC') {

            item.validatedAt = null;

            item.excluded = false;
            item.exclusionReason = '';
        }

        if (!save()) return;

        hideModal('medicalModal');

        render();

        if (isModalOpen('detailsModal') && activeGroupId) {
            openDetails(activeGroupId);
        }

        toast('Suivi médical enregistré.');
    });


    /* =====================================================
       STATUT GLOBAL D'UN GROUPE
    ===================================================== */

    function getGroupStatus(group) {

        const total = group.items.length;

        const lockedItems =
            group.items.filter(isLocked);

        const unlockedItems =
            group.items.filter(item => !isLocked(item));

        const lockedCount = lockedItems.length;

        const readyCount =
            unlockedItems.filter(canBeTransmitted).length;

        const dicCount =
            unlockedItems.filter(item =>
                item.workflowStatus === 'DIC'
            ).length;

        const treatmentCount =
            unlockedItems.filter(item =>
                ['A_TRAITER', 'TRAITEMENT'].includes(
                    item.workflowStatus
                )
            ).length;

        if (lockedCount === total) {
            return {
                text: 'Entièrement transmis',
                className: 'sent-pill'
            };
        }

        if (lockedCount > 0) {

            const parts = [
                `${lockedCount} transmis`
            ];

            if (readyCount > 0) {
                parts.push(`${readyCount} prêt(s)`);
            }

            if (dicCount > 0) {
                parts.push(`${dicCount} DIC`);
            }

            if (treatmentCount > 0) {
                parts.push(`${treatmentCount} en cours`);
            }

            return {
                text: parts.join(' · '),
                className: 'pending-pill'
            };
        }

        if (readyCount === total) {
            return {
                text: 'Prêt à transmettre',
                className: 'sent-pill'
            };
        }

        if (readyCount > 0) {

            const parts = [
                `${readyCount} prêt(s)`
            ];

            if (dicCount > 0) {
                parts.push(`${dicCount} DIC`);
            }

            if (treatmentCount > 0) {
                parts.push(`${treatmentCount} en cours`);
            }

            return {
                text: parts.join(' · '),
                className: 'pending-pill'
            };
        }

        if (dicCount > 0 && treatmentCount === 0) {
            return {
                text: `${dicCount} DIC`,
                className: 'pending-pill'
            };
        }

        return {
            text: 'À traiter',
            className: 'pending-pill'
        };
    }


    /* =====================================================
       TABLEAU PRINCIPAL
    ===================================================== */

    function render() {

        $('tableTitle').textContent =
            'Dossiers – ' + statusNames[currentStatus];

        const images = {
            TP: '../../img/TP.jpg',
            RD: '../../img/RD.jpg',
            URGENT: '../../img/URGENT.png'
        };

        $('tableCategoryImage').src =
            images[currentStatus];

        /*
         * Compteurs : uniquement les dossiers reçus.
         */
        ['TP', 'RD', 'URGENT'].forEach(status => {
            $('count' + status).textContent =
                getGroups(status).length;
        });

        document.querySelectorAll('.category-card')
            .forEach(card => {

                card.classList.toggle(
                    'active',
                    card.dataset.status === currentStatus
                );
            });

        const head = $('summaryBody')
            .closest('table')
            .querySelector('thead');

        if (currentStatus === 'RD') {

            head.innerHTML = `
                <tr>
                    <th>Numéro demande</th>
                    <th>Assuré principal</th>
                    <th>Date demande</th>
                    <th>Société</th>
                    <th>Nombre de factures</th>
                    <th>Montant total</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            `;

        } else {

            head.innerHTML = `
                <tr>
                    <th>Numéro TP</th>
                    <th>Nom prestataire</th>
                    <th>Date réception</th>
                    <th>Total factures</th>
                    <th>Médecin conseil</th>
                    <th>Observation</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            `;
        }

        const query = normalize($('searchInput').value);
        const date = $('dateFilter').value;

        const allGroups = getGroups(currentStatus);

        const groups = allGroups.filter(group => {

            const first = group.items[0];

            const searchableText = normalize(
                group.tpNumber + ' ' + group.providerName
            );

            const dateValue = currentStatus === 'RD'
                ? first.requestDate
                : first.receivedDate;

            return (
                (!query || searchableText.includes(query)) &&
                (
                    !date ||
                    group.items.some(item =>
                        (
                            currentStatus === 'RD'
                                ? item.requestDate
                                : item.receivedDate
                        ) === date
                    )
                )
            );
        });

        $('summaryBody').innerHTML = groups.length

            ? groups.map(group => {

                const first = group.items[0];

                const groupStatus =
                    getGroupStatus(group);

                const actions = `
                    <div class="action-group">

                        <button class="icon-btn"
                            title="Voir le dossier"
                            data-action="view"
                            data-key="${encodeURIComponent(group.key)}">

                            <i class="bx bx-show"></i>
                        </button>

                        <button class="icon-btn delete"
                            title="Supprimer"
                            data-action="delete-group"
                            data-key="${encodeURIComponent(group.key)}">

                            <i class="bx bx-trash"></i>
                        </button>

                    </div>
                `;

                if (currentStatus === 'RD') {

                    const totalAmount =
                        group.items.reduce(
                            (sum, item) =>
                                sum + Number(item.amount || 0),
                            0
                        );

                    return `
                        <tr>

                            <td>
                                <strong>
                                    ${escapeHTML(group.tpNumber)}
                                </strong>
                            </td>

                            <td>
                                ${escapeHTML(group.providerName)}
                            </td>

                            <td>
                                ${formatDate(first.requestDate)}
                            </td>

                            <td>
                                ${escapeHTML(first.companyName)}
                            </td>

                            <td>
                                ${group.items.length}
                            </td>

                            <td>
                                <strong>${money(totalAmount)}</strong>
                            </td>

                            <td>
                                <span class="status-pill ${groupStatus.className}">
                                    ${escapeHTML(groupStatus.text)}
                                </span>
                            </td>

                            <td>${actions}</td>

                        </tr>
                    `;
                }

                const count =
                    group.items.reduce(
                        (sum, item) =>
                            sum + Number(item.invoiceCount || 1),
                        0
                    );

                const observations = [
                    ...new Set(
                        group.items
                            .map(item =>
                                item.medicalObservation ||
                                item.observation
                            )
                            .filter(Boolean)
                    )
                ].join(' · ');

                return `
                    <tr>

                        <td>
                            <strong>
                                ${escapeHTML(group.tpNumber)}
                            </strong>
                        </td>

                        <td>
                            ${escapeHTML(group.providerName)}

                            <span class="cell-sub">
                                ${group.items.length} facture(s)
                            </span>
                        </td>

                        <td>
                            ${formatDate(first.receivedDate)}
                        </td>

                        <td>${count}</td>

                        <td>
                            ${escapeHTML(first.doctor)}
                        </td>

                        <td>
                            ${escapeHTML(observations || '—').slice(0, 55)}
                        </td>

                        <td>
                            <span class="status-pill ${groupStatus.className}">
                                ${escapeHTML(groupStatus.text)}
                            </span>
                        </td>

                        <td>${actions}</td>

                    </tr>
                `;

            }).join('')

            : emptyRow(8);

        $('resultInfo').textContent =
            groups.length +
            ' dossier(s) affiché(s) sur ' +
            allGroups.length;
    }

    function emptyRow(number) {

        return `
            <tr>
                <td colspan="${number}">

                    <div class="empty-state">

                        <i class="bx bx-folder-open"></i>

                        <strong>Aucun dossier trouvé</strong>

                        <span>
                            Aucun dossier transmis par Réception
                            ne correspond à votre recherche.
                        </span>

                    </div>

                </td>
            </tr>
        `;
    }


    /* =====================================================
       OUVERTURE DES DÉTAILS D'UN DOSSIER
    ===================================================== */
    /* =========================================
   FILTRES EXCEL DU TABLEAU DÉTAILLÉ
========================================= */

const detailFilters = new Map();

let currentFilterColumn = null;
let currentFilterValues = [];
let temporaryFilterValues = new Set();

let detailSort = {
    column: null,
    direction: null
};

/*
    Retourne les valeurs uniques d'une colonne.
*/
function getColumnValues(columnIndex) {

    const values = [];

    $('detailsBody').querySelectorAll('tr').forEach(row => {

        const cell = row.children[columnIndex];

        if (!cell) return;

        const value = cell.textContent.trim() || '—';

        values.push(value);
    });

    return [...new Set(values)].sort((a, b) =>
        a.localeCompare(b, 'fr', {
            sensitivity: 'base',
            numeric: true
        })
    );
}

/*
    Ajoute les boutons de filtre dans les entêtes.
    La dernière colonne Actions n'est pas filtrable.
*/
function decorateDetailHeaders() {

    const headers = $('detailsBodyTable')
        .querySelectorAll('thead th');

    headers.forEach((th, index) => {

        if (index === headers.length - 1) return;

        if (th.querySelector('.excel-filter-btn')) return;

        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'excel-filter-btn';

        button.title = 'Filtrer cette colonne';

        button.innerHTML = '<i class="bx bx-filter"></i>';

        button.dataset.filterColumn = index;

        th.appendChild(button);
    });

    updateFilterButtons();
}

/*
    Met à jour l'apparence des filtres actifs.
*/
function updateFilterButtons() {

    document.querySelectorAll('.excel-filter-btn').forEach(button => {

        const index = Number(button.dataset.filterColumn);

        const active = detailFilters.has(index);

        button.classList.toggle('filtered', active);

        button.innerHTML = active
            ? '<i class="bx bx-filter-alt"></i>'
            : '<i class="bx bx-filter"></i>';
    });
}

/*
    Ouvre le menu d'une colonne.
*/
function openExcelFilter(button) {

    const columnIndex = Number(button.dataset.filterColumn);

    currentFilterColumn = columnIndex;

    const headers = $('detailsBodyTable')
        .querySelectorAll('thead th');

    const title = headers[columnIndex].textContent
        .replace(/\s+/g, ' ')
        .trim();

    currentFilterValues = getColumnValues(columnIndex);

    temporaryFilterValues = detailFilters.has(columnIndex)
        ? new Set(detailFilters.get(columnIndex))
        : new Set(currentFilterValues);

    $('excelFilterTitle').textContent = 'Filtrer : ' + title;

    $('excelFilterSearch').value = '';

    renderExcelFilterOptions();

    const menu = $('excelFilterMenu');

    const rect = button.getBoundingClientRect();

    menu.classList.add('show');

    const menuWidth = 270;
    const menuHeight = Math.min(menu.scrollHeight, 420);

    let left = rect.right - menuWidth;
    let top = rect.bottom + 5;

    left = Math.max(8, Math.min(
        left,
        window.innerWidth - menuWidth - 8
    ));

    if (top + menuHeight > window.innerHeight - 8) {
        top = rect.top - menuHeight - 5;
    }

    top = Math.max(8, top);

    menu.style.left = left + 'px';
    menu.style.top = top + 'px';

}

/*
    Affiche les cases à cocher des valeurs.
*/
function renderExcelFilterOptions() {

    const container = $('excelFilterOptions');

    const query = normalize($('excelFilterSearch').value);

    const filteredValues = currentFilterValues.filter(value =>
        normalize(value).includes(query)
    );

    if (!filteredValues.length) {

        container.innerHTML = `
            <div class="excel-filter-empty">
                Aucune valeur trouvée.
            </div>
        `;

        return;
    }

    container.innerHTML = filteredValues.map((value, index) => {

        const checked = temporaryFilterValues.has(value);

        return `
            <label class="excel-filter-option">
                <input
                    type="checkbox"
                    data-excel-value="${index}"
                    ${checked ? 'checked' : ''}
                >

                <span>${escapeHTML(value)}</span>
            </label>
        `;

    }).join('');

    container.querySelectorAll('input[type="checkbox"]').forEach(input => {

        input.addEventListener('change', function () {

            const index = Number(this.dataset.excelValue);

            const value = filteredValues[index];

            if (this.checked) {
                temporaryFilterValues.add(value);
            } else {
                temporaryFilterValues.delete(value);
            }
        });
    });
}

/*
    Applique tous les filtres simultanément.
    Le filtre général de société est également conservé.
*/
function applyDetailFilters() {

    const query = normalize($('searchModification').value);

    $('detailsBody').querySelectorAll('tr').forEach(row => {

        let visible = true;

        /*
          Recherche générale existante :
          uniquement dans la colonne Société.
        */
        if (query) {

            const company = normalize(
                row.children[1]?.textContent
            );

            if (!company.includes(query)) {
                visible = false;
            }
        }

        /*
          Filtres individuels par colonne.
        */
        for (const [columnIndex, selectedValues] of detailFilters) {

            const cell = row.children[columnIndex];

            if (!cell) continue;

            const value = cell.textContent.trim() || '—';

            if (!selectedValues.has(value)) {
                visible = false;
                break;
            }
        }

        row.style.display = visible ? '' : 'none';
    });

    updateFilterButtons();
}

/*
    Sélectionner toutes les valeurs visibles
    après une recherche dans le menu.
*/
$('excelFilterSearch').addEventListener('input', function () {
    renderExcelFilterOptions();
});

/*
    Appliquer le filtre de la colonne.
*/
$('excelFilterApply').addEventListener('click', function () {

    if (currentFilterColumn === null) return;

    const allValues = new Set(currentFilterValues);

    const allSelected =
        temporaryFilterValues.size === allValues.size;

    if (allSelected) {

        detailFilters.delete(currentFilterColumn);

    } else {

        detailFilters.set(
            currentFilterColumn,
            new Set(temporaryFilterValues)
        );
    }

    $('excelFilterMenu').classList.remove('show');

    applyDetailFilters();
});

/*
    Effacer le filtre de la colonne actuelle.
*/
$('excelFilterClear').addEventListener('click', function () {

    if (currentFilterColumn === null) return;

    detailFilters.delete(currentFilterColumn);

    temporaryFilterValues = new Set(currentFilterValues);

    $('excelFilterMenu').classList.remove('show');

    applyDetailFilters();
});

/*
    Trier une colonne A-Z ou Z-A.
*/
function sortDetailColumn(columnIndex, direction) {

    const tbody = $('detailsBody');

    const rows = [...tbody.querySelectorAll('tr')];

    rows.sort((a, b) => {

        const valueA = a.children[columnIndex]?.textContent.trim() || '';
        const valueB = b.children[columnIndex]?.textContent.trim() || '';

        const comparison = valueA.localeCompare(
            valueB,
            'fr',
            {
                sensitivity: 'base',
                numeric: true
            }
        );

        return direction === 'asc'
            ? comparison
            : -comparison;
    });

    rows.forEach(row => tbody.appendChild(row));

    detailSort = {
        column: columnIndex,
        direction
    };

    $('excelFilterMenu').classList.remove('show');

    applyDetailFilters();
}

$('excelSortAsc').addEventListener('click', function () {

    if (currentFilterColumn === null) return;

    sortDetailColumn(currentFilterColumn, 'asc');
});

$('excelSortDesc').addEventListener('click', function () {

    if (currentFilterColumn === null) return;

    sortDetailColumn(currentFilterColumn, 'desc');
});

/*
    Clic sur une icône de filtre.
*/
$('detailsBodyTable').querySelector('thead').addEventListener(
    'click',
    function (event) {

        const button = event.target.closest('.excel-filter-btn');

        if (!button) return;

        if (
            $('excelFilterMenu').classList.contains('show') &&
            currentFilterColumn === Number(button.dataset.filterColumn)
        ) {
            $('excelFilterMenu').classList.remove('show');
            return;
        }

        openExcelFilter(button);
    }
);

/*
    Fermer le menu en cliquant à l'extérieur.
*/
document.addEventListener('click', function (event) {

    const menu = $('excelFilterMenu');

    if (!menu.classList.contains('show')) return;

    if (
        !menu.contains(event.target) &&
        !event.target.closest('.excel-filter-btn')
    ) {
        menu.classList.remove('show');
    }
});

/*
    Réinitialisation complète des filtres.
*/
function resetDetailFilters() {

    detailFilters.clear();

    detailSort = {
        column: null,
        direction: null
    };

    $('searchModification').value = '';

    $('excelFilterMenu').classList.remove('show');

    applyDetailFilters();
}

    function openDetails(key) {

        const group = findGroup(key);

        if (!group) {
            toast(
                'Ce dossier n’est plus disponible.',
                'error'
            );

            return;
        }

        activeGroupId = key;

        const first = group.items[0];
        const isRD = group.status === 'RD';

        $('detailsTitle').textContent = isRD

            ? 'Demande RD – ' + group.tpNumber

            : 'Dossier – ' +
                group.tpNumber +
                ' – ' +
                group.providerName;

        $('detailsMeta').innerHTML = `

            <span class="status-pill">
                ${escapeHTML(statusNames[group.status])}
            </span>

            <span class="status-pill">
                ${group.items.length} facture(s)
            </span>

            <span class="status-pill">
                ${escapeHTML(first.doctor || '')}
            </span>

            ${isRD ? `
                <span class="status-pill">
                    Assuré : ${escapeHTML(first.insuredName)}
                </span>
            ` : ''}

        `;

        const head = $('detailsBody')
            .closest('table')
            .querySelector('thead');

        if (isRD) {

            head.innerHTML = `
                <tr>
                    <th>Numéro facture</th>
                    <th>Société</th>
                    <th>Montant</th>
                    <th>Pièce</th>
                    <th>Patient</th>
                    <th>Médecin</th>
                    <th>Observation médicale</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            `;

        } else {

            head.innerHTML = `
                <tr>
                    <th>Numéro facture</th>
                    <th>Société</th>
                    <th>Montant</th>
                    <th>Date réception</th>
                    <th>Médecin</th>
                    <th>Observation médicale</th>
                    <th>Exclusion / DIC</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            `;
        }

        $('detailsBody').innerHTML =
            group.items.map(item => {

                const dicInfo =
                    item.workflowStatus === 'DIC'

                        ? `
                            <span class="cell-sub">
                                Vers : ${escapeHTML(item.dicDestination)}
                            </span>

                            <span class="cell-sub">
                                ${escapeHTML(item.dicExplanation)}
                            </span>
                        `

                        : '';

                const exclusionInfo =
                    item.workflowStatus === 'EXCLUE'

                        ? `
                            <span class="cell-sub">
                                Motif : ${escapeHTML(item.exclusionReason)}
                            </span>
                        `

                        : '';

                const medicalText =
                    item.medicalObservation || '—';

                const transmissionInfo =
                    isLocked(item)

                        ? `
                            <span class="cell-sub">
                                Transmise au Chargé de sinistre
                            </span>
                        `

                        : '';

                const locked = isLocked(item);

                return `
                    <tr>

                        <td>
                            <strong>
                                ${escapeHTML(item.invoiceNumber || '—')}
                            </strong>

                            ${transmissionInfo}
                        </td>

                        <td>
                            ${escapeHTML(item.companyName)}
                        </td>

                        <td>
                            <strong>${money(item.amount)}</strong>
                        </td>

                        ${isRD ? `

                            <td>
                                ${escapeHTML(item.piece || '—')}
                            </td>

                            <td>
                                ${escapeHTML(item.patientNumber || '—')}
                            </td>

                            <td>
                                ${escapeHTML(item.doctor)}
                            </td>

                            <td>
                                ${escapeHTML(medicalText)}
                            </td>

                        ` : `

                            <td>
                                ${formatDate(item.receivedDate)}
                            </td>

                            <td>
                                ${escapeHTML(item.doctor)}
                            </td>

                            <td>
                                ${escapeHTML(medicalText)}
                            </td>

                            <td>
                                ${exclusionInfo}
                                ${dicInfo || (!exclusionInfo ? '—' : '')}
                            </td>

                        `}

                        <td>
                            ${workflowBadge(item)}
                        </td>

                        <td>

                            <div class="workflow-actions">

                                <button class="btn btn-light btn-small"
                                    data-detail-action="medical"
                                    data-id="${escapeHTML(item.id)}"
                                    ${locked ? 'disabled' : ''}>

                                    <i class="bx bx-plus-medical"></i>
                                    Suivi

                                </button>

                                <button class="btn btn-light btn-small"
                                    data-detail-action="edit"
                                    data-id="${escapeHTML(item.id)}"
                                    ${locked ? 'disabled' : ''}>

                                    <i class="bx bx-edit"></i>

                                </button>

                                <button class="icon-btn delete"
                                    data-detail-action="delete"
                                    data-id="${escapeHTML(item.id)}"
                                    ${locked ? 'disabled' : ''}>

                                    <i class="bx bx-trash"></i>

                                </button>

                            </div>

                        </td>

                    </tr>
                `;

            }).join('');
            // Préparer les filtres Excel après génération du tableau
detailFilters.clear();

decorateDetailHeaders();


        /* =================================================
           RECHERCHE DANS LES DÉTAILS
        ================================================= */

     $('searchModification').value = '';

$('searchModification').oninput = function () {
    applyDetailFilters();
};


        /* =================================================
           TRANSMISSION PARTIELLE
        ================================================= */

        const transmissibleItems =
            group.items.filter(item =>
                !isLocked(item) &&
                canBeTransmitted(item)
            );

        const pendingItems =
            group.items.filter(item =>
                !isLocked(item) &&
                !canBeTransmitted(item)
            );

        const lockedCount =
            group.items.filter(isLocked).length;

        const alreadyFullySent =
            lockedCount === group.items.length;

        $('sendFromDetails').disabled =
            transmissibleItems.length === 0;

        if (alreadyFullySent) {

            $('sendFromDetails').innerHTML =
                '<i class="bx bx-check-circle"></i> Dossier entièrement transmis';

        } else if (transmissibleItems.length > 0) {

            $('sendFromDetails').innerHTML =
                `<i class="bx bx-send"></i> Transmettre ${transmissibleItems.length} facture(s) au Chargé de sinistre`;

        } else {

            $('sendFromDetails').innerHTML =
                '<i class="bx bx-time"></i> Aucune facture prête à transmettre';
        }


        /* =================================================
           BOUTON AJOUTER UNE FACTURE
        ================================================= */

        $('addMissingInvoice').style.display =
            'inline-flex';

        $('addMissingInvoice').disabled =
            lockedCount > 0;

        /*
         * La fenêtre détails est toujours au premier plan
         * lorsqu'on l'ouvre normalement.
         */
        showModal('detailsModal', 100000);
    }


    /* =====================================================
       ACTIONS DANS LE TABLEAU DES DÉTAILS
    ===================================================== */

    $('detailsBody').addEventListener('click', function (event) {

        const button =
            event.target.closest('[data-detail-action]');

        if (!button) return;

        const item = findRecord(button.dataset.id);

        if (!item) return;

        const action = button.dataset.detailAction;

        if (action === 'medical') {
            openMedical(item);
            return;
        }

        if (action === 'edit') {
            openEdit(item);
            return;
        }

        if (action === 'delete') {

            if (!canBeModified(item)) {
                toast(
                    'Cette facture a déjà été transmise.',
                    'error'
                );

                return;
            }

            if (!confirm('Supprimer cette facture ?')) {
                return;
            }

            records = records.filter(record =>
                record.id !== item.id
            );

            if (!save()) return;

            render();

            if (findGroup(activeGroupId)) {
                openDetails(activeGroupId);
            } else {
                hideModal('detailsModal');
                activeGroupId = null;
            }

            toast('Facture supprimée.');
        }
    });


    /* =====================================================
       AJOUT D'UNE FACTURE À UN DOSSIER EXISTANT
    ===================================================== */

    $('addMissingInvoice').addEventListener('click', function () {

        const group = findGroup(activeGroupId);

        if (!group) {
            toast('Ce dossier n’est plus disponible.', 'error');
            return;
        }

        if (group.items.some(isLocked)) {
            toast(
                'Ce dossier contient déjà une facture transmise.',
                'error'
            );

            return;
        }

        const first = group.items[0];

        /*
         * On garde activeGroupId pour pouvoir réactualiser
         * les détails après l'enregistrement.
         */
        if (group.status === 'RD') {

            openEntry('RD');

            batchFixed = {
                receptionSentAt:
                    first.receptionSentAt || null
            };

            $('rdRequestDate').value =
                first.requestDate || '';

            $('rdRequestNumber').value =
                first.requestNumber || '';

            $('rdInsuredName').value =
                first.insuredName || '';

            $('rdCompanyName').value =
                first.companyName || '';

            $('rdPatientNumber').value =
                first.patientNumber || '';

            $('rdDoctor').value =
                first.doctor || '';

        } else {

            openEntry(group.status, group);
        }
    });


    /* =====================================================
       TRANSMISSION PARTIELLE AU CHARGÉ DE SINISTRE
    ===================================================== */

    function sendGroup(key) {

        const group = findGroup(key);

        if (!group) {
            toast(
                'Ce dossier n’est plus disponible.',
                'error'
            );

            return;
        }

        /*
         * Seules les factures VALIDEE ou EXCLUE,
         * non encore transmises, sont concernées.
         */
        const transmissibleItems =
            group.items.filter(item =>
                !isLocked(item) &&
                canBeTransmitted(item)
            );

        /*
         * Les factures DIC et en traitement restent
         * dans le service Médecin Conseil.
         */
        const pendingItems =
            group.items.filter(item =>
                !isLocked(item) &&
                !canBeTransmitted(item)
            );

        if (transmissibleItems.length === 0) {

            toast(
                'Aucune facture validée ou exclue à transmettre. Les autres factures restent au Médecin Conseil.',
                'error'
            );

            return;
        }

        const message = pendingItems.length > 0

            ? `Confirmer la transmission de ${transmissibleItems.length} facture(s) au Chargé de sinistre ?\n\n${pendingItems.length} facture(s) resteront au Médecin Conseil (DIC ou en cours de traitement).`

            : `Confirmer la transmission des ${transmissibleItems.length} facture(s) au Chargé de sinistre ?`;

        if (!confirm(message)) return;

        const transmissionDate =
            new Date().toISOString();

        const transmissibleIds = new Set(
            transmissibleItems.map(item => item.id)
        );

        records = records.map(item => {

            if (!transmissibleIds.has(item.id)) {
                return item;
            }

            return {
                ...item,

                receptionSentAt:
                    item.receptionSentAt || null,

                medicalSentAt: transmissionDate,

                sentAt: transmissionDate,

                transmittedAt: transmissionDate,

                /*
                 * Conserver le statut VALIDEE ou EXCLUE.
                 */
                workflowStatus: item.workflowStatus
            };
        });

        if (!save()) return;

        render();

        if (isModalOpen('detailsModal')) {
            openDetails(key);
        }

        toast(
            `${transmissibleItems.length} facture(s) transmise(s). ${pendingItems.length} facture(s) conservée(s) au Médecin Conseil.`,
            'success'
        );
    }

    $('sendFromDetails').addEventListener('click', function () {

        if (activeGroupId) {
            sendGroup(activeGroupId);
        }
    });


    /* =====================================================
       SUPPRESSION D'UN DOSSIER
    ===================================================== */

    function deleteGroup(key) {

        const group = findGroup(key);

        if (!group) return;

        if (group.items.some(isLocked)) {
            toast(
                'Un dossier contenant une facture transmise ne peut pas être supprimé.',
                'error'
            );

            return;
        }

        if (!confirm(
            'Supprimer définitivement ce dossier et ses factures ?'
        )) {
            return;
        }

        const ids = new Set(
            group.items.map(item => item.id)
        );

        records = records.filter(item =>
            !ids.has(item.id)
        );

        if (!save()) return;

        render();

        if (activeGroupId === key) {
            hideModal('detailsModal');
            activeGroupId = null;
        }

        toast('Dossier supprimé.');
    }

    $('summaryBody').addEventListener('click', function (event) {

        const button =
            event.target.closest('[data-action]');

        if (!button) return;

        const key = decodeURIComponent(
            button.dataset.key
        );

        if (button.dataset.action === 'view') {
            openDetails(key);
        }

        if (button.dataset.action === 'delete-group') {
            deleteGroup(key);
        }
    });


    /* =====================================================
       CHANGEMENT DE CATÉGORIE
    ===================================================== */

    $('categoryCards').addEventListener('click', function (event) {

        const card =
            event.target.closest('[data-status]');

        if (!card) return;

        const status = card.dataset.status;

        if (!['TP', 'RD', 'URGENT'].includes(status)) {
            return;
        }

        currentStatus = status;

        localStorage.setItem(
            ACTIVE_CATEGORY_KEY,
            currentStatus
        );

        $('searchInput').value = '';
        $('dateFilter').value = '';

        $('searchInput').placeholder =
            currentStatus === 'RD'
                ? 'Rechercher N° demande ou assuré...'
                : 'Rechercher N° TP ou prestataire...';

        $('dateFilter').title =
            currentStatus === 'RD'
                ? 'Date de demande'
                : 'Date de réception';

        /*
         * Ne pas changer de catégorie si une fenêtre
         * de modification ou de suivi est ouverte.
         */
        render();
    });


    /* =====================================================
       RECHERCHE ET FILTRES
    ===================================================== */

    $('searchInput').addEventListener(
        'input',
        render
    );

    $('dateFilter').addEventListener(
        'change',
        render
    );

    $('resetFilters').addEventListener('click', function () {

        $('searchInput').value = '';
        $('dateFilter').value = '';

        render();
    });


    /* =====================================================
       FERMETURE DES MODALES
    ===================================================== */

    $('backToSummary').addEventListener('click', function () {

        hideModal('detailsModal');

        activeGroupId = null;

        render();
    });

    document.querySelectorAll('[data-close]')
        .forEach(button => {

            button.addEventListener('click', function () {

                const modalId = this.dataset.close;

                hideModal(modalId);

                if (modalId === 'entryModal') {

                    batch = [];
                    batchFixed = null;
                    editingInvoiceId = null;

                    if (isModalOpen('detailsModal') && activeGroupId) {
                        openDetails(activeGroupId);
                    }
                }

                if (modalId === 'medicalModal') {
                    medicalInvoiceId = null;
                }
            });
        });

    document.querySelectorAll('.modal-backdrop')
        .forEach(backdrop => {

            backdrop.addEventListener('click', function (event) {

                if (event.target !== backdrop) return;

                /*
                 * Fermer uniquement la fenêtre réellement cliquée.
                 */
                backdrop.classList.remove('show');

                if (backdrop.id === 'entryModal') {

                    batch = [];
                    batchFixed = null;
                    editingInvoiceId = null;

                    if (isModalOpen('detailsModal') && activeGroupId) {
                        openDetails(activeGroupId);
                    }
                }

                if (backdrop.id === 'medicalModal') {
                    medicalInvoiceId = null;
                }

                if (backdrop.id === 'detailsModal') {
                    activeGroupId = null;
                }
            });
        });

    document.addEventListener('keydown', function (event) {

        if (event.key !== 'Escape') return;

        /*
         * Fermer dans l'ordre :
         * 1. Suivi médical
         * 2. Modification
         * 3. Détails
         */
        if (isModalOpen('medicalModal')) {
            hideModal('medicalModal');
            medicalInvoiceId = null;
            return;
        }

        if (isModalOpen('entryModal')) {

            hideModal('entryModal');

            batch = [];
            batchFixed = null;
            editingInvoiceId = null;

            if (isModalOpen('detailsModal') && activeGroupId) {
                openDetails(activeGroupId);
            }

            return;
        }

        if (isModalOpen('detailsModal')) {
            hideModal('detailsModal');
            activeGroupId = null;
        }
    });


    /* =====================================================
       SYNCHRONISATION ENTRE LES ONGLETS
    ===================================================== */

    window.addEventListener('storage', function (event) {

        if (event.key !== STORAGE_KEY) return;

        records = loadRecords();

        render();

        if (isModalOpen('detailsModal') && activeGroupId) {

            const group = findGroup(activeGroupId);

            if (group) {
                openDetails(activeGroupId);
            } else {
                hideModal('detailsModal');
                activeGroupId = null;
            }
        }

        /*
         * Si la facture ouverte en modification a été
         * transmise depuis un autre onglet, fermer la saisie.
         */
        if (editingInvoiceId) {

            const editedItem = findRecord(editingInvoiceId);

            if (!editedItem || isLocked(editedItem)) {

                hideModal('entryModal');

                editingInvoiceId = null;

                toast(
                    'Cette facture a été transmise depuis un autre onglet. La modification est désormais impossible.',
                    'error'
                );
            }
        }

        if (medicalInvoiceId) {

            const medicalItem = findRecord(medicalInvoiceId);

            if (!medicalItem || isLocked(medicalItem)) {

                hideModal('medicalModal');

                medicalInvoiceId = null;
            }
        }
    });


    /* =====================================================
       INITIALISATION
    ===================================================== */

    $('footerYear').textContent =
        new Date().getFullYear();

    $('searchInput').placeholder =
        currentStatus === 'RD'
            ? 'Rechercher N° demande ou assuré...'
            : 'Rechercher N° TP ou prestataire...';

    $('dateFilter').title =
        currentStatus === 'RD'
            ? 'Date de demande'
            : 'Date de réception';

    /*
     * Ordre d'affichage des modales.
     */
    if ($('detailsModal')) {
        $('detailsModal').style.zIndex = '100000';
    }

    if ($('entryModal')) {
        $('entryModal').style.zIndex = '100010';
    }

    if ($('medicalModal')) {
        $('medicalModal').style.zIndex = '100020';
    }

    render();

});
</script>
		<!-- 
MAIN -->
<!-- MODALE CHANGEMENT USERNAME -->
<div class="account-modal" id="usernameModal">

    <div class="account-modal-content">

        <button class="modal-close" onclick="closeModal('usernameModal')">
            &times;
        </button>

        <div class="modal-icon">
            <i class="bx bx-user"></i>
        </div>

        <h3>Changer le nom d'utilisateur</h3>

        <form method="POST" action="Dispatch.php">

            <input type="hidden" name="action_compte" value="change_username">

            <label>Nouveau nom d'utilisateur</label>

            <input type="text"
                   name="nouveau_username"
                   value="<?php echo htmlspecialchars($_SESSION['Username'], ENT_QUOTES, 'UTF-8'); ?>"
                   required>

            <button type="submit" class="account-submit">
                Enregistrer
            </button>

        </form>

    </div>

</div>


<!-- MODALE CHANGEMENT MOT DE PASSE -->
<div class="account-modal" id="passwordModal">

    <div class="account-modal-content">

        <button class="modal-close" onclick="closeModal('passwordModal')">
            &times;
        </button>

        <div class="modal-icon">
            <i class="bx bx-lock-alt"></i>
        </div>

        <h3>Changer le mot de passe</h3>

        <form method="POST" action="Dispatch.php">

            <input type="hidden" name="action_compte" value="change_password">

            <label>Mot de passe actuel</label>
            <input type="password"
                   name="ancien_mot_de_passe"
                   required>

            <label>Nouveau mot de passe</label>
            <input type="password"
                   name="nouveau_mot_de_passe"
                   required
                   minlength="4">

            <label>Confirmer le nouveau mot de passe</label>
            <input type="password"
                   name="confirmation_mot_de_passe"
                   required
                   minlength="4">

            <button type="submit" class="account-submit">
                Modifier le mot de passe
            </button>

        </form>

    </div>

</div>

<style>
    /* CONTENEUR DU DROPDOWN */
.user-options-container {
    position: relative;
    display: inline-block;
}

.options-dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: 45px;
    width: 245px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 5px 25px rgba(0,0,0,0.15);
    padding: 8px;
    z-index: 1000;
}

.options-dropdown.active {
    display: block;
}

.options-dropdown button {
    display: flex;
    align-items: center;
    gap: 12px;
    width: 100%;
    padding: 12px;
    border: none;
    background: transparent;
    border-radius: 7px;
    cursor: pointer;
    font-size: 13px;
    color: #333;
    text-align: left;
}

.options-dropdown button:hover {
    background: #f0f6fa;
    color: #0879bd;
}

.options-dropdown button i {
    font-size: 18px;
}

.dropdown-divider {
    height: 1px;
    background: #eee;
    margin: 5px 0;
}

.options-dropdown .logout-option {
    color: #e53935;
}

.options-dropdown .logout-option:hover {
    background: #fff0f0;
    color: #d32f2f;
}

.options-dropdown form {
    margin: 0;
}

/* MODALES */
.account-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.45);
    z-index: 2000;
    justify-content: center;
    align-items: center;
    padding: 15px;
}

.account-modal.active {
    display: flex;
}

.account-modal-content {
    position: relative;
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 30px;
    border-radius: 14px;
    box-shadow: 0 10px 35px rgba(0,0,0,0.15);
    animation: modalAppear 0.2s ease;
}

@keyframes modalAppear {
    from {
        opacity: 0;
        transform: translateY(15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-close {
    position: absolute;
    right: 15px;
    top: 12px;
    border: none;
    background: none;
    font-size: 27px;
    cursor: pointer;
    color: #777;
}

.modal-icon {
    width: 50px;
    height: 50px;
    background: #e8f5fc;
    color: #0879bd;
    border-radius: 12px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 25px;
    margin-bottom: 15px;
}

.account-modal-content h3 {
    margin-bottom: 20px;
    color: #07538a;
}

.account-modal-content label {
    display: block;
    margin: 12px 0 6px;
    font-size: 13px;
    font-weight: 600;
}

.account-modal-content input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
    outline: none;
    box-sizing: border-box;
}

.account-modal-content input:focus {
    border-color: #0879bd;
}

.account-submit {
    width: 100%;
    margin-top: 22px;
    padding: 12px;
    background: #0879bd;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-weight: 600;
}

.account-submit:hover {
    background: #07538a;
}
</style>

<script>
    const optionsBtn = document.getElementById('optionsBtn');
const optionsDropdown = document.getElementById('optionsDropdown');

// Ouvrir / fermer le dropdown
if (optionsBtn && optionsDropdown) optionsBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    optionsDropdown.classList.toggle('active');
});

// Fermer si clic à l'extérieur
document.addEventListener('click', function(e) {
    if (optionsDropdown && optionsBtn && !optionsDropdown.contains(e.target) &&
        !optionsBtn.contains(e.target)) {
        optionsDropdown.classList.remove('active');
    }
});

// Ouvrir une modale
function openModal(id) {
    optionsDropdown.classList.remove('active');
    document.getElementById(id).classList.add('active');
}

// Fermer une modale
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

// Fermer en cliquant sur le fond
document.querySelectorAll('.account-modal').forEach(function(modal) {
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.classList.remove('active');
        }
    });
});
</script>

	</section>
    
	<!-- CONTENT -->
	<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../Include/script.js"></script>
</html>
