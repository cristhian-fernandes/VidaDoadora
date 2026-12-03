<?php
/* admin-requisicoes.php — aba "Requisições" do administrador: fila de cadastros de hemocentro.
   Cada cadastro pendente tem os botões Aceitar e Negar direto na lista (Negar pede o motivo, que o
   responsável lê no painel dele). Os botões enviam para admin-decidir.php; "Ver" abre a ficha
   completa com o documento (admin-hemocentro.php). */
include 'painel_base.php';
include 'topo.php';

if (!$eh_admin) {
  header('Location: painel.php');
  exit;
}

$aviso = $_SESSION['aviso_admin'] ?? '';
$erro  = $_SESSION['erro_admin'] ?? '';
unset($_SESSION['aviso_admin'], $_SESSION['erro_admin']);

$filtros = ['pendente' => 'Pendentes', 'aprovado' => 'Aprovados', 'rejeitado' => 'Rejeitados', 'suspenso' => 'Suspensos', 'todos' => 'Todos'];
$f = (string) ($_GET['status'] ?? 'pendente');
if (!isset($filtros[$f])) $f = 'pendente';

$colunas = ['instituicao' => 'h.razao_social', 'cidade' => 'h.cidade', 'cnpj' => 'h.cnpj',
            'enviado' => 'h.criado_em', 'situacao' => 'h.status'];
[$ordem, $dir] = ordem_atual($colunas, 'enviado', $f === 'pendente' ? 'asc' : 'desc');

$rotulos = ['pendente' => 'Pendente', 'aprovado' => 'Aprovado', 'rejeitado' => 'Rejeitado', 'suspenso' => 'Suspenso'];
$classes = ['pendente' => 'pend', 'aprovado' => 'ok', 'rejeitado' => 'alerta', 'suspenso' => 'alerta'];

// Quantos hemocentros em cada situação.
$qtd = array_fill_keys(array_keys($rotulos), 0);
foreach (linhas(executar($con, 'SELECT status, COUNT(*) AS n FROM tb_hemocentros GROUP BY status')) as $l) {
  $qtd[$l['status']] = (int) $l['n'];
}
$qtd_todos = array_sum($qtd);

// A fila de pendentes anda do mais antigo para o mais novo; os outros filtros mostram o mais recente primeiro.
$sql = executar($con, 'SELECT h.id_hemocentro, h.razao_social, h.cnpj, h.cidade, h.uf, h.status, h.criado_em, u.nome AS responsavel
                        FROM tb_hemocentros h
                        JOIN tb_usuarios u ON u.id_usuario = h.id_responsavel_fk'
                     . ($f === 'todos' ? '' : ' WHERE h.status = ?')
                     . ' ORDER BY ' . $colunas[$ordem] . ' ' . $dir . ', h.id_hemocentro', $f === 'todos' ? [] : [$f]);
$lista = linhas($sql);

