<?php
/* cadastro.php — criar conta de doador. Valida o formulário e grava em tb_usuarios,
   tb_dados_saude e tb_consentimentos (as três juntas, numa transação). */
include 'funcoes.php';
include_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) {
  http_response_code(403);
  exit('Envio inválido. Atualize a página e tente novamente.');
}

$tipos_sanguineos = ['Não sei', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
$versao_termos    = '1.0';   // versão que aparece em termos.php; fica registrada no aceite
$erros  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $nome     = campo('nome');
  $email    = strtolower(campo('email'));
  $cpf      = so_numeros(campo('cpf'));
  $telefone = so_numeros(campo('telefone'));
  $cidade   = campo('cidade');
  $tipo     = campo('tipo');
  $ja_doou  = campo('ja_doou') === 'sim' ? 1 : 0;
  $senha    = campo('senha', false);
  $lembretes = isset($_POST['lembretes']) ? 1 : 0;
  $hoje     = strtotime('today');
  $nasc     = data_valida(campo('nascimento'));
  $ultima   = null;

  // Dados pessoais
  if (strlen($nome) < 3) {
    $erros[] = 'Informe seu nome completo.';
  }
  if ($nasc === null || $nasc < strtotime('1900-01-01') || $nasc > $hoje) {
    $erros[] = 'Informe uma data de nascimento válida.';
  } elseif ($nasc > strtotime('-16 years', $hoje)) {
    $erros[] = 'Para criar a conta é preciso ter pelo menos 16 anos.';
  }
  if (!cpf_valido($cpf)) {
    $erros[] = 'CPF inválido. Confira os 11 números.';
  }

  // Contato
  if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'Informe um e-mail válido.';
  }
  if ($telefone != '' && (strlen($telefone) < 10 || strlen($telefone) > 11)) {
    $erros[] = 'Informe o telefone com DDD.';
  }
  if (strlen($cidade) < 2) {
    $erros[] = 'Informe a cidade.';
  }

  // Dados da doação (a data da última doação só vale para quem já doou)
  if (!in_array($tipo, $tipos_sanguineos)) {
    $erros[] = 'Escolha o tipo sanguíneo.';
  }
  if ($ja_doou && campo('ultima_doacao') != '') {
    $ultima = data_valida(campo('ultima_doacao'));
    if ($ultima === null || $ultima > $hoje || ($nasc !== null && $ultima < $nasc)) {
      $erros[] = 'Informe uma data válida para a última doação.';
    }
  }

  // Acesso
  if (strlen($senha) < 8) {
    $erros[] = 'A senha deve ter pelo menos 8 caracteres.';
  } elseif ($senha !== campo('senha2', false)) {
    $erros[] = 'As senhas não são iguais.';
  }

  // Aceites
  if (!isset($_POST['requisitos'])) {
    $erros[] = 'Confirme que leu os requisitos para doação de sangue.';
  }
  if (!isset($_POST['consent_saude'])) {
    $erros[] = 'Autorize o tratamento dos dados de saúde para criar a conta.';
  }
  if (!isset($_POST['termos'])) {
    $erros[] = 'É preciso aceitar os Termos de Uso e a Política de Privacidade.';
  }

  // E-mail e CPF não podem repetir
  if (!$erros) {
    $sql = executar($con, 'SELECT email, cpf FROM tb_usuarios WHERE email = ? OR cpf = ?', [$email, $cpf]);
    foreach (linhas($sql) as $u) {
      if (strcasecmp($u['email'], $email) == 0) $erros[] = 'Já existe uma conta com este e-mail.';
      if ($u['cpf'] === $cpf)                   $erros[] = 'Já existe uma conta com este CPF.';
    }
  }

  if (!$erros) {
    // Cada passo só roda se o anterior deu certo ($ok). Se algum falhar, desfaz tudo (rollback).
    $ok = mysqli_begin_transaction($con);
    $id = 0;

    if ($ok) {
      $ok = (bool) executar($con, 'INSERT INTO tb_usuarios (nome, email, senha_hash, cpf, data_nasc, telefone, cidade, aceita_lembretes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$nome, $email, hash_senha($email, $senha), $cpf,
                     date('Y-m-d', $nasc), $telefone ?: null, $cidade, $lembretes]);
      $id = mysqli_insert_id($con);
    }

    if ($ok) {
      $ok = (bool) executar($con, 'INSERT INTO tb_dados_saude (id_usuario_fk, tipo_sang, ja_doou, ultima_doacao)
                     VALUES (?, ?, ?, ?)', [$id, $tipo === 'Não sei' ? null : $tipo, $ja_doou, $ultima !== null ? date('Y-m-d', $ultima) : null]);
    }

    // registra cada aceite (data e IP ficam guardados)
    if ($ok) {
      $aceites = ['termos', 'dados_saude'];
      if ($lembretes) $aceites[] = 'lembretes';
      foreach ($aceites as $a) {
        if (!executar($con, 'INSERT INTO tb_consentimentos (id_usuario_fk, tipo, versao, ip) VALUES (?, ?, ?, ?)',
                      [$id, $a, $versao_termos, $_SERVER['REMOTE_ADDR'] ?? ''])) {
          $ok = false;
          break;
        }
      }
    }

    if ($ok) {
      $ok = mysqli_commit($con);
    }

    if ($ok) {
      // a pessoa já entra na conta e vai para o início
      entrar_na_conta($id, $nome, 'doador');
      header('Location: index.php');
      exit;
    }

    mysqli_rollback($con);
    // 1062 = e-mail ou CPF repetido (duas pessoas cadastrando ao mesmo tempo)
    $erros[] = $bd_errno == 1062
      ? 'Já existe uma conta com este e-mail ou CPF.'
      : 'Não foi possível criar a conta agora. Tente novamente em instantes.';
  }
}

