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
    $_SESSION['Fonction'] !== 'SinistreTP') {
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
    error_log('Connexion page Sinistre TP : ' . $connexion->connect_error);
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

            header("Location: Sinistre_TP.php?message=username_updated");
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

            header("Location: Sinistre_TP.php?message=password_updated");
            exit();

        } else {
            die("Erreur lors de la modification du mot de passe.");
        }
    }
}


?>


<?php
// session_start();


if (!isset($_SESSION["id_U"])) {
    header("Location: ../Authentification/connexion.php");
    exit();
}


if ($_SESSION["Fonction"] !== "SinistreTP") {
    session_destroy();
    header("Location: ../Authentification/connexion.php");
    exit();
}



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

if (empty($_SESSION['csrf_sinistre_tp'])) {
    $_SESSION['csrf_sinistre_tp'] = bin2hex(openssl_random_pseudo_bytes(16));
}
$csrfSinistreTP = $_SESSION['csrf_sinistre_tp'];

/* Action AJAX : prise en charge d'un dossier disponible */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action']) && $_POST['ajax_action'] === 'prendre_dossier') {
    header('Content-Type: application/json; charset=utf-8');

    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf_sinistre_tp'], $_POST['csrf'])) {
        http_response_code(403);
        echo json_encode(array('success' => false, 'message' => 'Session expirée. Rechargez la page.'));
        exit();
    }

    $qualification = isset($_POST['qualification']) ? $_POST['qualification'] : '';
    $numTP = isset($_POST['num_tp']) ? $_POST['num_tp'] : '';
    $prestataire = isset($_POST['prestataire']) ? $_POST['prestataire'] : '';
    $selectedIds = array();
    if (isset($_POST['ids']) && trim($_POST['ids']) !== '') {
        foreach (explode(',', $_POST['ids']) as $rawId) {
            $id = (int) $rawId;
            if ($id > 0 && !in_array($id, $selectedIds, true)) $selectedIds[] = $id;
        }
    }
    $idAgent = (int) $_SESSION['id_U'];

  
    $stmtUsername = $connexion->prepare('SELECT Username FROM utilisateur WHERE id_U = ? LIMIT 1');
    if (!$stmtUsername) {
        http_response_code(500);
        echo json_encode(array('success' => false, 'message' => 'Impossible de vérifier l’utilisateur connecté.'));
        exit();
    }
    $stmtUsername->bind_param('i', $idAgent);
    $stmtUsername->execute();
    $resultUsername = $stmtUsername->get_result();
    $rowUsername = $resultUsername ? $resultUsername->fetch_assoc() : null;
    $stmtUsername->close();
    $usernameAgent = $rowUsername && trim($rowUsername['Username']) !== '' ? trim($rowUsername['Username']) : '';
    if ($usernameAgent === '') {
        http_response_code(400);
        echo json_encode(array('success' => false, 'message' => 'Le pseudo de l’utilisateur connecté est introuvable.'));
        exit();
    }

    if (!in_array($qualification, array('TP', 'RD', 'URGENT'), true)) {
        http_response_code(400);
        echo json_encode(array('success' => false, 'message' => 'Catégorie invalide.'));
        exit();
    }

    $connexion->begin_transaction();
    try {
        if (count($selectedIds) > 0) {
            $placeholders = implode(',', array_fill(0, count($selectedIds), '?'));
            $sqlUpdate = "UPDATE tache_global
                             SET Evenement = 'Pris', traiter_par = ?
                           WHERE id_T_G IN ($placeholders)
                             AND Qualification = ?
                             AND IFNULL(Num_TP, '') = ?
                             AND IFNULL(Nom_prest, '') = ?
                             AND Statut_medical = 'TRANSMISE'
                             AND Evenement = 'Disponible'";
            $stmtUpdate = $connexion->prepare($sqlUpdate);
            if (!$stmtUpdate) { throw new Exception($connexion->error); }
            $types = 's' . str_repeat('i', count($selectedIds)) . 'sss';
            $params = array_merge(array($usernameAgent), $selectedIds, array($qualification, $numTP, $prestataire));
            $bind = array($types);
            foreach ($params as $key => $value) $bind[] = &$params[$key];
            call_user_func_array(array($stmtUpdate, 'bind_param'), $bind);
            if (!$stmtUpdate->execute()) { throw new Exception($stmtUpdate->error); }
            $affected = $stmtUpdate->affected_rows;
            $stmtUpdate->close();

            if ($affected !== count($selectedIds)) {
                throw new Exception('Certaines factures ne sont plus disponibles. Actualisez la page et réessayez.');
            }

            $sqlHistorique = "INSERT INTO sinistre_tp (ID_U, ID_T_G, Date_debut)
                              SELECT ?, tg.id_T_G, NOW()
                                FROM tache_global tg
                               WHERE tg.id_T_G IN ($placeholders)
                                 AND tg.Qualification = ?
                                 AND IFNULL(tg.Num_TP, '') = ?
                                 AND IFNULL(tg.Nom_prest, '') = ?
                                 AND tg.Evenement = 'Pris'
                                 AND NOT EXISTS (
                                     SELECT 1 FROM sinistre_tp st
                                      WHERE st.ID_T_G = tg.id_T_G
                                        AND st.Date_fin IS NULL
                                 )";
            $stmtHist = $connexion->prepare($sqlHistorique);
            if (!$stmtHist) { throw new Exception($connexion->error); }
            $histParams = array_merge(array($idAgent), $selectedIds, array($qualification, $numTP, $prestataire));
            $histTypes = 'i' . str_repeat('i', count($selectedIds)) . 'sss';
            $histBind = array($histTypes);
            foreach ($histParams as $key => $value) $histBind[] = &$histParams[$key];
            call_user_func_array(array($stmtHist, 'bind_param'), $histBind);
            if (!$stmtHist->execute()) { throw new Exception($stmtHist->error); }
            $stmtHist->close();
            $successMessage = count($selectedIds) . ' facture(s) prise(s) en charge avec succès.';
        } else {
            $sqlUpdate = "UPDATE tache_global
                             SET Evenement = 'Pris', traiter_par = ?
                           WHERE Qualification = ?
                             AND IFNULL(Num_TP, '') = ?
                             AND IFNULL(Nom_prest, '') = ?
                             AND Statut_medical = 'TRANSMISE'
                             AND Evenement = 'Disponible'";
            $stmtUpdate = $connexion->prepare($sqlUpdate);
            if (!$stmtUpdate) { throw new Exception($connexion->error); }
            $stmtUpdate->bind_param('ssss', $usernameAgent, $qualification, $numTP, $prestataire);
            if (!$stmtUpdate->execute()) { throw new Exception($stmtUpdate->error); }
            $affected = $stmtUpdate->affected_rows;
            $stmtUpdate->close();
            if ($affected < 1) throw new Exception('Ce dossier n’est plus disponible. Il a peut-être déjà été pris.');

            $sqlHistorique = "INSERT INTO sinistre_tp (ID_U, ID_T_G, Date_debut)
                              SELECT ?, tg.id_T_G, NOW()
                                FROM tache_global tg
                               WHERE tg.Qualification = ?
                                 AND IFNULL(tg.Num_TP, '') = ?
                                 AND IFNULL(tg.Nom_prest, '') = ?
                                 AND tg.Statut_medical = 'TRANSMISE'
                                 AND tg.Evenement = 'Pris'
                                 AND NOT EXISTS (
                                     SELECT 1 FROM sinistre_tp st
                                      WHERE st.ID_T_G = tg.id_T_G
                                        AND st.Date_fin IS NULL
                                 )";
            $stmtHist = $connexion->prepare($sqlHistorique);
            if (!$stmtHist) { throw new Exception($connexion->error); }
            $stmtHist->bind_param('isss', $idAgent, $qualification, $numTP, $prestataire);
            if (!$stmtHist->execute()) { throw new Exception($stmtHist->error); }
            $stmtHist->close();
            $successMessage = 'Dossier pris en charge avec succès.';
        }

        $connexion->commit();
        echo json_encode(array('success' => true, 'message' => $successMessage));
        exit();
    } catch (Exception $e) {
        $connexion->rollback();
        http_response_code(409);
        echo json_encode(array('success' => false, 'message' => $e->getMessage()));
        exit();
    }
}


