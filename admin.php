<?php
/* admin.php — painel do administrador: visão geral com os indicadores do site e um resumo das requisições
   pendentes. A fila completa (com os botões Aceitar e Negar) fica na aba "Requisições" (admin-requisicoes.php).
   Só entra quem tem perfil 'admin'. O cadastro de um hemocentro nasce 'pendente' (cadastro-hemocentro.php)
   e só passa a publicar campanhas depois de aceito. */
include 'painel_base.php';

if (!$eh_admin) {
  header('Location: painel.php');
  exit;
}

// Quantos hemocentros em cada situação.
$qtd = ['pendente' => 0, 'aprovado' => 0, 'rejeitado' => 0, 'suspenso' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS n FROM tb_hemocentros GROUP BY status') as $l) {
  $qtd[$l['status']] = (int) $l['n'];
}

$hoje = (new DateTimeImmutable('today'))->format('Y-m-d');
$sql = $pdo->prepare("SELECT COUNT(*) FROM tb_campanhas c
                        JOIN tb_hemocentros h ON h.id_hemocentro = c.id_hemocentro_fk
                       WHERE c.status = 'publicada' AND c.data_fim >= ? AND h.status = 'aprovado'");
$sql->execute([$hoje]);
$campanhas_ativas = (int) $sql->fetchColumn();
$doadores = (int) $pdo->query("SELECT COUNT(*) FROM tb_usuarios WHERE perfil = 'doador'")->fetchColumn();

// As 5 requisições pendentes mais antigas (as que esperam há mais tempo).
$recentes = $pdo->query("SELECT h.id_hemocentro, h.razao_social, h.cidade, h.uf, h.criado_em, u.nome AS responsavel
                           FROM tb_hemocentros h
                           JOIN tb_usuarios u ON u.id_usuario = h.id_responsavel_fk
                          WHERE h.status = 'pendente'
                          ORDER BY h.criado_em ASC, h.id_hemocentro
                          LIMIT 5")->fetchAll();

$titulo = 'VidaDoadora — Administrador';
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

  <?php menu_painel('visao'); ?>

  <main class="conteudo">
    <div class="cabecalho">
      <h1>Painel do administrador</h1>
    </div>

    <div class="indicadores">
      <div class="card"><span class="cinza pequeno">Cadastros pendentes</span><strong><?= $qtd['pendente'] ?></strong></div>
      <div class="card"><span class="cinza pequeno">Hemocentros aprovados</span><strong><?= $qtd['aprovado'] ?></strong></div>
      <div class="card"><span class="cinza pequeno">Campanhas ativas</span><strong><?= $campanhas_ativas ?></strong></div>
      <div class="card"><span class="cinza pequeno">Doadores cadastrados</span><strong><?= $doadores ?></strong></div>
    </div>

    <div class="card tabela">
      <div class="cabecalho">
        <h2>Requisições aguardando análise</h2>
        <a class="btn claro" href="admin-requisicoes.php">Ver todas as requisições</a>
      </div>

      <?php if (!$recentes): ?>
      <p class="cinza">Nenhuma requisição aguardando análise.</p>
      <?php else: ?>
      <table>
        <tr><th>Instituição</th><th>Cidade</th><th>Enviado em</th><th></th></tr>
        <?php foreach ($recentes as $h): ?>
        <tr>
          <td><?= esc($h['razao_social']) ?><br><span class="cinza pequeno">Responsável: <?= esc($h['responsavel']) ?></span></td>
          <td><?= esc($h['cidade']) ?>/<?= esc($h['uf']) ?></td>
          <td><?= esc((new DateTimeImmutable($h['criado_em']))->format('d/m/Y H:i')) ?></td>
          <td><a class="btn" href="admin-hemocentro.php?id=<?= (int) $h['id_hemocentro'] ?>">Analisar</a></td>
        </tr>
        <?php endforeach; ?>
      </table>
      <?php endif; ?>
    </div>
  </main>

</div>
</body>
</html>
