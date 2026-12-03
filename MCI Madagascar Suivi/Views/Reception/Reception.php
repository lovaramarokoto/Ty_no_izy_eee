
<?php
// =========================================
// TRAITEMENT DE LA DECONNEXION
// =========================================


?>

<?php
session_start();


?>

<?php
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


// Récupérer les utilisateurs ayant la fonction Médecin conseil
$sql = "SELECT id_U, Username
        FROM utilisateur
        WHERE Fonction = 'Medecin conseil'
        ORDER BY Username ASC";

$resultatMedecins = $connexion->query($sql);

if (!$resultatMedecins) {
    die("Erreur lors du chargement des médecins-conseils.");
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="../../boxicons/specimen_files/css/boxicons.min.css">
<link rel="stylesheet" href="../../Include/css2.css">
<link rel="stylesheet" href="../../Include/style.css">
<link rel="stylesheet" href="Reception.css">

<title>MCI Care | Mada</title>


</head>

<body>

<section id="sidebar">
    <a href="#" class="brand">
        <img src="../../img/logo.png" class="brand-logo" alt="Logo MCI Care">
        <div class="brand-collaboration">
            <img src="../../img/Esprit d’équipe et collaboration.png"
                 alt="Esprit d’équipe et collaboration"
                 class="collaboration-img">
        </div>
    </a>

    <ul class="side-menu top">
        <li class="active">
            <a href="#"><i class="bx bx-task"></i><span class="text">Mes tâches</span></a>
        </li>
        <li>
            <a href="#"><i class="bx bx-trending-up"></i><span class="text">Mon SLA</span></a>
        </li>
        <li>
            <a href="#"><i class="bx bx-history"></i><span class="text">Historiques</span></a>
        </li>
    </ul>
</section>

<section id="content">

    <nav>
        <i class="bx bx-menu"></i>
        <a href="#" class="nav-link"><h3>Réception</h3></a>
        <div style="flex:1"></div>
        <a href="#" class="profile"><img src="../../img/avatar.jpg" alt="Profil"></a>
     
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
        <i class="bx bx-wifi" style="color:#22c55e"></i>
        <a href="#" class="notification">
            <i class="bx bxs-bell"></i>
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

        <form method="POST" action="Reception.php">
            <input type="hidden" name="action_compte" value="logout">

            <button type="submit" class="logout-option">
                <i class="bx bx-log-out"></i>
                Déconnexion
            </button>
        </form>
        <?php
        if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['action_compte']) &&
    $_POST['action_compte'] === 'logout'
) {
    // Vider les variables de session
    $_SESSION = [];

    // Supprimer le cookie de session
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

    // Détruire la session
    session_destroy();

    // Redirection immédiate
    header("Location: ../Authentification/connexion.php");
    exit();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION["id_U"])) {
    header("Location: ../Authentification/connexion.php");
    exit();
}

// Vérifier sa fonction
if ($_SESSION["Fonction"] !== "Reception") {
    session_destroy();
    header("Location: ../Authentification/connexion.php");
    exit();
}

?>

    </div>

</div>
    </nav>

    <main class="dashboard">

        <div class="page-heading">
            <span class="heading-icon"><i class="bx bx-task"></i></span>
            <div>
                <h1>Mes tâches</h1>
                <div class="breadcrumb">
                    Réception <i class="bx bx-chevron-right"></i>
                    <b>Gestion des factures</b>
                </div>
            </div>
        </div>

        <!-- notification changement nom -->
        <?php
if (isset($_GET['message'])) {

    if ($_GET['message'] === 'username_updated') {
        echo '<div class="success-message">
                Nom d’utilisateur modifié avec succès !
              </div>';
    }

    if ($_GET['message'] === 'password_updated') {
        echo '<div class="success-message">
                Mot de passe modifié avec succès !
              </div>';
    }
}
?>

<style>
    .success-message {
    background: #e8f8ef;
    color: #16834a;
    padding: 13px 18px;
    border-radius: 8px;
    margin: 15px 0;
    font-size: 13px;
}
</style>

        <div class="category-cards" id="categoryCards">

            <button class="category-card tp active" data-status="TP" type="button">
                <span class="cat-icon"><img src="../../img/TP.jpg" alt="TP"></span>
                <span class="cat-copy">
                    <small>INSERTION TP</small>
                    <strong>Tiers Payant</strong>
                </span>
                <span class="cat-count" id="countTP">0</span>
            </button>

            <button class="category-card rd" data-status="RD" type="button">
                <span class="cat-icon"><img src="../../img/RD.jpg" alt="RD"></span>
                <span class="cat-copy">
                    <small>INSERTION RD</small>
                    <strong>Remboursement Direct</strong>
                </span>
                <span class="cat-count" id="countRD">0</span>
            </button>

            <button class="category-card urgent" data-status="URGENT" type="button">
                <span class="cat-icon"><img src="../../img/URGENT.png" alt="Urgent"></span>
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
                        <img id="tableCategoryImage" src="../../img/TP.jpg" alt="Tiers Payant">
                    </span>
                    <div>
                        <h2 id="tableTitle">Dossiers – Tiers Payant</h2>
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

                <input type="date" class="filter-date" id="dateFilter"
                       title="Date de réception">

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
                            <th>Désignation</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="summaryBody"></tbody>
                </table>
            </div>

            <div class="pagination-info" id="resultInfo">0 dossier</div>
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
                <strong><i class="bx bx-code-alt"></i> Lova Ramarokoto</strong>
            </span>
        </div>
    </footer>

</section>

<!-- MODAL INSERTION / MODIFICATION -->
<div class="modal-backdrop" id="entryModal">
    <div class="modal">

        <div class="modal-head">
            <h3 id="entryTitle">Nouvelle insertion</h3>
            <button class="modal-close" data-close="entryModal" type="button">&times;</button>
        </div>

        <div class="modal-body">

            <div class="wizard-top">
                <span class="step-counter">
                    Facture <strong id="stepNumber">1</strong>
                    <span id="stepOf"></span>
                </span>
                <span class="status-pill" id="wizardStatus">Tiers Payant</span>
            </div>

            <div class="fixed-summary" id="fixedSummary"></div>

            <form id="invoiceForm">

                <div class="form-grid" id="standardFields">

                    <div class="form-group">
                        <label for="tpNumber">Numéro TP <span class="required">*</span></label>
                        <input type="text" id="tpNumber" name="tpNumber"
                               placeholder="Ex : TP6580" required>
                    </div>

                    <div class="form-group">
                        <label for="providerName">Nom du prestataire</label>
                        <input type="text" id="providerName" name="providerName"
                               placeholder="Nom du prestataire" required>
                    </div>

                    <div class="form-group">
                        <label for="companyName">Société</label>
                        <input type="text" id="companyName" name="companyName"
                               placeholder="Nom de la société" required>
                    </div>

                    <div class="form-group">
                        <label for="invoiceNumber">Numéro de facture</label>
                        <input type="text" id="invoiceNumber" name="invoiceNumber"
                               placeholder="Ex : FAC-2026-001" required>
                    </div>

                    <div class="form-group">
                        <label for="amount">Montant (Ar)</label>
                        <input type="number" id="amount" name="amount"
                               min="0" step="1" placeholder="Ex : 150000" required>
                    </div>

                    <div class="form-group">
                        <label for="receivedDate">Date de réception</label>
                        <input type="date" id="receivedDate" name="receivedDate" required>
                    </div>

                    <div class="form-group">
                        <label for="invoiceCount">Nombre de factures</label>
                        <input type="number" id="invoiceCount" name="invoiceCount"
                               min="1" value="1" required>
                    </div>

                  <!-- <div class="form-group">
    <label for="doctor">Médecin conseil <span class="required">*</span></label>

  <select id="doctor" name="id_destinataire">
    <option value="">Sélectionner un médecin</option>

    <?php foreach ($medecins as $medecin): ?>
        <option value="<?= (int)$medecin['id_U'] ?>">
            <?= htmlspecialchars($medecin['Username']) ?>
        </option>
    <?php endforeach; ?>
</select>
</div> -->



                    <div class="form-group">
    <label for="doctor">Médecin conseil <span class="required">*</span></label>

    <select name="id_destinataire" id="doctor" required>
        <option value="">-- Sélectionner un médecin conseil --</option>

        <?php while ($medecin = $resultatMedecins->fetch_assoc()) { ?>

            <option value="<?= (int)$medecin['id_U']; ?>">
                <?= htmlspecialchars($medecin['Username'], ENT_QUOTES, 'UTF-8'); ?>
            </option>

        <?php } ?>
    </select>
