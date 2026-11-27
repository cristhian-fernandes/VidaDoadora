<?php
$titulo = 'VidaDoadora — Início';
include 'topo.php';
?>

<section class="hero">
  <h1>Encontre uma campanha de doação de sangue perto de você</h1>
  <p class="cinza">Veja os eventos dos hemocentros, inscreva-se em poucos cliques e receba lembretes antes da data.</p>

  <form class="card busca">
    <label>Cidade <input placeholder="Ex.: Araraquara"></label>
    <label>Tipo sanguíneo
      <select><option>Todos</option><option>A+</option><option>O-</option></select>
    </label>
    <button class="btn">Buscar campanhas</button>
  </form>
</section>

<section>
  <h2>Campanhas em andamento</h2>
  <div class="grid">

    <article class="card campanha">
      <span class="tag">Aberta</span>
      <h3>Novembro Solidário</h3>
      <div class="cinza pequeno">Hemocentro Central</div>
      <div class="pequeno">29/11 · 8h às 14h<br>Praça da Matriz</div>
      <div class="barra"><span style="width:72%"></span></div>
      <div class="cinza pequeno">18 vagas restantes</div>
      <a class="btn" href="campanha.php">Inscrever-se</a>
    </article>

    <article class="card campanha">
      <span class="tag">Aberta</span>
      <h3>Doe no Fim de Ano</h3>
      <div class="cinza pequeno">Hemocentro Regional</div>
      <div class="pequeno">06/12 · 9h às 15h<br>Unidade móvel — Shopping</div>
      <div class="barra"><span style="width:40%"></span></div>
      <div class="cinza pequeno">45 vagas restantes</div>
      <a class="btn" href="campanha.php">Inscrever-se</a>
    </article>

    <article class="card campanha">
      <span class="tag">Em breve</span>
      <h3>Campanha Universitária</h3>
      <div class="cinza pequeno">Hemocentro Central</div>
      <div class="pequeno">13/12 · 8h às 12h<br>Campus — Ginásio</div>
      <div class="barra"><span style="width:10%"></span></div>
      <div class="cinza pequeno">90 vagas restantes</div>
      <a class="btn" href="campanha.php">Inscrever-se</a>
    </article>

  </div>
</section>

<section>
  <h2>Como funciona</h2>
  <div class="grid menor">
    <div class="card"><h3>1. Escolha</h3><p class="cinza">Filtre por cidade, data e unidade participante.</p></div>
    <div class="card"><h3>2. Inscreva-se</h3><p class="cinza">Reserve um horário com seus dados básicos.</p></div>
    <div class="card"><h3>3. Receba lembretes</h3><p class="cinza">Aviso por e-mail antes do dia da campanha.</p></div>
  </div>
</section>

<?php include 'rodape.php'; ?>