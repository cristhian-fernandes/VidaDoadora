<?php
$titulo = 'VidaDoadora — Cadastro de hemocentro';
$pagina = 'hemocentros';
include 'funcoes.php';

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
  $arq = $_FILES['documento'] ?? null;
  if (!$arq || $arq['error'] != UPLOAD_ERR_OK) {
    $erros[] = 'Anexe o documento que comprova o vínculo com a instituição.';
  } else {
    $ext = strtolower(pathinfo($arq['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'])) {
      $erros[] = 'O documento deve ser PDF, JPG ou PNG.';
    } elseif ($arq['size'] > 5 * 1024 * 1024) {
      $erros[] = 'O documento deve ter no máximo 5 MB.';
    }
  }

  // Aceites
  if (!isset($_POST['veracidade'])) {
    $erros[] = 'Confirme que as informações são verdadeiras.';
  }
  if (!isset($_POST['termos'])) {
    $erros[] = 'É preciso aceitar os Termos de Uso e a Política de Privacidade.';
  }

  if (!$erros) {
    $enviado = true;
    // (fase do banco) aqui entram: salvar o documento com move_uploaded_file(),
    // criar o usuário (perfil hemocentro) e a linha em tb_hemocentros com status 'pendente'.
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