<?php
/* login.php — entrar na conta. Confere e-mail e senha em tb_usuarios e guarda o usuário na sessão. */
include 'funcoes.php';
include_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) {
  http_response_code(403);
  exit('Envio inválido. Atualize a página e tente novamente.');
}

$erros = [];

// Para onde voltar depois de entrar (só páginas do próprio site, ex.: campanha.php?id=3)
$voltar_para = $_GET['voltar'] ?? '';
if (!preg_match('/^(campanha\.php\?id=\d+|inscricoes\.php|index\.php)$/', $voltar_para)) {
  $voltar_para = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = strtolower(campo('email'));
  $senha = campo('senha', false);

  $sql = executar($con, 'SELECT id_usuario, nome, senha_hash, perfil, foto_path FROM tb_usuarios WHERE email = ?', [$email]);
  $usuario = linha($sql);

  // A mensagem é a mesma para e-mail errado e senha errada (não revela quais e-mails existem).
  if (!$usuario || !hash_equals($usuario['senha_hash'], hash_senha($email, $senha))) {
    $erros[] = 'E-mail ou senha incorretos.';
  } else {
    entrar_na_conta($usuario['id_usuario'], $usuario['nome'], $usuario['perfil'], $usuario['foto_path']);
    header('Location: ' . ($usuario['perfil'] === 'doador' ? ($voltar_para ?: 'index.php') : 'painel.php'));
    exit;
  }
}

$titulo = 'VidaDoadora — Entrar';
$voltar = 'index.php';
include 'topo.php';
?>

<div class="caixa">
  <h1>Entrar</h1>
  <p class="cinza">Acesse sua conta para se inscrever nas campanhas e acompanhar seus lembretes.</p>

  <form class="card" method="post" action="login.php<?= $voltar_para ? '?voltar=' . urlencode($voltar_para) : '' ?>">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <?php if ($erros): ?>
    <div class="erros" role="alert">
      <strong>Não foi possível entrar:</strong>
      <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <label>E-mail <input name="email" type="email" value="<?= antigo('email') ?>" autocomplete="email" required></label>
    <label>Senha <input name="senha" type="password" autocomplete="current-password" required></label>

    <button class="btn cheio">Entrar</button>
  </form>

  <div class="troca">
    <p class="cinza">Não possui uma conta?</p>
    <a class="btn claro cheio" href="cadastro.php">Criar uma conta</a>
  </div>
  <p class="centro pequeno"><a href="cadastro-hemocentro.php">É um hemocentro? Cadastre sua instituição</a></p>
</div>

<?php include 'rodape.php'; ?>