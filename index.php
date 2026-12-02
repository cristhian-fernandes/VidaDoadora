<?php
$titulo = 'VidaDoadora — Início';
include 'dados.php';
include 'funcoes.php';
include 'topo.php';

// Filtros (GET): ?cidade=Araraquara e/ou ?hemocentro=1 (vem da página Hemocentros)
$busca       = trim($_GET['cidade'] ?? '');
$id_hemo     = (int) ($_GET['hemocentro'] ?? 0);
$hemo_filtro = $hemocentros[$id_hemo] ?? null;
$lista = [];
foreach ($campanhas as $id => $c) {
  if (!campanha_em_andamento($c)) continue;                        // só campanhas que ainda não terminaram
  if ($hemo_filtro && $c['hemocentro'] != $id_hemo) continue;      // só as do hemocentro escolhido
  if ($busca == '') {
    $lista[$id] = $c;
    continue;
  }
  foreach ($c['unidades'] as $u) {
    if (stripos($u['cidade'], $busca) !== false) {
      $lista[$id] = $c;
      break;
    }
  }
}
?>

<section class="hero">
  <h1>Encontre uma campanha de doação de sangue perto de você</h1>
  <p class="cinza">Veja os eventos dos hemocentros, inscreva-se em poucos cliques e receba lembretes antes da data.</p>

  <form class="card busca" method="get" action="index.php">
    <label>Cidade <input name="cidade" value="<?= esc($busca) ?>" placeholder="Ex.: Araraquara"></label>
    <?php if ($hemo_filtro): ?><input type="hidden" name="hemocentro" value="<?= $id_hemo ?>"><?php endif; ?>
    <button class="btn">Buscar campanhas</button>
  </form>
</section>

<section>
  <h2><?php
    if ($hemo_filtro)    echo 'Campanhas de ' . esc($hemo_filtro['nome']);
    elseif ($busca == '') echo 'Campanhas em andamento';
    else                  echo 'Campanhas em ' . esc($busca);
  ?></h2>

  <?php if (empty($lista)): ?>
    <div class="card">
      <p>Nenhuma campanha encontrada.</p>
      <a class="btn claro" href="index.php">Ver todas as campanhas</a>
    </div>
  <?php else: ?>
  <div class="grid campanhas">

    <?php foreach ($lista as $id => $c):
      $hemo   = $hemocentros[$c['hemocentro']];
      $total  = vagas_total($c);
      $livres = vagas_livres($c);
      $ocupado = $total > 0 ? round(($total - $livres) / $total * 100) : 0;
      $primeira = $c['unidades'][0] ?? null;   // campanha ainda sem unidade cadastrada
      $outras = count($c['unidades']) - 1;
    ?>
    <article class="card campanha">
      <span class="tag"><?= esc($c['status']) ?></span>
      <h3><?= esc($c['nome']) ?></h3>
      <div class="cinza pequeno"><?= esc($hemo['nome']) ?> <span class="selo">✓ Verificado</span></div>
      <div class="pequeno">
        <?= esc(texto_periodo($c)) ?><?= $primeira ? ' · ' . esc($primeira['cidade']) : '' ?><br>
        <?php if ($primeira): ?><?= esc($primeira['nome']) ?><?= $outras > 0 ? ' e mais ' . $outras : '' ?><?php endif; ?>
      </div>
      <div class="barra"><span style="width:<?= $ocupado ?>%"></span></div>
      <div class="cinza pequeno"><?= texto_vagas($livres) ?></div>
      <a class="btn" href="campanha.php?id=<?= $id ?>"><?= $c['status'] == 'Aberta' ? 'Inscrever-se' : 'Ver detalhes' ?></a>
    </article>
    <?php endforeach; ?>

  </div>
  <?php endif; ?>
</section>

<?php /* fecha o container aqui para a faixa "Sobre nós" ocupar a largura toda; o rodape.php fecha o div sobre-fim */ ?>
</div>

<section class="sobre">
  <div class="sobre-conteudo">
    <div class="sobre-texto">
      <span class="sobre-etiqueta">Sobre nós</span>
      <h2>Conectamos quem quer doar a quem precisa</h2>
      <p class="sobre-lead">O VidaDoadora nasceu de uma dificuldade comum: quem quer doar sangue nem sempre sabe onde, quando ou como. As informações ficam espalhadas, os horários mudam e a dúvida acaba vencendo a vontade de ajudar.</p>
      <p class="cinza">Por isso reunimos as campanhas dos hemocentros em um só lugar. Você vê data, local e vagas, escolhe o horário que cabe na sua rotina e recebe um lembrete antes de ir. Uma doação pode ajudar a salvar até 4 vidas, e tudo começa com um primeiro passo simples.</p>

      <ul class="sobre-pilares">
        <li>
          <span class="sobre-icone"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg></span>
          <div><strong>Nossa missão</strong><span class="cinza">Facilitar o caminho até a doação e aproximar doadores e hemocentros.</span></div>
        </li>
        <li>
          <span class="sobre-icone"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg></span>
          <div><strong>Transparência</strong><span class="cinza">Só exibimos campanhas de hemocentros verificados, com data, local e vagas claros.</span></div>
        </li>
        <li>
          <span class="sobre-icone"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg></span>
          <div><strong>Cuidado com você</strong><span class="cinza">Lembretes e orientações para você chegar tranquilo e doar com segurança.</span></div>
        </li>
      </ul>

      <div class="sobre-botoes">
        <a class="btn" href="como-doar.php">Ver como doar</a>
        <a class="btn claro" href="cadastro-hemocentro.php">Sou um hemocentro</a>
      </div>
    </div>
  </div>
</section>

<div class="sobre-fim">

<?php include 'rodape.php'; ?>