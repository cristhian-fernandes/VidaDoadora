<?php $titulo = 'VidaDoadora — Painel'; ?>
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

  <aside class="menu">
    <a class="logo" href="index.php">
      <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C12 2 5 10 5 15a7 7 0 0014 0c0-5-7-13-7-13z" fill="#B3122E"/></svg>
      VidaDoadora
    </a>
    <nav>
      <a class="ativo" href="painel.php">Campanhas</a>
      <a href="#">Unidades</a>
      <a href="#">Inscritos</a>
      <a href="#">Lembretes</a>
      <a href="#">Relatórios</a>
    </nav>
  </aside>

  <main class="conteudo">
    <div class="cabecalho">
      <h1>Painel do hemocentro</h1>
      <a class="btn" href="#">Exportar relatório</a>
    </div>

    <div class="indicadores">
      <div class="card"><span class="cinza pequeno">Campanhas ativas</span><strong>3</strong></div>
      <div class="card"><span class="cinza pequeno">Inscritos no mês</span><strong>128</strong></div>
      <div class="card"><span class="cinza pequeno">Lembretes enviados</span><strong>240</strong></div>
    </div>

    <div class="colunas">
      <div class="card principal tabela">
        <h2>Campanhas</h2>
        <table>
          <tr><th>Nome</th><th>Data</th><th>Inscritos</th><th>Status</th></tr>
          <tr><td>Novembro Solidário</td><td>29/11</td><td>42/60</td><td><span class="tag">Aberta</span></td></tr>
          <tr><td>Doe no Fim de Ano</td><td>06/12</td><td>27/72</td><td><span class="tag">Aberta</span></td></tr>
          <tr><td>Campanha Universitária</td><td>13/12</td><td>10/100</td><td><span class="tag">Rascunho</span></td></tr>
        </table>

        <h2>Inscrições por semana</h2>
        <div class="grafico" role="img" aria-label="Gráfico de barras de inscrições por semana">
          <div style="height:35%"></div>
          <div style="height:55%"></div>
          <div style="height:80%"></div>
          <div style="height:100%"></div>
        </div>
      </div>

      <form class="card lateral" method="post">
        <h2>Nova campanha</h2>
        <label>Nome <input name="nome"></label>
        <label>Data <input name="data" type="date"></label>
        <label>Unidade <select name="unidade"><option>Hemocentro Central</option></select></label>
        <label>Vagas <input name="vagas" type="number"></label>
        <button class="btn">Salvar campanha</button>
      </form>
    </div>
  </main>

</div>
</body>
</html>