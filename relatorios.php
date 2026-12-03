<?php
/* relatorios.php — relatório das campanhas: vagas, inscritos, comparecimento, faltas e cancelamentos.
   Clique no título da coluna para ordenar. O hemocentro vê só as PRÓPRIAS campanhas ($onde/$param);
   o admin vê as de todos. "Exportar CSV" baixa o que está na tela (mesmos filtros e ordem). */
include 'painel_base.php';
include 'topo.php';

$rotulos = ['rascunho' => 'Rascunho', 'publicada' => 'Publicada', 'encerrada' => 'Encerrada', 'cancelada' => 'Cancelada'];

/* ---------- Filtros e ordem (GET) ---------- */
$de  = data_valida((string) ($_GET['de'] ?? ''));
$ate = data_valida((string) ($_GET['ate'] ?? ''));
$f_status = (string) ($_GET['status'] ?? '');
if (!isset($rotulos[$f_status])) $f_status = '';

$colunas = ['campanha' => 'c.nome', 'hemocentro' => 'hm.razao_social', 'data' => 'c.data_inicio', 'status' => 'c.status',
            'vagas' => 'vagas', 'inscritos' => 'inscritos', 'compareceram' => 'compareceram',
            'faltaram' => 'faltaram', 'canceladas' => 'canceladas', 'taxa' => 'taxa'];
[$ordem, $dir] = ordem_atual($colunas, 'data', 'desc');

$onde_filtro = '';
$par = $param;
if ($de !== null)  { $onde_filtro .= ' AND c.data_inicio >= ?'; $par[] = date('Y-m-d', $de); }
if ($ate !== null) { $onde_filtro .= ' AND c.data_inicio <= ?'; $par[] = date('Y-m-d', $ate); }
if ($f_status !== '') { $onde_filtro .= ' AND c.status = ?'; $par[] = $f_status; }

