<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Erreurs</title>
</head>
<body>
    <?php if (!empty($message)): ?>
        <h1>Erreurs</h1>
        <ul>
            <?php foreach ($message as $msg): ?>
                <li><?= htmlspecialchars($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>Aucune erreur</p>
    <?php endif; ?>
</body>
</html>