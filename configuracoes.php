<?php
/* configuracoes.php — configurações do perfil do usuário logado:
   dados de contato, lembretes, dados de saúde (doador) e troca de senha. A foto continua em perfil.php. */
include 'funcoes.php';
include_once 'conexao.php';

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
$erros_saude   = [];
$tipos_sanguineos = ['Não sei', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

// Dados da conta que estão no banco agora.
function carregar_conta($con, $id) {
  $sql = executar($con, 'SELECT nome, email, telefone, cidade, data_nasc, aceita_lembretes, perfil
                        FROM tb_usuarios WHERE id_usuario = ?', [$id]);
  return linha($sql);
}

// Telefone guardado só com números → "(16) 90000-0000" para mostrar no campo.
function telefone_formatado($numeros) {
  $n = so_numeros((string) $numeros);
  if (strlen($n) == 11) return sprintf('(%s) %s-%s', substr($n, 0, 2), substr($n, 2, 5), substr($n, 7));
  if (strlen($n) == 10) return sprintf('(%s) %s-%s', substr($n, 0, 2), substr($n, 2, 4), substr($n, 6));
  return $n;
}

$conta = carregar_conta($con, $id);
if (!$conta) {   // a conta deixou de existir: encerra a sessão
  header('Location: logout.php');
  exit;
}
$eh_doador = $conta['perfil'] === 'doador';

// Dados de saúde (só doador). 'ultima_conf' = data da doação mais recente confirmada por um hemocentro (tb_doacoes).
$saude       = ['tipo_sang' => null, 'ja_doou' => 0, 'ultima_doacao' => null];
$ultima_conf = null;
if ($eh_doador) {
  $saude = linha(executar($con, 'SELECT tipo_sang, ja_doou, ultima_doacao FROM tb_dados_saude WHERE id_usuario_fk = ?', [$id])) ?: $saude;
  $ultima_conf = coluna(executar($con, 'SELECT MAX(data_doacao) FROM tb_doacoes WHERE id_usuario_fk = ?', [$id])) ?: null;
}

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
      $ok = mysqli_begin_transaction($con);

      if ($ok) {
        $ok = (bool) executar($con, 'UPDATE tb_usuarios SET nome = ?, telefone = ?, cidade = ?, aceita_lembretes = ?
                       WHERE id_usuario = ?', [$nome, $telefone ?: null, $cidade, $lembretes, $id]);
      }

      // ligou os lembretes agora: registra o aceite (data e IP), como no cadastro
      if ($ok && $lembretes && !$conta['aceita_lembretes']) {
        $ok = (bool) executar($con, 'INSERT INTO tb_consentimentos (id_usuario_fk, tipo, versao, ip) VALUES (?, ?, ?, ?)', [$id, 'lembretes', $versao_termos, $_SERVER['REMOTE_ADDR'] ?? '']);
      }

      if ($ok) {
        $ok = mysqli_commit($con);
      }

      if ($ok) {
        $_SESSION['usuario']['nome'] = $nome;   // o cabeçalho mostra o nome novo
        $aviso = 'Dados atualizados.';
      } else {
        mysqli_rollback($con);
        $erros_dados[] = 'Não foi possível salvar agora. Tente novamente em instantes.';
      }
    }

  } elseif ($acao === 'saude' && $eh_doador) {
    $tipo    = campo('tipo');
    $ja_doou = campo('ja_doou') === 'sim' ? 1 : 0;
    $hoje    = strtotime('today');
    $nasc    = $conta['data_nasc'] ? strtotime($conta['data_nasc']) : null;
    $ultima  = null;

    if (!in_array($tipo, $tipos_sanguineos, true)) {
      $erros_saude[] = 'Escolha o tipo sanguíneo.';
    }
    if ($ja_doou && campo('ultima_doacao') !== '') {
      $ultima = data_valida(campo('ultima_doacao'));
      if ($ultima === null || $ultima > $hoje || ($nasc !== null && $ultima < $nasc)) {
        $erros_saude[] = 'Informe uma data válida para a última doação.';
        $ultima = null;
      } elseif ($ultima_conf && date('Y-m-d', $ultima) < $ultima_conf) {
        $erros_saude[] = 'Um hemocentro confirmou uma doação sua em ' . data_br($ultima_conf) . '. A última doação não pode ser anterior a essa data.';
      }
    }
    // doação confirmada por hemocentro não some: não dá para voltar a "nunca doei"
    if (!$ja_doou && $ultima_conf) {
      $erros_saude[] = 'Você tem uma doação confirmada por um hemocentro, então não é possível marcar "Nunca doei".';
    }
    // já doou e não informou a data: usa a da doação confirmada, se existir
    if (!$erros_saude && $ja_doou && $ultima === null && $ultima_conf) {
      $ultima = strtotime($ultima_conf);
    }

    if (!$erros_saude) {
      $t = $tipo === 'Não sei' ? null : $tipo;
      $u = $ultima !== null ? date('Y-m-d', $ultima) : null;
      $salvou = executar($con, 'INSERT INTO tb_dados_saude (id_usuario_fk, tipo_sang, ja_doou, ultima_doacao) VALUES (?, ?, ?, ?)
                      ON DUPLICATE KEY UPDATE tipo_sang = ?, ja_doou = ?, ultima_doacao = ?', [$id, $t, $ja_doou, $u, $t, $ja_doou, $u]);
      if ($salvou) {
        $aviso = 'Dados de saúde atualizados.';
      } else {
        $erros_saude[] = 'Não foi possível salvar agora. Tente novamente em instantes.';
      }
    }

  } elseif ($acao === 'senha') {
    $atual = campo('senha_atual', false);
    $nova  = campo('senha_nova', false);

    $sql = executar($con, 'SELECT senha_hash FROM tb_usuarios WHERE id_usuario = ?', [$id]);
    $hash = coluna($sql);

    if (!$hash || !hash_equals($hash, hash_senha($conta['email'], $atual))) {
      $erros_senha[] = 'A senha atual está incorreta.';
    } elseif (strlen($nova) < 8) {
      $erros_senha[] = 'A nova senha deve ter pelo menos 8 caracteres.';
    } elseif ($nova !== campo('senha_nova2', false)) {
      $erros_senha[] = 'As senhas novas não são iguais.';
    } elseif ($nova === $atual) {
      $erros_senha[] = 'A nova senha precisa ser diferente da atual.';
    } else {
      if (executar($con, 'UPDATE tb_usuarios SET senha_hash = ? WHERE id_usuario = ?', [hash_senha($conta['email'], $nova), $id])) {
        session_regenerate_id(true);   // novo código de sessão depois de trocar a senha
        $aviso = 'Senha alterada.';
      } else {
        $erros_senha[] = 'Não foi possível alterar a senha agora. Tente novamente em instantes.';
      }
    }

  } else {
    $erros_dados[] = 'Ação inválida.';
  }

  if (!$erros_dados && !$erros_senha && !$erros_saude) {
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

$refazer_saude = $erros_saude && campo('acao') === 'saude';
$v_tipo    = $refazer_saude ? campo('tipo') : ($saude['tipo_sang'] ?? 'Não sei');
$v_ja_doou = $refazer_saude ? campo('ja_doou') === 'sim' : (int) $saude['ja_doou'] === 1;
$v_ultima  = $refazer_saude ? campo('ultima_doacao') : (string) ($saude['ultima_doacao'] ?? '');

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

  <?php if ($eh_doador): ?>
  <!-- Dados de saúde (tb_dados_saude) -->
  <form class="card" method="post" action="configuracoes.php">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="acao" value="saude">

    <?php if ($erros_saude): ?>
    <div class="erros" role="alert">
      <strong>Confira os campos:</strong>
      <ul><?php foreach ($erros_saude as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <h3>Dados de saúde</h3>
    <p class="cinza pequeno">Estes dados aparecem para o hemocentro das campanhas em que você se inscreve, conforme a sua autorização na <a href="termos.php#saude" target="_blank" rel="noopener">Política de Privacidade</a>.</p>
    <div class="campos">
      <label>Tipo sanguíneo
        <select name="tipo">
          <?php foreach ($tipos_sanguineos as $t): ?>
          <option<?= $v_tipo === $t ? ' selected' : '' ?>><?= esc($t) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Já doou sangue antes?
        <select name="ja_doou">
          <option value="nao">Nunca doei</option>
          <option value="sim"<?= $v_ja_doou ? ' selected' : '' ?>>Já doei</option>
        </select>
      </label>
      <label>Data da última doação <input name="ultima_doacao" value="<?= esc($v_ultima) ?>" type="date" max="<?= esc(date('Y-m-d')) ?>"></label>
    </div>
    <?php if ($ultima_conf): ?>
    <p class="cinza pequeno">Última doação confirmada por um hemocentro: <?= esc(data_br($ultima_conf)) ?>.</p>
    <?php endif; ?>

    <button class="btn cheio">Salvar dados de saúde</button>
  </form>
  <?php endif; ?>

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