<?php
$pageTitle = 'Espace Agent de santé';
$currentPage = 'espace';
$statusLabels = array(
    'en_attente' => array('En attente', 'warning'),
    'acceptee' => array('Acceptée', 'success'),
    'refusee' => array('Refusée', 'secondary'),
    'annulee' => array('Annulée', 'dark')
);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body>
<?php require_once __DIR__ . '/includes/spinner.php'; ?>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<section class="container py-5">
  <h1 class="section-title">Espace <span>Agent de santé</span></h1>
  <p class="lead">Bienvenue, <?= e($user->getNom()) ?>.</p>
  <div class="feature-card text-start mb-4">
    <p class="mb-1"><strong>Rôle :</strong> Agent de santé</p>
    <p class="mb-0"><strong>E-mail :</strong> <?= e($user->getEmail()) ?></p>
  </div>

  <?php if (!empty($notifications)): ?>
    <div class="alert alert-info">
      <h5><i class="bi bi-bell me-1"></i> Notifications récentes</h5>
      <?php foreach ($notifications as $notification): ?>
        <div class="border-top pt-2 mt-2"><strong><?= e($notification['titre']) ?></strong><br><?= e($notification['message']) ?><br><small><?= e($notification['created_at']) ?></small></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="panel border rounded-4 p-4 mb-5" id="declarations">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div><h2 class="section-title mb-1">Déclarations actives</h2><p class="text-muted mb-0">Liste anonymisée des citoyens intéressés par le don vivant.</p></div>
      <a href="index.php?page=demandes" class="btn btn-outline-lb">Mes demandes envoyées</a>
    </div>

    <form method="GET" action="index.php" class="row g-3 align-items-end mb-4">
      <input type="hidden" name="page" value="espace-sante">
      <div class="col-md-4">
        <label class="form-label" for="organe_id">Organe concerné</label>
        <select class="form-select" name="organe_id" id="organe_id">
          <option value="0">Tous les organes</option>
          <?php foreach ($organs as $organ): ?>
            <option value="<?= (int) $organ['id'] ?>" <?= (int) $filters['organe_id'] === (int) $organ['id'] ? 'selected' : '' ?>><?= e($organ['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="gouvernorat">Gouvernorat</label>
        <select class="form-select" name="gouvernorat" id="gouvernorat">
          <option value="">Tous les gouvernorats</option>
          <?php foreach ($governorates as $governorate): ?>
            <option value="<?= e($governorate) ?>" <?= $filters['gouvernorat'] === $governorate ? 'selected' : '' ?>><?= e($governorate) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="delegation">Délégation</label>
        <input class="form-control" id="delegation" name="delegation" value="<?= e($filters['delegation']) ?>" placeholder="Filtrer par délégation">
      </div>
      <div class="col-md-1 d-grid"><button type="submit" class="btn btn-lb">Filtrer</button></div>
    </form>

    <div class="alert alert-warning small">La recherche par zone est approximative. Elle ne détermine ni la compatibilité médicale ni l'éligibilité du donneur. Le don vivant est soumis au cadre familial, légal et médical applicable en Tunisie.</div>

    <?php if (empty($declarations)): ?>
      <p class="text-muted mb-0">Aucune déclaration active ne correspond à ces critères.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead><tr><th>Référence anonyme</th><th>Organes déclarés</th><th>Gouvernorat</th><th>Délégation</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach ($declarations as $declaration): ?>
            <tr>
              <td><strong>DON-<?= str_pad((string) $declaration['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
              <td><?= e($declaration['organes']) ?></td>
              <td><?= e($declaration['gouvernorat']) ?></td>
              <td><?= e($declaration['delegation'] ? $declaration['delegation'] : '—') ?></td>
              <td><?= e($declaration['created_at']) ?></td>
              <td>
                <form method="POST" action="index.php?page=demandes" class="d-flex flex-column gap-2" style="min-width:220px">
                  <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="request_action" value="create">
                  <input type="hidden" name="declaration_id" value="<?= (int) $declaration['id'] ?>">
                  <input class="form-control form-control-sm" type="text" name="message" maxlength="500" placeholder="Message (facultatif)">
                  <div class="form-check text-start">
                    <input class="form-check-input" type="checkbox" id="cadre_legal_<?= (int) $declaration['id'] ?>" name="cadre_legal_verification" value="1" required>
                    <label class="form-check-label small" for="cadre_legal_<?= (int) $declaration['id'] ?>">Je confirme que le cadre familial, médical et légal sera vérifié avant toute suite.</label>
                  </div>
                  <button class="btn btn-sm btn-lb" type="submit">Envoyer une demande</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>

  <div class="panel border rounded-4 p-4">
    <h2 class="section-title mb-3">Suivi de mes demandes</h2>
    <?php if (empty($requests)): ?>
      <p class="text-muted mb-0">Vous n'avez encore envoyé aucune demande.</p>
    <?php else: ?>
      <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Référence</th><th>Organe(s)</th><th>Zone</th><th>Statut</th><th>Contact autorisé</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($requests as $request): ?>
          <tr>
            <td>DON-<?= str_pad((string) $request['declaration_id'], 5, '0', STR_PAD_LEFT) ?></td>
            <td><?= e($request['organes']) ?></td>
            <td><?= e($request['gouvernorat']) ?><?= !empty($request['delegation']) ? ' — ' . e($request['delegation']) : '' ?></td>
            <td><span class="badge text-bg-<?= e($statusLabels[$request['statut']][1]) ?>"><?= e($statusLabels[$request['statut']][0]) ?></span></td>
            <td>
              <?php if ($request['statut'] === 'acceptee'): ?>
                <strong><?= e($request['citoyen_nom']) ?></strong><br><a href="mailto:<?= e($request['citoyen_email']) ?>"><?= e($request['citoyen_email']) ?></a>
              <?php else: ?>
                <span class="text-muted">Identité masquée</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($request['statut'] === 'en_attente'): ?>
                <form method="POST" action="index.php?page=demandes" data-confirm="Annuler cette demande ?">
                  <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                  <input type="hidden" name="request_action" value="cancel">
                  <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Annuler</button>
                </form>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

  <a href="index.php?page=profil" class="btn btn-outline-lb mt-4"><i class="bi bi-person-gear me-1"></i> Gérer mon profil</a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
