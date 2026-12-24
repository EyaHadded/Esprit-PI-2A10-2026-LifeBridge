<div style="max-width: 600px; margin: 40px auto; padding: 30px; background: #fff; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); font-family: Arial, sans-serif;">
    <h2 style="color: #e53e3e; margin-bottom: 10px;">Participer à la campagne</h2>
    <h3 style="color: #2d3748; margin-bottom: 20px;"><?= htmlspecialchars($campagne['titre']); ?> (<?= htmlspecialchars($campagne['ville']); ?>)</h3>

    <?php if (!empty($success)): ?>
        <div style="background: #c6f6d5; color: #22543d; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
            Inscription réussie ! Merci pour votre participation.
        </div>
        <a href="index.php?page=campagnes" style="display: inline-block; background: #3182ce; color: #fff; padding: 10px 20px; text-decoration: none; border-radius: 6px;">Retour aux campagnes</a>
    <?php else: ?>
        <?php if (!empty($error)): ?>
            <div style="background: #fed7d7; color: #9b2c2c; padding: 15px; border-radius: 6px; margin-bottom: 20px;">
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?page=participer&id=<?= $campagne['id']; ?>">
            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: bold; color: #4a5568;">Nom complet :</label>
                <input type="text" name="nom" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 8px; font-weight: bold; color: #4a5568;">Adresse Email :</label>
                <input type="email" name="email" required style="width: 100%; padding: 10px; border: 1px solid #cbd5e0; border-radius: 6px; box-sizing: border-box;">
            </div>

            <button type="submit" style="background: #e53e3e; color: #fff; border: none; padding: 12px 20px; font-size: 16px; border-radius: 6px; cursor: pointer; width: 100%;">Confirmer la participation</button>
        </form>
        <p style="margin-top: 15px; text-align: center;"><a href="index.php?page=campagnes" style="color: #718096; text-decoration: none;">← Retour à la liste</a></p>
    <?php endif; ?>
</div>