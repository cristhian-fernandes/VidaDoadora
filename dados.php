<?php
/* dados.php — dados de exemplo (por enquanto fixos, só para a interface funcionar).
   Quando o banco estiver pronto, estas listas viram consultas SQL:
     $hemocentros -> tb_hemocentros
     $campanhas   -> tb_campanhas + tb_loc_camps (unidades) + tb_horarios (horarios)
     'ocupadas'   -> quantidade de inscrições confirmadas naquele horário (tb_inscricoes) */

$tipos_sanguineos = ['Não sei', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

$hemocentros = [
  1 => ['nome' => 'Hemocentro Central',  'cidade' => 'Araraquara'],
  2 => ['nome' => 'Hemocentro Regional', 'cidade' => 'São Carlos'],
];

$campanhas = [
  1 => [
    'nome'       => 'Dezembro Solidário',
    'hemocentro' => 1,
    'data'       => '05/12/2026',
    'status'     => 'Aberta',
    'descricao'  => 'Mutirão de fim de ano para reforçar o estoque de sangue do hemocentro. Escolher um horário ajuda a organizar o atendimento e a evitar filas.',
    'unidades'   => [
      [
        'nome' => 'Praça da Matriz', 'endereco' => 'Centro', 'cidade' => 'Araraquara',
        'horarios' => [
          ['hora' => '08:00', 'vagas' => 10, 'ocupadas' => 10],
          ['hora' => '09:00', 'vagas' => 10, 'ocupadas' => 7],
          ['hora' => '10:00', 'vagas' => 10, 'ocupadas' => 4],
        ],
      ],
      [
        'nome' => 'Hemocentro Central', 'endereco' => '[ENDEREÇO]', 'cidade' => 'Araraquara',
        'horarios' => [
          ['hora' => '08:00', 'vagas' => 8, 'ocupadas' => 2],
          ['hora' => '09:00', 'vagas' => 8, 'ocupadas' => 5],
          ['hora' => '10:00', 'vagas' => 8, 'ocupadas' => 8],
          ['hora' => '11:00', 'vagas' => 8, 'ocupadas' => 1],
        ],
      ],
    ],
  ],
  2 => [
    'nome'       => 'Doe no Fim de Ano',
    'hemocentro' => 2,
    'data'       => '12/12/2026',
    'status'     => 'Aberta',
    'descricao'  => 'Unidade móvel no shopping, com atendimento ao longo da manhã. Leve um documento oficial com foto.',
    'unidades'   => [
      [
        'nome' => 'Unidade móvel — Shopping', 'endereco' => '[ENDEREÇO]', 'cidade' => 'São Carlos',
        'horarios' => [
          ['hora' => '09:00', 'vagas' => 12, 'ocupadas' => 6],
          ['hora' => '10:00', 'vagas' => 12, 'ocupadas' => 5],
          ['hora' => '11:00', 'vagas' => 12, 'ocupadas' => 3],
          ['hora' => '12:00', 'vagas' => 12, 'ocupadas' => 1],
        ],
      ],
    ],
  ],
  3 => [
    'nome'       => 'Campanha Universitária',
    'hemocentro' => 1,
    'data'       => '19/12/2026',
    'status'     => 'Em breve',
    'descricao'  => 'Campanha dentro do campus, aberta a estudantes, professores e funcionários. As inscrições abrem em breve.',
    'unidades'   => [
      [
        'nome' => 'Campus — Ginásio', 'endereco' => '[ENDEREÇO]', 'cidade' => 'Araraquara',
        'horarios' => [
          ['hora' => '08:00', 'vagas' => 30, 'ocupadas' => 0],
          ['hora' => '09:00', 'vagas' => 30, 'ocupadas' => 0],
          ['hora' => '10:00', 'vagas' => 30, 'ocupadas' => 0],
        ],
      ],
    ],
  ],
  
];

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