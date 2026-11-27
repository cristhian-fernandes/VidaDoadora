<?php
$titulo = 'VidaDoadora — Campanha';
include 'topo.php';
?>

<p class="migalhas cinza pequeno"><a href="index.php">Campanhas</a> / Novembro Solidário</p>
<span class="tag">Aberta</span>
<h1>Novembro Solidário</h1>
<p class="cinza">Hemocentro Central · 29/11 · 8h às 14h · 18 vagas restantes</p>

<div class="colunas">

  <div class="principal">
    <div class="card">
      <h2>Sobre a campanha</h2>
      <p class="cinza">[DESCRIÇÃO DA CAMPANHA — objetivo, público e informações do hemocentro responsável.]</p>
    </div>

    <div class="card">
      <h2>Unidades participantes</h2>
      <div class="unidade">
        <div><strong>Praça da Matriz</strong><div class="cinza pequeno">Centro</div></div>
        <span class="pequeno">8h às 14h</span>
      </div>
      <div class="unidade">
        <div><strong>Hemocentro Central</strong><div class="cinza pequeno">[ENDEREÇO]</div></div>
        <span class="pequeno">8h às 17h</span>
      </div>
    </div>

    <div class="card">
      <h2>Antes de doar</h2>
      <ul class="lista cinza">
        <li>Leve um documento oficial com foto</li>
        <li>Alimente-se e beba água</li>
        <li>Confira os requisitos no site do hemocentro</li>
      </ul>
    </div>
  </div>

  <form class="card lateral" method="post">
    <h2>Inscreva-se</h2>
    <label>Nome completo <input name="nome"></label>
    <label>E-mail <input name="email" type="email"></label>
    <label>Tipo sanguíneo
      <select name="tipo"><option>Não sei</option><option>A+</option><option>O-</option></select>
    </label>
    <label>Horário
      <select name="horario"><option>08:00</option><option>09:00</option></select>
    </label>
    <label class="check"><input type="checkbox" name="lembrete" checked> Quero receber lembretes por e-mail</label>
    <button class="btn">Confirmar inscrição</button>
  </form>

</div>

<?php include 'rodape.php'; ?>