$sqlDossiers = "SELECT tg.id_T_G, tg.Qualification, tg.Num_TP, tg.Nom_prest,
                       tg.Societe, tg.Num_Fac, tg.Montant, tg.Date_reception,
                       tg.Date_demande, tg.Nbr_fact, tg.Designation,
                       tg.Matricule_patient, tg.Nbr_piece, tg.Piece,
                       tg.Observation,
tg.Observation_medicale,


COALESCE(
    (
        SELECT u.Username
        FROM sinistre_tp st
        INNER JOIN utilisateur u
            ON u.id_U = st.ID_U
        WHERE st.ID_T_G = tg.id_T_G
        ORDER BY st.Date_debut DESC
        LIMIT 1
    ),
    tg.traiter_par
) AS traiter_par,

tg.Motif_exclusion,
tg.Dic_destinataire,
                       tg.Dic_explication, tg.Statut_medical, tg.Evenement,
                       (SELECT GROUP_CONCAT(DISTINCT u.Username ORDER BY u.Username SEPARATOR ', ')
                          FROM medecin_conseil mc
                          INNER JOIN utilisateur u ON u.id_U = mc.id_U
                         WHERE mc.id_T_G = tg.id_T_G) AS Medecin_conseil
                  FROM tache_global tg
                 WHERE tg.Statut_medical = 'TRANSMISE'
                   AND tg.Evenement IN ('Disponible', 'Pris')
                 ORDER BY tg.Date_reception DESC, tg.id_T_G DESC";
