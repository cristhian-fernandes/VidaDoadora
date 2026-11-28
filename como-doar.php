<?php
/* como-doar.php — requisitos para doar sangue (interativo) + "Como funciona" da plataforma.
   Estilos em como-doar.css; comportamento em como-doar.js. */
$titulo = 'VidaDoadora — Como doar';
$pagina = 'como-doar';
include 'topo.php';
echo '<link rel="stylesheet" href="como-doar.css?v=' . filemtime(__DIR__ . '/como-doar.css') . '">';

function h($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function cd_icone($d) {
  return '<svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}
$gota = 'M12 2C12 2 5 10 5 15a7 7 0 0014 0c0-5-7-13-7-13z';

/* Cartões que viram: edite aqui os requisitos. */
$requisitos = [
  ['icone' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>',
   'num' => '16–69', 'rotulo' => 'anos', 'titulo' => 'Idade',
   'texto' => 'Menores de 18 anos precisam de autorização formal do responsável legal. A primeira doação deve acontecer até os 60 anos; entre 60 e 69, só quem já doou antes. Doadores regulares podem continuar depois dos 70, com avaliação médica.'],
  ['icone' => '<circle cx="12" cy="6" r="2.5"/><path d="M6 21l1.5-10h9L18 21z"/>',
   'num' => '50+', 'rotulo' => 'quilos', 'titulo' => 'Peso mínimo',
   'texto' => 'É preciso pesar pelo menos 50 kg. O volume coletado depende do seu peso, e o limite existe para proteger você.'],
  ['icone' => '<path d="M12 21s-8-5.5-8-11a4.5 4.5 0 018-2.8A4.5 4.5 0 0120 10c0 5.5-8 11-8 11z"/>',
   'num' => 'Bem', 'rotulo' => 'de saúde', 'titulo' => 'Saúde em dia',
   'texto' => 'Sem febre, gripe, resfriado, tosse ou infecção ativa. Com sintomas, adie: você só pode doar depois que eles sumirem por completo e o tratamento terminar.'],
  ['icone' => '<rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="11" r="2"/><path d="M6.5 16c.6-1.5 4.4-1.5 5 0M14 10h4M14 14h4"/>',
   'num' => '1', 'rotulo' => 'documento com foto', 'titulo' => 'Identificação',
   'texto' => 'Leve um documento oficial com foto e órgão expedidor, como RG ou CNH. Sem ele, a doação não é feita.'],
  ['icone' => '<path d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/>',
   'num' => '6 h', 'rotulo' => 'de sono', 'titulo' => 'Descanso',
   'texto' => 'Durma pelo menos 6 horas antes de doar. Evite treino intenso ou competição no mesmo dia e espere 24 horas depois da doação para voltar à academia.'],
  ['icone' => '<path d="M6 3v7a2 2 0 004 0V3M8 10v11M17 3c-2 2-3 4.5-3 8h3v10"/>',
   'num' => '3 h', 'rotulo' => 'sem gordura', 'titulo' => 'Alimentação',
   'texto' => 'Nunca vá em jejum e beba bastante água. Evite refeição gordurosa nas 3 horas antes (ela atrapalha os exames do sangue) e não tome álcool nas 12 horas anteriores.'],
];

/* Itens do checklist. */
$checklist = [
  'Tenho entre 16 e 69 anos (menores de 18 com autorização)',
  'Peso mais de 50 kg',
  'Estou bem de saúde: sem febre, gripe ou resfriado',
  'Dormi pelo menos 6 horas',
  'Comi bem, sem refeição gordurosa nas últimas 3 horas',
  'Não bebi álcool nas últimas 12 horas',
  'Estou com um documento oficial com foto',
];

/* Situações que adiam a doação (accordion). */
$adiar = [
  ['Gripe, resfriado ou febre', 'até melhorar',
   'Com febre, tosse, coriza ou infecção ativa, adie a doação. Você pode doar quando os sintomas tiverem desaparecido por completo e qualquer tratamento tiver terminado.'],
  ['Tatuagem, piercing e maquiagem definitiva', '7 dias a 4 meses',
   'Se o procedimento foi feito em estabelecimento regularizado, com alvará sanitário e normas de biossegurança, o prazo é de 7 dias. Quando não dá para avaliar a segurança do procedimento, o prazo é de 4 meses.'],
  ['Medicamentos', 'varia',
   'Antibióticos, antifúngicos, anti-inflamatórios, AAS (aspirina) e alguns outros remédios podem adiar a doação. Avise a equipe na entrevista e não suspenda nenhum medicamento por conta própria: em caso de dúvida, fale com o seu médico.'],
  ['Gravidez, pós-parto e amamentação', 'temporário',
   'Não é possível doar durante a gestação, nem no período de resguardo e de amamentação. O hemocentro informa os prazos exatos.'],
  ['Álcool, cigarro e exercício', 'algumas horas',
   'Álcool: nada nas 12 horas antes e nas 12 horas depois. Cigarro: evite 2 horas antes e 2 horas depois. Exercício intenso: evite no dia e espere 24 horas após doar para treinar.'],
];

/* "Como funciona" (antes na página inicial). */
$passos = [
  ['Escolha', 'Filtre por cidade, data e unidade participante.',
   '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>'],
  ['Inscreva-se', 'Reserve um horário com seus dados básicos.',
   '<rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 9h8M8 13h8M8 17h4"/>'],
  ['Receba lembretes', 'Aviso por e-mail antes do dia da campanha.',
   '<path d="M6 17V11a6 6 0 0112 0v6l2 2H4z"/><path d="M10 21a2 2 0 004 0"/>'],
];
?>
<script>document.documentElement.classList.add('js');</script>

<section class="cd-hero">
  <svg class="cd-flutua" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $gota ?>" fill="#B3122E"/></svg>
  <span class="tag">Guia rápido</span>
  <h1>Como doar sangue</h1>
  <p class="cinza">Os requisitos básicos em linguagem simples. Toque nos cartões, confira o seu checklist e descubra quando pode doar de novo.</p>
</section>

<nav class="cd-subnav" aria-label="Seções da página">
  <a href="#requisitos">Requisitos</a>
  <a href="#intervalo">Intervalo</a>
  <a href="#checklist">Checklist</a>
  <a href="#adiar">Quando adiar</a>
  <a href="#como-funciona">Como funciona</a>
</nav>

<!-- ============ REQUISITOS ============ -->
<section id="requisitos" class="cd-sec revelar">
  <div class="cd-cab">
    <div>
      <h2>Requisitos básicos</h2>
      <p class="cinza">Toque em um cartão para ver os detalhes.</p>
    </div>
    <button type="button" class="btn claro" data-virar-todos>Virar todos</button>
  </div>
  <div class="cd-cartoes">
    <?php foreach ($requisitos as $i => $r): ?>
    <div class="revelar" style="--i:<?= $i ?>">
      <button type="button" class="cd-flip" aria-pressed="false">
        <span class="cd-flip-in">
          <span class="cd-face cd-frente">
            <span class="cd-icone"><?= cd_icone($r['icone']) ?></span>
            <span class="cd-num"><?= h($r['num']) ?></span>
            <span class="cd-rotulo"><?= h($r['rotulo']) ?></span>
            <strong class="cd-titulo"><?= h($r['titulo']) ?></strong>
            <span class="cd-dica pequeno">Toque para ver detalhes</span>
          </span>
          <span class="cd-face cd-verso">
            <strong class="cd-titulo"><?= h($r['titulo']) ?></strong>
            <span><?= h($r['texto']) ?></span>
            <span class="cd-dica pequeno">Toque para voltar</span>
          </span>
        </span>
      </button>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ============ INTERVALO ============ -->
<section id="intervalo" class="cd-sec revelar">
  <h2>Quando posso doar de novo?</h2>
  <p class="cinza">Escolha uma opção e informe a data da sua última doação.</p>
  <div class="card cd-intervalo" data-intervalo>
    <div class="cd-seg" role="group" aria-label="Intervalo por tipo de doador">
      <button type="button" aria-pressed="true" data-dias="60" data-max="4">Homens</button>
      <button type="button" aria-pressed="false" data-dias="90" data-max="3">Mulheres</button>
    </div>

    <div class="cd-info">
      <div><span class="cd-grande" data-dias-out>60</span> <span class="cinza">dias entre doações</span></div>
      <div class="cd-gotas" aria-hidden="true">
        <?php for ($g = 0; $g < 4; $g++): ?><svg viewBox="0 0 24 24"><path d="<?= $gota ?>" fill="#B3122E"/></svg><?php endfor; ?>
      </div>
      <p class="cinza pequeno" style="margin:0">No máximo <strong data-max-out>4</strong> doações em 12 meses.</p>
    </div>

    <div class="cd-calc">
      <label>Data da última doação <input type="date" data-ultima></label>
      <p class="cd-resultado" data-resultado aria-live="polite">Informe a data para ver quando você poderá doar novamente.</p>
    </div>
  </div>
</section>

<!-- ============ CHECKLIST ============ -->
<section id="checklist" class="cd-sec revelar">
  <h2>Checklist do dia da doação</h2>
  <p class="cinza">Marque o que já está em ordem. Isso é só um lembrete: quem avalia se você pode doar é o hemocentro.</p>
  <div class="card" data-checklist>
    <div class="cd-prog-topo">
      <strong data-contagem>0 de <?= count($checklist) ?></strong>
      <span class="cinza pequeno" data-mensagem aria-live="polite">Marque o que já está em ordem.</span>
    </div>
    <div class="cd-prog" role="progressbar" aria-valuemin="0" aria-valuemax="<?= count($checklist) ?>" aria-valuenow="0" aria-label="Itens conferidos"><span></span></div>
    <div class="cd-itens">
      <?php foreach ($checklist as $item): ?>
      <label class="cd-item"><input type="checkbox"><span><?= h($item) ?></span></label>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ============ QUANDO ADIAR ============ -->
<section id="adiar" class="cd-sec revelar">
  <h2>Quando é melhor adiar</h2>
  <p class="cinza">Impedimentos temporários mais comuns. Outras situações, como cirurgias, vacinas e viagens, são avaliadas na entrevista.</p>
  <?php foreach ($adiar as $a): ?>
  <details class="cd-acc" name="adiar">
    <summary><span><?= h($a[0]) ?></span><span class="tag"><?= h($a[1]) ?></span></summary>
    <p class="cd-acc-corpo"><?= h($a[2]) ?></p>
  </details>
  <?php endforeach; ?>
</section>

<!-- ============ COMO FUNCIONA (movido da página inicial) ============ -->
<section id="como-funciona" class="cd-sec revelar">
  <h2>Como funciona a VidaDoadora</h2>
  <p class="cinza">Três passos, do primeiro clique ao dia da doação.</p>
  <div class="card cd-passos" data-passos>
    <div class="cd-trilha" role="tablist" aria-label="Passos">
      <i class="cd-linha" aria-hidden="true"><b></b></i>
      <?php foreach ($passos as $i => $p): ?>
      <button type="button" role="tab" id="passo-<?= $i + 1 ?>" aria-controls="painel-<?= $i + 1 ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>">
        <span><?= $i + 1 ?></span><?= h($p[0]) ?>
      </button>
      <?php endforeach; ?>
    </div>
    <?php foreach ($passos as $i => $p): ?>
    <div class="cd-painel" role="tabpanel" id="painel-<?= $i + 1 ?>" aria-labelledby="passo-<?= $i + 1 ?>" <?= $i === 0 ? '' : 'hidden' ?>>
      <span class="cd-icone"><?= cd_icone($p[2]) ?></span>
      <div>
        <h3><?= $i + 1 ?>. <?= h($p[0]) ?></h3>
        <p class="cinza" style="margin:0"><?= h($p[1]) ?></p>
      </div>
    </div>
    <?php endforeach; ?>
    <div class="cd-passos-nav">
      <button type="button" class="btn claro" data-ant>← Anterior</button>
      <button type="button" class="btn" data-prox>Próximo →</button>
    </div>
  </div>
</section>

<!-- ============ FECHAMENTO ============ -->
<section class="cd-sec revelar">
  <div class="card cd-cta">
    <h2>Pronto para doar?</h2>
    <p class="cinza">Veja as campanhas abertas e reserve o seu horário.</p>
    <div class="cd-cta-botoes">
      <a class="btn" href="index.php">Ver campanhas</a>
      <a class="btn claro" href="cadastro.php">Criar conta</a>
    </div>
  </div>
  <p class="cinza pequeno cd-aviso">Informações baseadas nas normas do Ministério da Saúde vigentes em novembro de 2026, que podem mudar. A avaliação final é sempre da equipe de saúde do hemocentro; a VidaDoadora não faz triagem clínica.</p>
</section>

<script src="como-doar.js?v=<?= filemtime(__DIR__ . '/como-doar.js') ?>"></script>
<?php include 'rodape.php'; ?>