<?php
/* painel-editar.php — editar uma campanha do hemocentro (tb_campanhas + tb_loc_camps + tb_horarios).
   Só o responsável de um hemocentro APROVADO edita, e só campanhas PRÓPRIAS (rascunho ou publicada) que ainda
   não terminaram. Regras que protegem quem já se inscreveu:
     - as vagas de um horário não podem ficar abaixo do número de inscritos;
     - horário que já teve inscrição não é removido (a regra de chave estrangeira também impede);
     - mudar a data move todos os horários para o novo dia (mantendo as horas) e reagenda os lembretes pendentes;
     - cancelar a campanha cancela as inscrições confirmadas e apaga os lembretes pendentes.
   Salva tudo numa transação: ou grava a edição inteira, ou nada. */
include 'painel_base.php';
include 'topo.php';

// Lê um campo aninhado do formulário (ex.: loc[3][rua], vagas[12]). Sempre devolve texto.
function campo_em($grupo, $id, $nome = null) {
  $v = $_POST[$grupo][$id] ?? '';
  if ($nome !== null) {
    $v = is_array($v) ? ($v[$nome] ?? '') : '';
  }
  return is_string($v) ? trim($v) : '';
}

// Caixa marcada em um grupo (ex.: remover[12]).
function marcado($grupo, $id) {
  return is_array($_POST[$grupo] ?? null) && isset($_POST[$grupo][$id]);
}

function vagas_validas($texto) {
  return ctype_digit($texto) && (int) $texto >= 1 && (int) $texto <= 500;
}

$id    = (int) ($_GET['id'] ?? 0);
$erros = [];
$camp  = null;

