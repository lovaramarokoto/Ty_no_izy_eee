<?php
/** MCI Care Madagascar - API Médecin Conseil */
ob_start();
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

function reponse($success, $message = '', $data = null, $httpCode = 200) {
    http_response_code($httpCode);
    if (ob_get_length()) ob_clean();
    echo json_encode(['success'=>$success, 'message'=>$message, 'data'=>$data], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['id_U'], $_SESSION['Fonction']) || $_SESSION['Fonction'] !== 'Medecin conseil') {
    reponse(false, 'Session invalide ou accès non autorisé.', null, 401);
}
$idMedecin = (int)$_SESSION['id_U'];
if ($idMedecin <= 0) reponse(false, 'Identifiant utilisateur invalide.', null, 401);

// Identifiants identiques à la page Medecin_conseil_tache.php.
$serveur = 'localhost'; $base = 'mci_mada'; $utilisateur = 'root'; $motDePasse = 'root';
try {
    $pdo = new PDO("mysql:host=$serveur;dbname=$base;charset=utf8mb4", $utilisateur, $motDePasse, [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false
    ]);
} catch (PDOException $e) {
    error_log('API médecin conseil - connexion : '.$e->getMessage());
    reponse(false, 'Impossible de se connecter à la base de données.', null, 500);
}

$action = $_GET['action'] ?? '';
$input = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $decoded = json_decode($raw ?: '[]', true);
    if (is_array($decoded)) $input = $decoded;
    $action = $input['action'] ?? ($_POST['action'] ?? $action);
}

function verifierDossierMedecin(PDO $pdo, int $idTG, int $idMedecin, bool $verrou=false) {
    $sql = "SELECT mc.id_medecin_conseil, mc.id_T_G, mc.id_U, mc.date_fin, tg.Statut_medical
            FROM medecin_conseil mc
            INNER JOIN tache_global tg ON tg.id_T_G=mc.id_T_G
            WHERE mc.id_T_G=:idTG AND mc.id_U=:idMedecin 
            LIMIT 1".($verrou ? ' FOR UPDATE' : '');
    $stmt=$pdo->prepare($sql);
    $stmt->execute([':idTG'=>$idTG, ':idMedecin'=>$idMedecin]);
    return $stmt->fetch();
}


function valeurApi($value) {
    if ($value === null) return null;
    $value = trim((string)$value);
    return $value === '' ? null : $value;
}

function dateApi($value, $type = 'datetime') {
    $value = valeurApi($value);
    if ($value === null) return null;
    $value = str_replace('T', ' ', $value);
    if ($type === 'date') {
        $d = DateTime::createFromFormat('!Y-m-d', $value);
        if (!$d || $d->format('Y-m-d') !== $value) {
            throw new RuntimeException('Format de date invalide.');
        }
        return $d->format('Y-m-d');
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {$value .= ' 00:00:00';}
    $d = DateTime::createFromFormat('!Y-m-d H:i:s', $value);
    if (!$d || $d->format('Y-m-d H:i:s') !== $value) {
        throw new RuntimeException('Format de date et heure invalide.');
    }
    return $d->format('Y-m-d H:i:s');
}

function lireFactureMedecin(PDO $pdo, $idTG, $idMedecin, $lock = false) {
    $sql = "SELECT tg.*, mc.id_medecin_conseil
            FROM tache_global tg
            INNER JOIN medecin_conseil mc ON mc.id_T_G=tg.id_T_G
            WHERE tg.id_T_G=:idTG AND mc.id_U=:idMedecin
              
            LIMIT 1" . ($lock ? " FOR UPDATE" : "");
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':idTG'=>$idTG, ':idMedecin'=>$idMedecin]);
    return $stmt->fetch();
}

function verifierFactureEditable($facture) {
    if (!$facture) throw new RuntimeException('Facture introuvable ou non attribuée à ce médecin.');
    if (!empty($facture['Date_transmission_medicale']) ||
        $facture['Statut_medical'] === 'TRANSMISE') {
        throw new RuntimeException('Cette facture a déjà été transmise au service Sinistre.');
    }
}

