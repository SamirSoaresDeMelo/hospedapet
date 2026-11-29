<?php

return [
    'title' => 'Reservas',
    'number' => 'Reserva nº :number',
    'none' => 'Você ainda não tem reservas.',
    'you_pet_owner' => 'Você é o tutor. Anfitrião: :name',
    'you_host' => 'Você é o anfitrião. Tutor: :name',
    'pets' => 'Pets',
    'system' => 'Sistema',
    'platform' => 'Plataforma',
    'back' => 'Voltar',
    'back_to_list' => 'Voltar para as reservas',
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
];
