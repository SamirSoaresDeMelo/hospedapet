<?php

/*
 * The terms of use and the privacy policy accepted at sign up (RF-04), as in
 * docs/v1.0 - Termos e Condições Gerais de Uso.pdf. A change here that users must
 * accept again needs a new version in config('hospedapet.consent_versions').
 *
 * Each clause has a title and blocks. A block is a numbered item (n, text, and
 * optionally strong or sub), a lettered list (list) or a table (head, rows).
 * Text between ** is shown in bold.
 */

return [
    'version' => 'Versão :version',
    'updated_at' => 'Última atualização em 29 de novembro de 2026',
    'contents' => 'Nesta página',
    'clause' => 'Cláusula :number',
    'terms_title' => 'Termos de uso',
    'privacy_title' => 'Política de privacidade',
    'definitions_title' => 'Definições',
    'definitions_intro' => 'Para os fins destes Termos e da Política de Privacidade, os termos abaixo têm o seguinte significado:',

    'terms_document' => 'Termos e Condições Gerais de Uso da Plataforma HospedaPet',
    'terms_intro' => [
        'Os presentes Termos e Condições Gerais de Uso da Plataforma HospedaPet (“Termo”) são firmados entre: (i) **VOCÊ**, pessoa física, maior de 18 (dezoito) anos, devidamente qualificada no cadastro da plataforma (“Usuário”); e (ii) **EQUIPE LIFETECH**, grupo responsável pelo desenvolvimento e pela operação da plataforma HospedaPet (“HospedaPet”).',
        'Usuário e HospedaPet são doravante designados, em conjunto, “Partes” e, individualmente, “Parte”.',
    ],

    'terms' => [
        [
            'title' => 'Declaração e adesão',
            'blocks' => [
                ['n' => '1.1.', 'strong' => true, 'text' => 'O Usuário declara que leu, entendeu e está de acordo com os termos e condições do presente Termo.'],
                ['n' => '1.2.', 'strong' => true, 'text' => 'O Usuário declara que leu, entendeu e está de acordo com a Política de Privacidade da HospedaPet, disponível na página “Privacidade” da plataforma.'],
                ['n' => '1.3.', 'strong' => true, 'text' => 'O Usuário declara-se ciente e concorda que a marcação da caixa de aceite no momento do cadastro equivale à sua assinatura e implica a adesão integral a este Termo e à Política de Privacidade, sem necessidade de qualquer outra formalidade.'],
                ['n' => '1.4.', 'strong' => true, 'text' => 'O Usuário declara que tem 18 (dezoito) anos ou mais e plena capacidade civil para aderir a este Termo e cumprir as obrigações nele previstas.'],
                ['n' => '1.5.', 'strong' => true, 'text' => 'Caso não concorde com qualquer disposição deste Termo, o Usuário não deve concluir o cadastro nem utilizar as funcionalidades da plataforma que exigem conta.'],
            ],
        ],
        [
            'title' => 'Objeto',
            'blocks' => [
                ['n' => '2.1.', 'text' => 'O presente Termo tem por objeto estabelecer as condições de uso da plataforma HospedaPet, que aproxima pessoas dispostas a hospedar cães e gatos na própria casa (“Anfitriões”) e pessoas que precisam desse serviço para os seus animais (“Tutores”).'],
                ['n' => '2.2.', 'text' => 'A HospedaPet atua exclusivamente como intermediária: disponibiliza os anúncios, registra as reservas, os pagamentos, as mensagens e as avaliações, mas **não é parte da hospedagem** e não presta, por si, os cuidados com os animais. A hospedagem é prestada pelo Anfitrião, sob sua responsabilidade, em sua residência.'],
                ['n' => '2.3.', 'text' => 'Os termos grafados com inicial maiúscula têm o significado atribuído nas Definições, ao final deste Termo, no singular ou no plural.'],
                ['n' => '2.4.', 'text' => '**Caráter acadêmico.** A HospedaPet é um projeto desenvolvido na disciplina de Gerência de Projetos de Software e não tem operação comercial. Os pagamentos, reembolsos, repasses e saldos exibidos na plataforma são simulados: **nenhum valor real é cobrado, pago ou transferido**.'],
            ],
        ],
        [
            'title' => 'Cadastro do usuário',
            'blocks' => [
                ['n' => '3.1.', 'text' => 'O cadastro é feito na própria plataforma, mediante o fornecimento de nome, e-mail, senha, telefone, cidade e bairro. A foto de perfil é opcional.'],
                ['n' => '3.2.', 'text' => 'Cada e-mail corresponde a uma única conta. A mesma conta permite ao Usuário atuar como Tutor, como Anfitrião ou como ambos, conforme a ação que realizar.'],
                ['n' => '3.3.', 'text' => 'O Usuário cadastrará uma senha de no mínimo 8 (oito) caracteres, para seu uso pessoal e intransferível, devendo mantê-la em absoluto sigilo. O Usuário responde por todas as ações realizadas com a sua conta e pelos prejuízos decorrentes do compartilhamento de seus dados de acesso.'],
                ['n' => '3.4.', 'text' => 'O Usuário assume integral responsabilidade pela veracidade das informações fornecidas, suas e de seus animais, comprometendo-se a mantê-las atualizadas na página de perfil.'],
                ['n' => '3.5.', 'text' => 'Em caso de esquecimento da senha, a HospedaPet enviará ao e-mail cadastrado um link de redefinição, de uso único, válido por 60 (sessenta) minutos.'],
                ['n' => '3.6.', 'text' => 'A HospedaPet não realiza verificação de identidade, de antecedentes ou das condições da residência dos Usuários, e poderá recusar ou suspender cadastros que violem este Termo.'],
            ],
        ],
        [
            'title' => 'Obrigações gerais do usuário',
            'blocks' => [
                ['n' => '4.1.', 'text' => 'Sem prejuízo das demais obrigações previstas neste Termo, são obrigações do Usuário:'],
                ['list' => [
                    'Cumprir integralmente as disposições deste Termo e da Política de Privacidade;',
                    'Utilizar a plataforma apenas para a finalidade de hospedagem de animais de estimação, em conformidade com a legislação aplicável;',
                    'Fornecer informações verdadeiras, completas e atualizadas, inclusive sobre os animais cadastrados;',
                    'Tratar os demais Usuários com respeito, sem qualquer forma de discriminação por origem, raça, cor, sexo, religião, idade, condição física ou qualquer outro motivo;',
                    'Zelar pelo bem-estar dos animais envolvidos nas reservas, abstendo-se de qualquer conduta que os exponha a maus-tratos ou risco;',
                    'Comunicar imediatamente à HospedaPet qualquer suspeita de uso indevido da sua conta ou de irregularidade na plataforma; e',
                    'Responder, nos termos da legislação aplicável, pelos danos causados à HospedaPet ou a terceiros em razão de informações falsas ou do descumprimento deste Termo.',
                ]],
            ],
        ],
        [
            'title' => 'Obrigações do anfitrião',
            'blocks' => [
                ['n' => '5.1.', 'text' => 'Ao publicar um anúncio, o Anfitrião obriga-se a:'],
                ['list' => [
                    'Descrever o espaço com fidelidade e publicar de 1 (uma) a 10 (dez) fotos reais do local, nos formatos JPG, PNG ou WebP, com até 5 MB cada;',
                    'Informar um número de vagas compatível com a quantidade de animais que consegue hospedar ao mesmo tempo, considerando que cada animal ocupa uma vaga durante toda a estadia;',
                    'Definir diárias apenas para as combinações de espécie e porte que efetivamente aceita e, se oferecer ração, informar a marca, o valor diário e as combinações compatíveis;',
                    'Responder às solicitações de reserva dentro do prazo de 48 (quarenta e oito) horas e manter atualizados os períodos de indisponibilidade;',
                    'Cuidar dos animais hospedados com zelo, seguindo as instruções do Tutor sobre alimentação, remédios e necessidades especiais, e comunicar qualquer ocorrência pelas mensagens da reserva; e',
                    'Devolver o animal ao Tutor na data e hora de saída combinadas, em segurança e nas mesmas condições em que o recebeu.',
                ]],
                ['n' => '5.2.', 'text' => 'O Anfitrião não poderá reduzir vagas, remover diárias ou marcar indisponibilidade de forma que afete reservas já confirmadas.'],
            ],
        ],
        [
            'title' => 'Obrigações do tutor',
            'blocks' => [
                ['n' => '6.1.', 'text' => 'Ao solicitar uma reserva, o Tutor obriga-se a:'],
                ['list' => [
                    'Cadastrar seus animais com espécie, porte, raça, idade e necessidades especiais verdadeiros, ciente de que o porte informado define a diária cobrada;',
                    'Entregar o animal com a vacinação em dia, acompanhado dos remédios necessários e das instruções de administração, que serão seguidas pelo Anfitrião;',
                    'Efetuar o pagamento da reserva aceita dentro do prazo de 24 (vinte e quatro) horas;',
                    'Retirar o animal na data e hora de saída da reserva; e',
                    'Confirmar na plataforma a devolução do animal em segurança, conforme a Cláusula 8.3.',
                ]],
                ['n' => '6.2.', 'text' => 'Serviços de petshop eventualmente informados na reserva são apenas registrados pela plataforma; valores e condições são combinados diretamente entre as Partes envolvidas, fora da HospedaPet.'],
            ],
        ],
        [
            'title' => 'Reservas',
            'blocks' => [
                ['n' => '7.1.', 'text' => 'O Tutor solicita a reserva escolhendo o anúncio, as datas de entrada e saída e os animais que serão hospedados. Uma reserva pode incluir vários animais do mesmo Tutor e tem duração máxima de 30 (trinta) diárias.'],
                ['n' => '7.2.', 'text' => 'O Anfitrião tem até 48 (quarenta e oito) horas para aceitar ou recusar a solicitação. Após o aceite, o Tutor tem até 24 (vinte e quatro) horas para efetuar o pagamento. Os dois prazos também se encerram no início da estadia. Esgotado qualquer deles, a reserva expira automaticamente, sem custo para as Partes.'],
                ['n' => '7.3.', 'text' => 'Os valores das diárias, da ração e da taxa de serviço ficam fixados no momento da solicitação. Alterações posteriores no anúncio não afetam reservas existentes.'],
                ['n' => '7.4.', 'text' => 'Com o pagamento, a reserva é confirmada e o endereço completo do anúncio passa a ser exibido ao Tutor. Antes disso, a plataforma mostra apenas a cidade e o bairro.'],
                ['n' => '7.5.', 'text' => 'A estadia inicia e termina automaticamente nas datas e horas de entrada e saída da reserva.'],
                ['n' => '7.6.', 'text' => 'Não há reagendamento. Para alterar as datas, a reserva deve ser cancelada, nos termos da Cláusula 9, e solicitada novamente.'],
            ],
        ],
        [
            'title' => 'Preços, taxa de serviço e pagamento',
            'blocks' => [
                ['n' => '8.1.', 'text' => 'O Anfitrião define o valor da diária para cada combinação de espécie e porte e, se oferecer ração, o valor diário por animal. A diária corresponde a até 24 (vinte e quatro) horas de estadia.'],
                ['n' => '8.2.', 'text' => 'Sobre o valor definido pelo Anfitrião incide a **taxa de serviço de 5% (cinco por cento)**, destinada à HospedaPet. Os preços exibidos ao Tutor já incluem essa taxa.'],
                ['n' => '8.3.', 'text' => 'O valor pago pelo Tutor fica retido pela plataforma até a devolução do animal. O pagamento é liberado ao Anfitrião quando o Tutor confirma a devolução ou, na falta de confirmação, automaticamente após **72 (setenta e duas) horas** do fim ou da interrupção da estadia, hipótese em que a devolução será considerada presumida.'],
                ['n' => '8.4.', 'text' => 'Na liberação, o Anfitrião recebe na Carteira o valor por ele definido e a HospedaPet retém a taxa de serviço. Os valores são calculados em centavos e eventuais diferenças de arredondamento ficam com a HospedaPet, de modo que a soma das partes seja sempre igual ao valor pago.'],
                ['n' => '8.5.', 'text' => 'A Carteira é simulada, nos termos da Cláusula 2.4: não permite saque nem transferência e não gera documentos fiscais.'],
            ],
        ],
        [
            'title' => 'Cancelamento e interrupção',
            'blocks' => [
                ['n' => '9.1.', 'text' => 'Antes do pagamento, o Tutor pode desistir da solicitação a qualquer momento, sem qualquer custo.'],
                ['n' => '9.2.', 'text' => 'Após o pagamento e até o início da estadia, a reserva pode ser cancelada por qualquer das Partes, com os seguintes efeitos:'],
                ['list' => [
                    'Cancelamento pelo Anfitrião: o Tutor recebe o reembolso integral do valor pago;',
                    'Cancelamento pelo Tutor com 12 (doze) horas ou mais de antecedência do início: o Tutor recebe o reembolso integral do valor pago; e',
                    'Cancelamento pelo Tutor com menos de 12 (doze) horas de antecedência: o Tutor recebe 50% (cinquenta por cento) do valor pago e o Anfitrião recebe 50% (cinquenta por cento) do valor por ele definido.',
                ]],
                ['n' => '9.3.', 'text' => 'Após o início, a estadia pode ser interrompida:'],
                ['list' => [
                    'Pelo Tutor, a qualquer momento, com efeito imediato e sem reembolso; ou',
                    'Pelo Anfitrião, mediante aceite do Tutor. Nesse caso, o Tutor recebe o reembolso da parte não cumprida da estadia acrescido de 15% (quinze por cento) da parte cumprida, a título de multa, e o Anfitrião recebe os 85% (oitenta e cinco por cento) restantes da parte cumprida.',
                ]],
                ['n' => '9.4.', 'text' => 'O quadro abaixo resume a distribuição dos valores, em que “valor pago” inclui a taxa de serviço e “valor do anfitrião” é o valor definido por ele, sem a taxa:'],
                ['head' => ['Situação', 'Tutor recebe', 'Anfitrião recebe'], 'rows' => [
                    ['Cancelamento pelo Anfitrião', '100% do valor pago', 'Nada'],
                    ['Cancelamento pelo Tutor com 12 h ou mais', '100% do valor pago', 'Nada'],
                    ['Cancelamento pelo Tutor com menos de 12 h', '50% do valor pago', '50% do valor do anfitrião'],
                    ['Interrupção pelo Tutor', 'Nada', '100% do valor do anfitrião'],
                    ['Interrupção pelo Anfitrião, aceita pelo Tutor', 'Parte não cumprida + 15% da parte cumprida', '85% da parte cumprida'],
                ]],
                ['n' => '9.5.', 'text' => 'Em todos os casos, a HospedaPet retém a taxa de serviço apenas sobre o valor efetivamente repassado ao Anfitrião. Quando o reembolso ao Tutor for integral, nenhuma taxa é cobrada.'],
            ],
        ],
        [
            'title' => 'Mensagens e avaliações',
            'blocks' => [
                ['n' => '10.1.', 'text' => 'Tutor e Anfitrião de uma reserva podem trocar mensagens pela plataforma, exclusivamente para tratar da hospedagem. É vedado o envio de conteúdo ofensivo ou de dados pessoais de terceiros.'],
                ['n' => '10.2.', 'text' => 'Após a estadia concluída ou interrompida, o Tutor pode avaliar a hospedagem uma única vez por reserva, com nota de 1 (um) a 5 (cinco) e comentário opcional de até 500 (quinhentos) caracteres. A avaliação pode ser editada em até 24 (vinte e quatro) horas.'],
                ['n' => '10.3.', 'text' => 'As avaliações são públicas e compõem a reputação do anúncio e do Anfitrião. Devem refletir a experiência real, sem linguagem ofensiva, discriminatória ou com dados pessoais.'],
            ],
        ],
        [
            'title' => 'Condutas proibidas',
            'blocks' => [
                ['n' => '11.1.', 'text' => 'É expressamente vedado ao Usuário:'],
                ['list' => [
                    'Publicar anúncios falsos, fotos de terceiros ou conteúdo ilegal, discriminatório, ofensivo ou que viole direitos de terceiros;',
                    'Combinar pagamentos fora da plataforma com o objetivo de evitar a taxa de serviço;',
                    'Maltratar, abandonar ou expor a risco qualquer animal, conduta tipificada como crime pelo art. 32 da Lei nº 9.605/1998;',
                    'Coletar dados de outros Usuários, acessar ou tentar acessar contas alheias; e',
                    'Interferir no funcionamento da plataforma, inclusive por meio de programas automatizados.',
                ]],
                ['n' => '11.2.', 'text' => 'Conteúdos que violem este Termo poderão ser removidos pela HospedaPet, independentemente de aviso prévio, sem prejuízo das demais medidas previstas na Cláusula 17.'],
            ],
        ],
        [
            'title' => 'Obrigações da HospedaPet',
            'blocks' => [
                ['n' => '12.1.', 'text' => 'A HospedaPet se compromete a:'],
                ['list' => [
                    'Envidar seus melhores esforços para manter a plataforma disponível e funcionando corretamente;',
                    'Exibir o endereço completo dos anúncios apenas ao Tutor com reserva confirmada ou em andamento;',
                    'Notificar as Partes, na plataforma e por e-mail, sobre os eventos relevantes de cada reserva; e',
                    'Tratar os dados pessoais dos Usuários conforme a Política de Privacidade e a legislação aplicável.',
                ]],
            ],
        ],
        [
            'title' => 'Disponibilidade da plataforma',
            'blocks' => [
                ['n' => '13.1.', 'text' => 'O Usuário reconhece que a plataforma é fornecida no estado em que se encontra e conforme a sua disponibilidade, e que, por sua natureza tecnológica e acadêmica, está sujeita a indisponibilidades, falhas, interrupções e erros.'],
                ['n' => '13.2.', 'text' => 'A HospedaPet reserva-se o direito de, a qualquer tempo:'],
                ['list' => [
                    'Alterar, adicionar ou remover funcionalidades da plataforma;',
                    'Descontinuar a plataforma, de forma temporária ou definitiva, mediante comunicação prévia aos Usuários; e',
                    'Suspender ou bloquear preventivamente o cadastro do Usuário em caso de suspeita de fraude ou de descumprimento deste Termo.',
                ]],
            ],
        ],
        [
            'title' => 'Propriedade intelectual',
            'blocks' => [
                ['n' => '14.1.', 'text' => 'A HospedaPet concede ao Usuário uma licença limitada, não exclusiva, intransferível e revogável para usar a plataforma, exclusivamente para os fins deste Termo. A marca, o logotipo, o layout e o software da plataforma pertencem à HospedaPet.'],
                ['n' => '14.2.', 'text' => 'O Usuário mantém a titularidade das fotos e textos que publica e concede à HospedaPet licença gratuita e não exclusiva para exibi-los na plataforma enquanto o conteúdo estiver publicado. O Usuário declara possuir os direitos sobre o conteúdo que publica.'],
            ],
        ],
        [
            'title' => 'Proteção de dados pessoais',
            'blocks' => [
                ['n' => '15.1.', 'text' => 'A HospedaPet trata os dados pessoais dos Usuários na qualidade de controladora, em conformidade com a Lei nº 13.709/2018 (Lei Geral de Proteção de Dados Pessoais – LGPD) e nos termos da Política de Privacidade.'],
                ['n' => '15.2.', 'text' => 'O Usuário que recebe dados de outro Usuário em razão de uma reserva, como o endereço do anúncio ou as informações do animal, obriga-se a utilizá-los exclusivamente para a execução da hospedagem, mantendo-os em sigilo.'],
            ],
        ],
        [
            'title' => 'Responsabilidade',
            'blocks' => [
                ['n' => '16.1.', 'text' => 'Cada Usuário responde pelos próprios atos e pelas informações que publica. O Anfitrião responde pelos cuidados prestados durante a estadia e o Tutor, pela veracidade das informações sobre o animal.'],
                ['n' => '16.2.', 'text' => 'A HospedaPet não oferece seguro ou garantia entre as Partes e não responde por danos decorrentes da hospedagem, da conduta dos Usuários ou de informações por eles fornecidas, ressalvadas as hipóteses previstas em lei.'],
                ['n' => '16.3.', 'text' => 'Nenhuma das Partes será responsável por falhas ou atrasos decorrentes de caso fortuito ou força maior, nos termos do art. 393 do Código Civil.'],
            ],
        ],
        [
            'title' => 'Vigência e encerramento da conta',
            'blocks' => [
                ['n' => '17.1.', 'text' => 'Este Termo entra em vigor no momento do cadastro e permanece válido por tempo indeterminado.'],
                ['n' => '17.2.', 'text' => 'O Usuário pode excluir a sua conta a qualquer momento, na página de perfil, desde que não possua reservas solicitadas, aceitas, confirmadas ou em andamento, nem pagamento aguardando liberação.'],
                ['n' => '17.2.1.', 'sub' => true, 'text' => 'Na exclusão, os anúncios do Usuário são arquivados e seus dados pessoais são anonimizados, conforme a Política de Privacidade. O histórico das reservas e das avaliações é mantido, sem identificação do Usuário.'],
                ['n' => '17.3.', 'text' => 'A HospedaPet poderá suspender ou encerrar a conta do Usuário, independentemente de aviso prévio, nos seguintes casos:'],
                ['list' => [
                    'Infração de qualquer cláusula deste Termo ou da Política de Privacidade;',
                    'Suspeita ou constatação de fraude, inclusive cadastro com informações falsas;',
                    'Indícios de maus-tratos a animais; ou',
                    'Cadastro de pessoa menor de 18 (dezoito) anos.',
                ]],
            ],
        ],
        [
            'title' => 'Alterações do termo',
            'blocks' => [
                ['n' => '18.1.', 'text' => 'A HospedaPet poderá alterar este Termo a qualquer tempo. Alterações relevantes serão comunicadas na plataforma e por e-mail e exigirão novo aceite do Usuário para a continuidade do uso.'],
                ['n' => '18.2.', 'text' => 'A versão vigente e a data da última atualização ficam sempre disponíveis nesta página.'],
            ],
        ],
        [
            'title' => 'Disposições gerais',
            'blocks' => [
                ['n' => '19.1.', 'text' => 'A tolerância de qualquer das Partes quanto ao descumprimento deste Termo não implica renúncia, novação ou alteração do que foi pactuado.'],
                ['n' => '19.2.', 'text' => 'Se qualquer disposição deste Termo for considerada nula ou inexequível, as demais permanecerão em pleno vigor.'],
                ['n' => '19.3.', 'text' => 'Este Termo não estabelece qualquer vínculo societário, trabalhista ou de representação entre a HospedaPet e os Usuários. O Anfitrião atua de forma independente.'],
                ['n' => '19.4.', 'text' => 'As comunicações entre as Partes serão feitas pela plataforma ou pelo e-mail cadastrado, cabendo ao Usuário mantê-lo atualizado. Dúvidas podem ser enviadas a suporte@hospedapet.example.'],
            ],
        ],
        [
            'title' => 'Lei aplicável e foro',
            'blocks' => [
                ['n' => '20.1.', 'text' => 'Este Termo é regido pelas leis da República Federativa do Brasil.'],
                ['n' => '20.2.', 'text' => 'Fica eleito o foro do domicílio do Usuário para dirimir quaisquer controvérsias decorrentes deste Termo, nos termos do Código de Defesa do Consumidor.'],
            ],
        ],
    ],

    'definitions' => [
        'Anfitrião' => 'significa o Usuário que publica um anúncio e hospeda, em sua residência, animais de outros Usuários.',
        'Anúncio' => 'significa a oferta de hospedagem publicada pelo Anfitrião, com descrição, endereço, fotos, vagas, diárias por espécie e porte e, opcionalmente, ração.',
        'Carteira' => 'significa o saldo e o extrato simulados de cada Usuário, sem possibilidade de saque ou transferência.',
        'Dado Pessoal' => 'significa qualquer informação relacionada a pessoa natural identificada ou identificável, nos termos da LGPD.',
        'Diária' => 'significa a unidade de cobrança equivalente a até 24 (vinte e quatro) horas de estadia, por animal.',
        'Estadia' => 'significa o período entre a data e hora de entrada e a data e hora de saída de uma Reserva.',
        'Interrupção' => 'significa o encerramento antecipado de uma Estadia em andamento.',
        'Reserva' => 'significa a contratação de um Anúncio por um Tutor, para um ou mais animais, em período determinado.',
        'Taxa de Serviço' => 'significa o acréscimo de 5% (cinco por cento) sobre o valor definido pelo Anfitrião, destinado à HospedaPet.',
        'Tutor' => 'significa o Usuário que solicita hospedagem para os próprios animais.',
        'Vaga' => 'significa a capacidade de hospedar um animal durante toda a Estadia.',
    ],

    'privacy_document' => 'Política de Privacidade da Plataforma HospedaPet',
    'privacy_intro' => [
        'Esta Política de Privacidade explica quais dados pessoais a HospedaPet trata, para quais finalidades, com quem os compartilha e como o Usuário pode exercer os seus direitos, nos termos da Lei nº 13.709/2018 (LGPD). Os termos com inicial maiúscula têm o significado das Definições dos Termos de uso.',
    ],

    'privacy' => [
        [
            'title' => 'Controlador e encarregado',
            'blocks' => [
                ['n' => '1.1.', 'text' => 'A controladora dos dados pessoais é a **EQUIPE LIFETECH**, responsável pela plataforma HospedaPet.'],
                ['n' => '1.2.', 'text' => 'O encarregado pelo tratamento de dados pessoais é **Davi Alexandre Neves da Silveira**, que pode ser contatado pelo e-mail privacidade@hospedapet.example.'],
            ],
        ],
        [
            'title' => 'Dados tratados e finalidades',
            'blocks' => [
                ['n' => '2.1.', 'text' => 'A HospedaPet coleta apenas os dados necessários ao funcionamento da plataforma, conforme o quadro abaixo:'],
                ['head' => ['Categoria', 'Dados', 'Finalidade', 'Base legal'], 'rows' => [
                    ['Cadastro', 'Nome, e-mail, senha (armazenada apenas de forma cifrada), telefone, cidade e bairro', 'Criar e proteger a conta e enviar avisos sobre as reservas', 'Execução de contrato (art. 7º, V)'],
                    ['Foto de perfil', 'Imagem enviada pelo Usuário, se desejar', 'Identificar o Usuário no perfil público e nas reservas', 'Consentimento (art. 7º, I)'],
                    ['Animais', 'Nome, espécie, porte, raça, idade, necessidades especiais e foto', 'Calcular a diária e orientar os cuidados do Anfitrião', 'Execução de contrato (art. 7º, V)'],
                    ['Anúncios', 'Endereço completo, descrição, fotos do espaço, vagas e preços', 'Exibir o anúncio e orientar a entrega do animal', 'Execução de contrato (art. 7º, V)'],
                    ['Reservas', 'Datas, animais, valores, petshop informado e histórico de cada etapa', 'Executar a reserva, calcular reembolsos e repasses e comprovar o ocorrido', 'Execução de contrato e exercício regular de direitos (art. 7º, V e VI)'],
                    ['Mensagens', 'Texto trocado entre as partes de uma reserva', 'Comunicação sobre a hospedagem', 'Execução de contrato (art. 7º, V)'],
                    ['Avaliações', 'Nota e comentário do Tutor', 'Formar a reputação do anúncio e do Anfitrião', 'Legítimo interesse (art. 7º, IX)'],
                    ['Aceite', 'Versão aceita dos Termos de uso e desta Política, com data e hora', 'Comprovar o aceite', 'Obrigação legal (art. 8º, § 2º)'],
                    ['Acesso', 'Endereço IP, navegador e sessão', 'Manter o Usuário conectado e proteger a conta', 'Obrigação legal (Marco Civil da Internet, art. 15)'],
                ]],
                ['n' => '2.2.', 'text' => 'A HospedaPet não coleta dados pessoais sensíveis, documentos de identidade nem dados bancários ou de cartão.'],
            ],
        ],
        [
            'title' => 'Quem vê as suas informações',
            'blocks' => [
                ['n' => '3.1.', 'text' => 'O perfil público mostra apenas nome, cidade, bairro, foto e reputação. Os anúncios mostram ao público apenas a cidade e o bairro.'],
                ['n' => '3.2.', 'text' => 'O endereço completo do anúncio é exibido somente ao Tutor com reserva confirmada ou em andamento. As informações dos animais e as mensagens são visíveis apenas às partes da reserva.'],
                ['n' => '3.3.', 'text' => 'O e-mail, o telefone e o saldo da Carteira não são exibidos a outros Usuários.'],
            ],
        ],
        [
            'title' => 'Compartilhamento',
            'blocks' => [
                ['n' => '4.1.', 'text' => 'A HospedaPet **não vende** dados pessoais nem os utiliza para publicidade.'],
                ['n' => '4.2.', 'text' => 'Os dados podem ser compartilhados apenas com:'],
                ['list' => [
                    'Provedores de hospedagem e de envio de e-mails, que os tratam exclusivamente para prestar esses serviços à HospedaPet; e',
                    'Autoridades públicas, mediante ordem judicial ou requisição legal.',
                ]],
                ['n' => '4.3.', 'text' => 'Caso algum provedor esteja localizado fora do Brasil, a transferência internacional observará o art. 33 da LGPD.'],
            ],
        ],
        [
            'title' => 'Cookies',
            'blocks' => [
                ['n' => '5.1.', 'text' => 'A plataforma utiliza apenas cookies necessários ao seu funcionamento: o cookie de sessão, o token de proteção de formulários e, se o Usuário marcar a opção “lembrar de mim”, o cookie de login persistente. Não são utilizados cookies de análise, publicidade ou de terceiros.'],
            ],
        ],
        [
            'title' => 'Comunicações',
            'blocks' => [
                ['n' => '6.1.', 'text' => 'O Usuário recebe notificações na plataforma e por e-mail sobre os eventos das suas reservas e sobre a redefinição de senha. Os e-mails contêm apenas as informações necessárias e não incluem o endereço completo dos anúncios. A HospedaPet não envia e-mails de marketing.'],
            ],
        ],
        [
            'title' => 'Retenção e exclusão',
            'blocks' => [
                ['n' => '7.1.', 'text' => 'Os dados são mantidos enquanto a conta existir. Quando o Usuário exclui a conta:'],
                ['head' => ['Dado', 'O que acontece'], 'rows' => [
                    ['Cadastro', 'O nome é substituído por “Conta excluída” e o e-mail, o telefone, a cidade, o bairro e a senha são removidos'],
                    ['Fotos de perfil e dos animais', 'Os arquivos são apagados'],
                    ['Animais', 'São arquivados, sem foto e sem necessidades especiais'],
                    ['Anúncios', 'São arquivados e retirados da busca'],
                    ['Reservas, valores e avaliações', 'São mantidos sem identificação, para preservar o histórico da outra parte'],
                    ['Registro de aceite', 'É mantido, para comprovação (art. 16, I)'],
                    ['Sessões e links de redefinição de senha', 'São apagados'],
                    ['Registros de acesso', 'São mantidos por 6 (seis) meses (Marco Civil da Internet, art. 15)'],
                ]],
                ['n' => '7.2.', 'text' => 'A exclusão não é possível enquanto houver reserva solicitada, aceita, confirmada ou em andamento, ou pagamento aguardando liberação. Depois da exclusão, o e-mail fica livre para um novo cadastro.'],
            ],
        ],
        [
            'title' => 'Segurança',
            'blocks' => [
                ['n' => '8.1.', 'text' => 'A HospedaPet adota medidas técnicas para proteger os dados, como armazenamento cifrado de senhas, proteção dos formulários contra requisições forjadas, controle de acesso em cada ação e limite de tipo e tamanho dos arquivos enviados.'],
                ['n' => '8.2.', 'text' => 'Em caso de incidente de segurança que possa causar risco ou dano relevante, a HospedaPet comunicará os Usuários afetados e a Autoridade Nacional de Proteção de Dados (ANPD), nos termos do art. 48 da LGPD.'],
            ],
        ],
        [
            'title' => 'Direitos do titular',
            'blocks' => [
                ['n' => '9.1.', 'text' => 'O Usuário pode exercer os direitos previstos no art. 18 da LGPD pela própria plataforma ou pelo e-mail do encarregado. Pedidos por e-mail serão respondidos em até 15 (quinze) dias.'],
                ['head' => ['Direito', 'Como exercer'], 'rows' => [
                    ['Confirmação e acesso', 'Página de perfil, painel de reservas, Carteira e mensagens, ou pedido de cópia ao encarregado'],
                    ['Correção', 'Página de perfil e cadastro dos animais'],
                    ['Eliminação e anonimização', 'Opção “Excluir conta” na página de perfil'],
                    ['Portabilidade', 'Pedido ao encarregado, com entrega em formato estruturado'],
                    ['Revogação do consentimento', 'Remoção da foto de perfil a qualquer momento'],
                    ['Oposição', 'Pedido ao encarregado'],
                    ['Reclamação', 'Diretamente à ANPD'],
                ]],
                ['n' => '9.2.', 'text' => 'As mudanças automáticas de etapa das reservas aplicam prazos fixos, iguais para todos, e não envolvem a criação de perfis do Usuário.'],
            ],
        ],
        [
            'title' => 'Crianças e adolescentes',
            'blocks' => [
                ['n' => '10.1.', 'text' => 'A plataforma não se destina a menores de 18 (dezoito) anos. Contas identificadas como de menores serão excluídas.'],
            ],
        ],
        [
            'title' => 'Alterações desta política',
            'blocks' => [
                ['n' => '11.1.', 'text' => 'Alterações relevantes desta Política serão comunicadas na plataforma e por e-mail e exigirão novo aceite. A versão vigente fica disponível nesta página.'],
            ],
        ],
    ],
];
