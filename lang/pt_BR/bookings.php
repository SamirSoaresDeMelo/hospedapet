<?php

return [
    'number' => 'Reserva nº :number',
    'lists' => [
        'pet_owner' => [
            'title' => 'Minhas solicitações',
            'intro' => 'Reservas que você pediu como tutor, para hospedar os seus pets.',
            'empty' => 'Você ainda não pediu nenhuma hospedagem.',
        ],
        'host' => [
            'title' => 'Reservas recebidas',
            'intro' => 'Pedidos de tutores para os seus anúncios. Aqui você gerencia as reservas como anfitrião.',
            'empty' => 'Você ainda não recebeu reservas nos seus anúncios.',
        ],
    ],
    'lists_label' => 'Tipo de reserva',
    'search_action' => 'Buscar hospedagem',
    'roles' => [
        'pet_owner' => 'Tutor',
        'host' => 'Anfitrião',
    ],
    'you' => 'você',
    'view_profile' => 'Ver perfil público',
    'acting_as' => [
        'pet_owner' => 'Você é o tutor desta reserva',
        'host' => 'Você é o anfitrião desta reserva',
    ],
    'context' => [
        'pet_owner' => 'Reserva que você pediu para os seus pets. Aqui você acompanha a hospedagem.',
        'host' => 'Reserva recebida no seu anúncio. Aqui você gerencia a hospedagem.',
    ],
    'participants' => 'Participantes',
    'details' => 'Hospedagem',
    'period' => 'Período',
    'your_actions' => 'O que você pode fazer',
    'to_answer' => 'Aguardando a sua resposta',
    'waiting_pet_owner' => 'Aguardando o tutor',
    'pets' => 'Pets',
    'system' => 'Sistema',
    'platform' => 'Plataforma',
    'back' => 'Voltar',
    'back_to' => [
        'pet_owner' => 'Voltar para minhas solicitações',
        'host' => 'Voltar para reservas recebidas',
    ],
    'history' => 'Histórico',
    'wallet' => 'Lançamentos na carteira simulada',

    'total' => 'Valor da reserva',
    'price' => 'Valor pago',
    'refund' => 'Tutor recebe',
    'payout' => 'Anfitrião recebe',
    'fee' => 'Plataforma fica com',
    'held_until_release' => 'O valor continua retido até a confirmação da devolução do pet.',

    'withdraw' => 'Desistir da reserva',
    'withdraw_help' => 'A reserva ainda não foi paga: a desistência não tem custo.',
    'confirm_withdraw' => 'Desistir desta reserva? Não é possível desfazer.',
    'cancel' => 'Cancelar a reserva',
    'interrupt' => 'Interromper a estadia',
    'request_interruption' => 'Solicitar interrupção',
    'request_reason' => 'Motivo da interrupção',
    'reason' => 'Motivo',
    'reason_optional' => 'Motivo (opcional)',
    'pending_interruption' => 'O anfitrião pediu a interrupção da estadia',
    'waiting_answer' => 'Aguardando a resposta do tutor. Sem aceite, a estadia segue normalmente.',
    'answer_help' => 'Sem o seu aceite, a estadia segue normalmente até o fim.',
    'see_amount' => 'Ver o valor e aceitar',
    'refuse' => 'Recusar',

    'confirm' => [
        'cancel' => [
            'title' => 'Confirmar cancelamento',
            'warning' => 'O reembolso depende de quem cancela e da antecedência: o tutor recebe metade quando cancela com menos de :hours horas. Não é possível desfazer.',
            'button' => 'Confirmar cancelamento',
        ],
        'interrupt' => [
            'title' => 'Confirmar interrupção',
            'warning' => 'A interrupção pelo tutor é imediata e não tem reembolso. Não é possível desfazer.',
            'button' => 'Interromper agora',
        ],
        'accept' => [
            'title' => 'Aceitar a interrupção',
            'warning' => 'Os valores são calculados no momento do aceite e mudam a cada minuto. Não é possível desfazer.',
            'button' => 'Aceitar interrupção',
        ],
    ],

    'done' => [
        'withdrawn' => 'Você desistiu da reserva.',
        'cancelled' => 'Reserva cancelada e valores lançados na carteira.',
        'interrupted' => 'Estadia interrompida.',
        'requested' => 'Pedido de interrupção enviado ao tutor.',
        'accepted' => 'Interrupção aceita.',
        'refused' => 'Pedido recusado. A estadia segue normalmente.',
    ],

    'history_notes' => [
        'by_pet_owner' => 'Interrompida pelo tutor',
        'requested' => 'Anfitrião pediu a interrupção: :reason',
        'accepted' => 'Tutor aceitou a interrupção pedida pelo anfitrião',
        'refused' => 'Tutor recusou o pedido de interrupção',
    ],

    'invalid_action' => 'Esta ação não é mais possível na situação atual da reserva.',
    'without_amounts' => 'Esta reserva não tem valores registrados.',

    'wallet_types' => [
        'hold' => 'Retenção',
        'refund' => 'Reembolso',
        'payout' => 'Repasse',
        'fee' => 'Taxa',
    ],

    'statuses' => [
        'requested' => 'Solicitada',
        'accepted' => 'Aceita',
        'confirmed' => 'Confirmada',
        'in_progress' => 'Em andamento',
        'completed' => 'Concluída',
        'interrupted' => 'Interrompida',
        'declined' => 'Recusada',
        'expired' => 'Expirada',
        'cancelled' => 'Cancelada',
    ],

    'request' => [
        'too_long' => 'A reserva pode ter no máximo :max diárias.',
        'pet_not_accepted' => 'Este anúncio não aceita a espécie e o porte de :name.',
        'food_not_compatible' => 'A ração do anfitrião não é compatível com :name: ele precisa levar a própria ração.',
    ],
];
