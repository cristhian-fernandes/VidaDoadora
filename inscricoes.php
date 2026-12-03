<?php
/* inscricoes.php — Minhas inscrições: ver, remarcar e cancelar (tabela tb_inscricoes).
   Só para quem está logado: cada pessoa vê e mexe apenas nas PRÓPRIAS inscrições.
   Cancelar e remarcar liberam a vaga na hora (só inscrição confirmada ocupa vaga). */
include 'dados.php';
include 'funcoes.php';


if (empty($_SESSION['usuario'])) {
  header('Location: login.php?voltar=inscricoes.php');
  exit;
}
$id_usuario = (int) $_SESSION['usuario']['id'];

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $acao  = campo('acao');
  $aviso = '';

  // a inscrição precisa ser DESTE usuário (a lista só traz as dele)
  $insc = null;
  foreach (inscricoes_do_usuario($con, $campanhas, $id_usuario) as $i) {
    if ($i['id'] === (int) campo('inscricao')) $insc = $i;
  }

  if (!csrf_ok()) {
    $erros[] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
  } elseif ($insc === null || $insc['status'] != 'confirmada') {
    $erros[] = 'Essa inscrição não está mais ativa.';
  } elseif (campanha_ja_aconteceu($campanhas[$insc['campanha']])) {
    $erros[] = 'Essa campanha já aconteceu, então a inscrição não pode mais ser alterada.';
  } elseif ($acao === 'cancelar') {
    if (cancelar_inscricao($con, $id_usuario, $insc['id'])) {
      $aviso = 'Inscrição cancelada. A vaga foi liberada para outras pessoas.';
    } else {
      $erros[] = 'Essa inscrição não está mais ativa.';
    }
  } elseif ($acao === 'remarcar') {
    $camp   = $campanhas[$insc['campanha']];
    $partes = explode('-', campo('horario'));      // "unidade-horario", ex.: "0-2"
    $u      = $partes[0];
    $h      = $partes[1] ?? '';
    $novo   = $camp['unidades'][$u]['horarios'][$h] ?? null;

    if ($novo === null) {
      $erros[] = 'Escolha o novo horário.';
    } elseif ((int) $u === $insc['unidade'] && (int) $h === $insc['horario']) {
      $erros[] = 'Você já está inscrito nesse horário. Escolha outro.';
    } elseif ($novo['vagas'] - $novo['ocupadas'] <= 0) {
      $erros[] = 'Esse horário não tem mais vagas. Escolha outro.';
    } else {
      $erro = remarcar_inscricao($con, $id_usuario, $insc['id'], $novo['id'], quando_lembrar($novo));
      if ($erro !== '') {
        $erros[] = $erro;
      } else {
        $aviso = 'Horário alterado para ' . $novo['hora'] . '. A vaga anterior foi liberada.';
      }
    }
  } else {
    $erros[] = 'Ação inválida.';
  }

  if (!$erros) {
    // volta para a página (assim, atualizar não repete a ação) e mostra o aviso
    $_SESSION['aviso'] = $aviso;
    header('Location: inscricoes.php');
    exit;
  }
}

$aviso = $_SESSION['aviso'] ?? '';
unset($_SESSION['aviso']);

// separa as ativas das canceladas; as ativas ficam em ordem de data e horário
// (compareceu/faltou são marcados pelo hemocentro e aparecem no Histórico)
$ativas = [];
$canceladas = [];
$concluidas = [];
foreach (inscricoes_do_usuario($con, $campanhas, $id_usuario) as $i) {
  if ($i['status'] == 'confirmada') $ativas[] = $i;
  elseif ($i['status'] == 'cancelada') $canceladas[] = $i;
  else $concluidas[] = $i;   // compareceu ou faltou
}
$chave = function ($i) use ($campanhas) {
  return horario_da_inscricao($campanhas, $i)['ordem'];   // aaaammddhhmm
};
usort($ativas, fn($a, $b) => strcmp($chave($a), $chave($b)));

$titulo = 'VidaDoadora — Minhas inscrições';
$pagina = 'inscricoes';
$voltar = 'index.php';
include 'topo.php';
?>

