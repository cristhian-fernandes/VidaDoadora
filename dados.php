<?php
/* dados.php — dados do site, lidos do banco.
   Relação das tabelas:
     tb_hemocentros 1 ──< tb_campanhas 1 ──< tb_loc_camps (unidades) 1 ──< tb_horarios
   Cada campanha pertence a UM hemocentro (tb_campanhas.id_hemocentro_fk). Só aparecem no site
   campanhas publicadas (ou encerradas) de hemocentros APROVADOS: é isso que o selo "Verificado" promete.
   'ocupadas' = inscrições confirmadas daquele horário (tb_inscricoes). */

include_once __DIR__ . '/conexao.php';   // cria $con (e as funções executar, linhas, linha, coluna)

date_default_timezone_set('America/Sao_Paulo');

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

$tipos_sanguineos = ['Não sei', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];


/* ---------- Hemocentros e campanhas (vêm do banco) ---------- */

// Hemocentros aprovados: [id => ['nome' => ..., 'cidade' => ..., 'uf' => ...]]
function carregar_hemocentros($con) {
  $lista = [];
  $linhas = linhas(executar($con, "SELECT id_hemocentro, razao_social, cidade, uf
                           FROM tb_hemocentros
                          WHERE status = 'aprovado'
                          ORDER BY razao_social"));
  foreach ($linhas as $l) {
    $lista[(int) $l['id_hemocentro']] = [
      'nome'   => $l['razao_social'],
      'cidade' => $l['cidade'],
      'uf'     => $l['uf'],
    ];
  }
  return $lista;
}

// "Aberta" / "Em breve" / "Encerrada" a partir do status da campanha e de inscricoes_abrem_em.
function rotulo_status($status, $abrem_em) {
  if ($status === 'encerrada') return 'Encerrada';
  if ($abrem_em !== null && strtotime($abrem_em) > time()) return 'Em breve';
  return 'Aberta';
}

// Campanhas com unidades e horários, no formato:
//   [id_campanha => ['nome', 'hemocentro' (id), 'data', 'data_fim', 'status', 'descricao',
//                    'unidades' => [['nome', 'endereco', 'cidade', 'uf',
//                                    'horarios' => [['id', 'hora', 'data', 'ordem', 'vagas', 'ocupadas']]]]]]
// Rascunhos e canceladas nunca saem daqui. São duas consultas (campanhas; depois locais + horários).
function carregar_campanhas($con) {
  $campanhas = [];

  $linhas = linhas(executar($con, "SELECT c.id_campanha, c.id_hemocentro_fk, c.nome, c.descricao,
                                c.data_inicio, c.data_fim, c.status, c.inscricoes_abrem_em
                           FROM tb_campanhas c
                           JOIN tb_hemocentros h ON h.id_hemocentro = c.id_hemocentro_fk
                          WHERE c.status IN ('publicada', 'encerrada')
                            AND h.status = 'aprovado'
                          ORDER BY c.data_inicio, c.id_campanha"));
  foreach ($linhas as $c) {
    $campanhas[(int) $c['id_campanha']] = [
      'nome'       => $c['nome'],
      'hemocentro' => (int) $c['id_hemocentro_fk'],
      'data'       => date('d/m/Y', strtotime($c['data_inicio'])),
      'data_fim'   => date('d/m/Y', strtotime($c['data_fim'])),
      'status'     => rotulo_status($c['status'], $c['inscricoes_abrem_em']),
      'descricao'  => $c['descricao'],
      'unidades'   => [],
    ];
  }
  if (!$campanhas) return [];

  $marcas = implode(',', array_fill(0, count($campanhas), '?'));
  $st = executar($con, "SELECT l.id_campanha_fk, l.id_loc_camp, l.`local`, l.rua, l.numero, l.bairro, l.cidade, l.uf,
                                  hr.id_horario, hr.data_hora, hr.num_vagas,
                                  (SELECT COUNT(*) FROM tb_inscricoes i
                                    WHERE i.id_horario_fk = hr.id_horario
                                      AND i.status IN ('confirmada', 'compareceu')) AS ocupadas
                             FROM tb_loc_camps l
                             LEFT JOIN tb_horarios hr ON hr.id_loc_camp_fk = l.id_loc_camp
                            WHERE l.id_campanha_fk IN ($marcas)
                            ORDER BY l.id_campanha_fk, l.id_loc_camp, hr.data_hora", array_keys($campanhas));
  $linhas = linhas($st);

  $posicao = [];   // id_loc_camp => posição da unidade dentro da campanha
  foreach ($linhas as $l) {
    $idc = (int) $l['id_campanha_fk'];
    $idl = (int) $l['id_loc_camp'];
    if (!isset($posicao[$idl])) {
      $campanhas[$idc]['unidades'][] = [
        'nome'     => $l['local'],
        'endereco' => $l['rua'] . ', ' . $l['numero'] . ' — ' . $l['bairro'],
        'cidade'   => $l['cidade'],
        'uf'       => $l['uf'],
        'horarios' => [],
      ];
      $posicao[$idl] = array_key_last($campanhas[$idc]['unidades']);
    }
    if ($l['id_horario'] !== null) {   // unidade ainda sem horários
      $quando = strtotime($l['data_hora']);
      $campanhas[$idc]['unidades'][$posicao[$idl]]['horarios'][] = [
        'id'       => (int) $l['id_horario'],
        'hora'     => date('H:i', $quando),
        'data'     => date('d/m/Y', $quando),
        'ordem'    => date('YmdHi', $quando),   // para ordenar por data e hora
        'vagas'    => (int) $l['num_vagas'],
        'ocupadas' => (int) $l['ocupadas'],
      ];
    }
  }
  return $campanhas;
}

$hemocentros = carregar_hemocentros($con);
$campanhas   = carregar_campanhas($con);   // as vagas ocupadas já vêm contadas de tb_inscricoes

// "05/12/2026" ou, se a campanha durar mais de um dia, "05/12/2026 a 07/12/2026".
function texto_periodo($camp) {
  return $camp['data'] === $camp['data_fim'] ? $camp['data'] : $camp['data'] . ' a ' . $camp['data_fim'];
}

// "09:00" ou, em campanha de vários dias, "06/12 09:00" (para não confundir os dias).
function rotulo_horario($camp, $h) {
  return $camp['data'] === $camp['data_fim'] ? $h['hora'] : substr($h['data'], 0, 5) . ' ' . $h['hora'];
}

// Soma das vagas de todos os horários da campanha.
function vagas_total($campanha) {
  $total = 0;
  foreach ($campanha['unidades'] as $unidade) {
    foreach ($unidade['horarios'] as $h) {
      $total += $h['vagas'];
    }
  }
  return $total;
}

// Vagas que ainda estão livres (vagas menos ocupadas).
function vagas_livres($campanha) {
  $livres = 0;
  foreach ($campanha['unidades'] as $unidade) {
    foreach ($unidade['horarios'] as $h) {
      $livres += $h['vagas'] - $h['ocupadas'];
    }
  }
  return $livres;
}

// "1 vaga restante" / "18 vagas restantes" / "Vagas esgotadas".
function texto_vagas($livres) {
  if ($livres <= 0) return 'Vagas esgotadas';
  return $livres == 1 ? '1 vaga restante' : $livres . ' vagas restantes';
}

// A campanha já terminou? (compara com a data final; no último dia ela ainda vale)
function campanha_ja_aconteceu($camp) {
  $p = explode('/', $camp['data_fim']);   // "dd/mm/aaaa" -> [dd, mm, aaaa]
  if (count($p) != 3 || !checkdate((int) $p[1], (int) $p[0], (int) $p[2])) return false;
  $data = mktime(0, 0, 0, (int) $p[1], (int) $p[0], (int) $p[2]);
  return $data < strtotime('today');
}

// Aparece na lista do site: "Aberta" ou "Em breve" e ainda não terminou.
function campanha_em_andamento($camp) {
  return in_array($camp['status'], ['Aberta', 'Em breve']) && !campanha_ja_aconteceu($camp);
}


/* ---------- Inscrições do doador (tb_inscricoes) ----------
   Só a inscrição 'confirmada' ocupa vaga: cancelar ou remarcar libera a vaga na hora.
   Inscrever, cancelar e remarcar rodam em transação e TRAVAM a linha do horário (FOR UPDATE),
   assim duas pessoas pegando a última vaga ao mesmo tempo não passam as duas. */

// Inscrições do usuário, no formato [id, status, criada_em, campanha, unidade, horario]
// ('unidade' e 'horario' são as posições dentro de $campanhas). Inscrição de campanha que
// saiu do ar (cancelada, hemocentro suspenso...) não entra na lista.
function inscricoes_do_usuario($con, $campanhas, $id_usuario) {
  $sql = executar($con, 'SELECT i.id_inscricao, i.status, i.criada_em, i.id_horario_fk, l.id_campanha_fk
                          FROM tb_inscricoes i
                          JOIN tb_horarios hr ON hr.id_horario = i.id_horario_fk
                          JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                         WHERE i.id_usuario_fk = ?
                         ORDER BY i.criada_em DESC, i.id_inscricao DESC', [$id_usuario]);

  $lista = [];
  foreach (linhas($sql) as $l) {
    $idc = (int) $l['id_campanha_fk'];
    foreach ($campanhas[$idc]['unidades'] ?? [] as $u => $unidade) {
      foreach ($unidade['horarios'] as $h => $horario) {
        if ($horario['id'] == (int) $l['id_horario_fk']) {
          $lista[] = [
            'id'        => (int) $l['id_inscricao'],
            'status'    => $l['status'],
            'criada_em' => $l['criada_em'],
            'campanha'  => $idc,
            'unidade'   => $u,
            'horario'   => $h,
          ];
        }
      }
    }
  }
  return $lista;
}

// Inscrição confirmada nesta campanha dentro da lista de inscricoes_do_usuario() (ou null).
function inscricao_confirmada_na_campanha($lista, $id_campanha) {
  foreach ($lista as $i) {
    if ($i['campanha'] == $id_campanha && $i['status'] == 'confirmada') return $i;
  }
  return null;
}

// O horário a que a inscrição se refere (ou null).
function horario_da_inscricao($campanhas, $i) {
  return $campanhas[$i['campanha']]['unidades'][$i['unidade']]['horarios'][$i['horario']] ?? null;
}

// Trava o horário e devolve [vagas, ocupadas]. Devolve null se o horário não existe e false se o banco deu erro.
// Chamar dentro de transação.
function travar_horario($con, $id_horario) {
  $sql = executar($con, 'SELECT num_vagas FROM tb_horarios WHERE id_horario = ? FOR UPDATE', [$id_horario]);
  if (!$sql) return false;
  $vagas = coluna($sql);
  if ($vagas === false) return null;

  $sql = executar($con, "SELECT COUNT(*) FROM tb_inscricoes WHERE id_horario_fk = ? AND status IN ('confirmada', 'compareceu')", [$id_horario]);
  if (!$sql) return false;
  return [(int) $vagas, (int) coluna($sql)];
}

// Inscreve o usuário no horário. $enviar_em = 'aaaa-mm-dd hh:mm:ss' do lembrete, ou null (sem lembrete).
// Devolve '' se deu certo, ou o texto do erro.
function inscrever($con, $id_usuario, $id_campanha, $id_horario, $enviar_em) {
  $erro_bd = 'Não foi possível registrar a inscrição. Tente de novo.';   // texto quando o banco falha
  if (!mysqli_begin_transaction($con)) return $erro_bd;

  $v = travar_horario($con, $id_horario);
  if ($v === false) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  if ($v === null) {
    mysqli_rollback($con);
    return 'Horário não encontrado.';
  }
  if ($v[1] >= $v[0]) {
    mysqli_rollback($con);
    return 'Este horário não tem mais vagas. Escolha outro.';
  }

  // uma inscrição confirmada por campanha
  $sql = executar($con, "SELECT COUNT(*)
                          FROM tb_inscricoes i
                          JOIN tb_horarios hr ON hr.id_horario = i.id_horario_fk
                          JOIN tb_loc_camps l ON l.id_loc_camp = hr.id_loc_camp_fk
                         WHERE i.id_usuario_fk = ? AND l.id_campanha_fk = ? AND i.status = 'confirmada'", [$id_usuario, $id_campanha]);
  if (!$sql) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  if ((int) coluna($sql) > 0) {
    mysqli_rollback($con);
    return 'Você já tem uma inscrição nesta campanha. Para trocar o horário, use Remarcar em Minhas inscrições.';
  }

  // (usuário, horário) é único: se ele já cancelou esse horário antes, reativa a mesma linha
  $sql = executar($con, 'SELECT id_inscricao, status FROM tb_inscricoes WHERE id_usuario_fk = ? AND id_horario_fk = ?', [$id_usuario, $id_horario]);
  if (!$sql) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  $antiga = linha($sql);

  if ($antiga && $antiga['status'] !== 'cancelada') {
    mysqli_rollback($con);
    return 'Você já tem um registro neste horário.';
  } elseif ($antiga) {
    $id_inscricao = (int) $antiga['id_inscricao'];
    $ok = executar($con, "UPDATE tb_inscricoes SET status = 'confirmada', criada_em = NOW() WHERE id_inscricao = ?", [$id_inscricao])
       && executar($con, "DELETE FROM tb_lembretes WHERE id_inscricao_fk = ? AND status = 'pendente'", [$id_inscricao]);
  } else {
    $ok = (bool) executar($con, "INSERT INTO tb_inscricoes (id_usuario_fk, id_horario_fk, status) VALUES (?, ?, 'confirmada')", [$id_usuario, $id_horario]);
    $id_inscricao = mysqli_insert_id($con);
  }

  if ($ok && $enviar_em !== null) {
    $ok = (bool) executar($con, "INSERT INTO tb_lembretes (id_inscricao_fk, canal, enviar_em, status) VALUES (?, 'email', ?, 'pendente')", [$id_inscricao, $enviar_em]);
  }

  if ($ok) {
    $ok = mysqli_commit($con);
  }
  if (!$ok) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  return '';
}

// Cancela uma inscrição confirmada DO usuário (o "AND id_usuario_fk" impede mexer na de outra pessoa).
// Devolve true se cancelou.
function cancelar_inscricao($con, $id_usuario, $id_inscricao) {
  if (!mysqli_begin_transaction($con)) return false;

  $up = executar($con, "UPDATE tb_inscricoes SET status = 'cancelada'
                        WHERE id_inscricao = ? AND id_usuario_fk = ? AND status = 'confirmada'", [$id_inscricao, $id_usuario]);
  if (!$up || mysqli_stmt_affected_rows($up) !== 1) {
    mysqli_rollback($con);
    return false;
  }
  if (!executar($con, "DELETE FROM tb_lembretes WHERE id_inscricao_fk = ? AND status = 'pendente'", [$id_inscricao])
      || !mysqli_commit($con)) {
    mysqli_rollback($con);
    return false;
  }
  return true;
}

// Troca o horário de uma inscrição confirmada DO usuário. Devolve '' se deu certo, ou o texto do erro.
function remarcar_inscricao($con, $id_usuario, $id_inscricao, $id_horario_novo, $enviar_em) {
  $erro_bd = 'Não foi possível remarcar. Tente de novo.';   // texto quando o banco falha
  if (!mysqli_begin_transaction($con)) return $erro_bd;

  $v = travar_horario($con, $id_horario_novo);
  if ($v === false) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  if ($v === null || $v[1] >= $v[0]) {
    mysqli_rollback($con);
    return 'Esse horário não tem mais vagas. Escolha outro.';
  }

  $sql = executar($con, "SELECT id_horario_fk FROM tb_inscricoes
                         WHERE id_inscricao = ? AND id_usuario_fk = ? AND status = 'confirmada' FOR UPDATE", [$id_inscricao, $id_usuario]);
  if (!$sql) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  $atual = coluna($sql);
  if ($atual === false) {
    mysqli_rollback($con);
    return 'Essa inscrição não está mais ativa.';
  }
  if ((int) $atual === $id_horario_novo) {
    mysqli_rollback($con);
    return 'Você já está inscrito nesse horário. Escolha outro.';
  }

  // se ele já cancelou o horário novo antes, essa linha antiga sai do caminho (a regra (usuário, horário) é única)
  // depois troca o horário e o lembrete pendente acompanha o novo horário
  $ok = executar($con, "DELETE FROM tb_inscricoes WHERE id_usuario_fk = ? AND id_horario_fk = ? AND status = 'cancelada'", [$id_usuario, $id_horario_novo])
     && executar($con, 'UPDATE tb_inscricoes SET id_horario_fk = ? WHERE id_inscricao = ?', [$id_horario_novo, $id_inscricao])
     && executar($con, "UPDATE tb_lembretes SET enviar_em = ? WHERE id_inscricao_fk = ? AND status = 'pendente'", [$enviar_em, $id_inscricao])
     && mysqli_commit($con);
  if (!$ok) {
    mysqli_rollback($con);
    return $erro_bd;
  }
  return '';
}

// Quando enviar o lembrete: 1 dia antes do horário (ou agora, se já passou desse ponto). 'aaaa-mm-dd hh:mm:ss'.
function quando_lembrar($horario) {
  $o      = $horario['ordem'];   // 'aaaammddhhmm'
  $inicio = mktime((int) substr($o, 8, 2), (int) substr($o, 10, 2), 0, (int) substr($o, 4, 2), (int) substr($o, 6, 2), (int) substr($o, 0, 4));
  $quando = strtotime('-1 day', $inicio);
  $agora  = time();
  return date('Y-m-d H:i:s', $quando < $agora ? $agora : $quando);
}