
<?php
ob_start();

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ======================================================
// 1. FONCTION DE REPONSE JSON
// ======================================================


if ($action === 'medecins') {

    $sql = "SELECT id_U, Username
            FROM utilisateur
            WHERE Fonction = 'Medecin conseil'
            ORDER BY Username ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute();

    $medecins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    reponse(true, 'Liste des médecins récupérée.', $medecins);
}
function reponse($success, $message, $data = null, $code = 200)
{
    http_response_code($code);

    if (ob_get_length() !== false) {
        ob_clean();
    }

    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

    exit;
}



if (
    !isset($_SESSION['id_U']) ||
    !isset($_SESSION['Fonction'])
) {
    reponse(
        false,
        'Session expirée. Veuillez vous reconnecter.',
        null,
        401
    );
}

if ($_SESSION['Fonction'] !== 'Reception') {
    reponse(
        false,
        'Accès non autorisé.',
        null,
        403
    );
}

$id_U = (int) $_SESSION['id_U'];

if ($id_U <= 0) {
    reponse(false, 'Identifiant utilisateur invalide.', null, 401);
}

// ======================================================
// 3. CONNEXION A MYSQL
// ======================================================

$serveur = 'localhost';
$utilisateur = 'root';
$mot_de_passe = 'root';
$base = 'mci_mada';

try {
    $conn = new PDO(
        "mysql:host=$serveur;dbname=$base;charset=utf8mb4",
        $utilisateur,
        $mot_de_passe,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (Throwable $e) {

    error_log('Connexion Reception_api.php : ' . $e->getMessage());

    reponse(
        false,
        'Impossible de se connecter à la base de données.',
        null,
        500
    );
}

// ======================================================
// 4. FONCTIONS UTILITAIRES
// ======================================================

function obtenirDonnees()
{
    $contenu = file_get_contents('php://input');

    if ($contenu !== false && trim($contenu) !== '') {
        $json = json_decode($contenu, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($json)) {
            return $json;
        }
    }

    return $_POST;
}

function champ($donnees, $nom, $defaut = null)
{
    return array_key_exists($nom, $donnees)
        ? $donnees[$nom]
        : $defaut;
}

function valeurOuNull($valeur)
{
    if ($valeur === null) {
        return null;
    }

    $valeur = trim((string) $valeur);

    return $valeur === '' ? null : $valeur;
}

function dateSQL($valeur, $type = 'datetime')
{
    $valeur = valeurOuNull($valeur);

    if ($valeur === null) {
        return null;
    }

    $valeur = str_replace('T', ' ', $valeur);

    if ($type === 'date') {
        $date = DateTime::createFromFormat('!Y-m-d', $valeur);

        if (!$date || $date->format('Y-m-d') !== $valeur) {
            throw new Exception('Format de date invalide.');
        }

        return $date->format('Y-m-d');
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur)) {
        $valeur .= ' 00:00:00';
    }

    $date = DateTime::createFromFormat('!Y-m-d H:i:s', $valeur);

    if (!$date || $date->format('Y-m-d H:i:s') !== $valeur) {
        throw new Exception('Format de date et heure invalide.');
    }

    return $date->format('Y-m-d H:i:s');
}

function verifierMedecin($conn, $idMedecin)
{
    $stmt = $conn->prepare("
        SELECT id_U
        FROM utilisateur
        WHERE id_U = :id
          AND Fonction = 'Medecin conseil'
        LIMIT 1
    ");

    $stmt->execute([':id' => $idMedecin]);

    return (bool) $stmt->fetch();
}

function verifierQualification($valeur)
{
    return in_array($valeur, ['TP', 'RD', 'URGENT'], true);
}

function verifierDesignation($valeur)
{
    return $valeur === null ||
        in_array($valeur, ['Centre', 'Pharmacie', 'Dentaire', 'Optique'], true);
}

function verifierCondition($valeur)
{
    return in_array($valeur, ['DIC', 'Exclusion', 'Valider'], true);
}

function verifierAttribution($valeur)
{
    return in_array($valeur, ['A probleme', 'Sans probleme'], true);
}

function verifierSituation($valeur)
{
    return in_array($valeur, ['Saisie', 'Valide', 'Paye'], true);
}

function verifierMontant($valeur)
{
    return is_numeric($valeur) && (float) $valeur >= 0;
}

function obtenirIdFactures($donnees)
{
    // Transmission d'une seule facture ou de plusieurs factures.
    if (isset($donnees['ids']) && is_array($donnees['ids'])) {
        $ids = $donnees['ids'];
    } elseif (isset($donnees['id_T_G'])) {
        $ids = [$donnees['id_T_G']];
    } else {
        $ids = [];
    }

    $ids = array_values(array_unique(array_filter(
        array_map('intval', $ids),
        function ($id) {
            return $id > 0;
        }
    )));

    return $ids;
}

function lireFacture($conn, $id_T_G, $id_U, $verrouiller = false)
{
    $sql = "
        SELECT id_T_G, Statut
        FROM tache_global
        WHERE id_T_G = :id
          AND id_U = :utilisateur
        LIMIT 1
    ";

    if ($verrouiller) {
        $sql .= " FOR UPDATE";
    }

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':id' => $id_T_G,
        ':utilisateur' => $id_U
    ]);

    return $stmt->fetch();
}