$titulo = 'VidaDoadora — Requisições';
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
      <h1>Requisições</h1>
    </div>

    <?php if ($aviso): ?>
    <div class="card sucesso" role="status"><p><?= esc($aviso) ?></p></div>
    <?php endif; ?>
    <?php if ($erro): ?>
    <div class="erros" role="alert"><strong><?= esc($erro) ?></strong></div>
    <?php endif; ?>

    <div class="card tabela">
      <h2>Cadastros de hemocentros</h2>

      <nav class="chips" aria-label="Filtrar por situação">
        <?php foreach ($filtros as $chave => $texto): ?>
        <a href="admin-requisicoes.php?status=<?= esc($chave) ?>"<?= $f === $chave ? ' aria-current="page"' : '' ?>><?= esc($texto) ?> (<?= $chave === 'todos' ? $qtd_todos : $qtd[$chave] ?>)</a>
        <?php endforeach; ?>
      </nav>

      <?php if (!$lista): ?>
      <p class="cinza"><?= $f === 'pendente' ? 'Nenhuma requisição aguardando análise.' : 'Nenhum hemocentro nesta situação.' ?></p>
      <?php else: ?>
      <table>
        <tr><?= th_ordem('instituicao', 'Instituição', $ordem, $dir) ?><?= th_ordem('cidade', 'Cidade', $ordem, $dir) ?><?= th_ordem('cnpj', 'CNPJ', $ordem, $dir) ?><?= th_ordem('enviado', 'Enviado em', $ordem, $dir) ?><?= th_ordem('situacao', 'Situação', $ordem, $dir) ?><th>Ações</th></tr>
        <?php foreach ($lista as $h): ?>
        <tr>
          <td><?= esc($h['razao_social']) ?><br><span class="cinza pequeno">Responsável: <?= esc($h['responsavel']) ?></span></td>
          <td><?= esc($h['cidade']) ?>/<?= esc($h['uf']) ?></td>
          <td><?= esc(formatar_cnpj($h['cnpj'])) ?></td>
          <td><?= esc(data_hora_br($h['criado_em'])) ?></td>
          <td><span class="tag <?= esc($classes[$h['status']] ?? '') ?>"><?= esc($rotulos[$h['status']] ?? $h['status']) ?></span></td>
          <td>
            <div class="acoes-linha">
              <?php if ($h['status'] === 'pendente'): ?>
              <form method="post" action="admin-decidir.php" style="margin:0"
                    onsubmit="return confirm('Aceitar este cadastro? O hemocentro poderá publicar campanhas no site.')">
                <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $h['id_hemocentro'] ?>">
                <input type="hidden" name="acao" value="aprovar">
                <input type="hidden" name="status" value="<?= esc($f) ?>">
                <button class="btn">Aceitar</button>
              </form>
              <button type="button" class="btn claro" data-negar="<?= (int) $h['id_hemocentro'] ?>" data-nome="<?= esc($h['razao_social']) ?>">Negar</button>
              <?php endif; ?>
              <a class="btn claro" href="admin-hemocentro.php?id=<?= (int) $h['id_hemocentro'] ?>"><?= $h['status'] === 'pendente' ? 'Analisar' : 'Ver' ?></a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
      <?php endif; ?>
    </div>
  </main>

</div>

<!-- Janela do botão Negar: o motivo é obrigatório porque o responsável lê essa mensagem -->
<dialog id="janela-negar" class="janela">
  <form class="acao-form" method="post" action="admin-decidir.php">
    <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
    <input type="hidden" name="id" id="negar-id" value="">
    <input type="hidden" name="acao" value="rejeitar">
    <input type="hidden" name="status" value="<?= esc($f) ?>">
    <h3>Negar cadastro</h3>
    <p class="cinza pequeno" id="negar-nome"></p>
    <label>Motivo (o responsável vai ler)
      <textarea name="motivo" id="negar-motivo" rows="4" minlength="10" maxlength="1000" required></textarea>
    </label>
    <div class="acoes-linha">
      <button class="btn">Negar cadastro</button>
      <button type="button" class="btn claro" id="negar-cancelar">Cancelar</button>
    </div>
  </form>
</dialog>

<script>
(function () {
  var janela = document.getElementById('janela-negar');
  if (!janela || typeof janela.showModal !== 'function') return;   // sem suporte: o botão "Analisar" faz o mesmo na ficha
  var motivo = document.getElementById('negar-motivo');

  document.querySelectorAll('[data-negar]').forEach(function (b) {
    b.addEventListener('click', function () {
      document.getElementById('negar-id').value = b.getAttribute('data-negar');
      document.getElementById('negar-nome').textContent = b.getAttribute('data-nome');
      motivo.value = '';
      janela.showModal();
      motivo.focus();
    });
  });
  document.getElementById('negar-cancelar').addEventListener('click', function () { janela.close(); });
  janela.addEventListener('click', function (e) { if (e.target === janela) janela.close(); });   // clique fora fecha
})();
</script>

<?php include 'rodape.php'; ?>
</body>
</html>