</div>

                    <div class="form-group full-width">
                        <label for="observation">Observation</label>
                        <textarea id="observation" name="observation" rows="3"
                                  placeholder="Ajouter une observation..." ></textarea>
                    </div>
                </div>

                <div class="form-grid" id="rdFields" style="display:none;">

                    <div class="form-group">
                        <label for="rdRequestDate">Date de demande</label>
                        <input type="date" id="rdRequestDate" name="rdRequestDate">
                    </div>

                    <div class="form-group">
                        <label for="rdRequestNumber">Numéro de demande</label>
                        <input type="text" id="rdRequestNumber" name="rdRequestNumber"
                               placeholder="Ex : RD6580">
                    </div>

                    <div class="form-group">
                        <label for="rdInsuredName">Nom de l'assuré principal</label>
                        <input type="text" id="rdInsuredName" name="rdInsuredName"
                               placeholder="Nom de l'assuré principal">
                    </div>

                    <div class="form-group">
                        <label for="rdCompanyName">Société</label>
                        <input type="text" id="rdCompanyName" name="rdCompanyName"
                               placeholder="Nom de la société">
                    </div>

                    <div class="form-group">
                        <label for="rdAmount">Montant (Ar)</label>
                        <input type="number" id="rdAmount" name="rdAmount"
                               min="0" step="1" placeholder="Ex : 150000">
                    </div>

                    <div class="form-group">
                        <label for="rdPatientNumber">Matricule du patient</label>
                        <input type="text" id="rdPatientNumber" name="rdPatientNumber"
                               placeholder="Matricule du patient">
                    </div>

                    <div class="form-group">
                        <label for="rdPieceCount">Nombre de pièces</label>
                        <input type="number" id="rdPieceCount" name="rdPieceCount"
                               min="1" placeholder="Ex : 3">
                    </div>

                    <div class="form-group">
                        <label for="rdPiece">Pièce</label>
                        <input type="text" id="rdPiece" name="rdPiece"
                               placeholder="Ex : Ordonnance, facture...">
                    </div>

                    <div class="form-group">
                        <label for="rdInsertionDate">Date d'insertion</label>
                        <input type="date" id="rdInsertionDate" name="rdInsertionDate" disabled>
                    </div>

                       <div class="form-group">
    <label for="doctor">Médecin conseil <span class="required">*</span></label>

    <select name="id_destinataire" id="rdDoctor" required>
        <option value="">-- Sélectionner un médecin conseil --</option>

        <?php while ($medecin = $resultatMedecins->fetch_assoc()) { ?>

            <option value="<?= (int)$medecin['id_U']; ?>">
                <?= htmlspecialchars($medecin['Username'], ENT_QUOTES, 'UTF-8'); ?>
            </option>

        <?php } ?>
    </select>
</div>

                    <div class="form-group full-width">
                        <label for="rdObservation">Observation</label>
                        <textarea id="rdObservation" name="rdObservation" rows="3"
                                  placeholder="Ajouter une observation..."></textarea>
                    </div>
                </div>
            </form>
        </div>

        <div class="modal-foot">
            <button class="btn btn-light" id="cancelEntry" type="button">
                <i class="bx bx-x"></i> Annuler
            </button>

            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button class="btn btn-green" id="nextInvoice" type="button">
                    <i class="bx bx-plus"></i> Facture suivante
                </button>
                <button class="btn btn-primary" id="validateBatch" type="button">
                    <i class="bx bx-check-circle"></i> Valider le dossier
                </button>
            </div>
        </div>

    </div>
</div>