$resultDossiers = $connexion->query($sqlDossiers);
$initialRecords = array();
if ($resultDossiers) {
    while ($rowDossier = $resultDossiers->fetch_assoc()) {
        $initialRecords[] = array(
            'id' => (string) $rowDossier['id_T_G'],
            'status' => $rowDossier['Qualification'],
            'tpNumber' => $rowDossier['Num_TP'],
            'requestNumber' => $rowDossier['Num_TP'],
            'providerName' => $rowDossier['Nom_prest'],
            'insuredName' => $rowDossier['Nom_prest'],
            'companyName' => $rowDossier['Societe'],
            'invoiceNumber' => $rowDossier['Num_Fac'],
            'amount' => $rowDossier['Montant'],
            'receivedDate' => $rowDossier['Date_reception'],
            'requestDate' => $rowDossier['Date_demande'],
            'invoiceCount' => $rowDossier['Nbr_fact'],
            'designation' => $rowDossier['Designation'],
            'patientNumber' => $rowDossier['Matricule_patient'],
            'pieceCount' => $rowDossier['Nbr_piece'],
            'piece' => $rowDossier['Piece'],
            'observation' => $rowDossier['Observation'],
            'medicalObservation' => $rowDossier['Observation_medicale'],
            'exclusionReason' => $rowDossier['Motif_exclusion'],
            'dicDestination' => $rowDossier['Dic_destinataire'],
            'dicExplanation' => $rowDossier['Dic_explication'],
            'workflowStatus' => $rowDossier['Statut_medical'],
            'eventStatus' => $rowDossier['Evenement'],
            'traiterPar' => $rowDossier['traiter_par'],
            'doctor' => $rowDossier['Medecin_conseil'],
            'receptionSentAt' => '1',
            'medicalSentAt' => '1'
        );
    }
    $resultDossiers->free();
}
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
    <link rel="stylesheet" href="Sinistre_TP.css">
	

	<title>MCI Care | Mada</title>
</head>
<body>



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


		<ul class="side-menu top">
			
			
<li class="sla-menu active">
    <a href="Sinistre_TP.php" class="sla-toggle">
        <i class="bx bx-briefcase"></i>
        <span class="text">Dossiers reçus</span>
   
    </a>

  
</li>

<li >
    <a href="Sinistre_TP.php" class="sla-toggle">
        <i class="bx bx-task"></i>
        <span class="text">Mes tâches</span>
      
    </a>

  
</li>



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
		
		</ul>
		
	</section>




	<section id="content">

		<nav>
			<i class="bx bx-menu"></i>
			
			<a href="#" class="nav-link"><h3>Tiers Payant</h3></a>
			<form action="#">
				<div class="form-input">
				
				</div>
			</form>
			
			
			<a href="#" class="profile">
				<img src="../../img/avatar.jpg">
			</a>
		  <?php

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
			<a href="#" class="notification" aria-label="Notifications">
				<i class='bx bxs-bell'></i>
				<span class="num">8</span>
			</a>
			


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

        <form method="POST" action="Sinistre_TP.php">
            <input type="hidden" name="action_compte" value="logout">

            <button type="submit" class="logout-option">
                <i class="bx bx-log-out"></i>
                Déconnexion
            </button>
        </form>

    </div>

</div>
<style>

</style>

		</nav>
	
	 <main class="dashboard">

    
        <div class="page-heading">
            <span class="heading-icon">
                <i class="bx bx-folder-open"></i>
            </span>
            <div>
                <h1>Dossiers reçus</h1>
                <div class="breadcrumb">
                    Tiers payant
                    <i class="bx bx-chevron-right"></i>
                    <b>Gestion des factures</b>
                </div>
            </div>
        </div>

   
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
     
                    </style>
                    <div>
                        <h2 id="tableTitle">Dossiers – Tiers Payant</h2>
                       
                    </div>
                </div>

                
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
            
                <div class="sinistre-event-tabs">
                    <a href="#" id="tabDisponible" class="btn btn-light btn-small sinistre-event-tab active">Disponible <span id="countDisponible" class="sinistre-tab-count">0</span></a>
                    <a href="#" id="tabPris" class="btn btn-light btn-small sinistre-event-tab">Pris <span id="countPris" class="sinistre-tab-count">0</span></a>
                </div>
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

                
<div id="sinistreInvoiceCounters"
     class="sinistre-invoice-counters"
     style="display:none;">
</div>

                    <div class="range-take-control" id="rangeTakeControl">
                        <label for="invoiceRange">Factures à prendre en charge</label>
                        <input type="text" id="invoiceRange" placeholder="Ex. 1-110" autocomplete="off" aria-label="Plage des numéros de factures">
                        <button class="btn btn-primary" id="takeInvoiceRange" type="button">Prendre la plage</button>
                    </div>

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

            <button class="btn btn-green" id="sendFromDetails" type="button">
                <i class="bx bx-check-circle"></i>
                Prendre en charge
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



<div class="toast-area" id="toastArea"></div>



