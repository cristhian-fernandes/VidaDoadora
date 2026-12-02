<?php
/* admin-hemocentro.php — análise de um cadastro de hemocentro (só administrador).
   Mostra os dados da instituição, do responsável e o documento anexado, e permite decidir:
     pendente  -> aceitar ou negar (negar exige motivo)
     aprovado  -> suspender (exige motivo)
     suspenso  -> reativar (aceitar de novo)
     rejeitado -> reconsiderar e aceitar
   O motivo é gravado em tb_hemocentros.motivo_status e aparece para o responsável no painel dele.
   Hemocentro que não está 'aprovado' deixa de aparecer no site (ver dados.php) e não publica campanhas. */
include 'painel_base.php';

if (!$eh_admin) {
  header('Location: painel.php');
  exit;
}

function formatar_telefone($n) {
  $n = so_numeros($n);
  if (strlen($n) === 11) return preg_replace('/^(\d{2})(\d{5})(\d{4})$/', '($1) $2-$3', $n);
  if (strlen($n) === 10) return preg_replace('/^(\d{2})(\d{4})(\d{4})$/', '($1) $2-$3', $n);
  return $n;
}

$id = (int) ($_GET['id'] ?? 0);

$sql = $pdo->prepare('SELECT h.id_hemocentro, h.razao_social, h.cnpj, h.cnes, h.email_institucional, h.telefone, h.cidade, h.uf,
                             h.cargo_responsavel, h.documento_path, h.status, h.motivo_status, h.aprovado_em, h.criado_em,
                             u.nome AS resp_nome, u.email AS resp_email, u.cpf AS resp_cpf, u.telefone AS resp_telefone,
                             a.nome AS analisado_por
                        FROM tb_hemocentros h
                        JOIN tb_usuarios u ON u.id_usuario = h.id_responsavel_fk
                        LEFT JOIN tb_usuarios a ON a.id_usuario = h.aprovado_por_fk
                       WHERE h.id_hemocentro = ?');
$sql->execute([$id]);
$h = $sql->fetch() ?: null;

$rotulos = ['pendente' => 'Pendente', 'aprovado' => 'Aprovado', 'rejeitado' => 'Rejeitado', 'suspenso' => 'Suspenso'];
$classes = ['pendente' => 'pend', 'aprovado' => 'ok', 'rejeitado' => 'alerta', 'suspenso' => 'alerta'];

// as regras de cada decisão ficam em acoes_hemocentro() / decidir_hemocentro() (painel_base.php)
$acoes = acoes_hemocentro();

$erros = [];

if ($h && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao   = campo('acao');
  $motivo = campo('motivo');

  if (!csrf_ok()) {
    $erros[] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
  } elseif (!isset($acoes[$acao])) {
    $erros[] = 'Ação inválida.';
  } elseif (!in_array($h['status'], $acoes[$acao]['de'], true)) {
    $erros[] = 'Esse cadastro mudou de situação. Confira a situação atual abaixo.';
  } else {
    [$ok, $msg] = decidir_hemocentro($pdo, $id, $acao, $motivo);
    if ($ok) {
      $_SESSION['aviso_admin'] = $msg;
      header('Location: admin-requisicoes.php' . ($h['status'] === 'pendente' ? '' : '?status=' . $acoes[$acao]['novo']));   // sai da fila de pendentes, ou vai para a lista da nova situação
      exit;
    }
    $erros[] = $msg;
  }
}

$titulo = 'VidaDoadora — Analisar hemocentro';
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($titulo) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="painel">

  <?php menu_painel('requisicoes'); ?>

  <main class="conteudo">
    <div class="cabecalho">
      <h1>Analisar cadastro</h1>
      <a class="btn claro" href="admin-requisicoes.php">Voltar às requisições</a>
    </div>

    <?php if (!$h): ?>
    <div class="erros" role="alert"><strong>Hemocentro não encontrado.</strong></div>

    <?php else: ?>
    <div class="card">
      <h2><?= esc($h['razao_social']) ?> <span class="tag <?= esc($classes[$h['status']] ?? '') ?>"><?= esc($rotulos[$h['status']] ?? $h['status']) ?></span></h2>

      <div class="ficha">
        <h3>Instituição</h3>
        <dl><dt>Razão social</dt><dd><?= esc($h['razao_social']) ?></dd></dl>
        <dl><dt>CNPJ</dt><dd><?= esc(formatar_cnpj($h['cnpj'])) ?></dd></dl>
        <dl><dt>CNES</dt><dd><?= esc($h['cnes']) ?></dd></dl>
        <dl><dt>E-mail institucional</dt><dd><a href="mailto:<?= esc($h['email_institucional']) ?>"><?= esc($h['email_institucional']) ?></a></dd></dl>
        <dl><dt>Telefone</dt><dd><?= esc(formatar_telefone($h['telefone'])) ?></dd></dl>
        <dl><dt>Cidade</dt><dd><?= esc($h['cidade']) ?>/<?= esc($h['uf']) ?></dd></dl>

        <h3>Responsável</h3>
        <dl><dt>Nome</dt><dd><?= esc($h['resp_nome']) ?></dd></dl>
        <dl><dt>Cargo</dt><dd><?= esc($h['cargo_responsavel']) ?></dd></dl>
        <dl><dt>CPF</dt><dd><?= esc(formatar_cpf($h['resp_cpf'])) ?></dd></dl>
        <dl><dt>E-mail da conta</dt><dd><a href="mailto:<?= esc($h['resp_email']) ?>"><?= esc($h['resp_email']) ?></a></dd></dl>
        <dl><dt>Telefone</dt><dd><?= $h['resp_telefone'] ? esc(formatar_telefone($h['resp_telefone'])) : '<span class="cinza">Não informado</span>' ?></dd></dl>

        <h3>Cadastro</h3>
        <dl><dt>Enviado em</dt><dd><?= esc((new DateTimeImmutable($h['criado_em']))->format('d/m/Y H:i')) ?></dd></dl>
        <dl><dt>Documento anexado</dt><dd><a href="admin-documento.php?id=<?= (int) $h['id_hemocentro'] ?>" target="_blank" rel="noopener">Abrir documento</a></dd></dl>
        <?php if ($h['aprovado_em']): ?>
        <dl><dt>Última decisão</dt><dd><?= esc((new DateTimeImmutable($h['aprovado_em']))->format('d/m/Y H:i')) ?><?= $h['analisado_por'] ? ' por ' . esc($h['analisado_por']) : '' ?></dd></dl>
        <?php endif; ?>
        <?php if ($h['motivo_status']): ?>
        <dl><dt>Motivo informado</dt><dd><?= nl2br(esc($h['motivo_status'])) ?></dd></dl>
        <?php endif; ?>
      </div>

      <?php if ($h['status'] === 'pendente'): ?>
      <p class="aviso">Antes de aceitar, confira: o CNPJ e o CNES existem e são da instituição, o e-mail institucional combina com ela e o documento anexado está legível e comprova o vínculo do responsável.</p>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2>Decisão</h2>

      <?php if ($erros): ?>
      <div class="erros" role="alert">
        <strong>Não foi possível concluir:</strong>
        <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>

      <div class="decisao">
        <?php if (in_array($h['status'], $acoes['aprovar']['de'], true)): ?>
        <form method="post" action="admin-hemocentro.php?id=<?= (int) $id ?>" style="margin:0" onsubmit="return confirm('Aceitar este hemocentro? Ele poderá publicar campanhas no site.')">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="acao" value="aprovar">
          <button class="btn"><?= $h['status'] === 'pendente' ? 'Aceitar cadastro' : ($h['status'] === 'suspenso' ? 'Reativar hemocentro' : 'Reconsiderar e aceitar') ?></button>
        </form>
        <?php endif; ?>

        <?php foreach (['rejeitar' => 'Negar cadastro', 'suspender' => 'Suspender hemocentro'] as $chave => $texto):
          if (!in_array($h['status'], $acoes[$chave]['de'], true)) continue; ?>
        <details class="acao"<?= $erros && campo('acao') === $chave ? ' open' : '' ?>>
          <summary class="btn claro"><?= esc($texto) ?></summary>
          <form class="acao-form" method="post" action="admin-hemocentro.php?id=<?= (int) $id ?>">
            <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
            <input type="hidden" name="acao" value="<?= esc($chave) ?>">
            <label>Motivo (o responsável vai ler)
              <textarea name="motivo" rows="3" minlength="10" maxlength="1000" required><?= $erros && campo('acao') === $chave ? antigo('motivo') : '' ?></textarea>
            </label>
            <button class="btn"><?= esc($texto) ?></button>
          </form>
        </details>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </main>

</div>
</body>
</html>
