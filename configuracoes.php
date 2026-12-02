<?php
/* configuracoes.php — configurações do perfil do usuário logado:
   dados de contato, lembretes e troca de senha. A foto continua em perfil.php. */
include 'funcoes.php';
include 'conexao.php';

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (empty($_SESSION['usuario'])) {
  header('Location: login.php');
  exit;
}

$id            = $_SESSION['usuario']['id'];
$versao_termos = '1.0';   // mesma versão registrada no cadastro
$erros_dados   = [];
$erros_senha   = [];

// Dados da conta que estão no banco agora.
function carregar_conta($pdo, $id) {
  $sql = $pdo->prepare('SELECT nome, email, telefone, cidade, aceita_lembretes, perfil
                        FROM tb_usuarios WHERE id_usuario = ?');
  $sql->execute([$id]);
  return $sql->fetch();
}

// Telefone guardado só com números → "(16) 90000-0000" para mostrar no campo.
function telefone_formatado($numeros) {
  $n = so_numeros((string) $numeros);
  if (strlen($n) == 11) return sprintf('(%s) %s-%s', substr($n, 0, 2), substr($n, 2, 5), substr($n, 7));
  if (strlen($n) == 10) return sprintf('(%s) %s-%s', substr($n, 0, 2), substr($n, 2, 4), substr($n, 6));
  return $n;
}

$conta = carregar_conta($pdo, $id);
if (!$conta) {   // a conta deixou de existir: encerra a sessão
  header('Location: logout.php');
  exit;
}
$eh_doador = $conta['perfil'] === 'doador';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao  = campo('acao');
  $aviso = '';

  if (!csrf_ok()) {
    $erros_dados[] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';

  } elseif ($acao === 'dados') {
    $nome      = campo('nome');
    $telefone  = so_numeros(campo('telefone'));
    $cidade    = campo('cidade');
    // lembretes são coisa de doador; para os outros perfis mantém o que já estava
    $lembretes = $eh_doador ? (isset($_POST['lembretes']) ? 1 : 0) : (int) $conta['aceita_lembretes'];

    if (strlen($nome) < 3) {
      $erros_dados[] = 'Informe seu nome completo.';
    }
    if ($telefone != '' && (strlen($telefone) < 10 || strlen($telefone) > 11)) {
      $erros_dados[] = 'Informe o telefone com DDD.';
    }
    if (strlen($cidade) < 2) {
      $erros_dados[] = 'Informe a cidade.';
    }

    if (!$erros_dados) {
      try {
        $pdo->beginTransaction();

        $pdo->prepare('UPDATE tb_usuarios SET nome = ?, telefone = ?, cidade = ?, aceita_lembretes = ?
                       WHERE id_usuario = ?')
            ->execute([$nome, $telefone ?: null, $cidade, $lembretes, $id]);

        // ligou os lembretes agora: registra o aceite (data e IP), como no cadastro
        if ($lembretes && !$conta['aceita_lembretes']) {
          $pdo->prepare('INSERT INTO tb_consentimentos (id_usuario_fk, tipo, versao, ip) VALUES (?, ?, ?, ?)')
              ->execute([$id, 'lembretes', $versao_termos, $_SERVER['REMOTE_ADDR'] ?? '']);
        }

        $pdo->commit();
        $_SESSION['usuario']['nome'] = $nome;   // o cabeçalho mostra o nome novo
        $aviso = 'Dados atualizados.';
      } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $erros_dados[] = 'Não foi possível salvar agora. Tente novamente em instantes.';
      }
    }

  } elseif ($acao === 'senha') {
    $atual = campo('senha_atual', false);
    $nova  = campo('senha_nova', false);

    $sql = $pdo->prepare('SELECT senha_hash FROM tb_usuarios WHERE id_usuario = ?');
    $sql->execute([$id]);
    $hash = $sql->fetchColumn();

    if (!$hash || !password_verify($atual, $hash)) {
      $erros_senha[] = 'A senha atual está incorreta.';
    } elseif (strlen($nova) < 8) {
      $erros_senha[] = 'A nova senha deve ter pelo menos 8 caracteres.';
    } elseif ($nova !== campo('senha_nova2', false)) {
      $erros_senha[] = 'As senhas novas não são iguais.';
    } elseif ($nova === $atual) {
      $erros_senha[] = 'A nova senha precisa ser diferente da atual.';
    } else {
      $pdo->prepare('UPDATE tb_usuarios SET senha_hash = ? WHERE id_usuario = ?')
          ->execute([password_hash($nova, PASSWORD_DEFAULT), $id]);
      session_regenerate_id(true);   // novo código de sessão depois de trocar a senha
      $aviso = 'Senha alterada.';
    }

  } else {
    $erros_dados[] = 'Ação inválida.';
  }

  if (!$erros_dados && !$erros_senha) {
    // volta para a página (assim, atualizar não repete a ação) e mostra o aviso
    $_SESSION['aviso'] = $aviso;
    header('Location: configuracoes.php');
    exit;
  }
}

