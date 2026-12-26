<?php

require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../Models/Model.php';

class BloodDonationsController extends Controller
{
    protected $page = 'dons-sang';
    protected $title = 'Dons de sang | LifeBridge';

    private function getColumns(PDO $db, string $table): array
    {
        $safe = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        $stmt = $db->query('SHOW COLUMNS FROM `' . $safe . '`');
        return $stmt ? array_column($stmt->fetchAll(), 'Field') : array();
    }

    private function firstCol(array $cols, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (in_array($col, $cols, true)) {
                return $col;
            }
        }
        return null;
    }

    private function isHealthWorker(?string $rawRole): bool
    {
        $norm = strtolower(trim((string) $rawRole));
        return in_array($norm, array(
            'agent_sante', 'agent de sante', 'agent de santé',
            'sante', 'santé', 'medecin', 'médecin', 'infirmier', 'infirmière',
            'health_worker', 'staff'
        ), true);
    }

    private function pickNonEmpty(...$values): ?string
    {
        foreach ($values as $v) {
            if ($v !== null && trim((string) $v) !== '') {
                return (string) $v;
            }
        }
        return null;
    }

    private function ensureDonRow(PDO $db, array $dCols, int $userId, ?string $groupe, ?string $gouv, int $dispo): void
    {
        $gouvCol = $this->firstCol($dCols, array('gouvernorat', 'zone'));
        $dateCol = $this->firstCol($dCols, array('updated_at', 'date_don', 'created_at'));

        $check = $db->prepare('SELECT id FROM dons WHERE user_id = :uid LIMIT 1');
        $check->execute(array(':uid' => $userId));
        $exists = $check->fetch();

        if ($exists) {
            $sets = array('disponible = :dispo');
            $params = array(':dispo' => $dispo, ':uid' => $userId);

            if (in_array('groupe_sanguin', $dCols, true)) {
                $sets[] = 'groupe_sanguin = :groupe';
                $params[':groupe'] = $groupe;
            }
            if ($gouvCol !== null) {
                $sets[] = '`' . $gouvCol . '` = :gouv';
                $params[':gouv'] = $gouv;
            }
            if ($dateCol !== null) {
                $sets[] = '`' . $dateCol . '` = NOW()';
            }

            $stmt = $db->prepare('UPDATE dons SET ' . implode(', ', $sets) . ' WHERE user_id = :uid');
            $stmt->execute($params);
        } else {
            $cols = array('user_id', 'disponible');
            $vals = array(':uid', ':dispo');
            $params = array(':uid' => $userId, ':dispo' => $dispo);

            if (in_array('groupe_sanguin', $dCols, true)) {
                $cols[] = 'groupe_sanguin';
                $vals[] = ':groupe';
                $params[':groupe'] = $groupe;
            }
            if ($gouvCol !== null) {
                $cols[] = '`' . $gouvCol . '`';
                $vals[] = ':gouv';
                $params[':gouv'] = $gouv;
            }
            if ($dateCol !== null) {
                $cols[] = '`' . $dateCol . '`';
                $vals[] = 'NOW()';
            }

            $stmt = $db->prepare(
                'INSERT INTO dons (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ')'
            );
            $stmt->execute($params);
        }
    }

    public function index(): void
    {
        $db = Database::getConnexion();
        $flash = null;
        $editUser = null;

        $uCols = $this->getColumns($db, 'users');
        $dCols = $this->getColumns($db, 'dons');

        $uRoleCol  = $this->firstCol($uCols, array('role', 'type_utilisateur', 'type'));
        $uBloodCol = $this->firstCol($uCols, array('groupe_sanguin', 'blood_group'));
        $uGouvCol  = $this->firstCol($uCols, array('gouvernorat', 'zone', 'region', 'ville'));
        $uDispoCol = $this->firstCol($uCols, array('disponibilite', 'statut'));
        $uDateCol  = $this->firstCol($uCols, array('updated_at', 'created_at'));

        $dBloodCol = $this->firstCol($dCols, array('groupe_sanguin', 'blood_group'));
        $dGouvCol  = $this->firstCol($dCols, array('gouvernorat', 'zone', 'region', 'ville'));
        $dDispoCol = $this->firstCol($dCols, array('disponible', 'statut'));
        $dDateCol  = $this->firstCol($dCols, array('updated_at', 'created_at'));

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
            $userId = (int) $_POST['user_id'];
            $action = isset($_POST['action']) ? (string) $_POST['action'] : '';

            if ($userId > 0 && $action === 'toggle') {
                $dCheck = $db->prepare('SELECT disponible FROM dons WHERE user_id = :uid LIMIT 1');
                $dCheck->execute(array(':uid' => $userId));
                $dRow = $dCheck->fetch();

                if ($dRow) {
                    $setDate = ($dDateCol !== null) ? ', `' . $dDateCol . '` = NOW()' : '';
                    $stmt = $db->prepare('UPDATE dons SET disponible = IF(disponible = 1, 0, 1)' . $setDate . ' WHERE user_id = :uid');
                    $stmt->execute(array(':uid' => $userId));
                } elseif ($uDispoCol !== null) {
                    $stmt = $db->prepare(
                        'UPDATE users SET `' . $uDispoCol . "` = IF(`" . $uDispoCol . "` = 'Disponible', 'Indisponible', 'Disponible') WHERE id = :uid"
                    );
                    $stmt->execute(array(':uid' => $userId));
                }
                $flash = 'Disponibilité mise à jour.';
            } elseif ($userId > 0 && $action === 'save_meta') {
                $groupe = trim((string) (isset($_POST['groupe_sanguin']) ? $_POST['groupe_sanguin'] : ''));
                $gouv   = trim((string) (isset($_POST['gouvernorat']) ? $_POST['gouvernorat'] : ''));
                $dispo  = ((string) (isset($_POST['disponibilite']) ? $_POST['disponibilite'] : '1') === '1') ? 1 : 0;

                $rStmt = $db->prepare('SELECT `' . ($uRoleCol ?: 'role') . '` FROM users WHERE id = :uid');
                $rStmt->execute(array(':uid' => $userId));

                // Un agent de santé n'est pas un donneur : pas de ligne dans "dons".
                if (!$this->isHealthWorker((string) $rStmt->fetchColumn())) {
                    $this->ensureDonRow(
                        $db,
                        $dCols,
                        $userId,
                        $groupe !== '' ? $groupe : null,
                        $gouv !== '' ? $gouv : null,
                        $dispo
                    );
                }

                $uSets = array();
                $uParams = array(':uid' => $userId);
                if ($uBloodCol !== null && $groupe !== '') {
                    $uSets[] = '`' . $uBloodCol . '` = :groupe';
                    $uParams[':groupe'] = $groupe;
                }
                if ($uGouvCol !== null && $gouv !== '') {
                    $uSets[] = '`' . $uGouvCol . '` = :gouv';
                    $uParams[':gouv'] = $gouv;
                }
                if ($uDispoCol !== null) {
                    $uSets[] = '`' . $uDispoCol . '` = :dispo';
                    $uParams[':dispo'] = ($dispo === 1) ? 'Disponible' : 'Indisponible';
                }
                if (!empty($uSets)) {
                    $uStmt = $db->prepare('UPDATE users SET ' . implode(', ', $uSets) . ' WHERE id = :uid');
                    $uStmt->execute($uParams);
                }

                $flash = 'Informations enregistrées.';
            } elseif ($userId > 0 && $action === 'delete') {
                $stmt = $db->prepare('DELETE FROM dons WHERE user_id = :uid');
                $stmt->execute(array(':uid' => $userId));
                if ($uDispoCol !== null) {
                    $uStmt = $db->prepare("UPDATE users SET `" . $uDispoCol . "` = 'Indisponible' WHERE id = :uid");
                    $uStmt->execute(array(':uid' => $userId));
                }
                $flash = 'Ligne retirée du suivi des dons de sang.';
            }
        }

        $select = array(
            'u.id AS user_id',
            'u.username',
            in_array('nom', $uCols, true) ? 'u.nom' : 'NULL AS nom',
            'u.email',
            $uRoleCol ? 'u.`' . $uRoleCol . '` AS role_val' : 'NULL AS role_val',
            $uBloodCol ? 'u.`' . $uBloodCol . '` AS u_groupe' : 'NULL AS u_groupe',
            $uGouvCol ? 'u.`' . $uGouvCol . '` AS u_gouv' : 'NULL AS u_gouv',
            $uDispoCol ? 'u.`' . $uDispoCol . '` AS u_dispo' : 'NULL AS u_dispo',
            $uDateCol ? 'u.`' . $uDateCol . '` AS u_date' : 'NULL AS u_date',
            $dBloodCol ? 'd.`' . $dBloodCol . '` AS d_groupe' : 'NULL AS d_groupe',
            $dGouvCol ? 'd.`' . $dGouvCol . '` AS d_gouv' : 'NULL AS d_gouv',
            $dDispoCol ? 'd.`' . $dDispoCol . '` AS d_dispo' : 'NULL AS d_dispo',
            $dDateCol ? 'd.`' . $dDateCol . '` AS d_date' : 'NULL AS d_date',
        );

        if (isset($_GET['edit_user'])) {
            $editId = (int) $_GET['edit_user'];
            if ($editId > 0) {
                $eStmt = $db->prepare(
                    'SELECT ' . implode(', ', $select)
                    . ' FROM users u LEFT JOIN dons d ON d.user_id = u.id WHERE u.id = :uid LIMIT 1'
                );
                $eStmt->execute(array(':uid' => $editId));
                $editUser = $eStmt->fetch() ?: null;
            }
        }

        $where = "LOWER(TRIM(COALESCE(u.`" . ($uRoleCol ?: 'role') . "`, 'citoyen'))) NOT IN (
            'securite', 'agent_securite', 'agent de securite', 'agent de sécurité', 'security'
        ) AND (
            d.user_id IS NOT NULL
            OR LOWER(TRIM(COALESCE(u.`" . ($uRoleCol ?: 'role') . "`, ''))) IN (
                'agent_sante', 'agent de sante', 'agent de santé',
                'sante', 'santé', 'medecin', 'médecin', 'infirmier', 'infirmière',
                'health_worker', 'staff'
            )
        )";

        $sql = 'SELECT ' . implode(', ', $select)
             . ' FROM users u LEFT JOIN dons d ON d.user_id = u.id'
             . ($uRoleCol ? ' WHERE ' . $where : '')
             . ' ORDER BY d.disponible DESC, u.id DESC';

        $stmt = $db->query($sql);
        $records = $stmt ? $stmt->fetchAll() : array();

        $rows = array();
        foreach ($records as $rec) {
            $uid = (int) ($rec['user_id'] ?? 0);
            $isHealth = $this->isHealthWorker(isset($rec['role_val']) ? (string) $rec['role_val'] : null);

            $nomAffiche = $this->pickNonEmpty($rec['nom'] ?? null, $rec['username'] ?? null) ?? '';
            $groupe = $this->pickNonEmpty($rec['d_groupe'] ?? null, $rec['u_groupe'] ?? null);
            $gouv = $this->pickNonEmpty($rec['d_gouv'] ?? null, $rec['u_gouv'] ?? null);
            $dateRaw = $this->pickNonEmpty($rec['d_date'] ?? null, $rec['u_date'] ?? null);

            $hasDon = isset($rec['d_dispo']) && $rec['d_dispo'] !== null;
            $uDispo = (string) ($rec['u_dispo'] ?? 'Disponible');
            $isAvailable = $hasDon
                ? ((int) $rec['d_dispo'] === 1)
                : (strcasecmp($uDispo, 'Disponible') === 0);

            $ts = $dateRaw ? strtotime((string) $dateRaw) : false;
            $nextLabel = $isAvailable ? 'Indisponible' : 'Disponible';

            $roleLabel = $isHealth ? 'Agent de santé' : 'Citoyen donneur';
            $statutLabel = $isAvailable ? 'Disponible' : 'Indisponible';

            $actionsHtml = '<!--RAW-->'
                . '<a href="index.php?page=dons-sang&edit_user=' . $uid . '" class="btn btn-sm btn-outline-secondary me-1">Modifier</a>'
                . '<form method="post" action="index.php?page=dons-sang" class="d-inline">'
                . '<input type="hidden" name="user_id" value="' . $uid . '">'
                . '<input type="hidden" name="action" value="toggle">'
                . '<button type="submit" class="btn btn-sm btn-outline-primary me-1">' . e($nextLabel) . '</button>'
                . '</form>'
                . '<form method="post" action="index.php?page=dons-sang" class="d-inline" onsubmit="return confirm(\'Retirer cette ligne du suivi des dons de sang ?\');">'
                . '<input type="hidden" name="user_id" value="' . $uid . '">'
                . '<input type="hidden" name="action" value="delete">'
                . '<button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>'
                . '</form>';

            $rows[] = array(
                $nomAffiche,
                (string) ($rec['email'] ?? ''),
                $roleLabel,
                $groupe ?? 'Non renseigné',
                $gouv ?? 'Non renseigné',
                $ts ? date('d/m/Y', $ts) : '-',
                $statutLabel,
                $actionsHtml,
            );
        }

        $editBanner = null;
        if ($editUser) {
            $eId = (int) $editUser['user_id'];
            $eNom = e($this->pickNonEmpty($editUser['nom'] ?? null, $editUser['username'] ?? null) ?? '');
            $eGroupe = e($this->pickNonEmpty($editUser['d_groupe'] ?? null, $editUser['u_groupe'] ?? null) ?? '');
            $eGouv = e($this->pickNonEmpty($editUser['d_gouv'] ?? null, $editUser['u_gouv'] ?? null) ?? '');
            $eDispo = isset($editUser['d_dispo']) && $editUser['d_dispo'] !== null
                ? ((int) $editUser['d_dispo'] === 1)
                : (strcasecmp((string) ($editUser['u_dispo'] ?? 'Disponible'), 'Disponible') === 0);

            $editBanner = '<div class="card p-3 mb-3 border-primary">'
                . '<div class="fw-bold mb-2">Modifier les infos du don de sang — ' . $eNom . '</div>'
                . '<form method="post" action="index.php?page=dons-sang" class="row g-2 align-items-end">'
                . '<input type="hidden" name="user_id" value="' . $eId . '">'
                . '<input type="hidden" name="action" value="save_meta">'
                . '<div class="col-md-3"><label class="form-label">Groupe sanguin</label>'
                . '<input type="text" name="groupe_sanguin" class="form-control" value="' . $eGroupe . '" placeholder="Ex. O+, A-"></div>'
                . '<div class="col-md-4"><label class="form-label">Gouvernorat</label>'
                . '<input type="text" name="gouvernorat" class="form-control" value="' . $eGouv . '" placeholder="Ex. Tunis, Sfax, Béja"></div>'
                . '<div class="col-md-3"><label class="form-label">Disponibilité</label>'
                . '<select name="disponibilite" class="form-select">'
                . '<option value="1"' . ($eDispo ? ' selected' : '') . '>Disponible</option>'
                . '<option value="0"' . (!$eDispo ? ' selected' : '') . '>Indisponible</option>'
                . '</select></div>'
                . '<div class="col-md-2 d-flex gap-1">'
                . '<button type="submit" class="btn btn-primary w-100">Enregistrer</button>'
                . '<a href="index.php?page=dons-sang" class="btn btn-outline-secondary">Annuler</a>'
                . '</div></form></div>';
        }

        $this->render('table', array(
            'heading'     => 'Dons de sang',
            'columns'     => array('Nom', 'Email', 'Rôle', 'Groupe sanguin', 'Gouvernorat', 'Mise à jour', 'Statut', 'Actions'),
            'rows'        => $rows,
            'flash'       => $flash,
            'edit_banner' => $editBanner,
        ));
    }
}