$sql = executar($con, "SELECT c.id_campanha, c.nome, c.data_inicio, c.status, hm.razao_social,
                             COALESCE(vg.vagas, 0) AS vagas,
                             COALESCE(ins.confirmadas, 0) + COALESCE(ins.compareceram, 0) AS inscritos,
                             COALESCE(ins.compareceram, 0) AS compareceram,
                             COALESCE(ins.faltaram, 0) AS faltaram,
                             COALESCE(ins.canceladas, 0) AS canceladas,
                             IF(COALESCE(ins.compareceram, 0) + COALESCE(ins.faltaram, 0) > 0,
                                ROUND(100 * ins.compareceram / (ins.compareceram + ins.faltaram)), NULL) AS taxa
                        FROM tb_campanhas c
                        JOIN tb_hemocentros hm ON hm.id_hemocentro = c.id_hemocentro_fk
                        LEFT JOIN (SELECT l.id_campanha_fk AS id_c, SUM(hr.num_vagas) AS vagas
                                     FROM tb_loc_camps l
                                     JOIN tb_horarios hr ON hr.id_loc_camp_fk = l.id_loc_camp
                                    GROUP BY l.id_campanha_fk) vg ON vg.id_c = c.id_campanha
                        LEFT JOIN (SELECT l.id_campanha_fk AS id_c,
                                          SUM(i.status = 'confirmada') AS confirmadas,
                                          SUM(i.status = 'compareceu') AS compareceram,
                                          SUM(i.status = 'faltou')     AS faltaram,
                                          SUM(i.status = 'cancelada')  AS canceladas
                                     FROM tb_loc_camps l
                                     JOIN tb_horarios hr ON hr.id_loc_camp_fk = l.id_loc_camp
                                     JOIN tb_inscricoes i ON i.id_horario_fk = hr.id_horario
                                    GROUP BY l.id_campanha_fk) ins ON ins.id_c = c.id_campanha
                       WHERE 1 = 1 $onde $onde_filtro
                       ORDER BY {$colunas[$ordem]} $dir, c.id_campanha DESC", $par);
$linhas = linhas($sql);

$tot = ['vagas' => 0, 'inscritos' => 0, 'compareceram' => 0, 'faltaram' => 0, 'canceladas' => 0];
foreach ($linhas as $l) {
  foreach ($tot as $k => $v) $tot[$k] += (int) $l[$k];
}
$tot_base = $tot['compareceram'] + $tot['faltaram'];
$tot_taxa = $tot_base > 0 ? round(100 * $tot['compareceram'] / $tot_base) . '%' : '—';

/* ---------- Exportar CSV (antes de qualquer HTML) ---------- */
if (isset($_GET['csv'])) {
  // texto que começa com = + - @ vira fórmula no Excel: o apóstrofo evita isso
  $seguro = function ($t) { return preg_match('/^[=+\-@]/', $t) ? "'" . $t : $t; };
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="relatorio-campanhas-' . date('Y-m-d') . '.csv"');
  echo "\xEF\xBB\xBF";   // BOM: o Excel abre os acentos certo
  $out = fopen('php://output', 'w');
  $cab = ['Campanha'];
  if ($eh_admin) $cab[] = 'Hemocentro';
  fputcsv($out, array_merge($cab, ['Data', 'Status', 'Vagas', 'Inscritos', 'Compareceram', 'Faltaram', 'Canceladas', 'Comparecimento (%)']), ';');
  foreach ($linhas as $l) {
    $linha = [$seguro($l['nome'])];
    if ($eh_admin) $linha[] = $seguro($l['razao_social']);
    fputcsv($out, array_merge($linha, [
      data_br($l['data_inicio']), $rotulos[$l['status']] ?? $l['status'],
      $l['vagas'], $l['inscritos'], $l['compareceram'], $l['faltaram'], $l['canceladas'], $l['taxa'] ?? ''
    ]), ';');
  }
  exit;
}

$q_csv = $_GET;
$q_csv['csv'] = 1;
$titulo = 'VidaDoadora — Relatórios';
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

  <?php menu_painel('relatorios'); ?>

  <main class="conteudo">
    <div class="cabecalho">
      <h1>Relatórios</h1>
      <a class="btn claro" href="relatorios.php?<?= esc(http_build_query($q_csv)) ?>">Exportar CSV</a>
    </div>

    <form class="card filtros" method="get" action="relatorios.php">
      <label>Campanhas a partir de <input type="date" name="de" value="<?= esc($de !== null ? date('Y-m-d', $de) : '') ?>"></label>
      <label>até <input type="date" name="ate" value="<?= esc($ate !== null ? date('Y-m-d', $ate) : '') ?>"></label>
      <label>Situação
        <select name="status">
          <option value="">Todas</option>
          <?php foreach ($rotulos as $chave => $texto): ?>
          <option value="<?= esc($chave) ?>"<?= $f_status === $chave ? ' selected' : '' ?>><?= esc($texto) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn">Filtrar</button>
    </form>

    <div class="indicadores">
      <div class="card"><span class="cinza pequeno">Campanhas</span><strong><?= count($linhas) ?></strong></div>
      <div class="card"><span class="cinza pequeno">Inscritos</span><strong><?= $tot['inscritos'] ?></strong></div>
      <div class="card"><span class="cinza pequeno">Comparecimento</span><strong><?= esc($tot_taxa) ?></strong></div>
    </div>

    <div class="card tabela">
      <h2>Campanhas</h2>
      <?php if (!$linhas): ?>
      <p class="cinza">Nenhuma campanha encontrada com esses filtros.</p>
      <?php else: ?>
      <table>
        <tr>
          <?= th_ordem('campanha', 'Campanha', $ordem, $dir) ?>
          <?php if ($eh_admin) echo th_ordem('hemocentro', 'Hemocentro', $ordem, $dir); ?>
          <?= th_ordem('data', 'Data', $ordem, $dir) ?>
          <?= th_ordem('status', 'Status', $ordem, $dir) ?>
          <?= th_ordem('vagas', 'Vagas', $ordem, $dir) ?>
          <?= th_ordem('inscritos', 'Inscritos', $ordem, $dir) ?>
          <?= th_ordem('compareceram', 'Compareceram', $ordem, $dir) ?>
          <?= th_ordem('faltaram', 'Faltaram', $ordem, $dir) ?>
          <?= th_ordem('canceladas', 'Canceladas', $ordem, $dir) ?>
          <?= th_ordem('taxa', 'Comparecimento', $ordem, $dir) ?>
        </tr>
        <?php foreach ($linhas as $l): ?>
        <tr>
          <td><a href="painel-inscritos.php?campanha=<?= (int) $l['id_campanha'] ?>"><?= esc($l['nome']) ?></a></td>
          <?php if ($eh_admin): ?><td><?= esc($l['razao_social']) ?></td><?php endif; ?>
          <td><?= esc(data_br($l['data_inicio'])) ?></td>
          <td><span class="tag"><?= esc($rotulos[$l['status']] ?? $l['status']) ?></span></td>
          <td><?= (int) $l['vagas'] ?></td>
          <td><?= (int) $l['inscritos'] ?></td>
          <td><?= (int) $l['compareceram'] ?></td>
          <td><?= (int) $l['faltaram'] ?></td>
          <td><?= (int) $l['canceladas'] ?></td>
          <td><?= $l['taxa'] !== null ? (int) $l['taxa'] . '%' : '<span class="cinza">—</span>' ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
          <td><strong>Total</strong></td>
          <?php if ($eh_admin): ?><td></td><?php endif; ?>
          <td></td><td></td>
          <td><strong><?= $tot['vagas'] ?></strong></td>
          <td><strong><?= $tot['inscritos'] ?></strong></td>
          <td><strong><?= $tot['compareceram'] ?></strong></td>
          <td><strong><?= $tot['faltaram'] ?></strong></td>
          <td><strong><?= $tot['canceladas'] ?></strong></td>
          <td><strong><?= esc($tot_taxa) ?></strong></td>
        </tr>
      </table>
      <p class="cinza pequeno">Inscritos = confirmadas + compareceram. Comparecimento = compareceram ÷ (compareceram + faltaram); campanhas sem presença registrada ficam com "—".</p>
      <?php endif; ?>
    </div>
  </main>

</div>

<?php include 'rodape.php'; ?>
</body>
</html>