// ======================================================
// 5. RECUPERATION DE L'ACTION
// ======================================================

$donnees = obtenirDonnees();

// ======================================================
// 5. RECUPERATION DE L'ACTION
// ======================================================

$donnees = obtenirDonnees();

if (isset($_GET['action'])) {
    $action = $_GET['action'];
} else {
    $action = champ($donnees, 'action', '');
}

$action = trim((string) $action);

$action = trim((string) $action);

try {

    // ==================================================
    // ACTION 1 : LISTER LES FACTURES
    // ==================================================

    if ($action === 'read' || $action === 'lister') {

        $sql = "
            SELECT
                t.*,

                u.Username AS Nom_receptionniste,

                d.id_U AS id_medecin,
                d.Username AS Nom_medecin,

                r.date_debut AS date_debut_reception,
                r.date_fin AS date_fin_reception,
                r.observation_reception,

                CASE
                    WHEN t.Statut = 'Envoyee'
                    THEN 1
                    ELSE 0
                END AS receptionSentAt

            FROM tache_global t

            LEFT JOIN utilisateur u
                ON t.id_U = u.id_U

            LEFT JOIN utilisateur d
                ON t.id_destinataire = d.id_U

            LEFT JOIN reception r
                ON r.id_T_G = t.id_T_G
               AND r.id_U = t.id_U

            WHERE t.id_U = :id_U

            ORDER BY t.id_T_G DESC
        ";

        $stmt = $conn->prepare($sql);

        $stmt->execute([':id_U' => $id_U]);

        $factures = $stmt->fetchAll();

        // Alias pour faciliter la compatibilité avec le JavaScript.
        foreach ($factures as &$facture) {

            $facture['id'] = (int) $facture['id_T_G'];

            $facture['status'] = $facture['Qualification'];

            $facture['tpNumber'] = $facture['Num_TP'];
            $facture['providerName'] = $facture['Nom_prest'];
            $facture['companyName'] = $facture['Societe'];
            $facture['invoiceNumber'] = $facture['Num_Fac'];
            $facture['amount'] = $facture['Montant'];
            $facture['receivedDate'] = $facture['Date_reception'];
            $facture['invoiceCount'] = (int) $facture['Nbr_fact'];

            $facture['doctor'] = $facture['id_destinataire'];
            $facture['doctorName'] = $facture['Nom_medecin'];

            $facture['designation'] = $facture['Designation'];
            $facture['observation'] = $facture['Observation'];

            $facture['receptionSentAt'] =
                $facture['Statut'] === 'Envoyee'
                    ? $facture['Date_transmission']
                    : null;
        }

        unset($facture);

        reponse(
            true,
            'Factures récupérées avec succès.',
            $factures
        );
    }

    // ==================================================
    // ACTION 2 : RECUPERER LES MEDECINS CONSEILS
    // ==================================================

    if ($action === 'medecins') {

        $stmt = $conn->query("
            SELECT
                id_U,
                Username
            FROM utilisateur
            WHERE Fonction = 'Medecin conseil'
            ORDER BY Username ASC
        ");

        $medecins = $stmt->fetchAll();

        reponse(
            true,
            'Liste des médecins récupérée avec succès.',
            $medecins
        );
    }

    // ==================================================
    // ACTION 3 : INSERER UNE FACTURE
    // ==================================================

    if ($action === 'insert' || $action === 'inserer') {

        $qualification = champ($donnees, 'Qualification');

        if (!verifierQualification($qualification)) {
            reponse(false, 'Qualification invalide.', null, 400);
        }

        $numTP = valeurOuNull(champ($donnees, 'Num_TP'));
        $nomPrest = valeurOuNull(champ($donnees, 'Nom_prest'));
        $societe = valeurOuNull(champ($donnees, 'Societe'));
        $numFac = valeurOuNull(champ($donnees, 'Num_Fac'));

        $montant = champ($donnees, 'Montant', '0');

        if (!verifierMontant($montant)) {
            reponse(false, 'Montant invalide.', null, 400);
        }

        $montant = (string) $montant;

        $dateReception = dateSQL(
            champ($donnees, 'Date_reception')
        );

        $nbrFact = (int) champ($donnees, 'Nbr_fact', 1);

        $designation = valeurOuNull(
            champ($donnees, 'Designation')
        );

        $condition = champ($donnees, 'Condition', 'DIC');

        $attribution = champ(
            $donnees,
            'Attribution',
            'Sans probleme'
        );

        $situation = champ(
            $donnees,
            'Situation',
            'Saisie'
        );

        $dateDemande = dateSQL(
            champ($donnees, 'Date_demande'),
            'date'
        );

        $matricule = valeurOuNull(
            champ($donnees, 'Matricule_patient')
        );

        $nbrPiece = (int) champ($donnees, 'Nbr_piece', 0);

        $piece = valeurOuNull(
            champ($donnees, 'Piece')
        );

        $observation = valeurOuNull(
            champ($donnees, 'Observation')
        );

        $id_destinataire = (int) champ(
            $donnees,
            'id_destinataire',
            0
        );

        if ($id_destinataire > 0) {
            if (!verifierMedecin($conn, $id_destinataire)) {
                reponse(false, 'Médecin conseil introuvable.', null, 400);
            }
        } else {
            $id_destinataire = null;
        }

        if (!verifierDesignation($designation)) {
            reponse(false, 'Désignation invalide.', null, 400);
        }

        if (!verifierCondition($condition)) {
            reponse(false, 'Condition invalide.', null, 400);
        }

        if (!verifierAttribution($attribution)) {
            reponse(false, 'Attribution invalide.', null, 400);
        }

        if (!verifierSituation($situation)) {
            reponse(false, 'Situation invalide.', null, 400);
        }

        if ($nbrFact < 1 || $nbrPiece < 0) {
            reponse(false, 'Nombre de factures ou de pièces invalide.', null, 400);
        }

        $conn->beginTransaction();

        try {

            $sql = "
                INSERT INTO tache_global (
                    id_U,
                    id_destinataire,
                    Num_TP,
                    Nom_prest,
                    Societe,
                    Num_Fac,
                    Montant,
                    Date_reception,
                    Nbr_fact,
                    Qualification,
                    Designation,
                    Statut,
                    `Condition`,
                    Attribution,
                    Situation,
                    Date_demande,
                    Matricule_patient,
                    Nbr_piece,
                    Piece,
                    Observation,
                    Date_transmission
                ) VALUES (
                    :id_U,
                    :id_destinataire,
                    :numTP,
                    :nomPrest,
                    :societe,
                    :numFac,
                    :montant,
                    :dateReception,
                    :nbrFact,
                    :qualification,
                    :designation,
                    'Disponible',
                    :condition,
                    :attribution,
                    :situation,
                    :dateDemande,
                    :matricule,
                    :nbrPiece,
                    :piece,
                    :observation,
                    NULL
                )
            ";

            $stmt = $conn->prepare($sql);

            $stmt->execute([
                ':id_U' => $id_U,
                ':id_destinataire' => $id_destinataire,
                ':numTP' => $numTP,
                ':nomPrest' => $nomPrest,
                ':societe' => $societe,
                ':numFac' => $numFac,
                ':montant' => $montant,
                ':dateReception' => $dateReception,
                ':nbrFact' => $nbrFact,
                ':qualification' => $qualification,
                ':designation' => $designation,
                ':condition' => $condition,
                ':attribution' => $attribution,
                ':situation' => $situation,
                ':dateDemande' => $dateDemande,
                ':matricule' => $matricule,
                ':nbrPiece' => $nbrPiece,
                ':piece' => $piece,
                ':observation' => $observation
            ]);

            $id_T_G = (int) $conn->lastInsertId();

            // Création du suivi de réception.

            $stmtReception = $conn->prepare("
                INSERT INTO reception (
                    id_U,
                    id_T_G,
                    date_debut,
                    date_fin,
                    observation_reception
                ) VALUES (
                    :id_U,
                    :id_T_G,
                    NOW(),
                    NULL,
                    :observation
                )
            ");

            $stmtReception->execute([
                ':id_U' => $id_U,
                ':id_T_G' => $id_T_G,
                ':observation' => $observation
            ]);

            $conn->commit();

            reponse(
                true,
                'Facture enregistrée avec succès.',
                [
                    'id_T_G' => $id_T_G,
                    'id' => $id_T_G
                ]
            );

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            throw $e;
        }
    }

    // ==================================================
    // ACTION 4 : MODIFIER UNE FACTURE
    // ==================================================

    if ($action === 'update' || $action === 'modifier') {

        $id_T_G = (int) champ($donnees, 'id_T_G', 0);

        if ($id_T_G <= 0) {
            reponse(false, 'Identifiant de facture invalide.', null, 400);
        }

        $qualification = champ($donnees, 'Qualification');

        $designation = valeurOuNull(
            champ($donnees, 'Designation')
        );

        $condition = champ($donnees, 'Condition', 'DIC');
        $attribution = champ($donnees, 'Attribution', 'Sans probleme');
        $situation = champ($donnees, 'Situation', 'Saisie');

        if (!verifierQualification($qualification)) {
            reponse(false, 'Qualification invalide.', null, 400);
        }

        if (!verifierDesignation($designation)) {
            reponse(false, 'Désignation invalide.', null, 400);
        }

        if (!verifierCondition($condition)) {
            reponse(false, 'Condition invalide.', null, 400);
        }

        if (!verifierAttribution($attribution)) {
            reponse(false, 'Attribution invalide.', null, 400);
        }

        if (!verifierSituation($situation)) {
            reponse(false, 'Situation invalide.', null, 400);
        }

        $numTP = valeurOuNull(champ($donnees, 'Num_TP'));
        $nomPrest = valeurOuNull(champ($donnees, 'Nom_prest'));
        $societe = valeurOuNull(champ($donnees, 'Societe'));
        $numFac = valeurOuNull(champ($donnees, 'Num_Fac'));

        $montant = champ($donnees, 'Montant', '0');

        if (!verifierMontant($montant)) {
            reponse(false, 'Montant invalide.', null, 400);
        }

        $montant = (string) $montant;

        $dateReception = dateSQL(
            champ($donnees, 'Date_reception')
        );

        $nbrFact = (int) champ($donnees, 'Nbr_fact', 1);

        $dateDemande = dateSQL(
            champ($donnees, 'Date_demande'),
            'date'
        );

        $matricule = valeurOuNull(
            champ($donnees, 'Matricule_patient')
        );

        $nbrPiece = (int) champ($donnees, 'Nbr_piece', 0);

        $piece = valeurOuNull(
            champ($donnees, 'Piece')
        );

        $observation = valeurOuNull(
            champ($donnees, 'Observation')
        );

        if ($nbrFact < 1 || $nbrPiece < 0) {
            reponse(false, 'Nombre de factures ou de pièces invalide.', null, 400);
        }

        // Si le JavaScript envoie un médecin, on vérifie son identifiant.
        $id_destinataire = null;
        $modifierDestinataire = array_key_exists(
            'id_destinataire',
            $donnees
        );

        if ($modifierDestinataire) {
            $id_destinataire = (int) $donnees['id_destinataire'];

            if ($id_destinataire > 0) {
                if (!verifierMedecin($conn, $id_destinataire)) {
                    reponse(false, 'Médecin conseil introuvable.', null, 400);
                }
            } else {
                $id_destinataire = null;
            }
        }

        $conn->beginTransaction();

        try {

            $facture = lireFacture(
                $conn,
                $id_T_G,
                $id_U,
                true
            );

            if (!$facture) {
                throw new Exception('Facture introuvable.');
            }

            if ($facture['Statut'] !== 'Disponible') {
                throw new Exception('Cette facture a déjà été transmise.');
            }

            $sql = "
                UPDATE tache_global SET

                    Num_TP = :numTP,
                    Nom_prest = :nomPrest,
                    Societe = :societe,
                    Num_Fac = :numFac,
                    Montant = :montant,
                    Date_reception = :dateReception,
                    Nbr_fact = :nbrFact,
                    Qualification = :qualification,
                    Designation = :designation,
                    `Condition` = :condition,
                    Attribution = :attribution,
                    Situation = :situation,
                    Date_demande = :dateDemande,
                    Matricule_patient = :matricule,
                    Nbr_piece = :nbrPiece,
                    Piece = :piece,
                    Observation = :observation
            ";

            if ($modifierDestinataire) {
                $sql .= ", id_destinataire = :id_destinataire";
            }

            $sql .= "
                WHERE id_T_G = :id_T_G
                  AND id_U = :id_U
                  AND Statut = 'Disponible'
            ";

            $stmt = $conn->prepare($sql);

            $parametres = [
                ':numTP' => $numTP,
                ':nomPrest' => $nomPrest,
                ':societe' => $societe,
                ':numFac' => $numFac,
                ':montant' => $montant,
                ':dateReception' => $dateReception,
                ':nbrFact' => $nbrFact,
                ':qualification' => $qualification,
                ':designation' => $designation,
                ':condition' => $condition,
                ':attribution' => $attribution,
                ':situation' => $situation,
                ':dateDemande' => $dateDemande,
                ':matricule' => $matricule,
                ':nbrPiece' => $nbrPiece,
                ':piece' => $piece,
                ':observation' => $observation,
                ':id_T_G' => $id_T_G,
                ':id_U' => $id_U
            ];

            if ($modifierDestinataire) {
                $parametres[':id_destinataire'] = $id_destinataire;
            }

            $stmt->execute($parametres);

            // Mise à jour du suivi de réception.

            $stmtObs = $conn->prepare("
                UPDATE reception
                SET observation_reception = :observation
                WHERE id_T_G = :id_T_G
                  AND id_U = :id_U
            ");

            $stmtObs->execute([
                ':observation' => $observation,
                ':id_T_G' => $id_T_G,
                ':id_U' => $id_U
            ]);

            $conn->commit();

            reponse(true, 'Facture modifiée avec succès.');

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            throw $e;
        }
    }

    // ==================================================
    // ACTION 5 : SUPPRIMER UNE FACTURE
    // ==================================================

    if ($action === 'delete' || $action === 'supprimer') {

        $id_T_G = (int) champ($donnees, 'id_T_G', 0);

        if ($id_T_G <= 0) {
            reponse(false, 'Identifiant de facture invalide.', null, 400);
        }

        $conn->beginTransaction();

        try {

            $facture = lireFacture(
                $conn,
                $id_T_G,
                $id_U,
                true
            );

            if (!$facture) {
                throw new Exception('Facture introuvable.');
            }

            if ($facture['Statut'] !== 'Disponible') {
                throw new Exception('Impossible de supprimer une facture déjà transmise.');
            }

            // Suppression du suivi de réception.

            $stmt = $conn->prepare("
                DELETE FROM reception
                WHERE id_T_G = :id_T_G
                  AND id_U = :id_U
            ");

            $stmt->execute([
                ':id_T_G' => $id_T_G,
                ':id_U' => $id_U
            ]);

            // Nettoyage éventuel du suivi médecin.

            $stmt = $conn->prepare("
                DELETE FROM medecin_conseil
                WHERE id_T_G = :id_T_G
            ");

            $stmt->execute([
                ':id_T_G' => $id_T_G
            ]);

            // Suppression de la facture.

            $stmt = $conn->prepare("
                DELETE FROM tache_global
                WHERE id_T_G = :id_T_G
                  AND id_U = :id_U
                  AND Statut = 'Disponible'
            ");

            $stmt->execute([
                ':id_T_G' => $id_T_G,
                ':id_U' => $id_U
            ]);

            $conn->commit();

            reponse(true, 'Facture supprimée avec succès.');

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            throw $e;
        }
    }

    // ==================================================
    // ACTION 6 : TRANSMETTRE UNE OU PLUSIEURS FACTURES
    // ==================================================

    if ($action === 'send' || $action === 'envoyer') {

        $ids = obtenirIdFactures($donnees);

        $id_destinataire = (int) champ(
            $donnees,
            'id_destinataire',
            0
        );

        if (count($ids) === 0) {
            reponse(false, 'Aucune facture sélectionnée.', null, 400);
        }

        if ($id_destinataire <= 0) {
            reponse(false, 'Veuillez sélectionner un médecin conseil.', null, 400);
        }

        $conn->beginTransaction();

        try {

            if (!verifierMedecin($conn, $id_destinataire)) {
                throw new Exception('Médecin conseil introuvable.');
            }

            // Vérification de toutes les factures avant modification.

            foreach ($ids as $id_T_G) {

                $facture = lireFacture(
                    $conn,
                    $id_T_G,
                    $id_U,
                    true
                );

                if (!$facture) {
                    throw new Exception(
                        'La facture numéro ' . $id_T_G .
                        ' est introuvable ou ne vous appartient pas.'
                    );
                }

                if ($facture['Statut'] !== 'Disponible') {
                    throw new Exception(
                        'La facture numéro ' . $id_T_G .
                        ' a déjà été transmise.'
                    );
                }
            }

            // Préparation des requêtes.

            $stmtUpdate = $conn->prepare("
                UPDATE tache_global
                SET
                    id_destinataire = :id_destinataire,
                    Statut = 'Envoyee',
                    Date_transmission = NOW()
                WHERE id_T_G = :id_T_G
                  AND id_U = :id_U
                  AND Statut = 'Disponible'
            ");

            $stmtReception = $conn->prepare("
                UPDATE reception
                SET date_fin = NOW()
                WHERE id_T_G = :id_T_G
                  AND id_U = :id_U
                  AND date_fin IS NULL
            ");

            $stmtMedecin = $conn->prepare("
                INSERT INTO medecin_conseil (
                    id_U,
                    id_T_G,
                    date_debut,
                    date_fin,
                    observation_medecin
                ) VALUES (
                    :id_U,
                    :id_T_G,
                    NOW(),
                    NULL,
                    NULL
                )
            ");

            // Transmission facture par facture.

            foreach ($ids as $id_T_G) {

                $stmtUpdate->execute([
                    ':id_destinataire' => $id_destinataire,
                    ':id_T_G' => $id_T_G,
                    ':id_U' => $id_U
                ]);

                if ($stmtUpdate->rowCount() !== 1) {
                    throw new Exception(
                        'Échec de la transmission de la facture ' . $id_T_G
                    );
                }

                $stmtReception->execute([
                    ':id_T_G' => $id_T_G,
                    ':id_U' => $id_U
                ]);

                $stmtMedecin->execute([
                    ':id_U' => $id_destinataire,
                    ':id_T_G' => $id_T_G
                ]);
            }

            $conn->commit();

            reponse(
                true,
                count($ids) . ' facture(s) transmise(s) au médecin conseil avec succès.',
                [
                    'ids' => $ids,
                    'id_destinataire' => $id_destinataire,
                    'nombre' => count($ids)
                ]
            );

        } catch (Throwable $e) {

            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            throw $e;
        }
    }

    // ==================================================
    // ACTION NON RECONNUE
    // ==================================================

    reponse(
        false,
        'Action non reconnue : ' . $action,
        null,
        400
    );

} catch (Throwable $e) {

    error_log(
        'Erreur Reception_api.php : ' . $e->getMessage()
    );

    reponse(
        false,
        $e->getMessage(),
        null,
        500
    );
}