<div class="minhas">
  <h1>Minhas inscrições</h1>
  <p class="cinza">Veja suas doações marcadas. Se não puder ir, cancele ou troque o horário: a vaga volta para outras pessoas.</p>

  <?php if ($aviso): ?>
  <div class="card sucesso" role="status"><p><?= esc($aviso) ?></p></div>
  <?php endif; ?>

  <?php if ($erros): ?>
  <div class="erros" role="alert">
    <strong>Não foi possível concluir:</strong>
    <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>

  <?php if (!$ativas && !$canceladas && !$concluidas): ?>

  <div class="card">
    <h2>Você ainda não tem inscrições</h2>
    <p class="cinza">Escolha uma campanha e um horário para marcar sua doação.</p>
    <a class="btn" href="index.php">Ver campanhas</a>
  </div>

  <?php endif; ?>

  <?php foreach ($ativas as $i):
    $c      = $campanhas[$i['campanha']];
    $hemo   = $hemocentros[$c['hemocentro']];
    $un     = $c['unidades'][$i['unidade']];
    $hor    = $un['horarios'][$i['horario']];
    $passou = campanha_ja_aconteceu($c);
  ?>
  <article class="card insc">
    <span class="tag"><?= $passou ? 'Campanha encerrada' : 'Confirmada' ?></span>
    <h3><?= esc($c['nome']) ?></h3>
    <div class="cinza pequeno"><?= esc($hemo['nome']) ?> <span class="selo">✓ Verificado</span></div>
    <ul class="resumo">
      <li><strong>Data e horário</strong><?= esc($hor['data']) ?> às <?= esc($hor['hora']) ?></li>
      <li><strong>Local</strong><?= esc($un['nome']) ?> — <?= esc($un['endereco']) ?>, <?= esc($un['cidade']) ?></li>
    </ul>

    <?php if (!$passou):
      // há algum outro horário com vaga nesta campanha?
      $tem_opcao = false;
      foreach ($c['unidades'] as $ui => $u2) {
        foreach ($u2['horarios'] as $hj => $h2) {
          $atual = ($ui == $i['unidade'] && $hj == $i['horario']);
          if (!$atual && $h2['vagas'] - $h2['ocupadas'] > 0) $tem_opcao = true;
        }
      }
    ?>
    <div class="acoes">

      <details class="acao">
        <summary class="btn claro">Remarcar horário</summary>
        <form class="acao-form" method="post" action="inscricoes.php">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="acao" value="remarcar">
          <input type="hidden" name="inscricao" value="<?= (int) $i['id'] ?>">

          <?php if (!$tem_opcao): ?>
          <p class="cinza">Não há outros horários com vaga nesta campanha no momento.</p>
          <?php else: ?>
          <fieldset>
            <legend>Escolha o novo horário</legend>
            <?php foreach ($c['unidades'] as $ui => $u2): ?>
            <div class="unidade-horarios">
              <strong><?= esc($u2['nome']) ?></strong> <span class="cinza pequeno"><?= esc($u2['cidade']) ?></span>
              <div class="horas">
                <?php foreach ($u2['horarios'] as $hj => $h2):
                  $livre = $h2['vagas'] - $h2['ocupadas'];
                  $atual = ($ui == $i['unidade'] && $hj == $i['horario']);
                  $bloq  = $atual || $livre <= 0;
                ?>
                <label class="hora">
                  <input type="radio" name="horario" value="<?= $ui . '-' . $hj ?>"<?= $bloq ? ' disabled' : ' required' ?>>
                  <span><?= esc(rotulo_horario($c, $h2)) ?><small><?= $atual ? 'Seu horário' : ($livre <= 0 ? 'Esgotado' : $livre . ($livre == 1 ? ' vaga' : ' vagas')) ?></small></span>
                </label>
                <?php endforeach; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </fieldset>
          <button class="btn">Confirmar novo horário</button>
          <?php endif; ?>
        </form>
      </details>

      <details class="acao">
        <summary class="btn claro">Cancelar inscrição</summary>
        <form class="acao-form" method="post" action="inscricoes.php">
          <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">
          <input type="hidden" name="acao" value="cancelar">
          <input type="hidden" name="inscricao" value="<?= (int) $i['id'] ?>">
          <p class="cinza">Ao cancelar, sua vaga volta para outras pessoas. Você pode se inscrever de novo depois, se ainda houver vagas.</p>
          <button class="btn">Sim, cancelar inscrição</button>
        </form>
      </details>

    </div>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>

  <?php if ($concluidas): ?>
  <h2>Histórico</h2>
  <?php foreach ($concluidas as $i):
    $c   = $campanhas[$i['campanha']];
    $un  = $c['unidades'][$i['unidade']];
    $hor = $un['horarios'][$i['horario']];
    $foi = $i['status'] == 'compareceu';
  ?>
  <article class="card insc">
    <span class="tag<?= $foi ? ' ok' : '' ?>"><?= $foi ? 'Doação realizada' : 'Não compareceu' ?></span>
    <h3><?= esc($c['nome']) ?></h3>
    <div class="cinza pequeno"><?= esc($hor['data']) ?> às <?= esc($hor['hora']) ?> · <?= esc($un['nome']) ?></div>
  </article>
  <?php endforeach; ?>
  <?php endif; ?>

  <?php if ($canceladas): ?>
  <h2>Canceladas</h2>
  <?php foreach ($canceladas as $i):
    $c   = $campanhas[$i['campanha']];
    $un  = $c['unidades'][$i['unidade']];
    $hor = $un['horarios'][$i['horario']];
  ?>
  <article class="card insc cancelada">
    <span class="tag">Cancelada</span>
    <h3><?= esc($c['nome']) ?></h3>
    <div class="cinza pequeno"><?= esc($hor['data']) ?> às <?= esc($hor['hora']) ?> · <?= esc($un['nome']) ?></div>
    <?php if (!campanha_ja_aconteceu($c) && $c['status'] == 'Aberta'): ?>
    <div class="acoes"><a class="btn claro" href="campanha.php?id=<?= (int) $i['campanha'] ?>">Inscrever-se de novo</a></div>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php endif; ?>
</div>

<?php include 'rodape.php'; ?>