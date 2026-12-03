<?php
$titulo = 'VidaDoadora — Cadastro de hemocentro';
$pagina = 'hemocentros';
include 'funcoes.php';
include_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_ok()) {
  http_response_code(403);
  exit('Envio inválido. Atualize a página e tente novamente.');
}

// Descobre o tipo do documento pelo conteúdo (não pelo nome do arquivo): 'pdf', 'jpg', 'png' ou null.
function tipo_documento($caminho) {
  $ini = @file_get_contents($caminho, false, null, 0, 8);
  if ($ini === false) return null;
  if (strncmp($ini, '%PDF-', 5) === 0)     return 'pdf';
  if (strncmp($ini, "\xFF\xD8\xFF", 3) === 0) return 'jpg';
  if (strncmp($ini, "\x89PNG", 4) === 0)    return 'png';
  return null;
}

$estados = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA',
            'PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
$erros   = [];
$enviado = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Instituição
  if (strlen(campo('razao_social')) < 5) {
    $erros[] = 'Informe a razão social da instituição.';
  }
  if (!cnpj_valido(campo('cnpj'))) {
    $erros[] = 'CNPJ inválido. Confira os 14 números.';
  }
  if (strlen(so_numeros(campo('cnes'))) != 7) {
    $erros[] = 'O CNES deve ter 7 números.';
  }
  $tel = strlen(so_numeros(campo('telefone')));
  if ($tel < 10 || $tel > 11) {
    $erros[] = 'Informe o telefone da instituição com DDD.';
  }
  if (strlen(campo('cidade')) < 2) {
    $erros[] = 'Informe a cidade.';
  }
  if (!in_array(campo('uf'), $estados)) {
    $erros[] = 'Escolha o estado (UF).';
  }

  // Responsável
  if (strlen(campo('responsavel')) < 3) {
    $erros[] = 'Informe o nome do responsável.';
  }
  if (strlen(campo('cargo')) < 2) {
    $erros[] = 'Informe o cargo do responsável.';
  }
  if (!cpf_valido(campo('cpf'))) {
    $erros[] = 'CPF do responsável inválido.';
  }
  if (!filter_var(campo('email'), FILTER_VALIDATE_EMAIL)) {
    $erros[] = 'Informe um e-mail válido.';
  } elseif (!email_institucional(campo('email'))) {
    $erros[] = 'Use o e-mail da instituição. Não aceitamos Gmail, Hotmail e similares.';
  }

  // Acesso
  $senha = campo('senha', false);
  if (strlen($senha) < 8) {
    $erros[] = 'A senha deve ter pelo menos 8 caracteres.';
  } elseif ($senha !== campo('senha2', false)) {
    $erros[] = 'As senhas não são iguais.';
  }

  // Documento
  $arq      = $_FILES['documento'] ?? null;
  $tipo_doc = null;
  if (!$arq || $arq['error'] != UPLOAD_ERR_OK) {
    $erros[] = 'Anexe o documento que comprova o vínculo com a instituição.';
  } else {
    $ext = strtolower(pathinfo($arq['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
      $erros[] = 'O documento deve ser PDF, JPG ou PNG.';
    } elseif ($arq['size'] > 5 * 1024 * 1024) {
      $erros[] = 'O documento deve ter no máximo 5 MB.';
    } elseif (!($tipo_doc = tipo_documento($arq['tmp_name']))) {
      // confere o conteúdo, não só o nome (um arquivo renomeado para .pdf não passa)
      $erros[] = 'O arquivo enviado não é um PDF, JPG ou PNG válido.';
    }
  }

  // Aceites
  if (!isset($_POST['veracidade'])) {
    $erros[] = 'Confirme que as informações são verdadeiras.';
  }
  if (!isset($_POST['termos'])) {
    $erros[] = 'É preciso aceitar os Termos de Uso e a Política de Privacidade.';
  }

  $cnpj     = so_numeros(campo('cnpj'));
  $cnes     = so_numeros(campo('cnes'));
  $cpf      = so_numeros(campo('cpf'));
  $email    = strtolower(campo('email'));
  $telefone = so_numeros(campo('telefone'));

  // E-mail, CPF, CNPJ e CNES não podem estar cadastrados
  if (!$erros) {
    $sql = executar($con, 'SELECT email, cpf FROM tb_usuarios WHERE email = ? OR cpf = ?', [$email, $cpf]);
    foreach (linhas($sql) as $u) {
      if (strcasecmp($u['email'], $email) == 0) $erros[] = 'Já existe uma conta com este e-mail.';
      if ($u['cpf'] === $cpf)                   $erros[] = 'Já existe uma conta com este CPF.';
    }

    $sql = executar($con, 'SELECT cnpj, cnes FROM tb_hemocentros WHERE cnpj = ? OR cnes = ?', [$cnpj, $cnes]);
    foreach (linhas($sql) as $h) {
      if ($h['cnpj'] === $cnpj) $erros[] = 'Já existe um hemocentro cadastrado com este CNPJ.';
      if ($h['cnes'] === $cnes) $erros[] = 'Já existe um hemocentro cadastrado com este CNES.';
    }
  }

  // Grava tudo: o documento (pasta privada), o usuário do responsável (perfil hemocentro),
  // a instituição (status 'pendente') e o aceite dos termos. Ou grava tudo, ou nada.
  if (!$erros) {
    $pasta   = __DIR__ . '/privado/documentos/';
    $arquivo = null;
    $bd_errno = 0;
    $ok = true;   // cada passo só roda se o anterior deu certo; se algum falhar, desfaz tudo

    if (!is_dir($pasta)) {
      @mkdir($pasta, 0755, true);
    }
    $arquivo = 'hemocentro-' . $cnpj . '-' . bin2hex(random_bytes(6)) . '.' . $tipo_doc;
    if (!move_uploaded_file($arq['tmp_name'], $pasta . $arquivo)) {
      $arquivo = null;   // falha ao salvar o documento
      $ok = false;
    }

    if ($ok) {
      $ok = mysqli_begin_transaction($con);
    }

    $id_usuario = 0;
    if ($ok) {
      $ok = (bool) executar($con, 'INSERT INTO tb_usuarios (nome, email, senha_hash, cpf, telefone, cidade, perfil, aceita_lembretes)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 0)', [campo('responsavel'), $email, hash_senha($email, $senha), $cpf,
                     $telefone, campo('cidade'), 'hemocentro']);
      $id_usuario = mysqli_insert_id($con);
    }

    if ($ok) {
      $ok = (bool) executar($con, 'INSERT INTO tb_hemocentros (id_responsavel_fk, razao_social, cnpj, cnes, email_institucional,
                                                 telefone, cidade, uf, cargo_responsavel, documento_path)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$id_usuario, campo('razao_social'), $cnpj, $cnes, $email, $telefone,
                     campo('cidade'), campo('uf'), campo('cargo'), 'privado/documentos/' . $arquivo]);
    }

    if ($ok) {
      $ok = (bool) executar($con, 'INSERT INTO tb_consentimentos (id_usuario_fk, tipo, versao, ip) VALUES (?, ?, ?, ?)', [$id_usuario, 'termos', '1.0', $_SERVER['REMOTE_ADDR'] ?? '']);
    }

    if ($ok) {
      $ok = mysqli_commit($con);
    }

    if ($ok) {
      $enviado = true;   // a conta só é liberada depois da análise (status 'pendente')
    } else {
      mysqli_rollback($con);
      if ($arquivo) @unlink($pasta . $arquivo);   // não deixa documento órfão
      // 1062 = e-mail, CPF, CNPJ ou CNES repetido (dois envios ao mesmo tempo)
      $erros[] = $bd_errno == 1062
        ? 'Já existe um cadastro com este e-mail, CPF, CNPJ ou CNES.'
        : 'Não foi possível enviar o cadastro agora. Tente novamente em instantes.';
    }
  }
}

