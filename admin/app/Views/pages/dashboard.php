<section class="p-4">
  <h2 class="fw-bold mb-1">Bienvenue, <span class="text-danger"><?= e((isset($_SESSION['nom']) ? $_SESSION['nom'] : 'Admin')) ?> !</span></h2>
  <p class="text-muted">Ensemble, sauvons des vies.</p>
  <div class="row g-3 mb-4">
    <div class="col-md-3"><div class="stat-card"><div class="text-muted">Total des dons de sang</div><div class="value"><?= number_format($stats['sang']) ?></div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="text-muted">Déclarations de don d'organes</div><div class="value"><?= number_format($stats['organes']) ?></div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="text-muted">Utilisateurs inscrits</div><div class="value"><?= number_format($stats['users']) ?></div></div></div>
    <div class="col-md-3"><div class="stat-card"><div class="text-muted">Campagnes actives</div><div class="value"><?= $stats['campagnes'] ?></div></div></div>
  </div>

  <div class="panel mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div><h5 class="mb-1">Suivi du don d'organes vivants</h5><p class="text-muted small mb-0">Vue rapide des déclarations et des demandes de contact.</p></div>
      <a href="index.php?page=dons-organes" class="btn btn-danger btn-sm">Ouvrir le suivi complet</a>
    </div>
    <div class="row g-3">
      <div class="col-md-3"><div class="stat-card"><div class="text-muted">Déclarations actives</div><div class="value text-success"><?= (int) $organOverview['declarations']['active'] ?></div></div></div>
      <div class="col-md-3"><div class="stat-card"><div class="text-muted">Déclarations retirées</div><div class="value"><?= (int) $organOverview['declarations']['retiree'] ?></div></div></div>
      <div class="col-md-3"><div class="stat-card"><div class="text-muted">Demandes en attente</div><div class="value text-warning"><?= (int) $organOverview['requests']['en_attente'] ?></div></div></div>
      <div class="col-md-3"><div class="stat-card"><div class="text-muted">Demandes acceptées</div><div class="value text-success"><?= (int) $organOverview['requests']['acceptee'] ?></div></div></div>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <?php foreach ($roles as $label => $count): ?>
    <div class="col-md-4"><div class="stat-card"><div class="text-muted"><?= e($label) ?></div><div class="value"><?= (int) $count ?></div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="panel mb-4"><h5>Statistiques générales</h5><canvas id="mainChart" height="90"></canvas></div>

  <div class="row g-3">
    <div class="col-lg-6"><div class="panel"><h5>Derniers utilisateurs inscrits</h5>
      <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Nom</th><th>Email</th><th>Date</th><th>Rôle</th></tr></thead><tbody>
      <?php foreach ($users as $u): ?><tr><td><?= e($u[0]) ?></td><td><?= e($u[1]) ?></td><td><?= e($u[2]) ?></td><td><span class="badge text-bg-secondary"><?= e($u[3]) ?></span></td></tr><?php endforeach; ?>
      </tbody></table></div></div></div>
    <div class="col-lg-6"><div class="panel"><h5>Activité récente — Don d'organes</h5>
      <?php if (empty($organActivity)): ?>
        <p class="text-muted mb-0">Aucune activité enregistrée.</p>
      <?php else: ?>
        <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Date</th><th>Action</th><th>Acteur</th><th>Référence</th></tr></thead><tbody>
        <?php foreach ($organActivity as $event): ?><tr>
          <td><?= e($event['created_at']) ?></td><td><?= e($event['action']) ?></td><td><?= e($event['acteur_nom']) ?></td><td><?= e($event['reference']) ?></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div></div>
  </div>
</section>