$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);

// Se o envio deu erro, o formulário volta com o que a pessoa digitou; senão, com o que está no banco.
$refazer = $erros_dados && campo('acao') === 'dados';
$v_nome     = $refazer ? campo('nome')   : (string) $conta['nome'];
$v_telefone = $refazer ? campo('telefone') : telefone_formatado($conta['telefone']);
$v_cidade   = $refazer ? campo('cidade') : (string) $conta['cidade'];
$v_lembrete = $refazer ? isset($_POST['lembretes']) : (bool) $conta['aceita_lembretes'];

$titulo = 'VidaDoadora — Configurações';
$voltar = 'index.php';
include 'topo.php';
?>

<div class="caixa-larga">
  <h1>Configurações</h1>
  <p class="cinza">Atualize seus dados de contato, suas preferências e sua senha.</p>

  <?php if ($aviso): ?>
  <div class="card sucesso" role="status"><p><?= esc($aviso) ?></p></div>
  <?php endif; ?>

  <!-- Dados pessoais e preferências -->
  <form class="card" method="post" action="configuracoes.php">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="acao" value="dados">

    <?php if ($erros_dados): ?>
    <div class="erros" role="alert">
      <strong>Confira os campos:</strong>
      <ul><?php foreach ($erros_dados as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <h3>Dados pessoais</h3>
    <div class="campos">
      <label class="inteira">Nome completo <input name="nome" value="<?= esc($v_nome) ?>" autocomplete="name" required></label>
      <label class="inteira">E-mail
        <input value="<?= esc($conta['email']) ?>" readonly>
        <span class="cinza pequeno">O e-mail é o seu acesso à conta e não pode ser alterado aqui.</span>
      </label>
      <label>Telefone / WhatsApp <input name="telefone" value="<?= esc($v_telefone) ?>" type="tel" autocomplete="tel" placeholder="(16) 90000-0000"></label>
      <label>Cidade <input name="cidade" value="<?= esc($v_cidade) ?>" placeholder="Ex.: Araraquara" required></label>
    </div>

    <?php if ($eh_doador): ?>
    <h3>Preferências</h3>
    <label class="check"><input type="checkbox" name="lembretes"<?= $v_lembrete ? ' checked' : '' ?>><span>Quero receber lembretes de campanhas por e-mail e WhatsApp</span></label>
    <?php endif; ?>

    <button class="btn cheio">Salvar alterações</button>
  </form>

  <!-- Foto: a tela já existe em perfil.php -->
  <div class="card config-linha">
    <p><strong>Foto de perfil</strong><br><span class="cinza pequeno">Envie, troque ou remova a foto que aparece no topo do site.</span></p>
    <a class="btn claro" href="perfil.php">Alterar foto</a>
  </div>

  <!-- Troca de senha -->
  <form class="card" method="post" action="configuracoes.php">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="acao" value="senha">

    <?php if ($erros_senha): ?>
    <div class="erros" role="alert">
      <strong>Não foi possível alterar a senha:</strong>
      <ul><?php foreach ($erros_senha as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <h3>Alterar senha</h3>
    <label>Senha atual <input name="senha_atual" type="password" autocomplete="current-password" required></label>
    <div class="campos">
      <label>Nova senha <input name="senha_nova" type="password" minlength="8" autocomplete="new-password" required></label>
      <label>Confirmar nova senha <input name="senha_nova2" type="password" minlength="8" autocomplete="new-password" required></label>
    </div>

    <button class="btn claro cheio">Alterar senha</button>
  </form>
</div>

<?php include 'rodape.php'; ?>