<?php /* topo.php — início da página + cabeçalho. Use $titulo antes do include. */
// A sessão guarda quem está logado; o cabeçalho usa isso para mostrar "Entrar" ou a foto do usuário.
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>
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
    <a href="inscricoes.php"<?= ($pagina ?? '') === 'inscricoes' ? ' aria-current="page"' : '' ?>>Minhas inscrições</a>
    <?php if (!empty($_SESSION['usuario'])):
      $u = $_SESSION['usuario'];
      $perfis = ['doador' => 'Doador', 'hemocentro' => 'Hemocentro', 'admin' => 'Administrador'];
    ?>
    <details class="usuario">
      <summary aria-label="Menu do usuário">
        <span class="foto">
          <?php if (!empty($u['foto'])): ?>
          <img src="<?= htmlspecialchars($u['foto']) ?>" alt="">
          <?php else: ?>
          <?= htmlspecialchars(mb_substr($u['nome'], 0, 1)) ?>
          <?php endif; ?>
        </span>
      </summary>
      <div class="usuario-menu">
        <div class="quem">
          <strong><?= htmlspecialchars($u['nome']) ?></strong>
          <span class="cinza pequeno"><?= $perfis[$u['perfil']] ?? '' ?></span>
        </div>
        <a href="perfil.php">Minha foto de perfil</a>
        <a href="configuracoes.php">Configurações</a>
        <?php if ($u['perfil'] === 'admin'): ?>
        <a href="admin.php">Painel do administrador</a>
        <?php elseif ($u['perfil'] === 'hemocentro'): ?>
        <a href="painel.php">Painel do hemocentro</a>
        <?php endif; ?>
        <a href="logout.php">Sair</a>
      </div>
    </details>
    <script>
      // fecha a janelinha ao clicar fora dela ou apertar Esc
      document.addEventListener('click', function (e) {
        var m = document.querySelector('.usuario[open]');
        if (m && !m.contains(e.target)) m.removeAttribute('open');
      });
      document.addEventListener('keydown', function (e) {
        var m = document.querySelector('.usuario[open]');
        if (e.key === 'Escape' && m) m.removeAttribute('open');
      });
    </script>
    <?php else: ?>
    <a class="btn" href="login.php">Entrar</a>
    <?php endif; ?>
  </nav>
</header>

<?php if (!empty($voltar)): ?>
<a class="voltar" href="<?= htmlspecialchars($voltar) ?>" aria-label="Voltar" title="Voltar">
  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
</a>
<?php endif; ?>