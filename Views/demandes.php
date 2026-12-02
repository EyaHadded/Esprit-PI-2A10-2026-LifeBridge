<?php
$pageTitle = 'Demandes de prise de contact';
$currentPage = 'demandes';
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
  <?php if ($role === 'citoyen'): ?>
    <h1 class="section-title mb-2">Mes demandes de <span>contact</span></h1>
    <p class="mb-4">Un agent de santé peut vous proposer une prise de contact concernant votre déclaration de don vivant. Vous restez libre d'accepter ou de refuser.</p>
    <div class="alert alert-info">Accepter une demande autorise uniquement l'agent à vous recontacter. Cela ne vaut pas consentement final au don ni validation médicale.</div>
  <?php else: ?>
    <h1 class="section-title mb-2">Mes demandes <span>envoyées</span></h1>
    <p class="mb-4">Suivez les demandes de prise de contact que vous avez adressées aux déclarants anonymisés.</p>
    <div class="alert alert-info">L'identité et l'adresse e-mail d'un citoyen ne sont affichées qu'après son acceptation explicite de la prise de contact.</div>
  <?php endif; ?>

  <?php if (empty($requests)): ?>
    <div class="feature-card"><i class="bi bi-inbox"></i><p class="mt-3 mb-0">Aucune demande à afficher pour le moment.</p></div>
  <?php else: ?>
    <div class="table-responsive panel border rounded-4 p-3">
      <table class="table table-hover align-middle">
        <thead><tr>
          <?php if ($role === 'citoyen'): ?>
            <th>Agent</th><th>Organes concernés</th><th>Zone</th><th>Message</th><th>Date</th><th>Statut</th><th>Réponse</th>
          <?php else: ?>
            <th>Référence</th><th>Organes concernés</th><th>Zone</th><th>Message</th><th>Date</th><th>Statut</th><th>Contact</th><th>Action</th>
          <?php endif; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($requests as $request): ?>
          <tr>
            <?php if ($role === 'citoyen'): ?>
              <td><?= e($request['agent_nom']) ?></td>
              <td><?= e($request['organes']) ?></td>
              <td><?= e($request['gouvernorat']) ?><?= !empty($request['delegation']) ? ' — ' . e($request['delegation']) : '' ?></td>
              <td><?= e($request['message']) ?></td>
              <td><?= e($request['created_at']) ?></td>
              <td><span class="badge text-bg-<?= e($statusLabels[$request['statut']][1]) ?>"><?= e($statusLabels[$request['statut']][0]) ?></span></td>
              <td>
                <?php if ($request['statut'] === 'en_attente'): ?>
                  <form method="POST" action="index.php?page=demandes" class="d-flex flex-wrap gap-1">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="request_action" value="respond">
                    <input type="hidden" name="request_id" value="<?= (int) $request['id'] ?>">
                    <button class="btn btn-sm btn-success" type="submit" name="response" value="accept">Accepter</button>
                    <button class="btn btn-sm btn-outline-secondary" type="submit" name="response" value="refuse">Refuser</button>
                  </form>
                <?php elseif ($request['statut'] === 'acceptee'): ?>
                  <span class="small text-success">Prise de contact autorisée</span>
                <?php else: ?>
                  <span class="small text-muted">Aucune action</span>
                <?php endif; ?>
              </td>
            <?php else: ?>
              <td>DON-<?= str_pad((string) $request['declaration_id'], 5, '0', STR_PAD_LEFT) ?></td>
              <td><?= e($request['organes']) ?></td>
              <td><?= e($request['gouvernorat']) ?><?= !empty($request['delegation']) ? ' — ' . e($request['delegation']) : '' ?></td>
              <td><?= e($request['message']) ?></td>
              <td><?= e($request['created_at']) ?></td>
              <td><span class="badge text-bg-<?= e($statusLabels[$request['statut']][1]) ?>"><?= e($statusLabels[$request['statut']][0]) ?></span></td>
              <td>
                <?php if ($request['statut'] === 'acceptee'): ?>
                  <strong><?= e($request['citoyen_nom']) ?></strong><br><a href="mailto:<?= e($request['citoyen_email']) ?>"><?= e($request['citoyen_email']) ?></a>
                <?php else: ?>
                  <span class="text-muted small">Identité masquée</span>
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
                <?php else: ?>
                  <span class="text-muted small">—</span>
                <?php endif; ?>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <a href="<?= $role === 'citoyen' ? 'index.php?page=espace-citoyen' : 'index.php?page=espace-sante' ?>" class="btn btn-outline-lb mt-4">Retour à mon espace</a>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
