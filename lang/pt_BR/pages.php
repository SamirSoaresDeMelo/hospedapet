<?php

/*
 * Institutional pages of the footer. Values such as :fee and :response_hours come from
 * config/hospedapet.php (App\Support\PolicyText), so the texts follow the rules of the system.
 */
return [
    'help' => [
        'title' => 'Central de Ajuda',
        'intro' => 'Respostas rápidas para as dúvidas mais comuns de tutores e anfitriões. Não achou o que procurava? Fale com a gente pelo formulário de problemas.',
        'still_need_help' => 'Ainda precisa de ajuda?',
        'report' => 'Reportar um problema',
        'sections' => [
            [
                'title' => 'Para tutores',
                'questions' => [
                    ['Como encontro um anfitrião?', 'Use a barra de busca no topo do site: escolha a cidade, as datas e o tipo de pet. Nos resultados, filtre por preço, porte, bairro e ração oferecida, e ordene como preferir.'],
                    ['Como funciona a reserva?', 'Você envia uma solicitação com as datas, os pets, a ração e os remédios de cada um. O anfitrião tem até :response_hours horas para aceitar ou recusar. Depois do aceite, você tem até :payment_hours horas para pagar, e as vagas só ficam garantidas no pagamento.'],
                    ['Quanto custa?', 'O valor é a diária de cada pet, conforme a espécie e o porte, mais a ração do anfitrião para os pets que a usarem. Todo preço que você vê já inclui a taxa de serviço de :fee%.'],
                    ['Posso levar a ração e os remédios do meu pet?', 'Sim. Para cada pet, você escolhe entre a ração do anfitrião, quando ele oferece uma para aquele tipo de pet, e a sua. O anfitrião não fornece remédios: você os entrega e registra na solicitação como devem ser dados.'],
                    ['Quando o anfitrião recebe o pagamento?', 'Só depois que a estadia termina e você confirma no painel que o pet voltou bem. Se você não confirmar, o pagamento é liberado sozinho :release_hours horas após o fim da estadia.'],
                    ['Como avalio a hospedagem?', 'Depois que a estadia termina, aparece no painel a opção de avaliar, com uma nota de 1 a 5 e um comentário. A avaliação compõe a reputação do anúncio e do anfitrião.'],
                ],
            ],
            [
                'title' => 'Para anfitriões',
                'questions' => [
                    ['Como anuncio meu espaço?', 'Clique em "Torne-se um anfitrião" e preencha o anúncio por etapas: dados e fotos, endereço, vagas e pets aceitos, valores e disponibilidade. Quando tudo estiver completo, é só publicar.'],
                    ['Quantos pets posso receber?', 'Você define o número de vagas. O sistema nunca deixa que as reservas confirmadas passem desse número ao mesmo tempo, em nenhum momento do período.'],
                    ['Como bloqueio datas?', 'Na etapa Disponibilidade do anúncio, marque os períodos em que você não pode receber pets. Eles saem da busca e não aceitam reservas.'],
                    ['Quem vê meu endereço?', 'Ninguém, até a reserva ser paga. A busca e a página do anúncio mostram apenas o bairro e a cidade; o endereço completo aparece só para o tutor com reserva confirmada.'],
                ],
            ],
            [
                'title' => 'Conta e segurança',
                'questions' => [
                    ['Preciso de uma conta para cada papel?', 'Não. A mesma conta serve para hospedar e para reservar. Você só não pode reservar o próprio anúncio.'],
                    ['Esqueci minha senha. E agora?', 'Na tela de entrada, clique em "Esqueci a senha" e informe seu e-mail. Você recebe um link para criar uma nova.'],
                    ['Como excluo minha conta?', 'No seu perfil, em "Excluir a conta". Os seus dados pessoais são apagados; as reservas e avaliações ficam no histórico, sem o seu nome.'],
                ],
            ],
        ],
    ],

    'cancellation' => [
        'title' => 'Opções de cancelamento',
        'intro' => 'As regras abaixo valem para todas as reservas do HospedaPet e são aplicadas automaticamente pelo sistema. Os valores são calculados sobre o preço pago pelo tutor, que já inclui a taxa de serviço de :fee%.',
        'before_payment_title' => 'Antes do pagamento',
        'before_payment' => [
            'O tutor pode desistir de uma solicitação enviada ou aceita a qualquer momento, sem custo: nada foi pago ainda.',
            'O anfitrião pode recusar uma solicitação. Sem resposta em :response_hours horas, ou ao chegar a data de entrada, a solicitação expira.',
            'Uma reserva aceita expira se não for paga em :payment_hours horas, ou até a data de entrada, o que vier primeiro.',
        ],
        'after_payment_title' => 'Depois do pagamento, antes da entrada',
        'table' => [
            'who' => 'Quem cancela',
            'when' => 'Quando',
            'refund' => 'O que acontece',
        ],
        'rows' => [
            ['Anfitrião', 'A qualquer momento antes da entrada', 'O tutor recebe 100% do valor pago.'],
            ['Tutor', 'Com :full_refund_hours horas ou mais de antecedência', 'O tutor recebe 100% do valor pago.'],
            ['Tutor', 'Com menos de :full_refund_hours horas de antecedência', 'O tutor recebe :late_refund_percent% do valor pago, e o anfitrião recebe :late_refund_percent% do valor das diárias e da ração.'],
        ],
        'during_title' => 'Durante a estadia',
        'during' => [
            '**Interrupção pelo tutor:** o tutor pode encerrar a estadia a qualquer momento, com efeito imediato. Não há reembolso, e o anfitrião recebe o valor integral das diárias e da ração.',
            '**Interrupção pelo anfitrião:** o anfitrião pode pedir a interrupção, informando o motivo, e ela só acontece se o tutor aceitar. O tutor recebe de volta a parte da estadia que não foi cumprida e mais :penalty_percent% da parte cumprida, como multa pela quebra do combinado. O anfitrião recebe o restante da parte cumprida.',
            'As partes cumprida e restante são contadas em minutos, entre a entrada, o momento da interrupção e a saída.',
        ],
        'release_title' => 'Liberação do pagamento',
        'release' => 'Depois que a estadia termina ou é interrompida, o tutor confirma no painel que o pet voltou bem, e o pagamento é liberado ao anfitrião. Sem confirmação em :release_hours horas, a liberação é automática.',
    ],

    'host_resources' => [
        'title' => 'Recursos para anfitriões',
        'intro' => 'Tudo o que você precisa saber para receber pets em casa pelo HospedaPet, do primeiro anúncio ao pagamento.',
        'cta' => 'Criar meu anúncio',
        'sections' => [
            [
                'title' => 'Um bom anúncio',
                'items' => [
                    'Use de 1 a :max_photos fotos claras do espaço onde os pets ficam: quintal, área coberta, cantinho de dormir. A primeira foto é a capa.',
                    'Na descrição, conte a rotina: passeios, quem fica em casa, se há outros animais e o que o espaço tem de especial.',
                    'Defina uma diária para cada espécie e porte que você aceita. O tutor vê o valor com a taxa de serviço de :fee%; você recebe o valor que informou.',
                    'Se oferecer ração, informe a marca e o valor por dia para cada tipo de pet. Cada tipo pode ter a sua.',
                ],
            ],
            [
                'title' => 'Solicitações e agenda',
                'items' => [
                    'Responda às solicitações em até :response_hours horas; depois disso elas expiram.',
                    'Mantenha a disponibilidade em dia: períodos marcados como indisponíveis saem da busca.',
                    'Para proteger quem já reservou, não é possível reduzir as vagas, remover um tipo de pet ou bloquear datas que afetem reservas confirmadas.',
                ],
            ],
            [
                'title' => 'Durante a estadia',
                'items' => [
                    'Use as mensagens da reserva para combinar a entrega e enviar notícias e fotos ao tutor.',
                    'Siga as instruções de remédios registradas pelo tutor; você não precisa fornecê-los.',
                    'Se o tutor pediu petshop, os dados e a forma de pagamento estão na reserva. Nenhum valor de petshop passa pelo HospedaPet.',
                ],
            ],
            [
                'title' => 'Recebimentos',
                'items' => [
                    'O valor da reserva fica retido até o fim da estadia e é liberado quando o tutor confirma a devolução do pet, ou automaticamente após :release_hours horas.',
                    'Acompanhe tudo na sua carteira: valores retidos, liberados e o histórico de lançamentos.',
                    'Veja as regras de cancelamento e interrupção para saber quanto você recebe em cada caso.',
                ],
            ],
        ],
    ],

    'founders' => [
        'title' => 'Dos nossos fundadores',
        'letter' => [
            'O HospedaPet nasceu de uma pergunta simples: com quem deixar o nosso pet quando precisamos viajar? Hotéis e creches resolvem parte do problema, mas costumam ser impessoais, caros ou longe de casa.',
            'Acreditamos que o melhor lugar para um pet, depois da própria casa, é outra casa: com rotina, carinho e alguém por perto o dia todo. Para isso funcionar, faltava uma camada de confiança, com perfis, avaliações, regras claras e conversa direta entre tutor e anfitrião.',
            'Foi isso que construímos. Cada regra do HospedaPet, do cálculo das diárias ao reembolso de um cancelamento, foi pensada para que os dois lados saibam exatamente o que esperar.',
            'Obrigado por fazer parte desta história.',
        ],
        'signature' => 'Equipe LifeTech, fundadores do HospedaPet',
        'team_title' => 'Quem faz o HospedaPet',
        'team' => [
            ['name' => 'Henrique Cardoso de Souza', 'role' => 'Gerente do projeto e líder técnico', 'bio' => 'Coordena o planejamento, a arquitetura e as entregas, e responde pela visão técnica da plataforma.'],
            ['name' => 'Samir Soares de Melo', 'role' => 'Desenvolvimento back-end', 'bio' => 'Cuida das regras que fazem o HospedaPet funcionar: reservas, vagas, valores e liberação dos pagamentos.'],
            ['name' => 'Pedro Lucas Barbosa Fernandes', 'role' => 'Desenvolvimento front-end e UX', 'bio' => 'Desenha e constrói as telas, para que buscar, anunciar e reservar seja simples em qualquer dispositivo.'],
        ],
    ],

    'company' => [
        'title' => 'Informações da empresa',
        'intro' => 'O HospedaPet é um marketplace de hospedagem domiciliar para animais de estimação: conecta tutores que precisam de alguém de confiança a anfitriões que recebem pets em suas casas.',
        'details_title' => 'Dados da empresa',
        'details' => [
            'Nome' => 'HospedaPet',
            'Desenvolvido por' => 'LifeTech',
            'CNPJ' => 'Em constituição',
            'Sede' => 'Montes Claros, MG, Brasil',
            'Fundação' => '2026',
            'Contato' => 'contato@hospedapet.com.br',
        ],
        'mission_title' => 'Missão',
        'mission' => 'Aproximar o cuidado com os pets do ambiente familiar, com segurança e transparência para tutores e anfitriões.',
        'values_title' => 'No que acreditamos',
        'values' => [
            ['Confiança', 'Perfis, avaliações após cada estadia e conversa direta entre as partes.'],
            ['Transparência', 'Todo preço exibido ao tutor já inclui a taxa de serviço de :fee%, e as regras de cancelamento valem para todos.'],
            ['Privacidade', 'O endereço do anfitrião só aparece para quem tem reserva confirmada, e os dados pessoais seguem a LGPD.'],
            ['Cuidado', 'Rotina, ração e remédios de cada pet registrados na reserva, para que nada se perca.'],
        ],
        'founders_link' => 'Conheça os fundadores',
    ],

    'report' => [
        'title' => 'Reporte um problema',
        'intro' => 'Encontrou um erro ou algo não funcionou como esperado? Conte para a gente: cada relato é lido pela equipe.',
        'category' => 'Tipo de problema',
        'choose' => 'Escolha o tipo',
        'categories' => [
            'site' => 'Erro no site',
            'booking' => 'Reserva',
            'payment' => 'Pagamento ou carteira',
            'listing' => 'Anúncio',
            'account' => 'Conta e acesso',
            'other' => 'Outro',
        ],
        'page' => 'Página onde aconteceu (opcional)',
        'page_placeholder' => 'Ex.: https://hospedapet.com.br/bookings',
        'feedback' => 'O que aconteceu?',
        'feedback_placeholder' => 'Ex.: Ao escolher as datas da reserva, o valor não apareceu no resumo.',
        'email' => 'E-mail para resposta (opcional)',
        'email_placeholder' => 'Ex.: seuemail@email.com',
        'send' => 'Enviar relato',
        'sent' => 'Recebemos o seu relato. Obrigado por ajudar a melhorar o HospedaPet!',
    ],
];
