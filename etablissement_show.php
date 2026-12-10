<?php
/** Détail d'un établissement — Attend : $etab, $membres, $historique, $csrfToken */
$statut = $etab->getStatut();
?>
<link rel="stylesheet" href="../Views/assets/lib/leaflet/leaflet.css">
<section class="p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="fw-bold mb-0"><?= e($etab->getNom()) ?>
      <span class="badge text-bg-<?= e($etab->getStatutBadge()) ?> fs-6 ms-2"><?= e($etab->getStatutLabel()) ?></span>
    </h2>
    <a href="index.php?page=etablissements" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Retour à la liste</a>
  </div>

  <?php if ($statut === 'suspendu'): ?>
    <div class="alert alert-danger"><strong>Motif de suspension :</strong> <?= e($etab->getMotifSuspension()) ?></div>
  <?php endif; ?>

  <div class="row g-3 mb-3">
    <div class="col-lg-6">
      <div class="panel h-100">
        <h5 class="mb-3">Informations</h5>
        <p class="mb-1"><strong>Type :</strong> <?= e($etab->getTypeLabel()) ?></p>
        <p class="mb-1"><strong>N° d'agrément :</strong> <?= e($etab->getNumeroAgrement()) ?></p>
        <p class="mb-1"><strong>Adresse :</strong> <?= e($etab->getAdresse()) ?>, <?= e($etab->getVille()) ?></p>
        <p class="mb-1"><strong>Téléphone :</strong> <?= e($etab->getTelephone()) ?></p>
        <p class="mb-1"><strong>E-mail :</strong> <?= e($etab->getEmail()) ?></p>
        <p class="mb-1"><strong>Responsable :</strong> <?= e($etab->getResponsableNom()) ?></p>
        <p class="mb-0"><strong>Enregistré le :</strong> <?= e($etab->getCreatedAt()) ?></p>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="panel h-100">
        <h5 class="mb-3">Décision de l'administration</h5>

        <?php if ($statut !== 'verifie'): ?>
          <form method="POST" action="index.php?page=etablissements&amp;do=verify" class="mb-3">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $etab->getId() ?>">
            <button type="submit" class="btn btn-success">
              <i class="bi bi-patch-check"></i> <?= $statut === 'suspendu' ? 'Réactiver' : 'Vérifier cet établissement' ?>
            </button>
          </form>
        <?php endif; ?>

        <?php if ($statut !== 'suspendu'): ?>
          <form method="POST" action="index.php?page=etablissements&amp;do=suspend" data-etab-form="suspension" novalidate>
            <div class="alert alert-danger js-errors" hidden></div>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= $etab->getId() ?>">
            <label class="form-label" for="motif">Motif de suspension (10 caractères minimum)</label>
            <textarea id="motif" name="motif" class="form-control mb-2" rows="3" maxlength="255"></textarea>
            <button type="submit" class="btn btn-danger"><i class="bi bi-slash-circle"></i> Suspendre</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="panel mb-3">
    <h5 class="mb-3">Localisation</h5>
    <?php if ($etab->hasPosition()): ?>
      <div class="js-map-single rounded-3" style="height:300px"
           data-lat="<?= e($etab->getLatitude()) ?>" data-lng="<?= e($etab->getLongitude()) ?>" data-name="<?= e($etab->getNom()) ?>"></div>
    <?php else: ?>
      <div class="alert alert-warning mb-0">Aucune position enregistrée : l'établissement ne peut pas être vérifié.</div>
    <?php endif; ?>
  </div>

  <div class="row g-3">
    <div class="col-lg-7">
      <div class="panel h-100">
        <h5 class="mb-3">Personnel (<?= count($membres) ?>)</h5>
        <?php if (empty($membres)): ?>
          <p class="text-muted mb-0">Aucun membre enregistré.</p>
        <?php else: ?>
          <table class="table align-middle mb-0">
            <thead><tr><th>Nom</th><th>Fonction</th><th>E-mail</th></tr></thead>
            <tbody>
            <?php foreach ($membres as $m): ?>
              <tr>
                <td><?= e($m->getNomComplet()) ?></td>
                <td><?= e($m->getFonctionLabel()) ?></td>
                <td><?= e($m->getEmail()) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="panel h-100">
        <h5 class="mb-3">Historique</h5>
        <?php foreach ($historique as $h): ?>
          <div class="border-start border-3 ps-3 mb-3">
            <strong><?= e(isset(Etablissement::ACTIONS[$h['action']]) ? Etablissement::ACTIONS[$h['action']] : $h['action']) ?></strong>
            <small class="text-muted"> — <?= e($h['created_at']) ?><?= $h['acteur_nom'] ? ' · ' . e($h['acteur_nom']) : '' ?></small>
            <?php if (!empty($h['motif'])): ?><div class="small"><?= e($h['motif']) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