<script>
document.addEventListener('DOMContentLoaded', function () {
    'use strict';

  
    const records = <?php echo json_encode($initialRecords, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const csrfToken = <?php echo json_encode($csrfSinistreTP); ?>;
    const $ = function (id) { return document.getElementById(id); };
    const statusNames = {TP: 'Tiers Payant', RD: 'Remboursement Direct', URGENT: 'Urgent'};
    let currentStatus = 'TP';
    let currentEvent = new URLSearchParams(window.location.search).get('etat') === 'Pris' ? 'Pris' : 'Disponible';
    let activeGroup = null;

    function escapeHTML(value) {
        return String(value === null || value === undefined ? '' : value).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }
    function normalize(value) { return String(value || '').trim().toLowerCase(); }
    function money(value) { return Number(value || 0).toLocaleString('fr-FR') + ' Ar'; }
    function dateFormat(value) {
        if (!value) return '—';
        var p = String(value).substring(0, 10).split('-');
        return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : value;
    }
    function toast(message, type) {
        var area = $('toastArea');
        if (!area) { alert(message); return; }
        var el = document.createElement('div');
        el.className = 'toast ' + (type || 'success');
        el.textContent = message;
        area.appendChild(el);
        window.setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 3500);
    }
    function groupKey(item) {
        var number = item.status === 'RD' ? (item.requestNumber || item.tpNumber) : item.tpNumber;
        var provider = item.status === 'RD' ? (item.insuredName || item.providerName) : item.providerName;
        return [item.status, normalize(number), normalize(provider)].join('|');
    }
    function getGroups(category, eventStatus) {
        var map = {};
        records.forEach(function (item) {
            if (item.status !== category || item.eventStatus !== eventStatus) return;
            var key = groupKey(item);
            if (!map[key]) {
                map[key] = {key:key, status:category, tpNumber:item.status === 'RD' ? (item.requestNumber || item.tpNumber || '') : (item.tpNumber || ''), providerName:item.status === 'RD' ? (item.insuredName || item.providerName || '') : (item.providerName || ''), items:[]};
            }
            map[key].items.push(item);
        });
        return Object.keys(map).map(function (key) { return map[key]; });
    }
    function getGroup(key) {
        var groups = getGroups(currentStatus, currentEvent);
        for (var i=0; i<groups.length; i++) if (groups[i].key === key) return groups[i];
        return null;
    }



function renderSinistreInvoiceCounters() {

    var container = $('sinistreInvoiceCounters');

    if (!container) return;

  
    if (currentEvent !== 'Pris') {
        container.style.display = 'none';
        container.innerHTML = '';
        return;
    }

    var counters = {};

    records.forEach(function (item) {

      
        if (
            item.status !== currentStatus ||
            item.eventStatus !== 'Pris'
        ) {
            return;
        }

        var username = String(item.traiterPar || '').trim();

        if (username === '') {
            username = 'Agent non identifié';
        }

        if (!counters[username]) {
            counters[username] = 0;
        }

      
        counters[username]++;
    });

    var usernames = Object.keys(counters).sort(function (a, b) {
        return a.localeCompare(b, 'fr', {
            sensitivity: 'base'
        });
    });

    if (usernames.length === 0) {
        container.style.display = 'none';
        container.innerHTML = '';
        return;
    }

    var html = '';

    html += '<div class="sinistre-counter-title">';
    html += '<i class="bx bx-bar-chart-alt-2"></i>';
    html += ' Factures prises par agent';
    html += '</div>';

    html += '<div class="sinistre-counter-list">';

    usernames.forEach(function (username) {

        html += '<div class="sinistre-counter-item">';

        html += '<span class="sinistre-counter-name">';
        html += '<i class="bx bx-user"></i>';
        html += escapeHTML(username);
        html += '</span>';

        html += '<strong>';
        html += counters[username].toLocaleString('fr-FR');
        html += ' facture(s)';
        html += '</strong>';

        html += '</div>';
    });

    html += '</div>';

    container.innerHTML = html;
    container.style.display = 'block';
}
    function updateTabs() {
        $('tabDisponible').classList.toggle('active', currentEvent === 'Disponible');
        $('tabPris').classList.toggle('active', currentEvent === 'Pris');
        $('countDisponible').textContent = getGroups(currentStatus, 'Disponible').length;
        $('countPris').textContent = getGroups(currentStatus, 'Pris').length;
    }
    function render() {
        $('tableTitle').textContent = 'Dossiers – ' + statusNames[currentStatus];
        var images = {TP:'../../img/TP.jpg', RD:'../../img/RD.jpg', URGENT:'../../img/URGENT.png'};
        $('tableCategoryImage').src = images[currentStatus];
        ['TP','RD','URGENT'].forEach(function (category) {
            $('count' + category).textContent = getGroups(category, currentEvent).length;
        });
        document.querySelectorAll('.category-card').forEach(function (card) {
            card.classList.toggle('active', card.getAttribute('data-status') === currentStatus);
        });
        updateTabs();
        var head = $('summaryBody').closest('table').querySelector('thead');
        head.innerHTML = currentStatus === 'RD'
            ? '<tr><th>Numéro demande</th><th>Assuré principal</th><th>Date demande</th><th>Société</th><th>Nombre de factures</th><th>Montant total</th><th>Statut</th><th>Actions</th></tr>'
            : '<tr><th>Numéro TP</th><th>Nom prestataire</th><th>Date réception</th><th>Total factures</th><th>Médecin conseil</th><th>Observation</th><th>Statut</th><th>Actions</th></tr>';

        var query = normalize($('searchInput').value);
        var date = $('dateFilter').value;
        var allGroups = getGroups(currentStatus, currentEvent);
        var groups = allGroups.filter(function (group) {
            var first = group.items[0];
            var searchableText = normalize(group.tpNumber + ' ' + group.providerName + ' ' + (first.companyName || ''));
            return (!query || searchableText.indexOf(query) !== -1) &&
                (!date || group.items.some(function (item) {
                    var itemDate = currentStatus === 'RD' ? item.requestDate : item.receivedDate;
                    return String(itemDate || '').substring(0, 10) === date;
                }));
        });

        $('summaryBody').innerHTML = groups.length ? groups.map(function (group) {
            var first = group.items[0];
            var total = group.items.reduce(function (sum, item) { return sum + Number(item.amount || 0); }, 0);
            var rowKey = encodeURIComponent(group.key);
            var actions = '<span class="cell-sub">Consulter le détail</span>';
            if (currentStatus === 'RD') {
                return '<tr class="summary-row" data-key="' + rowKey + '" title="Cliquer pour consulter le dossier"><td><strong>' + escapeHTML(group.tpNumber) + '</strong></td><td>' + escapeHTML(group.providerName) + '<span class="cell-sub">' + group.items.length + ' facture(s)</span></td><td>' + dateFormat(first.requestDate) + '</td><td>' + escapeHTML(first.companyName || '—') + '</td><td>' + group.items.length + '</td><td><strong>' + money(total) + '</strong></td><td><span class="status-pill">' + escapeHTML(currentEvent) + '</span></td><td>' + actions + '</td></tr>'; 
            }
            var count = group.items.reduce(function (sum, item) { return sum + Number(item.invoiceCount || 1); }, 0);
            var observations = [];
            group.items.forEach(function (item) {
                var value = item.medicalObservation || item.observation;
                if (value && observations.indexOf(value) === -1) observations.push(value);
            });
            return '<tr class="summary-row" data-key="' + rowKey + '" title="Cliquer pour consulter le dossier"><td><strong>' + escapeHTML(group.tpNumber) + '</strong></td><td>' + escapeHTML(group.providerName) + '<span class="cell-sub">' + group.items.length + ' facture(s)</span></td><td>' + dateFormat(first.receivedDate) + '</td><td>' + count + '</td><td>' + escapeHTML(first.doctor || '—') + '</td><td>' + escapeHTML((observations.join(' · ') || '—').substring(0, 55)) + '</td><td><span class="status-pill">' + escapeHTML(currentEvent) + '</span></td><td>' + actions + '</td></tr>'; 
        }).join('') : '<tr><td colspan="8"><div class="empty-state"><i class="bx bx-folder-open"></i><strong>Aucun dossier trouvé</strong><span>Aucun dossier ne correspond à votre recherche dans cette liste.</span></div></td></tr>';
        $('resultInfo').textContent = groups.length + ' dossier(s) affiché(s) sur ' + allGroups.length;
    }

    function showDetails(key) {
        var group = getGroup(key);
        if (!group) { toast('Ce dossier n’est plus disponible dans cette liste.', 'error'); return; }
        activeGroup = key;
        var first = group.items[0];
        var isRD = group.status === 'RD';
        $('detailsTitle').textContent = (isRD ? 'Demande RD – ' : 'Dossier – ') + group.tpNumber + (isRD ? '' : ' – ' + group.providerName);
        $('detailsMeta').innerHTML = '<span class="status-pill">' + escapeHTML(statusNames[group.status]) + '</span><span class="status-pill">' + group.items.length + ' facture(s)</span><span class="status-pill">' + escapeHTML(first.doctor || '') + '</span><span class="status-pill">' + escapeHTML(currentEvent) + '</span>';
        var head = $('detailsBodyTable').querySelector('thead');
        head.innerHTML = isRD
            ? '<tr><th>N°</th><th>Numéro facture</th><th>Société</th><th>Montant</th><th>Pièce</th><th>Patient</th><th>Médecin</th><th>Observation médicale</th><th>Statut</th><th>Traité par</th></tr>'
            : '<tr><th>N°</th><th>Numéro facture</th><th>Société</th><th>Montant</th><th>Date réception</th><th>Médecin</th><th>Observation médicale</th><th>Exclusion / DIC</th><th>Statut</th><th>Traité par</th></tr>';

        $('detailsBody').innerHTML = group.items.map(function (item, index) {
            var observation = item.medicalObservation || item.observation || '—';
            var workflow = item.workflowStatus || item.condition || item.statut || 'TRANSMISE';
            var extra = item.exclusionReason || item.dicExplanation || '—';
            var invoice = item.invoiceNumber || item.numFac || item.invoice_number || '—';
            var company = item.companyName || '—';
            var traiterPar = String(item.traiterPar || '').trim() || '—';
            if (isRD) {
                return '<tr data-record-id="' + escapeHTML(item.id) + '"><td><strong>' + (index + 1) + '</strong></td><td><strong>' + escapeHTML(invoice) + '</strong></td><td>' + escapeHTML(company) + '</td><td><strong>' + money(item.amount) + '</strong></td><td>' + escapeHTML(item.piece || '—') + '</td><td>' + escapeHTML(item.patientNumber || item.matriculePatient || '—') + '</td><td>' + escapeHTML(item.doctor || '—') + '</td><td>' + escapeHTML(observation) + '</td><td><span class="status-pill">' + escapeHTML(workflow) + '</span></td><td>' + escapeHTML(traiterPar) + '</td></tr>';
            }
            return '<tr data-record-id="' + escapeHTML(item.id) + '"><td><strong>' + (index + 1) + '</strong></td><td><strong>' + escapeHTML(invoice) + '</strong></td><td>' + escapeHTML(company) + '</td><td><strong>' + money(item.amount) + '</strong></td><td>' + dateFormat(item.receivedDate) + '</td><td>' + escapeHTML(item.doctor || '—') + '</td><td>' + escapeHTML(observation) + '</td><td>' + escapeHTML(extra) + '</td><td><span class="status-pill">' + escapeHTML(workflow) + '</span></td><td>' + escapeHTML(traiterPar) + '</td></tr>';
        }).join('');

        detailFilters.clear();
        decorateDetailHeaders();
        $('searchModification').value = '';
        $('searchModification').oninput = function () { applyDetailFilters(); };
        $('invoiceRange').value = '';
        $('takeInvoiceRange').disabled = currentEvent !== 'Disponible';
       $('rangeTakeControl').style.display =
    currentEvent === 'Disponible' ? 'flex' : 'none';


renderSinistreInvoiceCounters();

$('sendFromDetails').style.display =
    currentEvent === 'Disponible' ? '' : 'none';
        $('sendFromDetails').innerHTML = '<i class="bx bx-check-circle"></i> Prendre tout le dossier';
        $('sendFromDetails').disabled = currentEvent !== 'Disponible';
        $('detailsModal').classList.add('show');
    }

 
    var detailFilters = new Map();
    var currentFilterColumn = null;
    var currentFilterValues = [];
    var temporaryFilterValues = new Set();
    var detailSort = {column:null, direction:null};

    function getColumnValues(columnIndex) {
        var values = [];
        $('detailsBody').querySelectorAll('tr').forEach(function (row) {
            var cell = row.children[columnIndex];
            if (cell) values.push(cell.textContent.trim() || '—');
        });
        return values.filter(function (value, index) { return values.indexOf(value) === index; }).sort(function (a,b) {
            return a.localeCompare(b, 'fr', {sensitivity:'base', numeric:true});
        });
    }
    function decorateDetailHeaders() {
        $('detailsBodyTable').querySelectorAll('thead th').forEach(function (th, index, headers) {
            if (index === headers.length - 1 || th.querySelector('.excel-filter-btn')) return;
            var button = document.createElement('button');
            button.type = 'button'; button.className = 'excel-filter-btn';
            button.title = 'Filtrer cette colonne';
            button.innerHTML = '<i class="bx bx-filter"></i>';
            button.dataset.filterColumn = index;
            th.appendChild(button);
        });
        updateFilterButtons();
    }
    function updateFilterButtons() {
        document.querySelectorAll('.excel-filter-btn').forEach(function (button) {
            var active = detailFilters.has(Number(button.dataset.filterColumn));
            button.classList.toggle('filtered', active);
            button.innerHTML = active ? '<i class="bx bx-filter-alt"></i>' : '<i class="bx bx-filter"></i>';
        });
    }
    function renderExcelFilterOptions() {
        var container = $('excelFilterOptions');
        var query = normalize($('excelFilterSearch').value);
        var values = currentFilterValues.filter(function (value) { return normalize(value).indexOf(query) !== -1; });
        if (!values.length) { container.innerHTML = '<div class="excel-filter-empty">Aucune valeur trouvée.</div>'; return; }
        container.innerHTML = values.map(function (value) {
            return '<label class="excel-filter-option"><input type="checkbox" data-excel-value="' + escapeHTML(value) + '" ' + (temporaryFilterValues.has(value) ? 'checked' : '') + '><span>' + escapeHTML(value) + '</span></label>';
        }).join('');
        container.querySelectorAll('input[type="checkbox"]').forEach(function (input) {
            input.addEventListener('change', function () {
                var value = this.getAttribute('data-excel-value');
                if (this.checked) temporaryFilterValues.add(value); else temporaryFilterValues.delete(value);
            });
        });
    }
    function openExcelFilter(button) {
        currentFilterColumn = Number(button.dataset.filterColumn);
        var headers = $('detailsBodyTable').querySelectorAll('thead th');
        currentFilterValues = getColumnValues(currentFilterColumn);
        temporaryFilterValues = detailFilters.has(currentFilterColumn) ? new Set(detailFilters.get(currentFilterColumn)) : new Set(currentFilterValues);
        $('excelFilterTitle').textContent = 'Filtrer : ' + headers[currentFilterColumn].textContent.replace(/\s+/g,' ').trim();
        $('excelFilterSearch').value = '';
        renderExcelFilterOptions();
        var menu = $('excelFilterMenu'); var rect = button.getBoundingClientRect();
        menu.classList.add('show');
        var width = 270; var height = Math.min(menu.scrollHeight, 420);
        var left = Math.max(8, Math.min(rect.right - width, window.innerWidth - width - 8));
        var top = rect.bottom + 5;
        if (top + height > window.innerHeight - 8) top = rect.top - height - 5;
        menu.style.left = left + 'px'; menu.style.top = Math.max(8, top) + 'px';
    }
    function applyDetailFilters() {
        var query = normalize($('searchModification').value);
        $('detailsBody').querySelectorAll('tr').forEach(function (row) {
            var visible = !query || normalize(row.children[2] ? row.children[2].textContent : '').indexOf(query) !== -1;
            detailFilters.forEach(function (selected, index) {
                var cell = row.children[index]; var value = cell ? (cell.textContent.trim() || '—') : '';
                if (!selected.has(value)) visible = false;
            });
            row.style.display = visible ? '' : 'none';
        });
        updateFilterButtons();
    }
    function sortDetailColumn(columnIndex, direction) {
        var tbody = $('detailsBody'); var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        rows.sort(function (a,b) {
            var va = a.children[columnIndex] ? a.children[columnIndex].textContent.trim() : '';
            var vb = b.children[columnIndex] ? b.children[columnIndex].textContent.trim() : '';
            var cmp = va.localeCompare(vb, 'fr', {sensitivity:'base', numeric:true});
            return direction === 'asc' ? cmp : -cmp;
        });
        rows.forEach(function (row) { tbody.appendChild(row); });
        detailSort = {column:columnIndex, direction:direction};
        $('excelFilterMenu').classList.remove('show'); applyDetailFilters();
    }

    $('excelFilterSearch').addEventListener('input', renderExcelFilterOptions);
    $('excelFilterApply').addEventListener('click', function () {
        if (currentFilterColumn === null) return;
        if (temporaryFilterValues.size === currentFilterValues.length) detailFilters.delete(currentFilterColumn);
        else detailFilters.set(currentFilterColumn, new Set(temporaryFilterValues));
        $('excelFilterMenu').classList.remove('show'); applyDetailFilters();
    });
    $('excelFilterClear').addEventListener('click', function () {
        if (currentFilterColumn === null) return;
        detailFilters.delete(currentFilterColumn); temporaryFilterValues = new Set(currentFilterValues);
        $('excelFilterMenu').classList.remove('show'); applyDetailFilters();
    });
    $('excelSortAsc').addEventListener('click', function () { if (currentFilterColumn !== null) sortDetailColumn(currentFilterColumn, 'asc'); });
    $('excelSortDesc').addEventListener('click', function () { if (currentFilterColumn !== null) sortDetailColumn(currentFilterColumn, 'desc'); });
    $('detailsBodyTable').querySelector('thead').addEventListener('click', function (event) {
        var button = event.target.closest('.excel-filter-btn'); if (!button) return;
        if ($('excelFilterMenu').classList.contains('show') && currentFilterColumn === Number(button.dataset.filterColumn)) $('excelFilterMenu').classList.remove('show');
        else openExcelFilter(button);
    });
    document.addEventListener('click', function (event) {
        var menu = $('excelFilterMenu');
        if (menu.classList.contains('show') && !menu.contains(event.target) && !event.target.closest('.excel-filter-btn')) menu.classList.remove('show');
    });

    function takeInvoiceRange() {
        var group = getGroup(activeGroup);
        if (!group || currentEvent !== 'Disponible') return;
        var raw = $('invoiceRange').value.trim();
        var match = raw.match(/^(\d+)\s*-\s*(\d+)$/);
        if (!match) { toast('Saisissez une plage valide, par exemple 1-110.', 'error'); return; }
        var start = parseInt(match[1], 10), end = parseInt(match[2], 10);
        if (start < 1 || end < start || end > group.items.length) {
            toast('La plage doit être comprise entre 1 et ' + group.items.length + '.', 'error'); return;
        }
        var selected = group.items.slice(start - 1, end);
        var ids = selected.map(function (item) { return parseInt(item.id, 10); });
        if (ids.some(function (id) { return !id || isNaN(id); })) { toast('Identifiant de facture invalide.', 'error'); return; }
        if (!window.confirm('Prendre en charge les factures n° ' + start + ' à ' + end + ' (' + selected.length + ' facture(s)) ?')) return;
        var first = group.items[0];
        var form = new FormData();
        form.append('ajax_action', 'prendre_dossier');
        form.append('csrf', csrfToken);
        form.append('qualification', group.status);
        form.append('num_tp', first.tpNumber || first.requestNumber || '');
        form.append('prestataire', first.providerName || first.insuredName || '');
        form.append('ids', ids.join(','));
        fetch(window.location.pathname, {method:'POST', body:form, credentials:'same-origin'})
            .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.message || 'Erreur serveur.'); return data; }); })
            .then(function (data) {
                toast(data.message || 'Factures prises en charge.');
                window.location.href = window.location.pathname + '?categorie=' + encodeURIComponent(currentStatus) + '&etat=Pris';
            })
            .catch(function (error) { toast(error.message || 'Impossible de prendre ces factures.', 'error'); });
    }

    function takeGroup(key) {
        var group = getGroup(key);
        if (!group || currentEvent !== 'Disponible') return;
        if (!window.confirm('Confirmer la prise en charge de ce dossier ?')) return;
        var first = group.items[0];
        var form = new FormData();
        form.append('ajax_action', 'prendre_dossier');
        form.append('csrf', csrfToken);
        form.append('qualification', group.status);
        form.append('num_tp', first.tpNumber || first.requestNumber || '');
        form.append('prestataire', first.providerName || first.insuredName || '');
        fetch(window.location.pathname, {method:'POST', body:form, credentials:'same-origin'})
            .then(function (response) { return response.json().then(function (data) { if (!response.ok) throw new Error(data.message || 'Erreur serveur.'); return data; }); })
            .then(function (data) { toast(data.message || 'Dossier pris en charge.'); window.location.href = window.location.pathname + '?categorie=' + encodeURIComponent(currentStatus) + '&etat=Pris'; })
            .catch(function (error) { toast(error.message || 'Impossible de prendre ce dossier.', 'error'); });
    }

    $('categoryCards').addEventListener('click', function (event) {
        var card = event.target.closest('[data-status]');
        if (!card) return;
        currentStatus = card.getAttribute('data-status');
        $('searchInput').value = '';
        $('dateFilter').value = '';
        $('searchInput').placeholder = currentStatus === 'RD' ? 'Rechercher N° demande ou assuré...' : 'Rechercher N° TP ou prestataire...';
        render();
    });
    $('tabDisponible').addEventListener('click', function (event) { event.preventDefault(); currentEvent = 'Disponible'; render(); });
    $('tabPris').addEventListener('click', function (event) { event.preventDefault(); currentEvent = 'Pris'; render(); });
    $('searchInput').addEventListener('input', render);
    $('dateFilter').addEventListener('change', render);
    $('resetFilters').addEventListener('click', function () { $('searchInput').value=''; $('dateFilter').value=''; render(); });
    $('summaryBody').addEventListener('click', function (event) {
        var row = event.target.closest('tr[data-key]');
        if (!row) return;
        showDetails(decodeURIComponent(row.getAttribute('data-key')));
    });
    $('sendFromDetails').addEventListener('click', function () { if (activeGroup) takeGroup(activeGroup); });
    $('takeInvoiceRange').addEventListener('click', takeInvoiceRange);
    $('invoiceRange').addEventListener('keydown', function (event) { if (event.key === 'Enter') takeInvoiceRange(); });
    $('backToSummary').addEventListener('click', function () { $('detailsModal').classList.remove('show'); activeGroup=null; });
    document.querySelectorAll('[data-close]').forEach(function (button) {
        button.addEventListener('click', function () { var modal = $(button.getAttribute('data-close')); if (modal) modal.classList.remove('show'); });
    });
    $('footerYear').textContent = new Date().getFullYear();
    if (new URLSearchParams(window.location.search).get('categorie')) {
        var initialCategory = new URLSearchParams(window.location.search).get('categorie');
        if (['TP','RD','URGENT'].indexOf(initialCategory) !== -1) currentStatus = initialCategory;
    }
    render();
});
</script>

