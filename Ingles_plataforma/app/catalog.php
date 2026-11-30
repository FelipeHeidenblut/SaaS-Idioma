<?php
declare(strict_types=1);

return [
    'lessons' => [
        'safety-induction' => [
            'title' => 'Integração de segurança offshore',
            'english' => 'Safety Induction',
            'duration' => '12:10',
        ],
        'briefing-epis' => [
            'title' => 'Briefing de Segurança e EPIs na Plataforma',
            'english' => 'Safety Briefing and PPE',
            'duration' => '08:45',
        ],
        'permit-to-work' => [
            'title' => 'Permissão de trabalho (PTW)',
            'english' => 'Permit to Work',
            'duration' => '16:20',
        ],
        'toolbox-talk' => [
            'title' => 'Diálogo diário de segurança',
            'english' => 'Toolbox Talk',
            'duration' => '11:15',
        ],
        'muster-point' => [
            'title' => 'Pontos de encontro e evacuação',
            'english' => 'Muster Points and Evacuation',
            'duration' => '14:25',
        ],
        'drilling-rig' => [
            'title' => 'Componentes da sonda de perfuração',
            'english' => 'Drilling Rig Components',
            'duration' => '14:20',
        ],
        'drilling-fluid' => [
            'title' => 'Fluidos de perfuração e circulação',
            'english' => 'Drilling Fluids and Circulation',
            'duration' => '18:05',
        ],
        'well-control' => [
            'title' => 'Vocabulário de controle de poço',
            'english' => 'Well Control Vocabulary',
            'duration' => '21:30',
        ],
        'comunicacao-por-radio' => [
            'title' => 'Comunicação por rádio',
            'english' => 'Offshore Radio Phraseology',
            'duration' => '15:00',
            'description' => 'Pratique mensagens curtas, confirme informações e peça para repetir o que não ficou claro.',
            'example' => 'Could you repeat the last instruction?',
            'translation' => 'Você poderia repetir a última instrução?',
            'practice' => 'Diga a frase em voz alta. Em seguida, use a mesma estrutura para pedir que alguém repita o último número.',
        ],
        'passagem-de-turno' => [
            'title' => 'Passagem de turno',
            'english' => 'Shift handover',
            'duration' => '12:30',
            'description' => 'Resuma o que aconteceu, informe o que está pendente e indique o que a próxima equipe precisa acompanhar.',
            'example' => 'The pump repair is still pending.',
            'translation' => 'O reparo da bomba ainda está pendente.',
            'practice' => 'Pense em uma tarefa do seu turno. Diga em inglês qual é a tarefa e se ela está concluída ou pendente.',
        ],
        'relatorios-e-ocorrencias' => [
            'title' => 'Relatórios e ocorrências',
            'english' => 'Reports and incidents',
            'duration' => '19:10',
            'description' => 'Descreva o que aconteceu, em que momento e qual é o status da situação, em inglês.',
            'example' => 'The alarm sounded at 9:15 near the workshop.',
            'translation' => 'O alarme soou às 9h15 perto da oficina.',
            'practice' => 'Reescreva a frase em inglês com um horário e um local diferentes.',
        ],
        'first-boarding' => [
            'title' => 'Documentos e chegada à plataforma',
            'english' => 'Offshore Check-in',
            'duration' => '10:15',
        ],
        'cabin-routine' => [
            'title' => 'Rotina a bordo e áreas de convivência',
            'english' => 'Life Onboard',
            'duration' => '13:40',
        ],
        'contract-terms' => [
            'title' => 'Termos contratuais em serviços offshore',
            'english' => 'Offshore Contract Terms',
            'duration' => '16:45',
        ],
        'supplier-negotiation' => [
            'title' => 'Negociação com fornecedores',
            'english' => 'Supplier Negotiation',
            'duration' => '21:00',
        ],
        'operations-review' => [
            'title' => 'Revisão de desempenho operacional',
            'english' => 'Operations Review',
            'duration' => '17:10',
        ],
    ],
    'tracks' => [
        'basico' => [
            'level' => 'Básico',
            'focus' => 'Offshore & Embarque',
            'title' => 'Offshore & Embarque',
            'modules' => [
                'Primeiro Embarque' => ['first-boarding', 'cabin-routine'],
                'Rotina Offshore' => ['comunicacao-por-radio', 'passagem-de-turno', 'relatorios-e-ocorrencias'],
            ],
        ],
        'intermediario' => [
            'level' => 'Intermediário',
            'focus' => 'Operações & Engenharia',
            'title' => 'Operações & Engenharia Offshore',
            'modules' => [
                'Segurança & HSE' => ['safety-induction', 'briefing-epis', 'permit-to-work', 'toolbox-talk', 'muster-point'],
                'Perfuração & Sondas' => ['drilling-rig', 'drilling-fluid', 'well-control'],
                'Comunicação via Rádio' => ['comunicacao-por-radio', 'passagem-de-turno', 'relatorios-e-ocorrencias'],
            ],
        ],
        'avancado' => [
            'level' => 'Avançado',
            'focus' => 'Corporativo & Negociações',
            'title' => 'Corporativo & Negociações',
            'modules' => [
                'Contratos & Negociação' => ['contract-terms', 'supplier-negotiation'],
                'Relatórios & Reuniões' => ['operations-review', 'relatorios-e-ocorrencias'],
            ],
        ],
    ],
    'terms' => [
        'PPE' => 'Personal Protective Equipment — equipamento de proteção individual (EPI).',
        'PTW' => 'Permit to Work — permissão de trabalho.',
        'Muster point' => 'Ponto de encontro em caso de emergência.',
        'Drilling rig' => 'Sonda de perfuração.',
        'Shift handover' => 'Passagem de turno.',
        'Say again' => 'Pedido para repetir a última mensagem pelo rádio.',
    ],
];
