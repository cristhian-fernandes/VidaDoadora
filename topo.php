<?php /* topo.php — início da página + cabeçalho. Use $titulo antes do include. */ ?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($titulo ?? 'VidaDoadora') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

<header class="topo">
  <a class="logo" href="index.php">
    <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C12 2 5 10 5 15a7 7 0 0014 0c0-5-7-13-7-13z" fill="#B3122E"/></svg>
    VidaDoadora
  </a>
  <nav>
    <a href="index.php">Campanhas</a>
    <a href="hemocentros.php"<?= ($pagina ?? '') === 'hemocentros' ? ' aria-current="page"' : '' ?>>Hemocentros</a>
    <a href="como-doar.php"<?= ($pagina ?? '') === 'como-doar' ? ' aria-current="page"' : '' ?>>Como doar</a>
    <a class="btn" href="login.php">Entrar</a>
  </nav>
</header>

<?php if (!empty($voltar)): ?>
<a class="voltar" href="<?= htmlspecialchars($voltar) ?>" aria-label="Voltar" title="Voltar">
  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
</a>
<?php endif; ?>