<div class="account-modal" id="usernameModal">

    <div class="account-modal-content">

        <button class="modal-close" onclick="closeModal('usernameModal')">
            &times;
        </button>

        <div class="modal-icon">
            <i class="bx bx-user"></i>
        </div>

        <h3>Changer le nom d'utilisateur</h3>

        <form method="POST" action="Sinistre_TP.php">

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



<div class="account-modal" id="passwordModal">

    <div class="account-modal-content">

        <button class="modal-close" onclick="closeModal('passwordModal')">
            &times;
        </button>

        <div class="modal-icon">
            <i class="bx bx-lock-alt"></i>
        </div>

        <h3>Changer le mot de passe</h3>

        <form method="POST" action="Sinistre_TP.php">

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

</style>

<script>
    const optionsBtn = document.getElementById('optionsBtn');
const optionsDropdown = document.getElementById('optionsDropdown');


if (optionsBtn && optionsDropdown) optionsBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    optionsDropdown.classList.toggle('active');
});


document.addEventListener('click', function(e) {
    if (optionsDropdown && optionsBtn && !optionsDropdown.contains(e.target) &&
        !optionsBtn.contains(e.target)) {
        optionsDropdown.classList.remove('active');
    }
});


function openModal(id) {
    optionsDropdown.classList.remove('active');
    document.getElementById(id).classList.add('active');
}


function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}


document.querySelectorAll('.account-modal').forEach(function(modal) {
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            modal.classList.remove('active');
        }
    });
});
</script>

	</section>
    

	<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../../Include/script.js"></script>
</html>
