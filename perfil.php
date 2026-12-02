<?php
/* perfil.php — foto de perfil do usuário logado: enviar, trocar e remover.
   O arquivo vai para imagens/fotos/ e o caminho fica em tb_usuarios.foto_path. */
include 'funcoes.php';
include 'conexao.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (empty($_SESSION['usuario'])) {
  header('Location: login.php');
  exit;
}

$id    = $_SESSION['usuario']['id'];
$nome  = $_SESSION['usuario']['nome'];
$pasta = __DIR__ . '/imagens/fotos/';
$tipos = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
$erros = [];

// Apaga o arquivo de uma foto antiga (só o que estiver dentro de imagens/fotos/).
function apagar_foto($caminho) {
  if ($caminho && strpos($caminho, 'imagens/fotos/') === 0) {
    @unlink(__DIR__ . '/imagens/fotos/' . basename($caminho));
  }
}

// Foto que está no banco agora.
function foto_atual($pdo, $id) {
  $sql = $pdo->prepare('SELECT foto_path FROM tb_usuarios WHERE id_usuario = ?');
  $sql->execute([$id]);
  return $sql->fetchColumn() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao  = campo('acao');
  $aviso = '';

  if (!csrf_ok()) {
    $erros[] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
  } elseif ($acao === 'enviar') {
    $arq  = $_FILES['foto'] ?? null;
    $info = ($arq && $arq['error'] == UPLOAD_ERR_OK) ? @getimagesize($arq['tmp_name']) : false;

    if (!$arq || $arq['error'] == UPLOAD_ERR_NO_FILE) {
      $erros[] = 'Escolha uma imagem.';
    } elseif ($arq['error'] == UPLOAD_ERR_INI_SIZE || $arq['error'] == UPLOAD_ERR_FORM_SIZE || $arq['size'] > 2 * 1024 * 1024) {
      $erros[] = 'A foto deve ter no máximo 2 MB.';
    } elseif ($arq['error'] != UPLOAD_ERR_OK) {
      $erros[] = 'Não foi possível enviar a foto. Tente de novo.';
    } elseif (!$info || !isset($tipos[$info[2]])) {
      // confere o conteúdo do arquivo, não só o nome (um .php renomeado para .png não passa)
      $erros[] = 'A foto deve ser JPG, PNG ou WEBP.';
    } else {
      if (!is_dir($pasta)) {
        mkdir($pasta, 0755, true);
      }
      $arquivo = 'usuario-' . $id . '-' . bin2hex(random_bytes(4)) . '.' . $tipos[$info[2]];

      if (!move_uploaded_file($arq['tmp_name'], $pasta . $arquivo)) {
        $erros[] = 'Não foi possível salvar a foto. Tente de novo.';
      } else {
        $antiga = foto_atual($pdo, $id);
        $pdo->prepare('UPDATE tb_usuarios SET foto_path = ? WHERE id_usuario = ?')
            ->execute(['imagens/fotos/' . $arquivo, $id]);
        apagar_foto($antiga);   // trocar a foto não deixa a antiga ocupando espaço
        $aviso = 'Foto atualizada.';
      }
    }
  } elseif ($acao === 'remover') {
    $antiga = foto_atual($pdo, $id);
    $pdo->prepare('UPDATE tb_usuarios SET foto_path = NULL WHERE id_usuario = ?')->execute([$id]);
    apagar_foto($antiga);
    $aviso = 'Foto removida.';
  } else {
    $erros[] = 'Ação inválida.';
  }

  if (!$erros) {
    // volta para a página (assim, atualizar não repete a ação) e mostra o aviso
    $_SESSION['aviso'] = $aviso;
    header('Location: perfil.php');
    exit;
  }
}

$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);

// o cabeçalho (topo.php) lê a foto da sessão, então ela é atualizada com o que está no banco
$foto = foto_atual($pdo, $id);
$_SESSION['usuario']['foto'] = $foto;

$titulo = 'VidaDoadora — Meu perfil';
$voltar = 'index.php';
include 'topo.php';
?>

<div class="caixa">
  <h1>Meu perfil</h1>
  <p class="cinza">A foto aparece no topo do site, no lugar do botão Entrar.</p>

  <?php if ($aviso): ?>
  <div class="card sucesso" role="status"><p><?= esc($aviso) ?></p></div>
  <?php endif; ?>

  <div class="card perfil-foto">
    <?php if ($erros): ?>
    <div class="erros" role="alert">
      <strong>Não foi possível concluir:</strong>
      <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <span class="foto grande">
      <?php if ($foto): ?>
      <img src="<?= esc($foto) ?>" alt="Foto de perfil de <?= esc($nome) ?>">
      <?php else: ?>
      <?= esc(mb_substr($nome, 0, 1)) ?>
      <?php endif; ?>
    </span>
    <strong><?= esc($nome) ?></strong>

    <form method="post" action="perfil.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <input type="hidden" name="acao" value="enviar">
      <label><?= $foto ? 'Trocar foto' : 'Enviar foto' ?>
        <input name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" required>
        <span class="cinza pequeno">JPG, PNG ou WEBP, até 2 MB.</span>
      </label>
      <button class="btn cheio"><?= $foto ? 'Salvar nova foto' : 'Salvar foto' ?></button>
    </form>

    <?php if ($foto): ?>
    <form method="post" action="perfil.php">
      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
      <input type="hidden" name="acao" value="remover">
      <button class="btn claro cheio">Remover foto</button>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php include 'rodape.php'; ?>