// A campanha precisa ser deste hemocentro (o admin não edita: ele não pertence a um hemocentro).
if ($pode_criar && $id > 0) {
  $sql = executar($con, 'SELECT id_campanha, nome, descricao, data_inicio, data_fim, status, inscricoes_abrem_em
                          FROM tb_campanhas
                         WHERE id_campanha = ? AND id_hemocentro_fk = ?', [$id, $id_hemo]);
  $camp = linha($sql) ?: null;
}

$hoje     = date('Y-m-d');
$editavel = $camp && in_array($camp['status'], ['rascunho', 'publicada'], true) && $camp['data_fim'] >= $hoje;
$um_dia   = $camp && $camp['data_inicio'] === $camp['data_fim'];   // o painel só cria campanhas de um dia

$locais   = [];   // id_loc_camp => linha
$horarios = [];   // id_loc_camp => [id_horario => linha]
$ativos   = 0;    // inscrições que ocupam vaga (confirmadas + compareceu)

if ($editavel) {
  $sql = executar($con, 'SELECT id_loc_camp, `local`, rua, numero, bairro, cidade, uf
                          FROM tb_loc_camps WHERE id_campanha_fk = ? ORDER BY id_loc_camp', [$id]);
  foreach (linhas($sql) as $l) {
    $locais[(int) $l['id_loc_camp']] = $l;
  }

  // 'ocupadas' = inscrições que ocupam vaga; 'registros' = qualquer inscrição (até cancelada) ligada ao horário
  $sql = executar($con, "SELECT hr.id_horario, hr.id_loc_camp_fk, hr.data_hora, hr.num_vagas,
                               (SELECT COUNT(*) FROM tb_inscricoes i
                                 WHERE i.id_horario_fk = hr.id_horario
                                   AND i.status IN ('confirmada', 'compareceu')) AS ocupadas,
                               (SELECT COUNT(*) FROM tb_inscricoes i
                                 WHERE i.id_horario_fk = hr.id_horario) AS registros
                          FROM tb_horarios hr
                          JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                         WHERE l.id_campanha_fk = ?
                         ORDER BY hr.id_loc_camp_fk, hr.data_hora", [$id]);
  foreach (linhas($sql) as $h) {
    $horarios[(int) $h['id_loc_camp_fk']][(int) $h['id_horario']] = $h;
    $ativos += (int) $h['ocupadas'];
  }
}

// Situações que dá para escolher: rascunho pode virar publicada ou cancelada; publicada só pode ser cancelada.
$permitidos = ($camp && $camp['status'] === 'rascunho') ? ['rascunho', 'publicada', 'cancelada'] : ['publicada', 'cancelada'];
$rotulos    = ['rascunho' => 'Rascunho', 'publicada' => 'Publicada', 'cancelada' => 'Cancelada'];

/* ---------- Salvar (POST) ---------- */
if ($editavel && $_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!csrf_ok()) {
    $erros[] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
  } else {
    $nome       = campo('nome');
    $descricao  = campo('descricao');
    $novo_status = campo('situacao');

    if (mb_strlen($nome) < 3 || mb_strlen($nome) > 120) {
      $erros[] = 'Informe o nome da campanha (de 3 a 120 caracteres).';
    }
    if (mb_strlen($descricao) < 10) {
      $erros[] = 'Descreva a campanha em pelo menos 10 caracteres.';
    }
    if (!in_array($novo_status, $permitidos, true)) {
      $erros[] = 'Escolha uma situação válida.';
    }

    // data: só dá para mudar em campanha de um dia; a data antiga pode ficar (hoje ainda vale), a nova não pode ser passada
    $data_nova = $camp['data_inicio'];
    if ($um_dia) {
      $d = data_valida(campo('data'));
      if ($d === null) {
        $erros[] = 'Informe uma data válida para a campanha.';
      } elseif (date('Y-m-d', $d) !== $camp['data_inicio'] && $d < strtotime('today')) {
        $erros[] = 'A nova data da campanha não pode estar no passado.';
      } else {
        $data_nova = date('Y-m-d', $d);
      }
    }
    $ref = data_valida($data_nova);

    $abrem    = campo('abrem');
    $abrem_em = null;
    if ($abrem !== '') {
      $a = data_hora_valida($abrem);
      if ($a === null) {
        $erros[] = 'Data de abertura das inscrições inválida.';
      } elseif ($a >= strtotime('+1 day', $ref)) {
        $erros[] = 'As inscrições precisam abrir até o dia da campanha.';
      } else {
        $abrem_em = date('Y-m-d H:i:s', $a);
      }
    }

    // locais (mesmas regras do cadastro da campanha)
    $loc_novo = [];
    $n = 0;
    foreach ($locais as $idl => $l) {
      $n++;
      $p = count($locais) > 1 ? 'Local ' . $n . ': ' : '';
      $x = [
        'local'  => campo_em('loc', $idl, 'local'),
        'rua'    => campo_em('loc', $idl, 'rua'),
        'numero' => campo_em('loc', $idl, 'numero') ?: 's/n',
        'bairro' => campo_em('loc', $idl, 'bairro'),
        'cidade' => campo_em('loc', $idl, 'cidade'),
        'uf'     => strtoupper(campo_em('loc', $idl, 'uf')),
      ];
      if (mb_strlen($x['local']) < 3 || mb_strlen($x['local']) > 100) $erros[] = $p . 'Informe o nome do local (ex.: Praça da Matriz).';
      if ($x['rua'] === '' || mb_strlen($x['rua']) > 120)             $erros[] = $p . 'Informe a rua.';
      if (mb_strlen($x['numero']) > 10)                               $erros[] = $p . 'O número deve ter até 10 caracteres.';
      if ($x['bairro'] === '' || mb_strlen($x['bairro']) > 80)        $erros[] = $p . 'Informe o bairro.';
      if ($x['cidade'] === '' || mb_strlen($x['cidade']) > 80)        $erros[] = $p . 'Informe a cidade.';
      if (!preg_match('/^[A-Z]{2}$/', $x['uf']))                      $erros[] = $p . 'Informe a UF com 2 letras (ex.: SP).';
      $loc_novo[$idl] = $x;
    }

    // horários: mudar vagas, remover (só os que nunca tiveram inscrição) e adicionar
    $mudar_vagas = [];   // id_horario => novas vagas
    $remover     = [];   // id_horario
    $novos       = [];   // id_loc_camp => ['hh:mm', vagas]
    $total_restam = 0;
    foreach ($locais as $idl => $l) {
      $restam = 0;
      $horas  = [];
      foreach ($horarios[$idl] ?? [] as $idh => $h) {
        $hora = substr($h['data_hora'], 11, 5);

        if (marcado('remover', $idh)) {
          if ((int) $h['registros'] > 0) {
            $erros[] = "O horário $hora já tem inscrições registradas e não pode ser removido.";
            $restam++;
            $horas[] = $hora;
          } else {
            $remover[] = $idh;
          }
          continue;
        }

        $restam++;
        $horas[] = $hora;
        $v = campo_em('vagas', $idh);
        if (!vagas_validas($v)) {
          $erros[] = "Vagas do horário $hora: de 1 a 500.";
        } elseif ((int) $v < (int) $h['ocupadas']) {
          $erros[] = "O horário $hora já tem {$h['ocupadas']} inscritos, então as vagas não podem ser menos que isso.";
        } elseif ((int) $v !== (int) $h['num_vagas']) {
          $mudar_vagas[$idh] = (int) $v;
        }
      }

      $nh = campo_em('novo_hora', $idl);
      if ($um_dia && $nh !== '') {
        $t  = hora_valida($nh);
        $nv = campo_em('novo_vagas', $idl);
        if ($t === null) {
          $erros[] = 'Horário novo inválido.';
        } elseif (!vagas_validas($nv)) {
          $erros[] = 'Vagas do horário novo: de 1 a 500.';
        } elseif (in_array(hora_texto($t), $horas, true)) {
          $erros[] = 'Já existe um horário às ' . hora_texto($t) . ' nesse local.';
        } else {
          $novos[$idl] = [hora_texto($t), (int) $nv];
          $restam++;
        }
      }

      if ($restam > 48) {
        $erros[] = 'São horários demais (máximo 48 por local).';
      }
      $total_restam += $restam;
    }
    if ($locais && $total_restam < 1) {
      $erros[] = 'A campanha precisa ter pelo menos um horário.';
    }

    if (!$erros) {
      $mudou_data = $data_nova !== $camp['data_inicio'];
      $agora      = date('Y-m-d H:i:s');
      $ok         = mysqli_begin_transaction($con);
      $conflito   = '';   // preenchido quando alguém se inscreveu no meio tempo (não é erro do banco)

      // trava os horários que perdem vagas ou saem, e confere de novo (alguém pode ter se inscrito agora há pouco)
      if ($ok) {
        foreach ($mudar_vagas as $idh => $nv) {
          $trava = executar($con, 'SELECT num_vagas FROM tb_horarios WHERE id_horario = ? FOR UPDATE', [$idh]);
          coluna($trava);
          $conta = executar($con, "SELECT COUNT(*) FROM tb_inscricoes WHERE id_horario_fk = ? AND status IN ('confirmada', 'compareceu')", [$idh]);
          if (!$trava || !$conta) {
            $ok = false;
            break;
          }
          if ((int) coluna($conta) > $nv) {
            $conflito = 'Alguém acabou de se inscrever em um horário e as vagas ficariam abaixo do número de inscritos. Confira e salve de novo.';
            break;
          }
        }
      }
      if ($ok && $conflito === '') {
        foreach ($remover as $idh) {
          $trava = executar($con, 'SELECT num_vagas FROM tb_horarios WHERE id_horario = ? FOR UPDATE', [$idh]);
          coluna($trava);
          $conta = executar($con, 'SELECT COUNT(*) FROM tb_inscricoes WHERE id_horario_fk = ?', [$idh]);
          if (!$trava || !$conta) {
            $ok = false;
            break;
          }
          if ((int) coluna($conta) > 0) {
            $conflito = 'Alguém acabou de se inscrever em um horário que você queria remover. Confira e salve de novo.';
            break;
          }
        }
      }

      // Monta a lista de comandos (na ordem em que devem rodar) e executa até o primeiro que falhar.
      if ($ok && $conflito === '') {
        $comandos = [];

        // campanha (campanha de um dia: início e fim acompanham a data)
        $fim = $um_dia ? $data_nova : $camp['data_fim'];
        $comandos[] = ['UPDATE tb_campanhas
                           SET nome = ?, descricao = ?, data_inicio = ?, data_fim = ?, status = ?, inscricoes_abrem_em = ?
                         WHERE id_campanha = ? AND id_hemocentro_fk = ?',
                       [$nome, $descricao, $data_nova, $fim, $novo_status, $abrem_em, $id, $id_hemo]];

        // locais
        foreach ($loc_novo as $idl => $x) {
          $comandos[] = ['UPDATE tb_loc_camps SET `local` = ?, rua = ?, numero = ?, bairro = ?, cidade = ?, uf = ?
                           WHERE id_loc_camp = ? AND id_campanha_fk = ?',
                         [$x['local'], $x['rua'], $x['numero'], $x['bairro'], $x['cidade'], $x['uf'], $idl, $id]];
        }

        // horários: remover, mudar vagas, adicionar
        foreach ($remover as $idh) {
          $comandos[] = ['DELETE hr FROM tb_horarios hr
                            JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                           WHERE hr.id_horario = ? AND l.id_campanha_fk = ?', [$idh, $id]];
        }
        foreach ($mudar_vagas as $idh => $nv) {
          $comandos[] = ['UPDATE tb_horarios hr
                            JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                             SET hr.num_vagas = ?
                           WHERE hr.id_horario = ? AND l.id_campanha_fk = ?', [$nv, $idh, $id]];
        }
        if ($mudou_data) {
          // todos os horários vão para o novo dia, mantendo a hora de cada um
          $comandos[] = ["UPDATE tb_horarios hr
                            JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                             SET hr.data_hora = CONCAT(?, ' ', TIME(hr.data_hora))
                           WHERE l.id_campanha_fk = ?", [$data_nova, $id]];
        }
        foreach ($novos as $idl => $nv) {
          $comandos[] = ['INSERT INTO tb_horarios (id_loc_camp_fk, data_hora, num_vagas) VALUES (?, ?, ?)',
                         [$idl, $data_nova . ' ' . $nv[0] . ':00', $nv[1]]];
        }

        if ($novo_status === 'cancelada') {
          // campanha cancelada: libera as vagas e não manda mais lembrete
          $comandos[] = ["DELETE lb FROM tb_lembretes lb
                            JOIN tb_inscricoes i ON i.id_inscricao = lb.id_inscricao_fk
                            JOIN tb_horarios hr  ON hr.id_horario = i.id_horario_fk
                            JOIN tb_loc_camps l  ON l.id_loc_camp = hr.id_loc_camp_fk
                           WHERE l.id_campanha_fk = ? AND lb.status = 'pendente'", [$id]];
          $comandos[] = ["UPDATE tb_inscricoes i
                            JOIN tb_horarios hr ON hr.id_horario = i.id_horario_fk
                            JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                             SET i.status = 'cancelada'
                           WHERE l.id_campanha_fk = ? AND i.status = 'confirmada'", [$id]];
        } elseif ($mudou_data) {
          // lembretes pendentes seguem o novo dia: 1 dia antes do horário (ou agora, se esse ponto já passou)
          $comandos[] = ["UPDATE tb_lembretes lb
                            JOIN tb_inscricoes i ON i.id_inscricao = lb.id_inscricao_fk
                            JOIN tb_horarios hr  ON hr.id_horario = i.id_horario_fk
                            JOIN tb_loc_camps l  ON l.id_loc_camp = hr.id_loc_camp_fk
                             SET lb.enviar_em = GREATEST(CAST(? AS DATETIME), hr.data_hora - INTERVAL 1 DAY)
                           WHERE l.id_campanha_fk = ? AND lb.status = 'pendente' AND i.status = 'confirmada'", [$agora, $id]];
        }

        foreach ($comandos as $c) {
          if (!executar($con, $c[0], $c[1])) {
            $ok = false;
            break;
          }
        }
        if ($ok) {
          $ok = mysqli_commit($con);
        }
      }

      if ($ok && $conflito === '') {
        if ($novo_status === 'cancelada') {
          $_SESSION['aviso_painel'] = 'Campanha cancelada. As inscrições confirmadas foram canceladas.';
        } elseif ($camp['status'] === 'rascunho' && $novo_status === 'publicada') {
          $_SESSION['aviso_painel'] = 'Campanha atualizada e publicada. Ela já aparece no site.';
        } else {
          $_SESSION['aviso_painel'] = 'Campanha atualizada.';
        }
        header('Location: painel.php');
        exit;
      }

      mysqli_rollback($con);
      $erros[] = $conflito !== '' ? $conflito : 'Não foi possível salvar as alterações. Tente de novo.';
    }
  }
}

// Valor do campo: o que a pessoa digitou (se deu erro) ou o que está salvo.
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$val = function ($nome, $padrao) use ($post) {
  return $post ? antigo($nome) : esc((string) $padrao);
};
$val_loc = function ($idl, $nome, $padrao) use ($post) {
  return $post ? esc(campo_em('loc', $idl, $nome)) : esc((string) $padrao);
};

$titulo = 'VidaDoadora — Editar campanha';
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

  <?php menu_painel('campanhas'); ?>

  <main class="conteudo">
    <div class="cabecalho">
      <h1>Editar campanha</h1>
      <a class="btn claro" href="painel.php">Voltar às campanhas</a>
    </div>

    <?php if (!$camp): ?>
    <div class="erros" role="alert"><strong>Campanha não encontrada.</strong> Ela não existe ou você não tem permissão para editá-la.</div>

    <?php elseif (!$editavel): ?>
    <div class="erros" role="alert"><strong>Esta campanha não pode mais ser editada.</strong> Só é possível editar campanhas em rascunho ou publicadas que ainda não terminaram.</div>

    <?php else: ?>
    <form id="form-editar" class="card editar" method="post" action="painel-editar.php?id=<?= (int) $id ?>">
      <h2><?= esc($camp['nome']) ?></h2>

      <?php if ($erros): ?>
      <div class="erros" role="alert">
        <strong>Confira os campos:</strong>
        <ul><?php foreach ($erros as $e): ?><li><?= esc($e) ?></li><?php endforeach; ?></ul>
      </div>
      <?php endif; ?>

      <?php if ($ativos > 0): ?>
      <p class="aviso" role="status"><strong><?= $ativos ?> <?= $ativos === 1 ? 'inscrição ativa' : 'inscrições ativas' ?>.</strong> Se mudar a data ou o local, avise os inscritos: o site não envia esse aviso sozinho. Ao mudar a data, os lembretes pendentes são reagendados.</p>
      <?php endif; ?>

      <input type="hidden" name="csrf" value="<?= esc(csrf_token()) ?>">

      <label>Nome <input name="nome" value="<?= $val('nome', $camp['nome']) ?>" maxlength="120" required></label>
      <label>Descrição <textarea name="descricao" rows="4" required><?= $val('descricao', $camp['descricao']) ?></textarea></label>

      <?php if ($um_dia): ?>
      <label>Data <input name="data" type="date" value="<?= $val('data', $camp['data_inicio']) ?>" required></label>
      <?php else: ?>
      <p class="cinza pequeno">Campanha de vários dias (<?= esc(data_br($camp['data_inicio'])) ?> a <?= esc(data_br($camp['data_fim'])) ?>): as datas e a inclusão de horários não podem ser alteradas por aqui.</p>
      <?php endif; ?>

      <label>Inscrições abrem em (opcional)
        <input name="abrem" type="datetime-local" value="<?= $val('abrem', $camp['inscricoes_abrem_em'] ? date('Y-m-d\TH:i', strtotime($camp['inscricoes_abrem_em'])) : '') ?>">
      </label>

      <label>Situação
        <select name="situacao">
          <?php foreach ($permitidos as $st): ?>
          <option value="<?= esc($st) ?>"<?= ($post ? campo('situacao') : $camp['status']) === $st ? ' selected' : '' ?>><?= esc($rotulos[$st]) ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <?php $n = 0; foreach ($locais as $idl => $l): $n++; ?>
      <fieldset class="campos">
        <legend><?= count($locais) > 1 ? 'Local ' . $n . ' da coleta' : 'Local da coleta' ?></legend>
        <label>Nome do local <input name="loc[<?= $idl ?>][local]" value="<?= $val_loc($idl, 'local', $l['local']) ?>" maxlength="100" required></label>
        <label>Rua <input name="loc[<?= $idl ?>][rua]" value="<?= $val_loc($idl, 'rua', $l['rua']) ?>" maxlength="120" required></label>
        <label>Número <input name="loc[<?= $idl ?>][numero]" value="<?= $val_loc($idl, 'numero', $l['numero']) ?>" maxlength="10" placeholder="s/n"></label>
        <label>Bairro <input name="loc[<?= $idl ?>][bairro]" value="<?= $val_loc($idl, 'bairro', $l['bairro']) ?>" maxlength="80" required></label>
        <label>Cidade <input name="loc[<?= $idl ?>][cidade]" value="<?= $val_loc($idl, 'cidade', $l['cidade']) ?>" maxlength="80" required></label>
        <label>UF <input name="loc[<?= $idl ?>][uf]" value="<?= $val_loc($idl, 'uf', $l['uf']) ?>" maxlength="2" required></label>

        <div class="tabela">
          <table class="horarios">
            <tr><th>Horário</th><th>Vagas</th><th>Inscritos</th><th>Remover</th></tr>
            <?php foreach ($horarios[$idl] ?? [] as $idh => $h): ?>
            <tr>
              <td><?= esc(substr($h['data_hora'], 11, 5)) ?></td>
              <td><input name="vagas[<?= $idh ?>]" type="number" min="<?= max(1, (int) $h['ocupadas']) ?>" max="500" value="<?= $post ? esc(campo_em('vagas', $idh)) : (int) $h['num_vagas'] ?>" aria-label="Vagas do horário das <?= esc(substr($h['data_hora'], 11, 5)) ?>"></td>
              <td><?= (int) $h['ocupadas'] ?></td>
              <td>
                <?php if ((int) $h['registros'] > 0): ?>
                <span class="cinza pequeno">tem inscrições</span>
                <?php else: ?>
                <input type="checkbox" name="remover[<?= $idh ?>]" value="1"<?= $post && marcado('remover', $idh) ? ' checked' : '' ?> aria-label="Remover o horário das <?= esc(substr($h['data_hora'], 11, 5)) ?>">
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>

        <?php if ($um_dia): ?>
        <label>Adicionar horário (opcional) <input name="novo_hora[<?= $idl ?>]" type="time" value="<?= $post ? esc(campo_em('novo_hora', $idl)) : '' ?>"></label>
        <label>Vagas do novo horário <input name="novo_vagas[<?= $idl ?>]" type="number" min="1" max="500" value="<?= $post ? esc(campo_em('novo_vagas', $idl)) : '10' ?>"></label>
        <?php endif; ?>
      </fieldset>
      <?php endforeach; ?>

      <button class="btn">Salvar alterações</button>
    </form>

    <script>
      // cancelar a campanha cancela as inscrições: pede confirmação antes de enviar
      document.getElementById('form-editar').addEventListener('submit', function (e) {
        var s = this.elements['situacao'];
        if (s && s.value === 'cancelada' &&
            !confirm('Cancelar esta campanha? As inscrições confirmadas serão canceladas e os lembretes pendentes removidos. Isso não pode ser desfeito.')) {
          e.preventDefault();
        }
      });
    </script>
    <?php endif; ?>
  </main>

</div>

<?php include 'rodape.php'; ?>
</body>
</html>