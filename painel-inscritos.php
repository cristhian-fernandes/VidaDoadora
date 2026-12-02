<?php
/* painel-inscritos.php — inscritos nas campanhas do hemocentro, com os detalhes de cada pessoa.
   O hemocentro vê só os inscritos das PRÓPRIAS campanhas; o admin vê os de todos (somente leitura).
   Mostra apenas o que a Política de Privacidade promete ao hemocentro (nome, contato, tipo sanguíneo
   informado e horário), mais idade e histórico de doação, que ajudam na triagem. O CPF e a data de
   nascimento completa não aparecem. Tipo sanguíneo e histórico de doação só aparecem se a pessoa deu
   o consentimento de dados de saúde (tb_consentimentos, tipo 'dados_saude'). */
include 'painel_base.php';

$rotulos_insc = ['confirmada' => 'Confirmada', 'compareceu' => 'Compareceu', 'faltou' => 'Faltou', 'cancelada' => 'Cancelada'];
$classe_insc  = ['confirmada' => 'ok', 'compareceu' => 'ok', 'faltou' => '', 'cancelada' => 'cancelada'];
$rotulos_lemb = ['pendente' => 'Agendado', 'enviado' => 'Enviado', 'falhou' => 'Falhou'];

/* ---------- Filtros (GET) ---------- */
$f_campanha = (int) ($_GET['campanha'] ?? 0);
$f_status   = (string) ($_GET['status'] ?? '');
if (!isset($rotulos_insc[$f_status])) $f_status = '';
$pagina     = max(1, (int) ($_GET['pagina'] ?? 1));
$por_pagina = 25;

// Campanhas que a pessoa pode ver (para o filtro).
$sql = $pdo->prepare("SELECT c.id_campanha, c.nome, c.data_inicio
                        FROM tb_campanhas c
                       WHERE 1 = 1 $onde
                       ORDER BY c.data_inicio DESC, c.id_campanha DESC");
$sql->execute($param);
$campanhas_filtro = $sql->fetchAll();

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

$sql = $pdo->prepare("SELECT COUNT(*) $de");
$sql->execute($par);
$total   = (int) $sql->fetchColumn();
$paginas = max(1, (int) ceil($total / $por_pagina));
$pagina  = min($pagina, $paginas);
$inicio  = ($pagina - 1) * $por_pagina;   // inteiros já tratados acima: podem ir direto no SQL

$sql = $pdo->prepare("SELECT i.id_inscricao, i.status, i.criada_em,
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
                      LIMIT $por_pagina OFFSET $inicio");
$sql->execute($par);
$inscritos = $sql->fetchAll();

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

    <form class="card filtros" method="get" action="painel-inscritos.php">
      <label>Campanha
        <select name="campanha">
          <option value="0">Todas as campanhas</option>
          <?php foreach ($campanhas_filtro as $cf): ?>
          <option value="<?= (int) $cf['id_campanha'] ?>"<?= $f_campanha === (int) $cf['id_campanha'] ? ' selected' : '' ?>><?= esc($cf['nome']) ?> (<?= esc((new DateTimeImmutable($cf['data_inicio']))->format('d/m/Y')) ?>)</option>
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
          $quando = new DateTimeImmutable($r['data_hora']);
          $idade  = $r['data_nasc'] ? (new DateTimeImmutable($r['data_nasc']))->diff(new DateTimeImmutable('today'))->y : null;
        ?>
        <details class="insc-item">
          <summary>
            <span class="insc-nome"><?= esc($r['nome']) ?></span>
            <span class="cinza pequeno"><?= esc($r['campanha']) ?> · <?= esc($quando->format('d/m/Y H:i')) ?></span>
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
                <dd><?= $r['ultima_doacao'] ? esc((new DateTimeImmutable($r['ultima_doacao']))->format('d/m/Y')) : '<span class="cinza">Não informada</span>' ?></dd>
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
                <dd><?= esc($quando->format('d/m/Y') . ' às ' . $quando->format('H:i')) ?></dd>
                <dt>Inscrito em</dt>
                <dd><?= esc((new DateTimeImmutable($r['criada_em']))->format('d/m/Y H:i')) ?></dd>
                <dt>Lembrete</dt>
                <dd><?= $r['lembrete'] ? esc($rotulos_lemb[$r['lembrete']] ?? $r['lembrete']) : ((int) $r['aceita_lembretes'] === 1 ? '<span class="cinza">Sem lembrete agendado</span>' : '<span class="cinza">Não quer lembretes</span>') ?></dd>
              </dl>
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
</body>
</html>