$voltar = 'hemocentros.php';
include 'topo.php';
?>

<?php if ($enviado): ?>

<div class="caixa-larga">
  <h1>Solicitação enviada</h1>
  <div class="card sucesso" role="status">
    <p>O cadastro de <strong><?= antigo('razao_social') ?></strong> está <strong>em análise</strong>. Avisaremos <strong><?= antigo('email') ?></strong> quando houver novidade.</p>
    <ol class="etapas">
      <li class="feita">Solicitação enviada</li>
      <li>Confirmação do e-mail institucional <small>Você vai receber um link para confirmar o e-mail.</small></li>
      <li>Análise da equipe <small>Conferimos o CNPJ, o CNES e o documento anexado.</small></li>
      <li>Conta liberada <small>Depois disso, você pode cadastrar campanhas.</small></li>
    </ol>
    <p class="aviso">Enquanto a conta estiver em análise, não é possível publicar campanhas.</p>
    <a class="btn cheio" href="index.php">Voltar ao início</a>
  </div>
</div>

<?php else: ?>

<div class="caixa-larga">
  <h1>Cadastro de hemocentro</h1>
  <p class="cinza">Para publicar campanhas, a instituição precisa ser verificada. Leva poucos minutos.</p>

  <form class="card" method="post" action="cadastro-hemocentro.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">

    <?php if ($erros): ?>
    <div class="erros" role="alert">
      <strong>Confira os campos:</strong>
      <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <h3>Dados da instituição</h3>
    <div class="campos">
      <label class="inteira">Razão social <input name="razao_social" value="<?= antigo('razao_social') ?>" required></label>
      <label>CNPJ <input name="cnpj" value="<?= antigo('cnpj') ?>" inputmode="numeric" placeholder="00.000.000/0000-00" required></label>
      <label>CNES <input name="cnes" value="<?= antigo('cnes') ?>" inputmode="numeric" placeholder="7 números" required></label>
      <label>Telefone da instituição <input name="telefone" value="<?= antigo('telefone') ?>" type="tel" placeholder="(16) 3000-0000" required></label>
      <label>Cidade <input name="cidade" value="<?= antigo('cidade') ?>" required></label>
      <label>Estado (UF)
        <select name="uf" required>
          <option value="">Escolha</option>
          <?php foreach ($estados as $uf): ?>
          <option<?= campo('uf') == $uf ? ' selected' : '' ?>><?= $uf ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <h3>Responsável pelo cadastro</h3>
    <div class="campos">
      <label class="inteira">Nome completo <input name="responsavel" value="<?= antigo('responsavel') ?>" autocomplete="name" required></label>
      <label>Cargo <input name="cargo" value="<?= antigo('cargo') ?>" required></label>
      <label>CPF <input name="cpf" value="<?= antigo('cpf') ?>" inputmode="numeric" placeholder="000.000.000-00" required></label>
      <label class="inteira">E-mail institucional <input name="email" type="email" value="<?= antigo('email') ?>" placeholder="nome@suainstituicao.org.br" autocomplete="email" required></label>
    </div>

    <h3>Documento de comprovação</h3>
    <label>Ofício, licença sanitária ou comprovante de vínculo
      <input name="documento" type="file" accept=".pdf,.jpg,.jpeg,.png" required>
      <span class="cinza pequeno">PDF, JPG ou PNG, até 5 MB.</span>
    </label>

    <h3>Acesso</h3>
    <div class="campos">
      <label>Senha <input name="senha" type="password" minlength="8" autocomplete="new-password" required></label>
      <label>Confirmar senha <input name="senha2" type="password" minlength="8" autocomplete="new-password" required></label>
    </div>

    <label class="check"><input type="checkbox" name="veracidade"<?= isset($_POST['veracidade']) ? ' checked' : '' ?> required><span>Declaro que as informações são verdadeiras e que tenho autorização para representar esta instituição</span></label>
    <label class="check"><input type="checkbox" name="termos"<?= isset($_POST['termos']) ? ' checked' : '' ?> required><span>Li e aceito os <a href="termos.php#termos" target="_blank" rel="noopener">Termos de Uso</a> e a <a href="termos.php#privacidade" target="_blank" rel="noopener">Política de Privacidade</a></span></label>

    <button class="btn cheio">Enviar para análise</button>
  </form>

  <div class="troca">
    <p class="cinza">Já possui uma conta?</p>
    <a class="btn claro cheio" href="login.php">Entrar</a>
  </div>
</div>

<?php endif; ?>

<?php include 'rodape.php'; ?>