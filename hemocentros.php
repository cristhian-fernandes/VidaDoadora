<?php
$titulo = 'VidaDoadora — Hemocentros';
$pagina = 'hemocentros';
include 'dados.php';
include 'funcoes.php';
include 'topo.php';
?>

<section class="hero">
  <h1>Hemocentros parceiros</h1>
  <p class="cinza">Todos os hemocentros passam por verificação antes de publicar campanhas na plataforma.</p>
</section>

<section>
  <div class="grid">
    <?php foreach ($hemocentros as $id => $hemo):
      $qtd = 0;
      foreach ($campanhas as $c) {
        if ($c['hemocentro'] == $id) $qtd++;
      }
    ?>
    <article class="card campanha">
      <span class="selo" style="margin:0;align-self:flex-start">✓ Hemocentro verificado</span>
      <h3><?= esc($hemo['nome']) ?></h3>
      <div class="cinza pequeno"><?= esc($hemo['cidade']) ?></div>
      <div class="pequeno"><?= $qtd ?> <?= $qtd == 1 ? 'campanha' : 'campanhas' ?></div>
      <a class="btn claro" href="index.php?cidade=<?= urlencode($hemo['cidade']) ?>">Ver campanhas</a>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<section>
  <div class="card">
    <h2>É um hemocentro?</h2>
    <p class="cinza">Cadastre a sua instituição para divulgar campanhas e receber inscrições. Conferimos o CNPJ, o CNES e o e-mail institucional antes de liberar a conta.</p>
    <a class="btn" href="cadastro-hemocentro.php">Cadastrar minha instituição</a>
  </div>
</section>

<?php include 'rodape.php'; ?>