try {
    switch ($action) {
     case 'get_dossiers':

    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        reponse(false, 'Méthode non autorisée.', null, 405);
    }

    $sql = "SELECT
        tg.id_T_G AS id,
        tg.Qualification AS status,
        tg.Num_TP AS tpNumber,
        tg.Nom_prest AS providerName,
        tg.Societe AS companyName,
        tg.Num_Fac AS invoiceNumber,
        tg.Montant AS amount,
        tg.Date_reception AS receivedDate,
        tg.Nbr_fact AS invoiceCount,
        tg.Designation AS designation,
        tg.Date_demande AS requestDate,
        tg.Num_TP AS requestNumber,
        tg.Nom_prest AS insuredName,
        tg.Matricule_patient AS patientNumber,
        tg.Nbr_piece AS pieceCount,
        tg.Piece AS piece,
        tg.Observation AS observation,
        tg.Date_transmission AS receptionSentAt,
        tg.Date_transmission_medicale AS medicalSentAt,
        COALESCE(tg.Statut_medical, 'A_TRAITER') AS workflowStatus,
        COALESCE(tg.Observation_medicale, '') AS medicalObservation,
        COALESCE(tg.Motif_exclusion, '') AS exclusionReason,
        COALESCE(tg.Dic_destinataire, '') AS dicDestination,
        COALESCE(tg.Dic_explication, '') AS dicExplanation,
        tg.Date_dic AS dicDate,
        tg.Date_validation AS validatedAt,
        tg.Date_transmission_medicale AS transmittedAt,
        COALESCE(u.Username, '') AS doctor,
tg.id_destinataire AS doctorId

    FROM tache_global tg
    LEFT JOIN utilisateur u ON u.id_U = tg.id_destinataire

    INNER JOIN medecin_conseil mc
        ON mc.id_T_G = tg.id_T_G

    WHERE
       
        mc.id_U = :idMedecin
       

    ORDER BY
        mc.date_debut DESC,
        tg.id_T_G DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':idMedecin' => $idMedecin
    ]);

    $dossiers = $stmt->fetchAll();

    reponse(
        true,
        'Dossiers récupérés depuis MariaDB.',
        $dossiers
    );

    break;


        case 'ajouter_facture':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') reponse(false, 'Méthode non autorisée.', null, 405);
            $sourceId = (int)($input['source_id_T_G'] ?? 0);
            if ($sourceId <= 0) reponse(false, 'Dossier source invalide.', null, 400);

            $pdo->beginTransaction();
            $source = lireFactureMedecin($pdo, $sourceId, $idMedecin, true);
            verifierFactureEditable($source);

            $qualification = (string)$source['Qualification'];
            if (!in_array($qualification, ['TP','URGENT'], true)) {
                throw new RuntimeException('L’ajout de facture est disponible uniquement pour les dossiers TP et URGENT.');
            }

            $numTP = valeurApi($input['Num_TP'] ?? '');
            $nomPrest = valeurApi($input['Nom_prest'] ?? '');
            if ($numTP !== $source['Num_TP'] || strtolower(trim((string)$nomPrest)) !== strtolower(trim((string)$source['Nom_prest']))) {
                throw new RuntimeException('Le numéro TP et le prestataire doivent rester identiques au dossier sélectionné.');
            }

            $numFac = valeurApi($input['Num_Fac'] ?? '');
            $montant = $input['Montant'] ?? '0';
            if (!is_numeric($montant) || (float)$montant < 0) throw new RuntimeException('Montant invalide.');
            $dateReception = dateApi($input['Date_reception'] ?? null);
            $nbrFact = (int)($input['Nbr_fact'] ?? 1);
            if ($nbrFact < 1) throw new RuntimeException('Nombre de factures invalide.');

            $check = $pdo->prepare("SELECT id_T_G FROM tache_global
                WHERE Qualification=:qual AND Num_TP=:tp AND Num_Fac=:fac
                  AND id_destinataire=:medecin LIMIT 1 FOR UPDATE");
            $check->execute([':qual'=>$qualification, ':tp'=>$source['Num_TP'], ':fac'=>$numFac, ':medecin'=>$idMedecin]);
            if ($check->fetch()) throw new RuntimeException('Ce numéro de facture existe déjà dans ce dossier.');

            $stmt = $pdo->prepare("INSERT INTO tache_global (
                id_U, id_destinataire, Num_TP, Nom_prest, Societe, Num_Fac,
                Montant, Date_reception, Nbr_fact, Qualification, Designation,
                Statut, `Condition`, Attribution, Situation, Date_demande,
                Matricule_patient, Nbr_piece, Piece, Observation, Date_transmission,
                Statut_medical
            ) VALUES (
                :id_U, :id_destinataire, :Num_TP, :Nom_prest, :Societe, :Num_Fac,
                :Montant, :Date_reception, :Nbr_fact, :Qualification, :Designation,
                'Envoyee', :Condition, :Attribution, :Situation, :Date_demande,
                :Matricule_patient, :Nbr_piece, :Piece, :Observation, :Date_transmission,
                'A_TRAITER'
            )");
            $stmt->execute([
                ':id_U'=>$source['id_U'],
                ':id_destinataire'=>$source['id_destinataire'],
                ':Num_TP'=>$source['Num_TP'],
                ':Nom_prest'=>$source['Nom_prest'],
                ':Societe'=>valeurApi($input['Societe'] ?? $source['Societe']),
                ':Num_Fac'=>$numFac,
                ':Montant'=>(string)$montant,
                ':Date_reception'=>$dateReception,
                ':Nbr_fact'=>$nbrFact,
                ':Qualification'=>$qualification,
                ':Designation'=>$source['Designation'],
                ':Condition'=>'DIC',
                ':Attribution'=>$source['Attribution'] ?: 'Sans probleme',
                ':Situation'=>$source['Situation'] ?: 'Saisie',
                ':Date_demande'=>$source['Date_demande'],
                ':Matricule_patient'=>$source['Matricule_patient'],
                ':Nbr_piece'=>$source['Nbr_piece'],
                ':Piece'=>$source['Piece'],
                ':Observation'=>valeurApi($input['Observation'] ?? ''),
                ':Date_transmission'=>$source['Date_transmission'] ?: date('Y-m-d H:i:s')
            ]);
            $newId = (int)$pdo->lastInsertId();

            // Conserver la trace de réception, puis créer l'affectation active au médecin.
            $rec = $pdo->prepare("INSERT INTO reception
                (id_U,id_T_G,date_debut,date_fin,observation_reception)
                VALUES (:id_U,:id_T_G,NOW(),NOW(),:observation)");
            $rec->execute([
                ':id_U'=>$source['id_U'], ':id_T_G'=>$newId,
                ':observation'=>valeurApi($input['Observation'] ?? '')
            ]);
            $mc = $pdo->prepare("INSERT INTO medecin_conseil
                (id_U,id_T_G,date_debut,date_fin,observation_medecin)
                VALUES (:id_U,:id_T_G,NOW(),NULL,NULL)");
            $mc->execute([':id_U'=>$idMedecin, ':id_T_G'=>$newId]);

            $pdo->commit();
            reponse(true, 'Facture ajoutée au dossier et attribuée au médecin conseil.', ['id_T_G'=>$newId,'id'=>$newId]);
            break;

        case 'modifier_facture':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') reponse(false, 'Méthode non autorisée.', null, 405);
            $idTG = (int)($input['id_T_G'] ?? 0);
            if ($idTG <= 0) reponse(false, 'Identifiant de facture invalide.', null, 400);

            $pdo->beginTransaction();
            $old = lireFactureMedecin($pdo, $idTG, $idMedecin, true);
            verifierFactureEditable($old);

            $qualification = $old['Qualification']; // non modifiable
            $numFac = valeurApi($input['Num_Fac'] ?? $old['Num_Fac']);
            $montant = $input['Montant'] ?? $old['Montant'];
            if ($montant !== null && $montant !== '' && (!is_numeric($montant) || (float)$montant < 0)) {
                throw new RuntimeException('Montant invalide.');
            }
            $dateReception = array_key_exists('Date_reception',$input)
                ? dateApi($input['Date_reception']) : $old['Date_reception'];
            $nbrFact = (int)($input['Nbr_fact'] ?? $old['Nbr_fact']);
            if ($nbrFact < 1) throw new RuntimeException('Nombre de factures invalide.');

            $stmt = $pdo->prepare("UPDATE tache_global SET
                Nom_prest=:Nom_prest, Societe=:Societe, Num_Fac=:Num_Fac,
                Montant=:Montant, Date_reception=:Date_reception, Nbr_fact=:Nbr_fact,
                Date_demande=:Date_demande, Matricule_patient=:Matricule_patient,
                Nbr_piece=:Nbr_piece, Piece=:Piece, Observation=:Observation
                WHERE id_T_G=:id_T_G");
            $stmt->execute([
                ':Nom_prest'=>valeurApi($input['Nom_prest'] ?? $old['Nom_prest']),
                ':Societe'=>valeurApi($input['Societe'] ?? $old['Societe']),
                ':Num_Fac'=>$numFac,
                ':Montant'=>$montant,
                ':Date_reception'=>$dateReception,
                ':Nbr_fact'=>$nbrFact,
                ':Date_demande'=>array_key_exists('Date_demande',$input) ? dateApi($input['Date_demande'],'date') : $old['Date_demande'],
                ':Matricule_patient'=>valeurApi($input['Matricule_patient'] ?? $old['Matricule_patient']),
                ':Nbr_piece'=>(int)($input['Nbr_piece'] ?? $old['Nbr_piece']),
                ':Piece'=>valeurApi($input['Piece'] ?? $old['Piece']),
                ':Observation'=>valeurApi($input['Observation'] ?? $old['Observation']),
                ':id_T_G'=>$idTG
            ]);
            $pdo->commit();
            reponse(true, 'Facture modifiée avec succès.', ['id_T_G'=>$idTG]);
            break;

        case 'supprimer_facture':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') reponse(false, 'Méthode non autorisée.', null, 405);
            $idTG = (int)($input['id_T_G'] ?? 0);
            if ($idTG <= 0) reponse(false, 'Identifiant de facture invalide.', null, 400);

            $pdo->beginTransaction();
            $old = lireFactureMedecin($pdo, $idTG, $idMedecin, true);
            verifierFactureEditable($old);

            $delRec = $pdo->prepare("DELETE FROM reception WHERE id_T_G=:idTG");
            $delRec->execute([':idTG'=>$idTG]);
            $delMc = $pdo->prepare("DELETE FROM medecin_conseil WHERE id_T_G=:idTG AND id_U=:idMedecin AND date_fin IS NULL");
            $delMc->execute([':idTG'=>$idTG, ':idMedecin'=>$idMedecin]);
            $delTg = $pdo->prepare("DELETE FROM tache_global WHERE id_T_G=:idTG");
            $delTg->execute([':idTG'=>$idTG]);
            if ($delTg->rowCount() !== 1) throw new RuntimeException('La suppression de la facture a échoué.');
            $pdo->commit();
            reponse(true, 'Facture supprimée avec succès.', ['id_T_G'=>$idTG]);
            break;

        case 'enregistrer_suivi':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') reponse(false, 'Méthode non autorisée.', null, 405);
            $idTG=(int)($input['id_T_G'] ?? 0);
            $observation=trim((string)($input['observation'] ?? ''));
            $motif=trim((string)($input['motif_exclusion'] ?? ''));
            $destination=trim((string)($input['dic_destinataire'] ?? ''));
            $explication=trim((string)($input['dic_explication'] ?? ''));
            $statut=strtoupper(trim((string)($input['statut_medical'] ?? '')));
            $allowed=['TRAITEMENT','EXCLUE','DIC','VALIDEE'];
            if ($idTG<=0) reponse(false, 'Identifiant du dossier invalide.', null, 400);
            if (!in_array($statut,$allowed,true)) reponse(false, 'Décision médicale invalide.', null, 400);
            if ($statut==='EXCLUE' && $motif==='') reponse(false, 'Veuillez préciser le motif de l’exclusion.', null, 400);
            if ($statut==='DIC') {
                $destinations=['MEDICAL','DIRECTEUR_MEDICAL','GESTIONNAIRE_PORTEFEUILLE'];
                if ($destination==='' || $explication==='') reponse(false, 'Veuillez renseigner le destinataire et l’explication du DIC.', null, 400);
                if (!in_array($destination,$destinations,true)) reponse(false, 'Destinataire DIC invalide.', null, 400);
            }
            $pdo->beginTransaction();
            $dossier=verifierDossierMedecin($pdo,$idTG,$idMedecin,true);
            if (!$dossier) { $pdo->rollBack(); reponse(false, 'Ce dossier ne vous est pas attribué ou son traitement est terminé.', null, 403); }
            $condition = $statut==='DIC' ? 'DIC' : ($statut==='EXCLUE' ? 'Exclusion' : ($statut==='VALIDEE' ? 'Valider' : null));
            $stmt=$pdo->prepare("UPDATE tache_global SET
                Statut_medical=:statut,
                Observation_medicale=:observation,
                Motif_exclusion=:motif,
                Dic_destinataire=:destination,
                Dic_explication=:explication,
                Date_dic=:dateDic,
                Date_validation=:dateValidation,
                `Condition`=COALESCE(:conditionValue, `Condition`)
                WHERE id_T_G=:idTG");
            $now=date('Y-m-d H:i:s');
            $stmt->execute([
                ':statut'=>$statut, ':observation'=>$observation,
                ':motif'=>$statut==='EXCLUE'?$motif:null,
                ':destination'=>$statut==='DIC'?$destination:null,
                ':explication'=>$statut==='DIC'?$explication:null,
                ':dateDic'=>$statut==='DIC'?$now:null,
                ':dateValidation'=>$statut==='VALIDEE'?$now:null,
                ':conditionValue'=>$condition, ':idTG'=>$idTG
            ]);
            $pdo->commit();
            reponse(true, 'Suivi médical enregistré.', ['id_T_G'=>$idTG,'statut_medical'=>$statut]);

       
case 'transmettre_dossiers':
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        reponse(false, 'Méthode non autorisée.', null, 405);
    }

    $ids = $input['ids_T_G'] ?? [];

    if (!is_array($ids) || count($ids) === 0) {
        reponse(false, 'Aucun dossier sélectionné.', null, 400);
    }

    $ids = array_values(array_unique(
        array_filter(array_map('intval', $ids), function ($v) {
            return $v > 0;
        })
    ));

    if (!$ids) {
        reponse(false, 'Identifiants de dossiers invalides.', null, 400);
    }

    // Récupérer les trois destinataires.
    $roles = [
        'Chargee sinistre',
        'SinistreTP',
        'SinistreRD'
    ];

    $placeholders = implode(',', array_fill(0, count($roles), '?'));

    $stmt = $pdo->prepare("
        SELECT id_U, Fonction
        FROM utilisateur
        WHERE Fonction IN ($placeholders)
    ");
    $stmt->execute($roles);

    $destinataires = [];

    while ($user = $stmt->fetch()) {
        $destinataires[$user['Fonction']][] = (int)$user['id_U'];
    }

    // Vérifier qu'il existe exactement un compte pour chaque rôle.
    foreach ($roles as $role) {
        if (!isset($destinataires[$role]) || count($destinataires[$role]) !== 1) {
            reponse(
                false,
                'Transmission bloquée : il faut exactement un compte pour le rôle '.$role.'.',
                null,
                409
            );
        }
    }

    $pdo->beginTransaction();

    $transmis = [];

    foreach ($ids as $idTG) {

        $dossier = verifierDossierMedecin(
            $pdo,
            $idTG,
            $idMedecin,
            true
        );

        if (!$dossier) {
            throw new RuntimeException(
                'Un des dossiers sélectionnés ne vous est plus attribué.'
            );
        }

        if (!in_array($dossier['Statut_medical'], ['VALIDEE', 'EXCLUE'], true)) {
            throw new RuntimeException(
                'Seuls les dossiers VALIDEE ou EXCLUE peuvent être transmis.'
            );
        }

        // Affecter la même facture aux trois destinataires.
        foreach ($roles as $role) {

            $idDestinataire = $destinataires[$role][0];

            // Vérifier l'affectation pour ce destinataire précis.
            $check = $pdo->prepare("
                SELECT id_chargee_sinistre
                FROM chargee_sinistre
                WHERE id_T_G = :idTG
                  AND id_U = :idU
                LIMIT 1
                FOR UPDATE
            ");

            $check->execute([
                ':idTG' => $idTG,
                ':idU' => $idDestinataire
            ]);

            // Ne pas créer de doublon.
            if (!$check->fetch()) {

                $insert = $pdo->prepare("
                    INSERT INTO chargee_sinistre
                        (id_U, id_T_G, date_debut)
                    VALUES
                        (:idU, :idTG, NOW())
                ");

                $insert->execute([
                    ':idU' => $idDestinataire,
                    ':idTG' => $idTG
                ]);
            }
        }

        // Clôturer l'affectation du médecin conseil.
        $close = $pdo->prepare("
            UPDATE medecin_conseil
            SET date_fin = NOW()
            WHERE id_T_G = :idTG
              AND id_U = :idMedecin
              AND date_fin IS NULL
        ");

        $close->execute([
            ':idTG' => $idTG,
            ':idMedecin' => $idMedecin
        ]);

        if ($close->rowCount() !== 1) {
            throw new RuntimeException(
                'Impossible de clôturer l’affectation du médecin conseil.'
            );
        }

        // Marquer la facture comme transmise.
        $update = $pdo->prepare("
            UPDATE tache_global
            SET Statut_medical = 'TRANSMISE',
                Date_transmission_medicale = NOW()
            WHERE id_T_G = :idTG
        ");

        $update->execute([':idTG' => $idTG]);

        $transmis[] = $idTG;
    }

    $pdo->commit();

    reponse(
        true,
        'Factures transmises aux trois services : Chargée de sinistre, SinistreTP et SinistreRD.',
        [
            'ids_T_G' => $transmis,
            'destinataires' => [
                'Chargee sinistre' => $destinataires['Chargee sinistre'][0],
                'SinistreTP' => $destinataires['SinistreTP'][0],
                'SinistreRD' => $destinataires['SinistreRD'][0]
            ]
        ]
    );

    break;
    }

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('API médecin conseil SQL : '.$e->getMessage());
    reponse(false, 'Une erreur SQL est survenue. Consultez le journal PHP.', null, 500);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('API médecin conseil : '.$e->getMessage());
    reponse(false, $e->getMessage(), null, 400);
}
