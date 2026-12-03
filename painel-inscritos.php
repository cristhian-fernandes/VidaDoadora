<?php
/* painel-inscritos.php — inscritos nas campanhas do hemocentro, com os detalhes de cada pessoa.
   O hemocentro vê só os inscritos das PRÓPRIAS campanhas; o admin vê os de todos (somente leitura).
   Mostra apenas o que a Política de Privacidade promete ao hemocentro (nome, contato, tipo sanguíneo
   informado e horário), mais idade e histórico de doação, que ajudam na triagem. O CPF e a data de
   nascimento completa não aparecem. Tipo sanguíneo e histórico de doação só aparecem se a pessoa deu
   o consentimento de dados de saúde (tb_consentimentos, tipo 'dados_saude'). */
include 'painel_base.php';
include 'topo.php';

$rotulos_insc = ['confirmada' => 'Confirmada', 'compareceu' => 'Compareceu', 'faltou' => 'Faltou', 'cancelada' => 'Cancelada'];
$classe_insc  = ['confirmada' => 'ok', 'compareceu' => 'ok', 'faltou' => '', 'cancelada' => 'cancelada'];
$rotulos_lemb = ['pendente' => 'Agendado', 'enviado' => 'Enviado', 'falhou' => 'Falhou'];

/* ---------- Registrar comparecimento ----------
   Só o responsável por um hemocentro aprovado, e só nas inscrições das PRÓPRIAS campanhas ($onde/$param).
   'compareceu' cria a doação em tb_doacoes (origem 'confirmada') e atualiza tb_dados_saude;
   'faltou' só muda o status. Tudo numa transação. */
function registrar_comparecimento($con, $id_inscricao, $resultado, $onde, $param) {
  $erro_bd = 'Não foi possível registrar agora. Tente novamente em instantes.';   // texto quando o banco falha
  if (!mysqli_begin_transaction($con)) return $erro_bd;

  $sql = executar($con, "SELECT i.id_usuario_fk, i.status, hr.data_hora
                           FROM tb_inscricoes i
                           JOIN tb_horarios hr ON hr.id_horario = i.id_horario_fk
                           JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                           JOIN tb_campanhas c ON c.id_campanha = l.id_campanha_fk
                          WHERE i.id_inscricao = ? $onde", array_merge([$id_inscricao], $param));
  if (!$sql) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  $insc = linha($sql);
  if (!$insc) {
    mysqli_rollback($con);
    return 'Inscrição não encontrada.';
  }
  if ($insc['status'] !== 'confirmada') {
    mysqli_rollback($con);
    return 'Essa inscrição já foi registrada ou cancelada. Atualize a página.';
  }
  $horario = strtotime($insc['data_hora']);
  if ($horario > time()) {
    mysqli_rollback($con);
    return 'O comparecimento só pode ser registrado a partir do horário marcado.';
  }

  // o "AND status = 'confirmada'" garante que ninguém registrou a mesma inscrição um instante antes
  $up = executar($con, "UPDATE tb_inscricoes SET status = ? WHERE id_inscricao = ? AND status = 'confirmada'", [$resultado, $id_inscricao]);
  if (!$up) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  if (mysqli_stmt_affected_rows($up) !== 1) {
    mysqli_rollback($con);
    return 'Essa inscrição já foi registrada ou cancelada. Atualize a página.';
  }

  $ok = (bool) executar($con, "DELETE FROM tb_lembretes WHERE id_inscricao_fk = ? AND status = 'pendente'", [$id_inscricao]);

  if ($ok && $resultado === 'compareceu') {
    $dia = date('Y-m-d', $horario);
    $id_usuario = (int) $insc['id_usuario_fk'];
    $ok = (bool) executar($con, "INSERT INTO tb_doacoes (id_usuario_fk, id_inscricao_fk, data_doacao, origem) VALUES (?, ?, ?, 'confirmada')",
                          [$id_usuario, $id_inscricao, $dia]);
    // passa a constar como quem já doou; a última doação só avança (nunca volta para uma data mais antiga)
    if ($ok) {
      $ok = (bool) executar($con, "INSERT INTO tb_dados_saude (id_usuario_fk, ja_doou, ultima_doacao) VALUES (?, 1, ?)
                      ON DUPLICATE KEY UPDATE ja_doou = 1,
                        ultima_doacao = IF(ultima_doacao IS NULL OR ultima_doacao < ?, ?, ultima_doacao)",
                            [$id_usuario, $dia, $dia, $dia]);
    }
  }

  if ($ok) {
    $ok = mysqli_commit($con);
  }
  if (!$ok) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  return '';
}

$erros = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $resultado = campo('resultado');

  if ($eh_admin || !$pode_criar) {
    $erros[] = 'Só o responsável por um hemocentro aprovado pode registrar o comparecimento.';
  } elseif (!csrf_ok()) {
    $erros[] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
  } elseif (!in_array($resultado, ['compareceu', 'faltou'], true)) {
    $erros[] = 'Ação inválida.';
  } else {
    $erro = registrar_comparecimento($con, (int) campo('inscricao'), $resultado, $onde, $param);
    if ($erro !== '') {
      $erros[] = $erro;
    } else {
      // volta para a mesma página da lista (mesmos filtros) e mostra o aviso
      $_SESSION['aviso'] = $resultado === 'compareceu'
        ? 'Comparecimento registrado. A doação entrou no histórico da pessoa.'
        : 'Falta registrada.';
      header('Location: painel-inscritos.php' . ($_GET ? '?' . http_build_query($_GET) : ''));
      exit;
    }
  }
}
$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);
$agora = time();
$qs    = $_GET ? '?' . http_build_query($_GET) : '';   // mantém filtros e página ao enviar o formulário