$lembretes_marcado = $_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['lembretes']);

$titulo = 'VidaDoadora — Criar conta';
$voltar = 'login.php';
include 'topo.php';
?>

<div class="caixa-larga">
  <h1>Criar conta de doador</h1>
  <p class="cinza">Estes dados ajudam o hemocentro a organizar a sua doação.</p>

  <form class="card" method="post" action="cadastro.php">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">

    <?php if ($erros): ?>
    <div class="erros" role="alert">
      <strong>Confira os campos:</strong>
      <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <h3>Dados pessoais</h3>
    <div class="campos">
      <label class="inteira">Nome completo <input name="nome" value="<?= antigo('nome') ?>" autocomplete="name" required></label>
      <label>Data de nascimento <input name="nascimento" value="<?= antigo('nascimento') ?>" type="date" required></label>
      <label>CPF <input name="cpf" value="<?= antigo('cpf') ?>" inputmode="numeric" placeholder="000.000.000-00" required></label>
    </div>

    <h3>Contato</h3>
    <div class="campos">
      <label>E-mail <input name="email" type="email" value="<?= antigo('email') ?>" autocomplete="email" required></label>
      <label>Cidade <input name="cidade" value="<?= antigo('cidade') ?>" placeholder="Ex.: Araraquara" required></label>
    </div>

    <h3>Dados da doação</h3>
    <div class="campos">
      <label>Tipo sanguíneo
        <select name="tipo">
          <?php foreach ($tipos_sanguineos as $t): ?>
          <option<?= campo('tipo') == $t ? ' selected' : '' ?>><?= esc($t) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Já doou sangue antes?
        <select name="ja_doou">
          <option value="nao">Nunca doei</option>
          <option value="sim"<?= campo('ja_doou') === 'sim' ? ' selected' : '' ?>>Já doei</option>
        </select>
      </label>
      <label>Data da última doação <input name="ultima_doacao" value="<?= antigo('ultima_doacao') ?>" type="date"></label>
    </div>
    <p class="aviso">Dependendo da idade, o hemocentro pode pedir autorização dos responsáveis. Confira os requisitos de saúde no site do hemocentro antes de doar.</p>

    <h3>Acesso</h3>
    <div class="campos">
      <label>Senha <input name="senha" type="password" minlength="8" autocomplete="new-password" required></label>
      <label>Confirmar senha <input name="senha2" type="password" minlength="8" autocomplete="new-password" required></label>
    </div>
    
    <label class="check"><input type="checkbox" name="requisitos"<?= isset($_POST['requisitos']) ? ' checked' : '' ?> required><span>Li e estou ciente dos requisitos necessários para doação de sangue</span></label>
    <label class="check"><input type="checkbox" name="consent_saude"<?= isset($_POST['consent_saude']) ? ' checked' : '' ?> required><span>Autorizo o tratamento dos meus dados de saúde (tipo sanguíneo e histórico de doação) para organizar minhas inscrições, conforme a <a href="termos.php#saude" target="_blank" rel="noopener">Política de Privacidade</a></span></label>
    <label class="check"><input type="checkbox" name="termos"<?= isset($_POST['termos']) ? ' checked' : '' ?> required><span>Li e aceito os <a href="termos.php#termos" target="_blank" rel="noopener">Termos de Uso</a> e a <a href="termos.php#privacidade" target="_blank" rel="noopener">Política de Privacidade</a></span></label>

    <button class="btn cheio">Criar conta</button>
  </form>

  <div class="troca">
    <p class="cinza">Já possui uma conta?</p>
    <a class="btn claro cheio" href="login.php">Entrar</a>
  </div>
  <p class="centro pequeno"><a href="cadastro-hemocentro.php">É um hemocentro? Cadastre sua instituição</a></p>
</div>

<?php include 'rodape.php'; ?>