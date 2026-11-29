<?php

return [
    'title' => 'Notificações',
    'none' => 'Você não tem notificações.',
    'unread' => '{1} 1 notificação não lida|[2,*] :count notificações não lidas',
    'mark_all_read' => 'Marcar todas como lidas',
    'greeting' => 'Olá, :name!',
    'open_booking' => 'Ver a reserva',
    'salutation' => 'Equipe HospedaPet',

    'requested' => [
        'subject' => 'Nova solicitação de reserva nº :number',
        'line' => ':pet_owner solicitou uma estadia em ":listing" de :starts_at a :ends_at. Você tem até 48 horas para responder.',
    ],
    'accepted' => [
        'subject' => 'Sua solicitação nº :number foi aceita',
        'line' => ':host aceitou a sua solicitação para ":listing". Pague em até 24 horas para garantir as vagas.',
    ],
    'declined' => [
        'subject' => 'Sua solicitação nº :number foi recusada',
        'line' => ':host recusou a sua solicitação para ":listing". Que tal buscar outra hospedagem?',
    ],
    'expired' => [
        'subject' => 'A reserva nº :number expirou',
        'line' => 'A reserva nº :number em ":listing" expirou porque o prazo terminou.',
    ],
    'confirmed' => [
        'subject' => 'Reserva nº :number confirmada',
        'pet_owner' => 'Pagamento confirmado! A estadia em ":listing" começa em :starts_at. O endereço completo está na reserva.',
        'host' => ':pet_owner pagou a reserva nº :number. A estadia começa em :starts_at.',
    ],
    'cancelled' => [
        'subject' => 'Reserva nº :number cancelada',
        'pet_owner' => 'A reserva nº :number em ":listing" foi cancelada. Você recebe :amount na carteira simulada.',
        'host' => 'A reserva nº :number em ":listing" foi cancelada. Você recebe :amount na carteira simulada.',
    ],
    'started' => [
        'subject' => 'A estadia da reserva nº :number começou',
        'line' => 'A estadia em ":listing" começou e vai até :ends_at.',
    ],
    'interruption_requested' => [
        'subject' => 'Pedido de interrupção da reserva nº :number',
        'line' => ':host pediu para interromper a estadia em ":listing". Veja o valor que você receberia e decida.',
    ],
    'interrupted' => [
        'subject' => 'Estadia da reserva nº :number interrompida',
        'line' => 'A estadia em ":listing" foi interrompida.',
    ],
    'completed' => [
        'subject' => 'A estadia da reserva nº :number terminou',
        'pet_owner' => 'A estadia em ":listing" terminou. Confirme que o seu pet voltou para casa em segurança para liberar o pagamento ao anfitrião.',
        'host' => 'A estadia da reserva nº :number terminou. O pagamento é liberado quando o tutor confirmar a devolução, ou em 3 dias.',
    ],
    'released' => [
        'subject' => 'Pagamento da reserva nº :number liberado',
        'pet_owner' => 'O pagamento da reserva nº :number foi liberado ao anfitrião.',
        'host' => 'O pagamento da reserva nº :number foi liberado e já está na sua carteira simulada.',
    ],
    'message' => [
        'subject' => 'Nova mensagem na reserva nº :number',
        'line' => 'Você recebeu uma nova mensagem na reserva nº :number.',
    ],
];