<!-- MODAL DÉTAIL -->
<div class="modal-backdrop" id="detailsModal">
    <div class="modal wide">

        <div class="modal-head">
            <h3 id="detailsTitle">Détail du dossier</h3>
            <button class="modal-close" data-close="detailsModal" type="button">&times;</button>
        </div>

        <div class="modal-body">

            <div class="details-meta" id="detailsMeta"></div>

            <div class="details-toolbar">
                <div class="search-modification">
                    <i class="bx bx-search"></i>
                    <input type="search" id="searchModification"
                           placeholder="Rechercher uniquement par société...">
                    <span class="search-label">SOCIÉTÉ</span>
                </div>

                <button class="btn btn-primary" id="addMissingInvoice">
                    <i class="bx bx-plus"></i> Insérer une facture
                </button>
            </div>

            <div class="table-wrap">
                <table style="min-width:1050px">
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
                <i class="bx bx-arrow-back"></i> Retour au récapitulatif
            </button>
            <button class="btn btn-green" id="sendFromDetails">
                <i class="bx bx-send"></i> Envoyer le dossier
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
document.addEventListener('DOMContentLoaded', async function () {

    'use strict';

    /* =====================================================
       1. CONFIGURATION
    ===================================================== */

    const API_URL = 'Reception_api.php';

    const $ = id => document.getElementById(id);

    const statusNames = {
        TP: 'Tiers Payant',
        RD: 'Remboursement Direct',
        URGENT: 'Urgent'
    };

let records = [];

// Restaurer le dernier onglet sélectionné
const savedStatus = sessionStorage.getItem('reception_active_tab');

let currentStatus = ['TP', 'RD', 'URGENT'].includes(savedStatus)
    ? savedStatus
    : 'TP';

    let batch = [];
    let batchStatus = 'TP';
    let batchFixed = null;
    let editingInvoiceId = null;
    let activeGroupId = null;

    let detailFilters = {};
    let activeFilterColumn = null;
    let draftFilterValues = new Set();

    const excelMenu = $('excelFilterMenu');

    /* =====================================================
       2. COMMUNICATION AVEC RECEPTION_API.PHP
    ===================================================== */


async function apiRequest(action, data = null) {

    // Transmettre l'action dans l'URL pour les requêtes GET
    const url = data === null
        ? 'Reception_api.php?action=' + encodeURIComponent(action)
        : 'Reception_api.php';

    const options = {
        method: data === null ? 'GET' : 'POST',
        headers: {
            'Accept': 'application/json'
        }
    };

    if (data !== null) {
        options.headers['Content-Type'] = 'application/json';

        options.body = JSON.stringify({
            action: action,
            ...data
        });
    }

    try {
        const response = await fetch(url, options);
        const rawResponse = await response.text();

        console.log('Action API :', action);
        console.log('Réponse brute :', rawResponse);

        let result;

        try {
            result = JSON.parse(rawResponse);
        } catch (error) {
            throw new Error(
                'Réponse PHP invalide : ' + rawResponse.substring(0, 1500)
            );
        }

        if (!response.ok || result.success === false) {
            throw new Error(
                result.message || 'Erreur du serveur.'
            );
        }

        return result;

    } catch (error) {
        console.error('Erreur API :', error);
        throw error;
    }
}


    /*
     * Conversion des données SQL vers les propriétés utilisées
     * par l'interface JavaScript.
     */
    function normalizeRecord(row) {

        const qualification =
            row.Qualification || row.status || 'TP';

        const id = row.id_T_G ?? row.id;

        const requestNumber =
            row.Num_TP || row.requestNumber || row.Num_Fac || '';

        const insuredName =
            row.Nom_prest || row.insuredName || row.providerName || '';

        const receivedDate =
            row.Date_reception || row.receivedDate || '';

        const doctorId =
            row.id_destinataire ?? row.doctor_id ?? row.doctor ?? '';

        const doctorName =
    row.doctor_name ||
    row.doctorName ||
    row.Nom_medecin ||
    row.nom_medecin ||
    row.Username_medecin ||
    '';

        const sentDate =
            row.Date_transmission ||
            row.receptionSentAt ||
            '';

        return {

            id: String(id ?? ''),

            status: qualification,

            tpNumber: requestNumber,

            providerName: insuredName,

            invoiceNumber: row.Num_Fac || row.invoiceNumber || '',

            companyName: row.Societe || row.companyName || '',

            amount: Number(row.Montant ?? row.amount ?? 0),

            receivedDate: receivedDate
                ? String(receivedDate).substring(0, 10)
                : '',

            invoiceCount: Number(row.Nbr_fact ?? row.invoiceCount ?? 1),

            doctorId: String(doctorId ?? ''),

            doctor: doctorName || String(doctorId ?? ''),

            designation: row.Designation || row.designation || '',

            observation: row.Observation || row.observation || '',

            requestDate: row.Date_demande || row.requestDate || '',

            requestNumber: requestNumber,

            insuredName: insuredName,

            patientNumber:
                row.Matricule_patient || row.patientNumber || '',

            pieceCount: Number(
                row.Nbr_piece ?? row.pieceCount ?? row.Nbr_fact ?? 0
            ),

            piece: row.Piece || row.piece || '',

            insertionDate: receivedDate
                ? String(receivedDate).substring(0, 10)
                : '',

            receptionSentAt: sentDate,

            workflowStatus: sentDate ? 'A_TRAITER' : 'RECEPTION',

            createdAt: row.Date_reception || row.createdAt || ''

        };
    }

    async function loadRecordsFromAPI() {

        const result = await apiRequest('read');

        const data = Array.isArray(result.data)
            ? result.data
            : [];

        records = data.map(normalizeRecord);

        return records;
    }

    async function insertRecord(data) {
        return await apiRequest('insert', data);
    }

    async function updateRecord(data) {
        return await apiRequest('update', data);
    }

    async function deleteRecord(id) {
        return await apiRequest('delete', {
            id_T_G: id
        });
    }

    async function refreshRecords() {
        await loadRecordsFromAPI();
        render();
    }

    /* =====================================================
       3. CHAMP DÉSIGNATION TP / URGENT
    ===================================================== */

    function createDesignationField() {

        if ($('designation')) return;

        const companyGroup = $('companyName')?.closest('.form-group');

        if (!companyGroup) {
            console.error('Champ companyName introuvable.');
            return;
        }

        const designationGroup = document.createElement('div');

        designationGroup.className = 'form-group';

        designationGroup.innerHTML = `
            <label for="designation">
                Désignation <span class="required">*</span>
            </label>

            <select id="designation" name="designation" required>
                <option value="">-- Sélectionner une désignation --</option>
                <option value="Centre">Centre</option>
                <option value="Pharmacie">Pharmacie</option>
                <option value="Dentaire">Dentaire</option>
                <option value="Optique">Optique</option>
            </select>
        `;

        companyGroup.parentNode.insertBefore(
            designationGroup,
            companyGroup
        );
    }

    createDesignationField();

    /*
     * Les deux listes médecin doivent contenir les mêmes médecins.
     * La valeur des options doit être id_U.
     */
    function synchronizeDoctorLists() {

        const doctor = $('doctor');
        const rdDoctor = $('rdDoctor');

        if (!doctor || !rdDoctor) return;

        if (rdDoctor.options.length <= 1 && doctor.options.length > 1) {

            rdDoctor.innerHTML = doctor.innerHTML;

            rdDoctor.value = '';
        }
    }

    synchronizeDoctorLists();

    /* =====================================================
       4. VÉRIFICATION DES ÉLÉMENTS HTML
    ===================================================== */

    const requiredElements = [
        'excelFilterMenu',
        'excelFilterSearch',
        'excelFilterOptions',
        'excelFilterTitle',
        'excelFilterApply',
        'excelFilterClear',
        'excelSortAsc',
        'excelSortDesc',
        'detailsBody',
        'searchModification',
        'summaryBody',
        'invoiceForm',
        'validateBatch',
        'entryModal',
        'detailsModal',
        'toastArea'
    ];

    const missingElements = requiredElements.filter(id => !$(id));

    if (missingElements.length) {

        console.error(
            'Éléments HTML manquants :',
            missingElements.join(', ')
        );

        return;
    }

    /* =====================================================
       5. FONCTIONS GÉNÉRALES
    ===================================================== */

    function today() {

        const date = new Date();

        return [
            date.getFullYear(),
            String(date.getMonth() + 1).padStart(2, '0'),
            String(date.getDate()).padStart(2, '0')
        ].join('-');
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

    function normalize(value) {

        return String(value ?? '')
            .trim()
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function money(value) {

        return Number(value || 0).toLocaleString('fr-FR', {
            maximumFractionDigits: 2
        }) + ' Ar';
    }

    function formatDate(value) {

        if (!value) return '—';

        const date = String(value).substring(0, 10);
        const parts = date.split('-');

        if (parts.length !== 3) {
            return escapeHTML(value);
        }

        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    function formatDateTime(value) {

        if (!value) return '';

        const date = new Date(String(value).replace(' ', 'T'));

        return Number.isNaN(date.getTime())
            ? escapeHTML(value)
            : date.toLocaleString('fr-FR');
    }

    function toast(message, type = 'success') {

        const element = document.createElement('div');

        element.className = 'toast ' + type;
        element.textContent = message;

        $('toastArea').appendChild(element);

        setTimeout(() => element.remove(), 3500);
    }

    function setButtonLoading(button, loading, text) {

        if (!button) return;

        button.disabled = loading;

        if (loading) {
            button.dataset.originalText = button.textContent;
            button.textContent = text || 'Enregistrement...';
        } else {
            button.textContent =
                button.dataset.originalText || text || 'Valider';
        }
    }

    /*
     * Le verrouillage dépend de la transmission enregistrée
     * dans la base de données.
     */
    function isReceptionSent(item) {
        return !!item.receptionSentAt;
    }

    function isGroupReceptionSent(group) {

        return !!group &&
            group.items.length > 0 &&
            group.items.every(isReceptionSent);
    }

    /* =====================================================
       6. CONFIGURATION DES FORMULAIRES
    ===================================================== */

    function configureForm(status) {

        const isRD = status === 'RD';

        const standardFields = $('standardFields');
        const rdFields = $('rdFields');

        standardFields.style.display = isRD ? 'none' : 'grid';
        rdFields.style.display = isRD ? 'grid' : 'none';

        $('wizardStatus').textContent = statusNames[status];
        $('wizardStatus').style.display = isRD ? 'none' : 'inline-flex';

        document.querySelector('.wizard-top').style.display =
            isRD ? 'none' : 'flex';

        $('nextInvoice').style.display =
            isRD ? 'none' : 'inline-flex';

        standardFields.querySelectorAll(
            'input,select'
        ).forEach(field => {

            field.disabled = isRD;

            field.required = !isRD &&
                field.dataset.optional !== 'true';
        });

        rdFields.querySelectorAll(
            'input,select,textarea'
        ).forEach(field => {

            field.disabled = !isRD;
            field.required = false;
        });

        [
            'rdRequestDate',
            'rdRequestNumber',
            'rdInsuredName',
            'rdCompanyName',
            'rdAmount',
            'rdPatientNumber',
            'rdPieceCount',
            'rdPiece',
            'rdDoctor'
        ].forEach(id => {

            if ($(id)) {
                $(id).required = isRD;
            }
        });

        $('designation').disabled = isRD;
        $('designation').required = !isRD;

        if (isRD) {
            $('rdInsertionDate').value = today();
        }
    }

    /* =====================================================
       7. REGROUPEMENT DES DOSSIERS
    ===================================================== */

    function groupKey(status, tp, provider) {

        if (status === 'RD') {
            return 'RD|' + normalize(tp);
        }

        return [
            status,
            normalize(tp),
            normalize(provider)
        ].join('|');
    }

    function getRecordKey(record) {

        return groupKey(
            record.status,
            record.tpNumber || record.requestNumber,
            record.providerName || record.insuredName
        );
    }

    function getGroups(status) {

        const map = new Map();

        records
            .filter(record => record.status === status)
            .forEach(record => {

                const key = getRecordKey(record);

                if (!map.has(key)) {

                    map.set(key, {
                        key,
                        status,
                        tpNumber: record.tpNumber || record.requestNumber || '',
                        providerName: record.providerName || record.insuredName || '',
                        items: []
                    });
                }

                map.get(key).items.push(record);
            });

        return [...map.values()].map(group => ({
            ...group,
            items: group.items.sort((a, b) =>
                String(a.createdAt || '').localeCompare(
                    String(b.createdAt || '')
                )
            )
        }));
    }

    function findGroup(key) {

        return getGroups(currentStatus).find(
            group => group.key === key
        );
    }

    /* =====================================================
       8. AFFICHAGE DU TABLEAU PRINCIPAL
    ===================================================== */

    function emptyRow(colspan) {

        return `
            <tr>
                <td colspan="${colspan}">
                    <div class="empty-state">
                        <i class="bx bx-folder-open"></i>
                        <strong>Aucun dossier trouvé</strong>
                        <span>
                            Commencez par une nouvelle insertion
                            ou modifiez vos filtres.
                        </span>
                    </div>
                </td>
            </tr>`;
    }

    function render() {

        $('tableTitle').textContent =
            'Dossiers – ' + statusNames[currentStatus];

        const categoryImages = {
            TP: {
                src: '../../img/TP.jpg',
                alt: 'Tiers Payant'
            },
            RD: {
                src: '../../img/RD.jpg',
                alt: 'Remboursement Direct'
            },
            URGENT: {
                src: '../../img/URGENT.png',
                alt: 'Urgent'
            }
        };

        $('tableCategoryImage').src =
            categoryImages[currentStatus].src;

        $('tableCategoryImage').alt =
            categoryImages[currentStatus].alt;

        ['TP', 'RD', 'URGENT'].forEach(status => {

            $('count' + status).textContent =
                getGroups(status).length;
        });

        document.querySelectorAll('.category-card').forEach(card => {

            card.classList.toggle(
                'active',
                card.dataset.status === currentStatus
            );
        });

        const summaryHead = $('summaryBody')
            .closest('table')
            .querySelector('thead');

        if (currentStatus === 'RD') {

            summaryHead.innerHTML = `
                <tr>
                    <th>Numéro demande</th>
                    <th>Assuré principal</th>
                    <th>Date demande</th>
                    <th>Société</th>
                    <th>Montant</th>
                    <th>Matricule patient</th>
                    <th>Médecin conseil</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>`;

        } else {

            summaryHead.innerHTML = `
                <tr>
                    <th>Numéro TP</th>
                    <th>Nom prestataire</th>
                    <th>Date réception</th>
                    <th>Total factures</th>
                    <th>Médecin conseil</th>
                    <th>Désignation</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>`;
        }

        const query = normalize($('searchInput').value);
        const date = $('dateFilter').value;

        const allGroups = getGroups(currentStatus);

        const groups = allGroups.filter(group => {

            const first = group.items[0];

            let matchesText = true;
            let matchesDate = true;

            if (query) {

                if (currentStatus === 'RD') {

                    matchesText =
                        normalize(first.requestNumber || first.tpNumber).includes(query) ||
                        normalize(first.insuredName || first.providerName).includes(query);

                } else {

                    matchesText =
                        normalize(group.tpNumber).includes(query) ||
                        normalize(group.providerName).includes(query);
                }
            }

            if (date) {

                matchesDate = currentStatus === 'RD'
                    ? String(first.requestDate).substring(0, 10) === date
                    : group.items.some(item =>
                        String(item.receivedDate).substring(0, 10) === date
                    );
            }

            return matchesText && matchesDate;
        });

        if (currentStatus === 'RD') {

            $('summaryBody').innerHTML = groups.length
                ? groups.map(group => {

                    const item = group.items[0];
                    const sent = isGroupReceptionSent(group);

                    return `
                    <tr>
                        <td>
                            <span class="cell-main">
                                ${escapeHTML(item.requestNumber || item.tpNumber)}
                            </span>
                        </td>

                        <td>
                            <span class="cell-main">
                                ${escapeHTML(item.insuredName || item.providerName)}
                            </span>
                        </td>

                        <td>${formatDate(item.requestDate)}</td>
                        <td>${escapeHTML(item.companyName)}</td>
                        <td><strong>${money(item.amount)}</strong></td>
                        <td>${escapeHTML(item.patientNumber)}</td>
                        <td>${escapeHTML(item.doctor)}</td>

                        <td>
                            <span class="status-pill ${sent ? 'sent-pill' : 'pending-pill'}">
                                ${sent ? 'Transmis au Médecin Conseil' : 'À transmettre'}
                            </span>

                            ${sent ? `
                                <span class="cell-sub">
                                    ${formatDateTime(item.receptionSentAt)}
                                </span>` : ''}
                        </td>

                        <td>
                            <div class="action-group">

                                <button class="icon-btn"
                                    title="Voir la demande"
                                    data-action="view"
                                    data-key="${encodeURIComponent(group.key)}">
                                    <i class="bx bx-show"></i>
                                </button>

                                <button class="icon-btn"
                                    title="Transmettre au Médecin Conseil"
                                    data-action="send"
                                    data-key="${encodeURIComponent(group.key)}"
                                    ${sent ? 'disabled' : ''}>
                                    <i class="bx bx-send"></i>
                                </button>

                                <button class="icon-btn delete"
                                    title="Supprimer la demande"
                                    data-action="delete-group"
                                    data-key="${encodeURIComponent(group.key)}"
                                    ${sent ? 'disabled' : ''}>
                                    <i class="bx bx-trash"></i>
                                </button>

                            </div>
                        </td>
                    </tr>`;
                }).join('')
                : emptyRow(9);

        } else {

            $('summaryBody').innerHTML = groups.length
                ? groups.map(group => {

                    const first = group.items[0];

                    const total = group.items.reduce(
                        (sum, item) =>
                            sum + Number(item.invoiceCount || 0),
                        0
                    );

                    const sent = isGroupReceptionSent(group);

                    return `
                    <tr>
                        <td>
                            <span class="cell-main">
                                ${escapeHTML(group.tpNumber)}
                            </span>
                        </td>

                        <td>
                            <span class="cell-main">
                                ${escapeHTML(group.providerName)}
                            </span>
                            <span class="cell-sub">
                                ${group.items.length} facture(s) enregistrée(s)
                            </span>
                        </td>

                        <td>${formatDate(first.receivedDate)}</td>
                        <td><strong>${total}</strong></td>
                        <td>${escapeHTML(first.doctor)}</td>

                        <td>
                            <span class="status-pill">
                                ${escapeHTML(first.designation || '—')}
                            </span>
                        </td>

                        <td>
                            <span class="status-pill ${sent ? 'sent-pill' : 'pending-pill'}">
                                ${sent ? 'Transmis au Médecin Conseil' : 'À transmettre'}
                            </span>

                            ${sent ? `
                                <span class="cell-sub">
                                    ${formatDateTime(first.receptionSentAt)}
                                </span>` : ''}
                        </td>

                        <td>
                            <div class="action-group">

                                <button class="icon-btn"
                                    title="Voir les factures"
                                    data-action="view"
                                    data-key="${encodeURIComponent(group.key)}">
                                    <i class="bx bx-show"></i>
                                </button>

                                <button class="icon-btn"
                                    title="Transmettre au Médecin Conseil"
                                    data-action="send"
                                    data-key="${encodeURIComponent(group.key)}"
                                    ${sent ? 'disabled' : ''}>
                                    <i class="bx bx-send"></i>
                                </button>

                                <button class="icon-btn delete"
                                    title="Supprimer le dossier"
                                    data-action="delete-group"
                                    data-key="${encodeURIComponent(group.key)}"
                                    ${sent ? 'disabled' : ''}>
                                    <i class="bx bx-trash"></i>
                                </button>

                            </div>
                        </td>
                    </tr>`;
                }).join('')
                : emptyRow(8);
        }

        $('resultInfo').textContent =
            groups.length + ' dossier(s) affiché(s) sur ' +
            allGroups.length;
    }


    function getDetailTable() {

        const table = $('detailsBody').closest('table');

        if (table && table.id !== 'detailsBodyTable') {
            table.id = 'detailsBodyTable';
        }

        return table;
    }

    function getDetailRows() {

        return [...$('detailsBody').querySelectorAll('tr')]
            .filter(row => row.querySelectorAll('td').length > 0);
    }

    function getColumnValues(columnIndex) {

        const values = getDetailRows().map(row =>
            (row.cells[columnIndex]?.innerText || '').trim()
        );

        return [...new Set(values)].sort((a, b) =>
            a.localeCompare(b, 'fr', {
                sensitivity: 'base',
                numeric: true
            })
        );
    }

    function decorateDetailHeaders() {

        const table = getDetailTable();

        if (!table) return;

        table.querySelectorAll('thead th').forEach((th, index) => {

            if (th.querySelector('.excel-filter-btn')) return;

            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'excel-filter-btn';
            button.title = 'Filtrer cette colonne';
            button.innerHTML = '<i class="bx bx-filter-alt"></i>';

            button.addEventListener('click', function(event) {

                event.preventDefault();
                event.stopPropagation();

                openExcelFilter(index, button);
            });

            th.appendChild(button);
        });

        updateFilterButtons();
    }

    function updateFilterButtons() {

        document.querySelectorAll(
            '#detailsBodyTable .excel-filter-btn'
        ).forEach(button => {

            const th = button.closest('th');

            if (!th) return;

            const index = [...th.parentElement.children].indexOf(th);

            const isFiltered =
                detailFilters[index] &&
                detailFilters[index].size > 0;

            button.classList.toggle('filtered', !!isFiltered);

            button.classList.toggle(
                'active',
                activeFilterColumn === index
            );
        });
    }

    function openExcelFilter(columnIndex, button) {

        activeFilterColumn = columnIndex;

        const header = button.closest('th');

        const title = header.childNodes[0]?.textContent.trim() ||
            'Colonne';

        $('excelFilterTitle').textContent = 'Filtrer : ' + title;
        $('excelFilterSearch').value = '';

        const values = getColumnValues(columnIndex);

        draftFilterValues = detailFilters[columnIndex]
            ? new Set(detailFilters[columnIndex])
            : new Set(values);

        renderExcelFilterOptions(values);

        excelMenu.classList.add('show');

        const rect = button.getBoundingClientRect();

        const menuWidth = 270;

        const menuHeight = Math.min(
            420,
            excelMenu.scrollHeight || 420
        );

        let left = rect.left;
        let top = rect.bottom + 5;

        if (left + menuWidth > window.innerWidth - 10) {
            left = window.innerWidth - menuWidth - 10;
        }

        if (top + menuHeight > window.innerHeight - 10) {
            top = rect.top - menuHeight - 5;
        }

        excelMenu.style.left = Math.max(10, left) + 'px';
        excelMenu.style.top = Math.max(10, top) + 'px';

        updateFilterButtons();
    }

    function renderExcelFilterOptions(values) {

        const container = $('excelFilterOptions');

        const query = normalize($('excelFilterSearch').value);

        const filteredValues = values.filter(value =>
            normalize(value).includes(query)
        );

        if (!filteredValues.length) {

            container.innerHTML = `
                <div class="excel-filter-empty">
                    Aucune valeur disponible
                </div>`;

            return;
        }

        container.innerHTML = filteredValues.map(value => {

            const checked = draftFilterValues.has(value)
                ? 'checked'
                : '';

            return `
                <label class="excel-filter-option">
                    <input
                        type="checkbox"
                        data-filter-value="${encodeURIComponent(value)}"
                        ${checked}
                    >
                    <span>${escapeHTML(value || '(Vide)')}</span>
                </label>`;
        }).join('');

        container.querySelectorAll(
            'input[type="checkbox"]'
        ).forEach(input => {

            input.addEventListener('change', function() {

                const value = decodeURIComponent(
                    this.dataset.filterValue
                );

                if (this.checked) {
                    draftFilterValues.add(value);
                } else {
                    draftFilterValues.delete(value);
                }
            });
        });
    }

    function closeExcelFilter() {

        excelMenu.classList.remove('show');

        activeFilterColumn = null;
        draftFilterValues = new Set();

        updateFilterButtons();
    }

    function applyDetailFilters() {

        const rows = getDetailRows();

        const search = normalize(
            $('searchModification').value
        );

        rows.forEach(row => {

            let visible = true;

            if (search) {

                const rowText = normalize(row.innerText);

                if (!rowText.includes(search)) {
                    visible = false;
                }
            }

            Object.entries(detailFilters).forEach(
                ([index, selectedValues]) => {

                    if (!visible) return;

                    const cell = row.cells[Number(index)];

                    const cellValue = (
                        cell?.innerText || ''
                    ).trim();

                    if (!selectedValues.has(cellValue)) {
                        visible = false;
                    }
                }
            );

            row.style.display = visible ? '' : 'none';
        });

        updateFilterButtons();
    }

    function resetDetailFilters() {

        detailFilters = {};

        draftFilterValues = new Set();

        closeExcelFilter();

        $('searchModification').value = '';
    }

    $('excelFilterSearch').addEventListener('input', function() {

        if (activeFilterColumn === null) return;

        renderExcelFilterOptions(
            getColumnValues(activeFilterColumn)
        );
    });

    $('excelFilterApply').addEventListener('click', function() {

        if (activeFilterColumn === null) return;

        const allValues = getColumnValues(activeFilterColumn);

        if (draftFilterValues.size === allValues.length) {
            delete detailFilters[activeFilterColumn];
        } else {
            detailFilters[activeFilterColumn] =
                new Set(draftFilterValues);
        }

        closeExcelFilter();

        applyDetailFilters();
    });

    $('excelFilterClear').addEventListener('click', function() {

        if (activeFilterColumn === null) return;

        delete detailFilters[activeFilterColumn];

        closeExcelFilter();

        applyDetailFilters();
    });

    $('excelSortAsc').addEventListener('click', function() {
        sortDetailColumn('asc');
    });

    $('excelSortDesc').addEventListener('click', function() {
        sortDetailColumn('desc');
    });

    function sortDetailColumn(direction) {

        if (activeFilterColumn === null) return;

        const columnIndex = activeFilterColumn;
        const tbody = $('detailsBody');

        const rows = getDetailRows();

        rows.sort((a, b) => {

            const valueA = (
                a.cells[columnIndex]?.innerText || ''
            ).trim();

            const valueB = (
                b.cells[columnIndex]?.innerText || ''
            ).trim();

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

        closeExcelFilter();

        applyDetailFilters();
    }

    $('searchModification').addEventListener('input', function() {
        applyDetailFilters();
    });

    document.addEventListener('click', function(event) {

        if (
            excelMenu.classList.contains('show') &&
            !excelMenu.contains(event.target) &&
            !event.target.closest('.excel-filter-btn')
        ) {
            closeExcelFilter();
        }
    });

    /* =====================================================
       10. OUVERTURE DU FORMULAIRE
    ===================================================== */

    function openEntry(status, group = null) {

        if (group && isGroupReceptionSent(group)) {

            toast(
                'Ce dossier a déjà été transmis au Médecin Conseil.',
                'error'
            );

            return;
        }

        batchStatus = status;
        batch = [];
        batchFixed = null;
        editingInvoiceId = null;

        $('invoiceForm').reset();

        configureForm(status);

        $('entryTitle').textContent =
            'Nouvelle insertion – ' + statusNames[status];

        $('stepNumber').textContent = '1';
        $('stepOf').textContent = '';

        $('fixedSummary').style.display = 'none';
        $('fixedSummary').innerHTML = '';

        $('validateBatch').textContent = 'Valider le dossier';

        $('nextInvoice').style.display =
            status === 'RD' ? 'none' : 'inline-flex';

        if (status !== 'RD') {

            $('invoiceCount').value = 1;
            $('receivedDate').value = today();
            $('receivedDate').disabled = true;

            $('designation').disabled = false;
            $('designation').value = '';

            if (group) {

                batchFixed = {
                    tpNumber: group.tpNumber,
                    providerName: group.providerName,
                    doctorId: group.items[0].doctorId,
                    doctor: group.items[0].doctor,
                    designation: group.items[0].designation || ''
                };

                applyFixedFields();
            }

        } else {

            $('rdPieceCount').value = 1;
            $('rdInsertionDate').value = today();
        }

        $('entryModal').classList.add('show');
    }

    function applyFixedFields() {

        if (!batchFixed) return;

        $('tpNumber').value = batchFixed.tpNumber;
        $('providerName').value = batchFixed.providerName;
        $('doctor').value = batchFixed.doctorId;
        $('designation').value = batchFixed.designation || '';

        [
            'tpNumber',
            'providerName',
            'doctor',
            'designation'
        ].forEach(id => {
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

            <div class="summary-chip">
                <small>Désignation</small>
                <strong>${escapeHTML(batchFixed.designation)}</strong>
            </div>
        `;
    }

    /* =====================================================
       11. COLLECTE DES FORMULAIRES
    ===================================================== */

    function collectForm() {

        if (!$('invoiceForm').reportValidity()) return null;

        const doctorId = $('doctor').value;

        const doctorName =
            $('doctor').selectedOptions[0]?.textContent.trim() || '';

        return {

            status: batchStatus,

            tpNumber: $('tpNumber').value.trim(),

            providerName: $('providerName').value.trim(),

            designation: $('designation').value,

            companyName: $('companyName').value.trim(),

            invoiceNumber: $('invoiceNumber').value.trim(),

            amount: Number($('amount').value),

            receivedDate: today(),

            invoiceCount: Number($('invoiceCount').value),

            doctorId: doctorId,

            doctor: doctorName,

            observation: $('observation').value.trim()
        };
    }

    function collectRDForm() {

        if (!$('invoiceForm').reportValidity()) return null;

        const doctorId = $('rdDoctor').value;

        const doctorName =
            $('rdDoctor').selectedOptions[0]?.textContent.trim() || '';

        return {

            status: 'RD',

            tpNumber: $('rdRequestNumber').value.trim(),

            providerName: $('rdInsuredName').value.trim(),

            invoiceNumber: $('rdRequestNumber').value.trim(),

            requestDate: $('rdRequestDate').value,

            requestNumber: $('rdRequestNumber').value.trim(),

            insuredName: $('rdInsuredName').value.trim(),

            companyName: $('rdCompanyName').value.trim(),

            amount: Number($('rdAmount').value),

            patientNumber: $('rdPatientNumber').value.trim(),

            pieceCount: Number($('rdPieceCount').value),

            piece: $('rdPiece').value.trim(),

            insertionDate: today(),

            receivedDate: today(),

            invoiceCount: Number($('rdPieceCount').value),

            doctorId: doctorId,

            doctor: doctorName,

            observation: $('rdObservation').value.trim()
        };
    }

    /* =====================================================
       12. PRÉPARATION DE LA FACTURE SUIVANTE
    ===================================================== */

    function clearInvoiceFields() {

        $('companyName').value = '';
        $('invoiceNumber').value = '';
        $('amount').value = '';
        $('invoiceCount').value = 1;
        $('observation').value = '';
        $('receivedDate').value = today();
    }

    function refreshWizard() {

        $('stepNumber').textContent = batch.length + 1;

        $('stepOf').textContent = batch.length
            ? ' · ' + batch.length + ' facture(s) déjà préparée(s)'
            : '';

        applyFixedFields();
    }

    $('nextInvoice').addEventListener('click', function() {

        if (batchStatus === 'RD' || editingInvoiceId) return;

        const item = collectForm();

        if (!item) return;

        if (!batchFixed) {

            batchFixed = {
                tpNumber: item.tpNumber,
                providerName: item.providerName,
                doctorId: item.doctorId,
                doctor: item.doctor,
                designation: item.designation
            };
        }

        if (
            normalize(item.tpNumber) !== normalize(batchFixed.tpNumber) ||
            normalize(item.providerName) !== normalize(batchFixed.providerName) ||
            item.doctorId !== batchFixed.doctorId ||
            item.designation !== batchFixed.designation
        ) {

            toast(
                'Le numéro TP, le prestataire, le médecin et la désignation doivent rester identiques.',
                'error'
            );

            return;
        }

        batch.push(item);

        clearInvoiceFields();

        refreshWizard();

        toast('Facture ajoutée au dossier.');
    });

    /* =====================================================
       13. DONNÉES ENVOYÉES À MYSQL
    ===================================================== */

    function toDatabasePayload(item) {

        return {

            Qualification: item.status,

            Num_TP: item.tpNumber,

            Nom_prest: item.providerName,

            Societe: item.companyName,

            Num_Fac: item.invoiceNumber,

            Montant: item.amount,

            Date_reception: item.receivedDate,

            Nbr_fact: item.invoiceCount,

            id_destinataire: item.doctorId,

            Designation: item.designation || null,

            Observation: item.observation || '',

            Statut: 'Disponible',

            Condition: 'Valider',

            Attribution: 'Sans probleme',

            Situation: 'Saisie',

            Date_demande: item.requestDate || null,

            Matricule_patient: item.patientNumber || null,

            Nbr_piece: item.pieceCount || null,

            Piece: item.piece || null
        };
    }

    /* =====================================================
       14. INSERTION TP / URGENT DANS MYSQL
    ===================================================== */

    async function finishBatch() {

        const item = collectForm();

        if (!item) return;

        if (batchFixed && (

            normalize(item.tpNumber) !== normalize(batchFixed.tpNumber) ||
            normalize(item.providerName) !== normalize(batchFixed.providerName) ||
            item.doctorId !== batchFixed.doctorId ||
            item.designation !== batchFixed.designation

        )) {

            toast(
                'Les informations du dossier doivent rester identiques.',
                'error'
            );

            return;
        }

        if (!batchFixed) {

            batchFixed = {
                tpNumber: item.tpNumber,
                providerName: item.providerName,
                doctorId: item.doctorId,
                doctor: item.doctor,
                designation: item.designation
            };
        }

        batch.push(item);

        const invoiceNumbers = batch.map(invoice =>
            normalize(invoice.invoiceNumber)
        );

        if (new Set(invoiceNumbers).size !== invoiceNumbers.length) {

            batch.pop();

            toast(
                'Un même numéro de facture apparaît plusieurs fois dans ce dossier.',
                'error'
            );

            return;
        }

        const existingGroup = getGroups(batchStatus).find(group =>

            normalize(group.tpNumber) === normalize(batchFixed.tpNumber) &&
            normalize(group.providerName) === normalize(batchFixed.providerName)

        );

        if (existingGroup && isGroupReceptionSent(existingGroup)) {

            batch.pop();

            toast(
                'Ce dossier a déjà été transmis au Médecin Conseil.',
                'error'
            );

            return;
        }

        const existingNumbers = records
            .filter(record =>
                record.status === batchStatus &&
                normalize(record.tpNumber) === normalize(batchFixed.tpNumber) &&
                normalize(record.providerName) === normalize(batchFixed.providerName)
            )
            .map(record => normalize(record.invoiceNumber));

        if (batch.some(invoice =>
            existingNumbers.includes(normalize(invoice.invoiceNumber))
        )) {

            batch.pop();

            toast(
                'Une facture avec ce numéro existe déjà dans ce dossier.',
                'error'
            );

            return;
        }

        const button = $('validateBatch');

        setButtonLoading(button, true, 'Enregistrement dans MySQL...');

        try {

            /*
             * Chaque facture est insérée dans tache_global.
             * L'API doit utiliser une requête préparée et retourner
             * success:true après chaque insertion.
             */
            for (const invoice of batch) {

                await insertRecord(
                    toDatabasePayload(invoice)
                );
            }

            await loadRecordsFromAPI();

            batch = [];
            batchFixed = null;

            $('entryModal').classList.remove('show');

            render();

            toast('Dossier enregistré dans MySQL avec succès.');

        } catch (error) {

            console.error('Erreur insertion TP / URGENT :', error);

            /*
             * En cas d'erreur après une insertion partielle,
             * on recharge les données réellement présentes en base.
             */
            try {
                await loadRecordsFromAPI();
                render();
            } catch (reloadError) {
                console.error(reloadError);
            }

            toast(error.message, 'error');

        } finally {

            button.disabled = false;
            button.textContent = 'Valider le dossier';
        }
    }

    /* =====================================================
       15. INSERTION / MODIFICATION RD DANS MYSQL
    ===================================================== */

    async function finishRD() {

        const item = collectRDForm();

        if (!item) return;

        const duplicate = records.some(record =>

            record.status === 'RD' &&
            normalize(record.requestNumber || record.tpNumber) ===
                normalize(item.requestNumber) &&
            String(record.id) !== String(editingInvoiceId)

        );

        if (duplicate) {

            toast('Ce numéro de demande existe déjà.', 'error');

            return;
        }

        const button = $('validateBatch');

        setButtonLoading(button, true, 'Enregistrement dans MySQL...');

        try {

            const payload = toDatabasePayload(item);

            if (editingInvoiceId) {

                payload.id_T_G = editingInvoiceId;

                await updateRecord(payload);

                toast('Demande RD modifiée avec succès.');

                editingInvoiceId = null;

            } else {

                await insertRecord(payload);

                toast('Demande de remboursement enregistrée dans MySQL.');
            }

            await loadRecordsFromAPI();

            $('entryModal').classList.remove('show');

            render();

            if (
                $('detailsModal').classList.contains('show') &&
                activeGroupId
            ) {
                openDetails(activeGroupId);
            }

        } catch (error) {

            console.error('Erreur insertion / modification RD :', error);

            toast(error.message, 'error');

        } finally {

            button.disabled = false;

            button.textContent = editingInvoiceId
                ? 'Enregistrer les modifications'
                : 'Valider le dossier';
        }
    }

    /* =====================================================
       16. MODIFICATION D'UNE FACTURE TP / URGENT
    ===================================================== */

    function openEdit(item) {

        if (isReceptionSent(item)) {

            toast(
                'Un dossier transmis au Médecin Conseil ne peut plus être modifié.',
                'error'
            );

            return;
        }

        editingInvoiceId = item.id;
        batchStatus = item.status;

        $('invoiceForm').reset();

        configureForm(item.status);

        $('fixedSummary').style.display = 'none';

        $('stepNumber').textContent = 'Modification';
        $('stepOf').textContent = '';

        $('nextInvoice').style.display = 'none';

        $('validateBatch').textContent =
            'Enregistrer les modifications';

        if (item.status === 'RD') {

            $('entryTitle').textContent = 'Modifier la demande RD';

            $('rdRequestDate').value = item.requestDate || '';

            $('rdRequestNumber').value =
                item.requestNumber || item.tpNumber || '';

            $('rdInsuredName').value =
                item.insuredName || item.providerName || '';

            $('rdCompanyName').value = item.companyName || '';

            $('rdAmount').value = item.amount ?? '';

            $('rdPatientNumber').value = item.patientNumber || '';

            $('rdPieceCount').value =
                item.pieceCount || item.invoiceCount || 1;

            $('rdPiece').value = item.piece || '';

            $('rdInsertionDate').value =
                item.insertionDate || item.receivedDate || '';

            $('rdDoctor').value = item.doctorId || '';

            $('rdObservation').value = item.observation || '';

        } else {

            $('entryTitle').textContent = 'Modifier la facture';

            $('wizardStatus').textContent = statusNames[item.status];

            $('tpNumber').value = item.tpNumber || '';

            $('providerName').value = item.providerName || '';

            $('designation').value = item.designation || '';

            $('designation').disabled = false;

            $('companyName').value = item.companyName || '';

            $('invoiceNumber').value = item.invoiceNumber || '';

            $('amount').value = item.amount ?? '';

            $('receivedDate').value = item.receivedDate || '';

            $('invoiceCount').value = item.invoiceCount || 1;

            $('doctor').value = item.doctorId || '';

            $('observation').value = item.observation || '';

            $('receivedDate').disabled = true;
        }

        $('entryModal').classList.add('show');
    }

    async function saveEdit() {

        if (!$('invoiceForm').reportValidity()) return;

        const old = records.find(
            record => String(record.id) === String(editingInvoiceId)
        );

        if (!old || isReceptionSent(old)) {

            toast(
                'Cette facture ne peut plus être modifiée.',
                'error'
            );

            return;
        }

        if (old.status === 'RD') {
            await finishRD();
            return;
        }

        const item = collectForm();

        if (!item) return;

        const duplicate = records.some(record =>

            String(record.id) !== String(old.id) &&
            record.status === old.status &&
            normalize(record.invoiceNumber) === normalize(item.invoiceNumber)

        );

        if (duplicate) {

            toast('Ce numéro de facture existe déjà.', 'error');

            return;
        }

        const targetKey = groupKey(
            old.status,
            item.tpNumber,
            item.providerName
        );

        const groupAlreadySent = records.some(record =>

            String(record.id) !== String(old.id) &&
            getRecordKey(record) === targetKey &&
            isReceptionSent(record)

        );

        if (groupAlreadySent) {

            toast(
                'Impossible de rattacher cette facture à un dossier déjà transmis.',
                'error'
            );

            return;
        }

        const payload = {
            id_T_G: old.id,
            ...toDatabasePayload(item)
        };

        const button = $('validateBatch');

        setButtonLoading(button, true, 'Modification...');

        try {

            await updateRecord(payload);

            editingInvoiceId = null;

            await loadRecordsFromAPI();

            $('entryModal').classList.remove('show');

            render();

            if ($('detailsModal').classList.contains('show')) {
                openDetails(targetKey);
            }

            toast('Facture modifiée avec succès.');

        } catch (error) {

            console.error('Erreur modification :', error);

            toast(error.message, 'error');

        } finally {

            button.disabled = false;
            button.textContent = 'Enregistrer les modifications';
        }
    }

    $('validateBatch').addEventListener('click', async function() {

        if (editingInvoiceId) {

            await saveEdit();

        } else if (batchStatus === 'RD') {

            await finishRD();

        } else {

            await finishBatch();
        }
    });

    $('cancelEntry').addEventListener('click', function() {

        batch = [];
        batchFixed = null;
        editingInvoiceId = null;

        $('entryModal').classList.remove('show');
    });

    $('newFileBtn').addEventListener('click', function() {
        openEntry(currentStatus);
    });

    /* =====================================================
       17. CATÉGORIES ET FILTRES PRINCIPAUX
    ===================================================== */

  $('categoryCards').addEventListener('click', function(event) {

    const card = event.target.closest('[data-status]');

    if (!card) return;

    const status = card.dataset.status;

    if (!['TP', 'RD', 'URGENT'].includes(status)) return;

    // Mémoriser l'onglet sélectionné
    currentStatus = status;

    sessionStorage.setItem('reception_active_tab', status);

    $('searchInput').value = '';
    $('dateFilter').value = '';

    $('searchInput').placeholder = currentStatus === 'RD'
        ? 'Rechercher N° demande ou assuré...'
        : 'Rechercher N° TP ou prestataire...';

    $('dateFilter').title = currentStatus === 'RD'
        ? 'Date de demande'
        : 'Date de réception';

    render();
});

    $('searchInput').addEventListener('input', render);

    $('dateFilter').addEventListener('change', render);

    $('resetFilters').addEventListener('click', function() {

        $('searchInput').value = '';
        $('dateFilter').value = '';

        render();
    });

    /* =====================================================
       18. CONSULTATION DES DOSSIERS
    ===================================================== */

    function openDetails(key) {

        resetDetailFilters();

        const group = findGroup(key);

        if (!group) {

            toast('Dossier introuvable.', 'error');

            return;
        }

        activeGroupId = key;

        const first = group.items[0];

        const isRD = group.status === 'RD';

        const locked = isGroupReceptionSent(group);

        $('detailsTitle').textContent = isRD
            ? 'Demande ' + (first.requestNumber || first.tpNumber)
            : 'Dossier ' + group.tpNumber + ' – ' + group.providerName;

        if (isRD) {

            $('detailsMeta').innerHTML = `
                <span class="status-pill">Remboursement Direct</span>

                <span class="status-pill">
                    ${escapeHTML(first.requestNumber || first.tpNumber)}
                </span>

                <span class="status-pill">
                    Assuré : ${escapeHTML(first.insuredName || first.providerName)}
                </span>

                <span class="status-pill">
                    ${money(first.amount)}
                </span>

                <span class="status-pill">
                    ${escapeHTML(first.doctor)}
                </span>

                ${locked
                    ? '<span class="status-pill sent-pill">Transmis au Médecin Conseil</span>'
                    : '<span class="status-pill pending-pill">En attente de transmission</span>'
                }`;

            $('detailsBody').closest('table')
                .querySelector('thead').innerHTML = `
                <tr>
                    <th>Date demande</th>
                    <th>Numéro demande</th>
                    <th>Assuré principal</th>
                    <th>Société</th>
                    <th>Montant</th>
                    <th>Matricule patient</th>
                    <th>Nombre pièce</th>
                    <th>Pièce</th>
                    <th>Date insertion</th>
                    <th>Médecin conseil</th>
                    <th>Observation</th>
                    <th>Action</th>
                </tr>`;

            $('detailsBody').innerHTML = group.items.map(item => `

                <tr>
                    <td>${formatDate(item.requestDate)}</td>

                    <td>
                        <strong>
                            ${escapeHTML(item.requestNumber || item.tpNumber)}
                        </strong>
                    </td>

                    <td>
                        ${escapeHTML(item.insuredName || item.providerName)}
                    </td>

                    <td>${escapeHTML(item.companyName)}</td>

                    <td><strong>${money(item.amount)}</strong></td>

                    <td>${escapeHTML(item.patientNumber)}</td>

                    <td>${Number(item.pieceCount || item.invoiceCount || 0)}</td>

                    <td>${escapeHTML(item.piece || '—')}</td>

                    <td>
                        ${formatDate(item.insertionDate || item.receivedDate)}
                    </td>

                    <td>${escapeHTML(item.doctor)}</td>

                    <td>${escapeHTML(item.observation || '—')}</td>

                    <td>
                        <div class="action-group">

                            <button class="btn btn-light btn-small"
                                data-detail-action="edit"
                                data-id="${escapeHTML(item.id)}"
                                ${locked ? 'disabled' : ''}>
                                <i class="bx bx-edit"></i>
                                Modifier
                            </button>

                            <button class="icon-btn delete"
                                data-detail-action="delete"
                                data-id="${escapeHTML(item.id)}"
                                title="Supprimer"
                                ${locked ? 'disabled' : ''}>
                                <i class="bx bx-trash"></i>
                            </button>

                        </div>
                    </td>
                </tr>

            `).join('');

        } else {

            const total = group.items.reduce(
                (sum, item) =>
                    sum + Number(item.invoiceCount || 0),
                0
            );

            $('detailsMeta').innerHTML = `
                <span class="status-pill">
                    ${escapeHTML(statusNames[group.status])}
                </span>

                <span class="status-pill">
                    ${group.items.length} facture(s) saisie(s)
                </span>

                <span class="status-pill">
                    ${total} facture(s) au total
                </span>

                <span class="status-pill">
                    ${escapeHTML(first.doctor)}
                </span>

                ${locked
                    ? '<span class="status-pill sent-pill">Transmis au Médecin Conseil</span>'
                    : '<span class="status-pill pending-pill">En attente de transmission</span>'
                }`;

            $('detailsBody').closest('table')
                .querySelector('thead').innerHTML = `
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
                </tr>`;

            $('detailsBody').innerHTML = group.items.map(item => `

                <tr>
                    <td>${escapeHTML(item.tpNumber)}</td>

                    <td>${escapeHTML(item.providerName)}</td>

                    <td>${escapeHTML(item.companyName)}</td>

                    <td>
                        <strong>${escapeHTML(item.invoiceNumber)}</strong>
                        <span class="cell-sub">${money(item.amount)}</span>
                    </td>

                    <td>${formatDate(item.receivedDate)}</td>

                    <td>${Number(item.invoiceCount || 0)}</td>

                    <td>${escapeHTML(item.doctor)}</td>

                    <td>${escapeHTML(item.observation || '—')}</td>

                    <td>
                        <div class="action-group">

                            <button class="btn btn-light btn-small"
                                data-detail-action="edit"
                                data-id="${escapeHTML(item.id)}"
                                ${locked ? 'disabled' : ''}>
                                <i class="bx bx-edit"></i>
                                Modifier
                            </button>

                            <button class="icon-btn delete"
                                data-detail-action="delete"
                                data-id="${escapeHTML(item.id)}"
                                title="Supprimer"
                                ${locked ? 'disabled' : ''}>
                                <i class="bx bx-trash"></i>
                            </button>

                        </div>
                    </td>
                </tr>

            `).join('');
        }

        $('searchModification').value = '';

        $('sendFromDetails').disabled = locked;

        $('sendFromDetails').innerHTML = locked
            ? '<i class="bx bx-check-circle"></i> Déjà transmis au Médecin Conseil'
            : '<i class="bx bx-send"></i> Transmettre au Médecin Conseil';

        $('addMissingInvoice').style.display =
            isRD ? 'none' : 'inline-flex';

        $('addMissingInvoice').disabled = locked;

        $('detailsModal').classList.add('show');

        getDetailTable();

        decorateDetailHeaders();

        applyDetailFilters();
    }

    /* =====================================================
       19. ACTIONS DU TABLEAU PRINCIPAL
    ===================================================== */

    $('summaryBody').addEventListener('click', function(event) {

        const button = event.target.closest('[data-action]');

        if (!button || button.disabled) return;

        const key = decodeURIComponent(button.dataset.key);

        switch (button.dataset.action) {

            case 'view':
                openDetails(key);
                break;

            case 'send':
                sendGroup(key);
                break;

            case 'delete-group':
                deleteGroup(key);
                break;
        }
    });

    /* =====================================================
       20. TRANSMISSION AU MÉDECIN CONSEIL
    ===================================================== */

    async function sendGroup(key) {

        const group = findGroup(key);

        if (!group) {

            toast('Dossier introuvable.', 'error');

            return;
        }

        if (isGroupReceptionSent(group)) {

            toast(
                'Ce dossier a déjà été transmis au Médecin Conseil.',
                'error'
            );

            return;
        }

        const idDestinataire = group.items[0].doctorId;

        if (!idDestinataire) {

            toast(
                'Aucun médecin conseil n’est associé à ce dossier.',
                'error'
            );

            return;
        }

        const differentDoctors = group.items.some(
            item => String(item.doctorId) !== String(idDestinataire)
        );

        if (differentDoctors) {

            toast(
                'Les factures de ce dossier ne sont pas attribuées au même médecin.',
                'error'
            );

            return;
        }

        const label = group.status === 'RD'
            ? group.tpNumber
            : group.tpNumber + ' – ' + group.providerName;

        if (!confirm(
            'Confirmer la transmission du dossier ' +
            label +
            ' au Médecin Conseil ?'
        )) {
            return;
        }

        const ids = group.items.map(item => Number(item.id));

        try {

            /*
             * L'action send doit :
             * - vérifier les identifiants ;
             * - mettre Statut à Envoyee ;
             * - renseigner Date_transmission ;
             * - créer/actualiser les suivis reception et medecin_conseil.
             */
            await apiRequest('send', {
                ids: ids,
                id_destinataire: Number(idDestinataire)
            });

            await loadRecordsFromAPI();

            render();

            if ($('detailsModal').classList.contains('show')) {
                openDetails(key);
            }

            toast('Dossier transmis au Médecin Conseil avec succès.');

        } catch (error) {

            console.error('Erreur transmission :', error);

            toast(error.message, 'error');
        }
    }

    $('sendFromDetails').addEventListener('click', function() {

        if (activeGroupId) {
            sendGroup(activeGroupId);
        }
    });

    /* =====================================================
       21. SUPPRESSION D'UN DOSSIER
    ===================================================== */

    async function deleteGroup(key) {

        const group = findGroup(key);

        if (!group) return;

        if (group.items.some(isReceptionSent)) {

            toast(
                'Un dossier transmis au Médecin Conseil ne peut plus être supprimé.',
                'error'
            );

            return;
        }

        const label = group.status === 'RD'
            ? group.tpNumber
            : group.tpNumber + ' – ' + group.providerName;

        if (!confirm(
            'Supprimer définitivement le dossier ' + label + ' ?'
        )) {
            return;
        }

        try {

            for (const item of group.items) {
                await deleteRecord(item.id);
            }

            await loadRecordsFromAPI();

            render();

            if (activeGroupId === key) {

                $('detailsModal').classList.remove('show');

                closeExcelFilter();
            }

            toast('Dossier supprimé de la base de données.');

        } catch (error) {

            console.error('Erreur suppression dossier :', error);

            try {
                await loadRecordsFromAPI();
                render();
            } catch (reloadError) {
                console.error(reloadError);
            }

            toast(error.message, 'error');
        }
    }

    /* =====================================================
       22. ACTIONS DU TABLEAU DÉTAILLÉ
    ===================================================== */

    $('detailsBody').addEventListener('click', async function(event) {

        const button = event.target.closest('[data-detail-action]');

        if (!button || button.disabled) return;

        const id = button.dataset.id;

        const item = records.find(
            record => String(record.id) === String(id)
        );

        if (!item) return;

        if (isReceptionSent(item)) {

            toast(
                'Ce dossier a déjà été transmis au Médecin Conseil.',
                'error'
            );

            return;
        }

        if (button.dataset.detailAction === 'edit') {

            openEdit(item);

            return;
        }

        if (button.dataset.detailAction === 'delete') {

            const label = item.status === 'RD'
                ? item.requestNumber || item.tpNumber
                : item.invoiceNumber;

            if (!confirm('Supprimer ' + label + ' ?')) return;

            try {

                await deleteRecord(item.id);

                await loadRecordsFromAPI();

                const key = activeGroupId;

                if (!findGroup(key)) {

                    $('detailsModal').classList.remove('show');

                    closeExcelFilter();

                    render();

                    toast('Élément supprimé. Le dossier est désormais vide.');

                } else {

                    render();

                    openDetails(key);

                    toast('Élément supprimé avec succès.');
                }

            } catch (error) {

                console.error('Erreur suppression :', error);

                toast(error.message, 'error');
            }
        }
    });

    /* =====================================================
       23. AJOUTER UNE FACTURE OUBLIÉE
    ===================================================== */

    $('addMissingInvoice').addEventListener('click', function() {

        const group = findGroup(activeGroupId);

        if (!group) return;

        if (isGroupReceptionSent(group)) {

            toast(
                'Impossible de compléter un dossier déjà transmis.',
                'error'
            );

            return;
        }

        if (group.status === 'RD') {

            toast(
                'Une demande RD ne peut contenir qu’un seul enregistrement.',
                'error'
            );

            return;
        }

        $('detailsModal').classList.remove('show');

        closeExcelFilter();

        openEntry(group.status, group);
    });

    /* =====================================================
       24. FERMETURE DES MODALES
    ===================================================== */

    $('backToSummary').addEventListener('click', function() {

        $('detailsModal').classList.remove('show');

        closeExcelFilter();

        render();
    });

    document.querySelectorAll('[data-close]').forEach(button => {

        button.addEventListener('click', function() {

            const modalId = this.dataset.close;

            if ($(modalId)) {
                $(modalId).classList.remove('show');
            }

            if (modalId === 'detailsModal') {
                closeExcelFilter();
            }
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {

        backdrop.addEventListener('click', function(event) {

            if (event.target === backdrop) {

                backdrop.classList.remove('show');

                if (backdrop.id === 'detailsModal') {
                    closeExcelFilter();
                }
            }
        });
    });

    document.addEventListener('keydown', function(event) {

        if (event.key === 'Escape') {

            document.querySelectorAll(
                '.modal-backdrop.show'
            ).forEach(modal => {
                modal.classList.remove('show');
            });

            closeExcelFilter();
        }
    });

    /* =====================================================
       25. INITIALISATION DE LA PAGE
    ===================================================== */

    /* =====================================================
   25. INITIALISATION DE LA PAGE
===================================================== */

$('footerYear').textContent = new Date().getFullYear();

// Restaurer les filtres correspondant à l'onglet actif
$('searchInput').placeholder = currentStatus === 'RD'
    ? 'Rechercher N° demande ou assuré...'
    : 'Rechercher N° TP ou prestataire...';

$('dateFilter').title = currentStatus === 'RD'
    ? 'Date de demande'
    : 'Date de réception';

try {

    await loadRecordsFromAPI();

    // Afficher la catégorie précédemment sélectionnée
    render();

    console.log(
        'Réception : données chargées depuis MySQL.',
        records.length,
        'enregistrement(s)'
    );

} catch (error) {

    console.error('Erreur initialisation Réception :', error);

    render();

    toast(
        'Impossible de charger les données depuis MySQL : ' +
        error.message,
        'error'
    );
}

});
            </script>

<script src="../../Include/script.js"></script>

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

        <form method="POST" action="Reception.php">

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

        <form method="POST" action="Reception.php">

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
optionsBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    optionsDropdown.classList.toggle('active');
});

// Fermer si clic à l'extérieur
document.addEventListener('click', function(e) {
    if (!optionsDropdown.contains(e.target) &&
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

<?php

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

            header("Location: Reception.php?message=username_updated");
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

            header("Location: Reception.php?message=password_updated");
            exit();

        } else {
            die("Erreur lors de la modification du mot de passe.");
        }
    }
}

?>

</body>
</html>
