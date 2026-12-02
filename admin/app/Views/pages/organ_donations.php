<?php
$statusLabels = array(
    'active' => array('Active', 'success'),
    'retiree' => array('Retirée', 'secondary'),
    'en_attente' => array('En attente', 'warning'),
    'acceptee' => array('Acceptée', 'success'),
    'refusee' => array('Refusée', 'secondary'),
    'annulee' => array('Annulée', 'dark')
);
$declarationStatusOptions = array('active' => 'Active', 'retiree' => 'Retirée');
$requestStatusOptions = array(
    'en_attente' => 'En attente',
    'acceptee' => 'Acceptée',
    'refusee' => 'Refusée',
    'annulee' => 'Annulée'
);
?>
<section class="p-4">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <h2 class="fw-bold mb-1">Suivi des dons d'organes vivants</h2>
      <p class="text-muted mb-0">Suivez les déclarations citoyennes, les demandes envoyées, les réponses et toutes les actions enregistrées.</p>
    </div>
    <span class="badge text-bg-info p-2">Tableau de suivi administrateur</span>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-4 col-xl-2"><div class="stat-card"><div class="text-muted">Déclarations</div><div class="value"><?= (int) $overview['declarations']['total'] ?></div></div></div>
    <div class="col-md-4 col-xl-2"><div class="stat-card"><div class="text-muted">Déclarations actives</div><div class="value text-success"><?= (int) $overview['declarations']['active'] ?></div></div></div>
    <div class="col-md-4 col-xl-2"><div class="stat-card"><div class="text-muted">Demandes en attente</div><div class="value text-warning"><?= (int) $overview['requests']['en_attente'] ?></div></div></div>
    <div class="col-md-4 col-xl-2"><div class="stat-card"><div class="text-muted">Acceptées</div><div class="value text-success"><?= (int) $overview['requests']['acceptee'] ?></div></div></div>
    <div class="col-md-4 col-xl-2"><div class="stat-card"><div class="text-muted">Refusées</div><div class="value"><?= (int) $overview['requests']['refusee'] ?></div></div></div>
    <div class="col-md-4 col-xl-2"><div class="stat-card"><div class="text-muted">Annulées</div><div class="value"><?= (int) $overview['requests']['annulee'] ?></div></div></div>
  </div>

  <div class="alert alert-info">
    <strong>Supervision :</strong> l'administrateur peut consulter les informations nécessaires au suivi du module. Les agents de santé, eux, ne voient l'identité et les coordonnées d'un citoyen qu'après acceptation de sa demande de prise de contact.
  </div>

  <div class="panel p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div><h4 class="fw-bold mb-1">Déclarations citoyennes</h4><p class="text-muted small mb-0">Liste des déclarations, de leurs préférences et de leur évolution.</p></div>
      <span class="badge text-bg-secondary"><?= count($declarations) ?> résultat(s)</span>
    </div>
    <form method="GET" action="index.php" class="row g-2 align-items-end mb-3">
      <input type="hidden" name="page" value="dons-organes">
      <div class="col-md-4">
        <label class="form-label" for="declaration_statut">Statut de déclaration</label>
        <select class="form-select" name="declaration_statut" id="declaration_statut">
          <option value="">Tous les statuts</option>
          <?php foreach ($declarationStatusOptions as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $declarationFilters['statut'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="declaration_gouvernorat">Gouvernorat</label>
        <select class="form-select" name="declaration_gouvernorat" id="declaration_gouvernorat">
          <option value="">Tous les gouvernorats</option>
          <?php foreach ($governorates as $governorate): ?>
            <option value="<?= e($governorate) ?>" <?= $declarationFilters['gouvernorat'] === $governorate ? 'selected' : '' ?>><?= e($governorate) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-grid"><button class="btn btn-danger" type="submit">Filtrer</button></div>
      <div class="col-md-2 d-grid"><a class="btn btn-outline-secondary" href="index.php?page=dons-organes">Réinitialiser</a></div>
    </form>

    <?php if (empty($declarations)): ?>
      <p class="text-muted mb-0">Aucune déclaration ne correspond aux filtres sélectionnés.</p>
    <?php else: ?>
      <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Référence</th><th>Citoyen</th><th>E-mail</th><th>Organe(s) déclaré(s)</th><th>Gouvernorat</th><th>Délégation</th><th>Statut</th><th>Créée le</th><th>Mise à jour</th></tr></thead>
        <tbody>
        <?php foreach ($declarations as $declaration): ?>
          <tr>
            <td><strong>DON-<?= str_pad((string) $declaration['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
            <td><?= e($declaration['citoyen_nom']) ?></td>
            <td><?= e($declaration['citoyen_email']) ?></td>
            <td><?= e($declaration['organes']) ?></td>
            <td><?= e($declaration['gouvernorat']) ?></td>
            <td><?= e($declaration['delegation'] ? $declaration['delegation'] : '—') ?></td>
            <?php $status = isset($statusLabels[$declaration['statut']]) ? $statusLabels[$declaration['statut']] : array($declaration['statut'], 'secondary'); ?>
            <td><span class="badge text-bg-<?= e($status[1]) ?>"><?= e($status[0]) ?></span></td>
            <td><?= e($declaration['created_at']) ?></td>
            <td><?= e($declaration['updated_at']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

  <div class="panel p-3 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div><h4 class="fw-bold mb-1">Demandes de prise de contact</h4><p class="text-muted small mb-0">Suivi des demandes envoyées par les agents et des réponses citoyennes.</p></div>
      <span class="badge text-bg-secondary"><?= count($requests) ?> résultat(s)</span>
    </div>
    <form method="GET" action="index.php" class="row g-2 align-items-end mb-3">
      <input type="hidden" name="page" value="dons-organes">
      <div class="col-md-4">
        <label class="form-label" for="demande_statut">Statut de demande</label>
        <select class="form-select" name="demande_statut" id="demande_statut">
          <option value="">Tous les statuts</option>
          <?php foreach ($requestStatusOptions as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= $requestFilters['statut'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label" for="demande_gouvernorat">Gouvernorat</label>
        <select class="form-select" name="demande_gouvernorat" id="demande_gouvernorat">
          <option value="">Tous les gouvernorats</option>
          <?php foreach ($governorates as $governorate): ?>
            <option value="<?= e($governorate) ?>" <?= $requestFilters['gouvernorat'] === $governorate ? 'selected' : '' ?>><?= e($governorate) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-grid"><button class="btn btn-danger" type="submit">Filtrer</button></div>
      <div class="col-md-2 d-grid"><a class="btn btn-outline-secondary" href="index.php?page=dons-organes">Réinitialiser</a></div>
    </form>

    <?php if (empty($requests)): ?>
      <p class="text-muted mb-0">Aucune demande ne correspond aux filtres sélectionnés.</p>
    <?php else: ?>
      <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Demande</th><th>Déclaration</th><th>Citoyen</th><th>Agent de santé</th><th>Organes</th><th>Zone</th><th>Message</th><th>Statut</th><th>Envoyée le</th><th>Réponse le</th></tr></thead>
        <tbody>
        <?php foreach ($requests as $request): ?>
          <tr>
            <td><strong>DEM-<?= str_pad((string) $request['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
            <td>DON-<?= str_pad((string) $request['declaration_id'], 5, '0', STR_PAD_LEFT) ?></td>
            <td><?= e($request['citoyen_nom']) ?><small class="d-block text-muted"><?= e($request['citoyen_email']) ?></small></td>
            <td><?= e($request['agent_nom']) ?><small class="d-block text-muted"><?= e($request['agent_email']) ?></small></td>
            <td><?= e($request['organes']) ?></td>
            <td><?= e($request['gouvernorat']) ?><?= !empty($request['delegation']) ? ' — ' . e($request['delegation']) : '' ?></td>
            <td><?= e($request['message']) ?></td>
            <?php $status = isset($statusLabels[$request['statut']]) ? $statusLabels[$request['statut']] : array($request['statut'], 'secondary'); ?>
            <td><span class="badge text-bg-<?= e($status[1]) ?>"><?= e($status[0]) ?></span></td>
            <td><?= e($request['created_at']) ?></td>
            <td><?= e($request['responded_at'] ? $request['responded_at'] : '—') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

  <div class="panel p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div><h4 class="fw-bold mb-1">Journal d'activité</h4><p class="text-muted small mb-0">Historique des créations, modifications, retraits, envois, acceptations, refus et annulations.</p></div>
      <span class="badge text-bg-secondary"><?= count($activity) ?> événement(s) récent(s)</span>
    </div>
    <?php if (empty($activity)): ?>
      <p class="text-muted mb-0">Aucune activité enregistrée pour le moment.</p>
    <?php else: ?>
      <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Date</th><th>Type</th><th>Référence</th><th>Acteur</th><th>Action</th><th>Ancien statut</th><th>Nouveau statut</th><th>Détails</th></tr></thead>
        <tbody>
        <?php foreach ($activity as $entry): ?>
          <tr>
            <td><?= e($entry['created_at']) ?></td>
            <td><?= e($entry['type']) ?></td>
            <td><strong><?= e($entry['reference']) ?></strong></td>
            <td><?= e($entry['acteur_nom']) ?></td>
            <td><?= e($entry['action']) ?></td>
            <td><?= e($entry['ancien_statut'] ? $entry['ancien_statut'] : '—') ?></td>
            <td><?= e($entry['nouveau_statut']) ?></td>
            <td><?= e(isset($entry['details']) && $entry['details'] ? $entry['details'] : '—') ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>
</section>