/* ---------- Filtros (GET) ---------- */
$f_campanha = (int) ($_GET['campanha'] ?? 0);
$f_status   = (string) ($_GET['status'] ?? '');
if (!isset($rotulos_insc[$f_status])) $f_status = '';
$pagina     = max(1, (int) ($_GET['pagina'] ?? 1));
$por_pagina = 25;

// Campanhas que a pessoa pode ver (para o filtro).
$sql = executar($con, "SELECT c.id_campanha, c.nome, c.data_inicio
                        FROM tb_campanhas c
                       WHERE 1 = 1 $onde
                       ORDER BY c.data_inicio DESC, c.id_campanha DESC", $param);
$campanhas_filtro = linhas($sql);

$de = "FROM tb_inscricoes i
       JOIN tb_usuarios u    ON u.id_usuario = i.id_usuario_fk
       JOIN tb_horarios hr   ON hr.id_horario = i.id_horario_fk
       JOIN tb_loc_camps l   ON l.id_loc_camp = hr.id_loc_camp_fk
       JOIN tb_campanhas c   ON c.id_campanha = l.id_campanha_fk
       JOIN tb_hemocentros hm ON hm.id_hemocentro = c.id_hemocentro_fk
       LEFT JOIN tb_dados_saude ds ON ds.id_usuario_fk = u.id_usuario
      WHERE 1 = 1 $onde";
$par = $param;
if ($f_campanha > 0) { $de .= ' AND c.id_campanha = ?'; $par[] = $f_campanha; }
if ($f_status !== '') { $de .= ' AND i.status = ?';     $par[] = $f_status; }

$sql = executar($con, "SELECT COUNT(*) $de", $par);
$total   = (int) coluna($sql);
$paginas = max(1, (int) ceil($total / $por_pagina));
$pagina  = min($pagina, $paginas);
$inicio  = ($pagina - 1) * $por_pagina;   // inteiros já tratados acima: podem ir direto no SQL

$sql = executar($con, "SELECT i.id_inscricao, i.status, i.criada_em,
                             c.nome AS campanha, hr.data_hora, l.`local`, l.cidade AS cidade_local, hm.razao_social,
                             u.nome, u.email, u.telefone, u.cidade, u.data_nasc, u.aceita_lembretes,
                             ds.tipo_sang, ds.ja_doou, ds.ultima_doacao,
                             (SELECT COUNT(*) FROM tb_consentimentos co
                               WHERE co.id_usuario_fk = u.id_usuario AND co.tipo = 'dados_saude') AS consent_saude,
                             (SELECT lb.status FROM tb_lembretes lb
                               WHERE lb.id_inscricao_fk = i.id_inscricao
                               ORDER BY lb.id_lembrete DESC LIMIT 1) AS lembrete
                      $de
                      ORDER BY c.data_inicio DESC, c.id_campanha DESC, hr.data_hora, u.nome
                      LIMIT $por_pagina OFFSET $inicio", $par);
$inscritos = linhas($sql);

// Link de uma página da lista, mantendo os filtros.
function link_pagina($n, $f_campanha, $f_status) {
  $q = ['pagina' => $n];
  if ($f_campanha > 0) $q['campanha'] = $f_campanha;
  if ($f_status !== '') $q['status'] = $f_status;
  return 'painel-inscritos.php?' . http_build_query($q);
}

$titulo = 'VidaDoadora — Inscritos';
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

  <?php menu_painel('inscritos'); ?>

  <main class="conteudo">
    <div class="cabecalho">
      <h1>Inscritos</h1>
      <a class="btn claro" href="painel.php">Voltar às campanhas</a>
    </div>

    <?php if ($aviso): ?>
    <div class="card sucesso" role="status"><p><?= esc($aviso) ?></p></div>
    <?php endif; ?>
    <?php if ($erros): ?>
    <div class="erros" role="alert">
      <strong>Não foi possível concluir:</strong>
      <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form class="card filtros" method="get" action="painel-inscritos.php">
      <label>Campanha
        <select name="campanha">
          <option value="0">Todas as campanhas</option>
          <?php foreach ($campanhas_filtro as $cf): ?>
          <option value="<?= (int) $cf['id_campanha'] ?>"<?= $f_campanha === (int) $cf['id_campanha'] ? ' selected' : '' ?>><?= esc($cf['nome']) ?> (<?= esc(data_br($cf['data_inicio'])) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Situação da inscrição
        <select name="status">
          <option value="">Todas</option>
          <?php foreach ($rotulos_insc as $chave => $texto): ?>
          <option value="<?= esc($chave) ?>"<?= $f_status === $chave ? ' selected' : '' ?>><?= esc($texto) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn">Filtrar</button>
    </form>

    <div class="card">
      <h2><?= $total ?> <?= $total === 1 ? 'inscrição' : 'inscrições' ?></h2>
      <p class="cinza pequeno">Clique em uma pessoa para ver os detalhes. Use esses dados só para o atendimento da campanha.</p>

      <?php if (!$inscritos): ?>
      <p class="cinza">Nenhuma inscrição encontrada.</p>
      <?php else: ?>
      <div class="lista-insc">
        <?php foreach ($inscritos as $r):
          $quando = strtotime($r['data_hora']);
          $idade  = $r['data_nasc'] ? idade_em_anos($r['data_nasc']) : null;
        ?>
        <details class="insc-item">
          <summary>
            <span class="insc-nome"><?= esc($r['nome']) ?></span>
            <span class="cinza pequeno"><?= esc($r['campanha']) ?> · <?= esc(date('d/m/Y H:i', $quando)) ?></span>
            <span class="tag <?= esc($classe_insc[$r['status']] ?? '') ?>"><?= esc($rotulos_insc[$r['status']] ?? $r['status']) ?></span>
          </summary>

          <div class="detalhes">
            <div>
              <h3>Contato</h3>
              <dl>
                <dt>E-mail</dt>
                <dd><a href="mailto:<?= esc($r['email']) ?>"><?= esc($r['email']) ?></a></dd>
                <dt>Telefone</dt>
                <dd><?php if ($r['telefone']): ?><a href="tel:<?= esc(so_numeros($r['telefone'])) ?>"><?= esc($r['telefone']) ?></a><?php else: ?><span class="cinza">Não informado</span><?php endif; ?></dd>
                <dt>Cidade</dt>
                <dd><?= esc($r['cidade']) ?></dd>
                <dt>Idade</dt>
                <dd><?= $idade !== null ? $idade . ' anos' : '<span class="cinza">Não informada</span>' ?></dd>
              </dl>
            </div>

            <div>
              <h3>Saúde</h3>
              <?php if ((int) $r['consent_saude'] === 0): ?>
              <p class="cinza pequeno">Esta pessoa não autorizou o compartilhamento dos dados de saúde.</p>
              <?php else: ?>
              <dl>
                <dt>Tipo sanguíneo</dt>
                <dd><?= $r['tipo_sang'] ? esc($r['tipo_sang']) : '<span class="cinza">Não sabe / não informou</span>' ?></dd>
                <dt>Já doou antes?</dt>
                <dd><?= (int) $r['ja_doou'] === 1 ? 'Sim' : 'Não' ?></dd>
                <?php if ((int) $r['ja_doou'] === 1): ?>
                <dt>Última doação</dt>
                <dd><?= $r['ultima_doacao'] ? esc(data_br($r['ultima_doacao'])) : '<span class="cinza">Não informada</span>' ?></dd>
                <?php endif; ?>
              </dl>
              <?php endif; ?>
            </div>

            <div>
              <h3>Inscrição</h3>
              <dl>
                <?php if ($eh_admin): ?>
                <dt>Hemocentro</dt>
                <dd><?= esc($r['razao_social']) ?></dd>
                <?php endif; ?>
                <dt>Local</dt>
                <dd><?= esc($r['local']) ?> — <?= esc($r['cidade_local']) ?></dd>
                <dt>Horário</dt>
                <dd><?= esc(date('d/m/Y', $quando) . ' às ' . date('H:i', $quando)) ?></dd>
                <dt>Inscrito em</dt>
                <dd><?= esc(data_hora_br($r['criada_em'])) ?></dd>
                <dt>Lembrete</dt>
                <dd><?= $r['lembrete'] ? esc($rotulos_lemb[$r['lembrete']] ?? $r['lembrete']) : ((int) $r['aceita_lembretes'] === 1 ? '<span class="cinza">Sem lembrete agendado</span>' : '<span class="cinza">Não quer lembretes</span>') ?></dd>
              </dl>

              <?php if ($pode_criar && $r['status'] === 'confirmada'): ?>
                <?php if ($quando <= $agora): ?>
                <form class="acoes-linha" method="post" action="painel-inscritos.php<?= esc($qs) ?>">
                  <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                  <input type="hidden" name="inscricao" value="<?= (int) $r['id_inscricao'] ?>">
                  <button class="btn" name="resultado" value="compareceu">Compareceu</button>
                  <button class="btn claro" name="resultado" value="faltou">Faltou</button>
                </form>
                <?php else: ?>
                <p class="cinza pequeno">O comparecimento pode ser registrado a partir do horário marcado.</p>
                <?php endif; ?>
              <?php endif; ?>
            </div>
          </div>
        </details>
        <?php endforeach; ?>
      </div>

      <?php if ($paginas > 1): ?>
      <nav class="paginacao" aria-label="Páginas de inscritos">
        <?php if ($pagina > 1): ?><a class="btn claro" href="<?= esc(link_pagina($pagina - 1, $f_campanha, $f_status)) ?>">Anterior</a><?php endif; ?>
        <span class="cinza pequeno">Página <?= $pagina ?> de <?= $paginas ?></span>
        <?php if ($pagina < $paginas): ?><a class="btn claro" href="<?= esc(link_pagina($pagina + 1, $f_campanha, $f_status)) ?>">Próxima</a><?php endif; ?>
      </nav>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </main>

</div>

<?php include 'rodape.php'; ?>
</body>
</html>