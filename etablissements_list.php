<?php
/** Liste des établissements (Read) — Attend : $etablissements, $filters, $total, $pages, $current, $statStatut, $statVille, $csrfToken */
$query = function ($page) use ($filters) {
    return 'index.php?' . http_build_query(array_merge(
        array('page' => 'etablissements'),
        array_filter($filters, function ($v) { return $v !== ''; }),
        array('p' => $page)
    ));
};
?>
<link rel="stylesheet" href="../Views/assets/lib/leaflet/leaflet.css">
<section class="p-4">
  <h2 class="fw-bold mb-3">Établissements</h2>

  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><div class="panel text-center"><div class="text-muted small">En attente</div><div class="fs-3 fw-bold text-warning"><?= (int) $statStatut['en_attente'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="panel text-center"><div class="text-muted small">Vérifiés</div><div class="fs-3 fw-bold text-success"><?= (int) $statStatut['verifie'] ?></div></div></div>
    <div class="col-6 col-lg-3"><div class="panel text-center"><div class="text-muted small">Suspendus</div><div class="fs-3 fw-bold text-danger"><?= (int) $statStatut['suspendu'] ?></div></div></div>
    <div class="col-6 col-lg-3">
      <div class="panel">
        <div class="text-muted small mb-1">Par ville (top 5)</div>
        <?php if (empty($statVille)): ?><div class="small">—</div><?php endif; ?>
        <?php foreach ($statVille as $row): ?>
          <div class="d-flex justify-content-between small"><span><?= e($row['ville']) ?></span><strong><?= (int) $row['total'] ?></strong></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="panel mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="mb-0">Carte des établissements</h5>
      <span class="small">
        <span class="badge text-bg-warning">En attente</span>
        <span class="badge text-bg-success">Vérifié</span>
        <span class="badge text-bg-danger">Suspendu</span>
      </span>
    </div>
    <div id="map-admin" class="rounded-3" style="height:360px" data-points="<?= e(json_encode($points, JSON_UNESCAPED_UNICODE)) ?>"></div>
  </div>

  <div class="panel mb-3">
    <form method="GET" action="index.php" class="row g-2">
      <input type="hidden" name="page" value="etablissements">
      <div class="col-md-3"><input type="text" name="q" class="form-control" placeholder="Nom, agrément, adresse..." value="<?= e($filters['q']) ?>"></div>
      <div class="col-md-2">
        <select name="statut" class="form-select">
          <option value="">Tous les statuts</option>
          <?php foreach (Etablissement::STATUTS as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $filters['statut'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3">
        <select name="type" class="form-select">
          <option value="">Tous les types</option>
          <?php foreach (Etablissement::TYPES as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $filters['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <select name="ville" class="form-select">
          <option value="">Toutes les villes</option>
          <?php foreach (Etablissement::VILLES as $v): ?>
            <option value="<?= e($v) ?>" <?= $filters['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-danger">Filtrer</button>
        <a href="index.php?page=etablissements" class="btn btn-outline-secondary">Réinit.</a>
      </div>
    </form>
  </div>

  <div class="panel">
    <div class="text-muted small mb-2"><?= (int) $total ?> résultat(s)</div>
    <table class="table table-hover align-middle">
      <thead><tr><th>ID</th><th>Établissement</th><th>Ville</th><th>Responsable</th><th>Personnel</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (empty($etablissements)): ?>
        <tr><td colspan="7" class="text-center text-muted">Aucun établissement trouvé.</td></tr>
      <?php endif; ?>
      <?php foreach ($etablissements as $etab): ?>
        <tr>
          <td><?= $etab->getId() ?></td>
          <td><?= e($etab->getNom()) ?><br><small class="text-muted"><?= e($etab->getTypeLabel()) ?> · <?= e($etab->getNumeroAgrement()) ?></small></td>
          <td><?= e($etab->getVille()) ?></td>
          <td><?= e($etab->getResponsableNom()) ?></td>
          <td><?= (int) $etab->getNbMembres() ?></td>
          <td><span class="badge text-bg-<?= e($etab->getStatutBadge()) ?>"><?= e($etab->getStatutLabel()) ?></span></td>
          <td class="d-flex gap-2">
            <a href="index.php?page=etablissements&amp;do=show&amp;id=<?= $etab->getId() ?>" class="btn btn-sm btn-outline-secondary">Détails</a>
            <form method="POST" action="index.php?page=etablissements&amp;do=delete" data-confirm="Supprimer cet établissement et son personnel ?">
              <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
              <input type="hidden" name="id" value="<?= $etab->getId() ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <?php if ($pages > 1): ?>
      <nav><ul class="pagination mb-0">
        <?php for ($i = 1; $i <= $pages; $i++): ?>
          <li class="page-item <?= $i === $current ? 'active' : '' ?>"><a class="page-link" href="<?= e($query($i)) ?>"><?= $i ?></a></li>
        <?php endfor; ?>
      </ul></nav>
    <?php endif; ?>
  </div>
</section>
