# Documento de arquitetura

**Pacote EAP:** 1.2.5 · **Responsável:** Samir Melo · **Requisitos:** RNF-10 (manutenibilidade), RNF-13 (localização)
**Referências:** ERS v1.0 (§2.3, §3, §4, §7), [CONTRIBUTING.md](../CONTRIBUTING.md), [README.md](../README.md)

Este documento descreve como o HospedaPet é organizado por dentro: camadas, padrões do Laravel, front-end, banco de dados e rotinas agendadas. O objetivo é que qualquer integrante saiba **onde cada coisa fica** e **por que**. As regras de negócio em si (RN-01 a RN-24) estão na ERS e não são repetidas aqui.

## Sumário

1. [Visão geral](#1-visão-geral)
2. [Stack](#2-stack)
3. [Camadas e responsabilidades](#3-camadas-e-responsabilidades)
4. [Estrutura de pastas](#4-estrutura-de-pastas)
5. [Ciclo de uma requisição](#5-ciclo-de-uma-requisição)
6. [Camada de serviços](#6-camada-de-serviços)
7. [Autorização e validação](#7-autorização-e-validação)
8. [Front-end: Blade + Alpine.js](#8-front-end-blade--alpinejs)
9. [Banco de dados](#9-banco-de-dados)
10. [Rotinas agendadas](#10-rotinas-agendadas)
11. [Notificações e e-mail](#11-notificações-e-e-mail)
12. [Arquivos enviados](#12-arquivos-enviados)
13. [Localização](#13-localização)
14. [Configuração de negócio](#14-configuração-de-negócio)
15. [Testes](#15-testes)
16. [Decisões de arquitetura](#16-decisões-de-arquitetura)
17. [Estado atual e pendências](#17-estado-atual-e-pendências)

---

## 1. Visão geral

O HospedaPet é uma **aplicação web monolítica**, renderizada no servidor, com interações leves no navegador. Não há API pública separada, aplicativo nativo nem integração com serviços financeiros ou de mapas (ERS §2.1). Algumas telas trocam dados com o servidor em segundo plano (editor do anúncio, resumo da reserva, abas do painel), sempre pelas mesmas rotas web, com sessão e CSRF.

```mermaid
flowchart LR
    B[Navegador<br/>Blade + Alpine.js] -->|HTTP / fetch| W[Laravel<br/>rotas, middleware, controllers]
    W --> S[Services<br/>regras de negócio]
    S --> M[Models Eloquent]
    M --> D[(MySQL 8 InnoDB<br/>SQLite em dev/testes)]
    W --> V[Views Blade]
    V --> B
    C[Agendador<br/>schedule:run a cada minuto] --> S
    S --> N[Notifications<br/>database + mail]
    N --> SMTP[Servidor SMTP]
    S --> F[(Disco public<br/>fotos)]
```

Um único código atende os dois papéis do usuário. **Tutor** e **anfitrião** não são tipos de conta nem permissões: são papéis que o usuário assume pela ação que realiza (RN-01). Não existe perfil de administrador nem painel administrativo no MVP (ERS §2.5).

## 2. Stack

| Camada | Tecnologia | Observação |
|---|---|---|
| Back-end | PHP 8.3+, Laravel 13 | A ERS exige Laravel 11+; o projeto usa a versão atual |
| Front-end | Blade + Alpine.js 3 | Renderização no servidor; Alpine para interação e trocas em segundo plano |
| Assets | Vite, Tailwind CSS 3 (via PostCSS) | `npm run dev` / `npm run build` |
| Banco de dados | MySQL 8 (InnoDB) em produção; SQLite no desenvolvimento e nos testes | Transações e bloqueio de linha |
| Rotinas | Agendador do Laravel | `schedule:run` a cada minuto, via cron |
| Notificações | Laravel Notifications | Canais `database` e `mail` |
| Autenticação | Controllers do Laravel Breeze, sessão nativa | Telas próprias: login e cadastro em modal |
| Testes | Pest | `php artisan test` |
| Estilo | Laravel Pint | `./vendor/bin/pint` |

## 3. Camadas e responsabilidades

A aplicação segue o MVC do Laravel, com uma camada de serviços entre os controllers e os models. A regra de dependência é de cima para baixo: uma camada só conhece as de baixo.

| Camada | Responsabilidade | Não deve |
|---|---|---|
| **Rotas** (`routes/`) | Mapear URL e verbo para um controller, com os middleware | Conter lógica |
| **Controllers** | Receber a request já validada, chamar um serviço, devolver a resposta (view, redirect ou JSON) | Conter regra de negócio ou consulta complexa |
| **Form Requests** | Validar a entrada, converter o que foi digitado (máscaras, valores em reais) e autorizar a ação | Conter regra de negócio |
| **Policies** | Decidir se o usuário pode agir sobre aquele recurso | Alterar dados |
| **Services** | Concentrar as regras de negócio, os cálculos e as transições de estado | Conhecer HTTP (`Request`, `redirect`) |
| **Support** | Objetos de valor e de apresentação (cotação, partilha, checklist, página do anúncio) | Gravar no banco |
| **Models** | Representar as tabelas, relações, casts, escopos e perguntas simples (`canBePaidBy`, `offersFood`) | Orquestrar fluxos |
| **Enums** | Valores fixos do domínio (estados, espécie, porte, tipos de lançamento) | |
| **Notifications** | Montar avisos internos e e-mails | Decidir quando enviar |
| **Commands** | Ponto de entrada das rotinas agendadas; delegam a um serviço | Conter a regra |
| **View Composers** | Dados comuns a várias telas (vitrine da home, barra de busca) | Conter regra de negócio |
| **Views Blade** | Apresentação | Conter regra de negócio |

Princípio central (RNF-10): **regras financeiras e de estados ficam em classes de serviço testáveis**, nunca em controllers, views ou models.

## 4. Estrutura de pastas

```
app/
├── Console/Commands/   # rotinas agendadas (expirar, iniciar, concluir, liberar)
├── Enums/              # BookingStatus, ListingStatus, PetSpecies, PetSize, WalletEntryType…
├── Exceptions/         # BusinessRuleException, NotEnoughSlotsException
├── Http/
│   ├── Controllers/    # finos: request → serviço → resposta
│   └── Requests/       # Form Requests (validação)
├── Models/             # Eloquent
├── Notifications/      # eventos da reserva e mensagens
├── Policies/           # autorização por recurso
├── Providers/
├── Services/           # regras de negócio
├── Support/            # cotação, partilha, checklist, textos das políticas, regras do banco
└── View/
    ├── Components/     # layouts (SiteLayout, GuestLayout)
    └── Composers/      # HomeShowcase, SearchBar
config/hospedapet.php   # parâmetros de negócio
database/
├── migrations/         # versionadas
├── factories/
└── seeders/            # DemoSeeder: massa fictícia da demonstração, rodada sob demanda
lang/pt_BR/             # todos os textos da interface
resources/
├── css/app.css
├── js/                 # componentes Alpine, um por arquivo
└── views/              # Blade, uma pasta por módulo; components/, pages/ e errors/
routes/web.php, routes/auth.php, routes/console.php
tests/
├── Feature/            # fluxos HTTP
├── Unit/               # serviços e regras de estado
└── Concurrency/        # última vaga com pagamentos simultâneos (MySQL)
docs/                   # este documento
```

As convenções de nome (classes, tabelas, colunas, rotas, chaves de tradução) estão no [CONTRIBUTING.md](../CONTRIBUTING.md#nomenclatura). O glossário domínio (pt-BR) → código (inglês) está na [mesma página](../CONTRIBUTING.md#glossário-de-domínio).

## 5. Ciclo de uma requisição

Exemplo: o tutor confirma o pagamento de uma reserva aceita (RF-17).

```mermaid
sequenceDiagram
    participant T as Tutor (navegador)
    participant R as Rota + middleware
    participant C as BookingPaymentController
    participant S as BookingPaymentService
    participant K as CapacityService
    participant DB as Banco

    T->>R: POST /bookings/{id}/pay
    R->>R: auth, verified, CSRF
    R->>C: despacha
    C->>S: pay(booking, tutor)
    S->>S: canBePaidBy? (prazo, estado, dono)
    S->>K: reserve(booking, confirmar)
    K->>DB: BEGIN
    K->>DB: SELECT … FOR UPDATE (anúncio e reserva)
    K->>K: há vaga em todo o período? (RN-03)
    K->>DB: estado confirmed, retenção na carteira, evento
    K->>DB: COMMIT
    S-->>C: ok, ou BusinessRuleException
    C-->>T: redirect + mensagem pt-BR
```

Notificações e e-mails são disparados **depois** do commit (`DB::afterCommit` no `BookingNotifier`). Uma falha de envio nunca desfaz a operação (RF-30).

**Telas que salvam em segundo plano.** O editor do anúncio e o resumo da reserva enviam os formulários com `fetch` e `Accept: application/json`. Os controllers respondem JSON quando a requisição pede e redirect quando não pede, então o mesmo endpoint serve as duas formas e os testes cobrem ambas. Erros de validação voltam como 422 e aparecem ao lado do campo.

## 6. Camada de serviços

Os serviços recebem dados já validados, executam a regra e lançam exceções quando a operação é inválida: `ValidationException` para erros de campo e `BusinessRuleException` para ações que deixaram de ser possíveis. O Laravel traduz ambas em mensagens para o usuário.

| Serviço | Responsabilidade | Regras / requisitos |
|---|---|---|
| `BookingLifecycleService` | Única porta para mudar o estado de uma reserva; aceita só as transições da ERS §3.2 e registra cada uma em `booking_events` | RF-22, RNF-12 |
| `CapacityService` | Ocupação de um período, bloqueios do anfitrião, reserva de vagas com bloqueio de linha e as noites indisponíveis exibidas nos calendários | RN-03, RNF-05, RF-10 |
| `PricingService` | Diárias, ração de cada pet, valor base `V` e preço ao tutor `P` | RN-04 a RN-08 |
| `SettlementCalculator` | Reembolso, repasse e taxa de cada desfecho; `tutor + anfitrião + plataforma = P` | RN-13 a RN-16, RN-19, RN-20 |
| `WalletService` | Retenção do pagamento e lançamentos da liquidação na carteira | RN-18, RN-19, RNF-06 |
| `BookingRequestService` | Confere todas as regras da solicitação, cota e grava a reserva com os valores copiados | RF-14, RN-24 |
| `BookingResponseService` | Aceite e recusa pelo anfitrião | RN-11, RN-12 |
| `BookingPaymentService` | Pagamento: prazo, vaga e retenção na mesma transação | RF-17, RN-12 |
| `BookingCancellationService` | Desistência, cancelamento e interrupção, com prévia dos valores | RN-13 a RN-16 |
| `BookingReleaseService` | Confirmação da devolução e liberação automática | RN-18 |
| `BookingScheduleService` | Transições por tempo usadas pelas rotinas agendadas | RN-11, RN-12, RN-17, RN-18 |
| `BookingNotifier` | Envia as notificações às partes depois do commit | RF-26, RF-30 |
| `ListingService` | Anúncio por etapas: tipos de pet, diárias e ração, fotos, períodos, publicar, pausar e arquivar | RF-07 a RF-11, RN-23 |
| `ListingSearchService` | Busca com filtros, disponibilidade no período e ordenação | RF-12 |
| `ReviewService` | Avaliação após a estadia | RN-21 |
| `AccountService` | Exclusão da conta com anonimização | RF-05, RNF-03 |

**Fonte única de verdade para o estado:** nenhuma tela, rotina ou controller altera `bookings.status` diretamente. Tudo passa pelo `BookingLifecycleService`. Isso evita estados inconsistentes entre tutor e anfitrião.

```mermaid
stateDiagram-v2
    [*] --> requested
    requested --> accepted: anfitrião aceita (≤ 48 h)
    requested --> declined: anfitrião recusa, ou arquiva o anúncio
    requested --> cancelled: tutor desiste
    requested --> expired: 48 h sem resposta
    accepted --> confirmed: tutor paga (≤ 24 h, com vaga)
    accepted --> cancelled: desistência, ou anúncio arquivado
    accepted --> expired: 24 h sem pagamento
    confirmed --> cancelled: cancelamento antes do início
    confirmed --> in_progress: chegou a data/hora de entrada
    in_progress --> completed: chegou a data/hora de saída
    in_progress --> interrupted: tutor interrompe, ou anfitrião com aceite
    completed --> [*]: pagamento liberado
    interrupted --> [*]: pagamento liberado
```

**Anúncio por etapas.** Um rascunho pode ficar sem endereço, sem tipos de pet ou com tipos de pet sem diária. `ListingChecklist` diz o que falta, e `ListingService::publish` só publica com tudo completo. Depois de publicado, o anúncio não pode perder o último tipo de pet com diária nem apagar uma diária já definida. Ao arquivar, as solicitações em aberto são recusadas ou canceladas. Tipos de pet sem diária nunca aparecem na busca, na página pública nem na solicitação.

## 7. Autorização e validação

- **Autenticação:** sessão nativa do Laravel, com os controllers do Breeze. Login, cadastro e redefinição de senha abrem em um modal sobre a página atual; páginas restritas pedem o login (RF-02). A redefinição de senha responde igual para qualquer e-mail, sem revelar quem tem conta.
- **Autorização:** uma **Policy por recurso** (`BookingPolicy`, `ListingPolicy`, `PetPolicy`, `MessagePolicy`), além das perguntas do model da reserva (`canBeAnsweredBy`, `canBePaidBy`…). Toda ação sobre reserva, anúncio, pet e mensagem é autorizada (RNF-04).
- **Sem papéis persistidos:** quem é tutor ou anfitrião de uma reserva sai dos campos da própria reserva (`pet_owner_id`, `host_id`), e o dono de um anúncio sai de `listings.user_id`.
- **Validação:** sempre no servidor, em **Form Requests** (`SaveListingRequest`, `UpdateListingPricingRequest`, `StoreBookingRequest`…), com mensagens em pt-BR. Valores digitados em reais (`80,00`) e com máscara (CEP, telefone, datas `dd/mm/aaaa hh:mm`) são convertidos no `prepareForValidation`.
- **Dados de contato:** endereço completo, telefone e e-mail da outra parte aparecem apenas com a reserva paga, enquanto a estadia não termina (RN-22, RNF-03).
- **Segurança:** CSRF em todos os formulários, inclusive os enviados em segundo plano; senhas com hash nativo; upload restrito a imagens de até 5 MB (RNF-04); limite de tentativas no formulário de problemas.

## 8. Front-end: Blade + Alpine.js

- As páginas são **Blade renderizadas no servidor**, organizadas por módulo em `resources/views/<modulo>/`. Componentes reutilizáveis ficam em `resources/views/components/` (`<x-button>`, `<x-field>`, `<x-select-field>`, `<x-dialog>`, `<x-calendar>`, `<x-date-range-field>`, `<x-photo-field>`, `<x-money-field>`, `<x-switch>`, `<x-ajax-form>`…).
- **Alpine.js** cuida da interação. Cada componente maior fica em um arquivo de `resources/js/`, registrado em `app.js`:

| Módulo | Uso |
|---|---|
| `listing-editor.js` | Editor do anúncio: abre as etapas, envia os formulários em segundo plano, mostra os erros ao lado dos campos e recarrega as etapas afetadas |
| `booking-quote.js` | Resumo da solicitação recalculado pelo servidor a cada mudança do formulário |
| `date-range-picker.js` | Calendário de dois meses da busca, do anúncio e da reserva, com noites indisponíveis desabilitadas |
| `search-bar.js`, `price-range.js` | Barra de busca expansível e faixa de preço dos filtros |
| `photo-gallery.js` | Fotos do anúncio em tela cheia, com setas, teclado e gesto |
| `photo-cropper.js` | Recorte 1:1 das fotos de perfil e de pet |
| `page-scroll.js`, `phone-mask.js` | Trava da rolagem com modais abertos e máscara de telefone |

- Diálogos de confirmação (`confirm-action`) e avisos (`toast`) são eventos do navegador tratados por componentes únicos no layout.
- **Regra de negócio nunca fica só no front.** O preço exibido no anúncio e o resumo da reserva vêm do servidor ou são recalculados por ele; o calendário só orienta, e a solicitação confere os horários exatos.
- Layout **responsivo** de 360 px a 1920 px, sem rolagem horizontal (RNF-01). Estilo com Tailwind; todo elemento aparece com transição.
- Ações irreversíveis (pagamento, cancelamento, interrupção, arquivamento, exclusão) passam por confirmação que mostra o que vai acontecer (RNF-02).
- As páginas de erro (`resources/views/errors/`) usam um layout próprio, sem a navegação do site, porque podem ser exibidas antes da sessão ou do banco estarem disponíveis.
- Nenhum texto de interface fica escrito direto no Blade: usa-se `__('chave')` com os arquivos em `lang/pt_BR/` (ver [Localização](#13-localização)).

## 9. Banco de dados

- **MySQL 8 com InnoDB** em produção, pela necessidade de transações e de bloqueio de linha. Desenvolvimento e testes usam SQLite.
- O esquema é criado apenas por **migrations versionadas**. Os dados de demonstração vêm do `DemoSeeder`, rodado sob demanda (`php artisan db:seed --class=DemoSeeder`), todos fictícios (RNF-03). O `DatabaseSeeder` não cria nada.
- **Regras no banco:** `App\Support\Database\SchemaRules` cria restrições `CHECK` (listas de espécie e porte, valores positivos, partilha que fecha em `P`) e gatilhos que impedem apagar ou alterar registros históricos (`bookings`, `listings`, `messages`, `booking_events`, `wallet_entries`, `consents`). Elas só existem no MySQL e no PostgreSQL: são a última barreira, depois da validação da aplicação. Pets sem reservas podem ser apagados; os que participaram de reservas são protegidos pela chave estrangeira e arquivados.
- **Dinheiro em centavos, como inteiros** (`price_cents`, `refund_cents`). Nunca `float`. Tutor e anfitrião são arredondados ao centavo (meio para cima) e a plataforma recebe a diferença, de modo que a soma das partes sempre feche em `P` (RN-20, RNF-06).
- **Diária e ração por tipo de pet:** cada linha de `listing_rates` (espécie × porte) tem a diária e, opcionalmente, a descrição e o valor por dia da ração (RN-08).
- **Valores congelados:** diárias, ração (descrição e valor) e taxa são copiados para a reserva e para `booking_pets` na solicitação (RN-24).
- **Auditoria:** cada mudança de estado grava um registro em `booking_events` com data/hora, ator (usuário ou sistema), estado anterior, novo estado e motivo (RNF-12).
- **Carteira imutável:** lançamentos em `wallet_entries` nunca são alterados. Correções entram como lançamento de estorno (RNF-06).
- **Arquivar em vez de excluir:** pet ou anúncio vinculado a reservas é arquivado, não removido (RN-23). A exclusão de conta anonimiza o usuário e apaga rua, número e CEP dos seus anúncios.

**Concorrência na última vaga (RNF-05).** O pagamento é confirmado dentro de `CapacityService::reserve`, que trava a linha do anúncio antes de qualquer outra leitura e só então confere a capacidade:

```php
DB::transaction(function () use ($booking, $confirm): void {
    // O lock é a primeira leitura: as consultas seguintes já veem o que os outros gravaram.
    $listing = Listing::query()->whereKey($booking->listing_id)->lockForUpdate()->firstOrFail();
    $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

    if (! $this->isAvailable($listing, $locked->starts_at, $locked->ends_at, $locked->pets()->count())) {
        throw new NotEnoughSlotsException($locked->id);
    }

    $confirm($locked); // estado confirmed, retenção na carteira, notificação
}, self::ATTEMPTS);
```

Dois pagamentos simultâneos para a última vaga serializam no lock: o segundo enxerga a vaga já ocupada e é recusado, e a reserva continua aceita (RN-12). Esse cenário tem teste próprio na suíte `Concurrency`.

## 10. Rotinas agendadas

As transições por tempo não dependem de ação do usuário (RF-29, RN-17):

| Comando | Efeito | Regra |
|---|---|---|
| `bookings:expire-requests` | `requested` → `expired` após 48 h ou ao chegar o início | RN-11 |
| `bookings:expire-unpaid` | `accepted` → `expired` após 24 h ou ao chegar o início | RN-12 |
| `bookings:start-stays` | `confirmed` → `in_progress` na data/hora de entrada | RN-17 |
| `bookings:complete-stays` | `in_progress` → `completed` na data/hora de saída | RN-17 |
| `bookings:release-payments` | Libera automaticamente 3 dias após o fim ou a interrupção, marcando a devolução como presumida | RN-18 |

Como funcionam:

- Cada rotina é um **Command** (`app/Console/Commands/`) que só chama o `BookingScheduleService` ou o `BookingReleaseService`. A regra de transição não mora no comando.
- O agendamento fica em `routes/console.php`: todas rodam **a cada minuto**, com `withoutOverlapping`. Em desenvolvimento use `php artisan schedule:work`; em produção, um cron com `php artisan schedule:run` por minuto.
- As rotinas são **idempotentes**: reexecutar não gera efeito duplicado, porque cada comando só seleciona reservas que ainda estão no estado de origem e a transição é validada pelo serviço (RNF-07).
- Cada transição gera evento na reserva (RF-22) e notificação (RF-26).
- Sem o agendador rodando, **nenhuma** transição automática acontece. É uma dependência do ambiente.
- Nos testes, o tempo é simulado com `$this->travelTo(...)`, nunca com `sleep`.

## 11. Notificações e e-mail

- Cada evento da reserva dispara uma classe em `app/Notifications/`, nomeada no passado (`BookingConfirmed`, `PaymentReleased`), todas derivadas de `BookingNotification`. Os textos ficam em `lang/pt_BR/notifications.php`, um bloco por evento.
- Canais: **`database`** (avisos internos, com contador de não lidas no cabeçalho) e **`mail`** (SMTP configurado no ambiente). A redefinição de senha também sai por e-mail.
- Os e-mails usam o tema `resources/views/vendor/mail/html/themes/hospedapet.css`, com as cores do HospedaPet e link para a reserva. Não levam endereço completo nem dados além do necessário (RNF-03).
- Mensagens novas do chat notificam **apenas internamente**.
- **Falha de envio não desfaz a operação nem a notificação interna.** Em desenvolvimento, `MAIL_MAILER=log` grava o e-mail em `storage/logs`.
- O formulário "Reporte um problema" não envia e-mail: grava o relato no log da aplicação com `logger()->info()`.

## 12. Arquivos enviados

- Fotos de anúncios (1 a 10), de pets e de perfil, em JPG, PNG ou WebP de até 5 MB, ficam no disco `public` do Laravel. É preciso rodar `php artisan storage:link` uma vez por ambiente.
- As fotos de perfil e de pet são recortadas em 1:1 no navegador antes do envio; o servidor valida de novo o tipo e o tamanho.
- As fotos do anúncio são enviadas uma a uma pelo editor e podem ser reordenadas; a primeira é a capa.
- O `DemoSeeder` gera imagens lisas nas cores da marca, sem fotos de terceiros.

## 13. Localização

Atende ao RNF-13.

| Item | Definição |
|---|---|
| Idioma da interface | Português do Brasil (`APP_LOCALE=pt_BR`), via `lang/pt_BR/` |
| Textos | Sempre `__('arquivo.chave')`; nunca texto fixo no código ou no Blade |
| Validações | Mensagens e nomes de atributos traduzidos em `lang/pt_BR/validation.php` |
| Páginas de erro | 401, 403, 404, 405, 419, 429, 500 e 503 em `lang/pt_BR/errors.php` |
| Moeda | Reais, exibida como `R$ 1.234,56`; armazenada em centavos |
| Datas | Exibidas como `dd/mm/aaaa` |
| Fuso horário | `America/Sao_Paulo` |
| Código | Em inglês (classes, tabelas, colunas, rotas, commits) |

## 14. Configuração de negócio

Os parâmetros que a ERS fixa ficam em `config/hospedapet.php` e são lidos com `config('hospedapet.…')`, para serem ajustados sem mexer no código (ERS §4.1). Não há "números mágicos" no código. As páginas institucionais (Central de Ajuda, Opções de cancelamento, Recursos para anfitriões) leem os mesmos valores por meio de `App\Support\PolicyText`, então os textos acompanham as regras.

| Parâmetro | Valor | Regra |
|---|---|---|
| Taxa de serviço | 5% | RN-07, RN-19 |
| Prazo de resposta do anfitrião | 48 h | RN-11 |
| Prazo de pagamento do tutor | 24 h | RN-12 |
| Antecedência para reembolso integral | 12 h | RN-13 |
| Reembolso do tutor com menos de 12 h | 50% | RN-13 |
| Multa na interrupção pelo anfitrião | 15% da parte cumprida | RN-15 |
| Liberação automática | 3 dias (72 h) | RN-18 |
| Duração máxima da reserva | 30 diárias | RN-05 |
| Fotos por anúncio | 1 a 10 (até 5 MB) | RF-07 |
| Vagas por anúncio | até 50 | RN-03 |

## 15. Testes

- **Pest**, com `RefreshDatabase` nos testes de Feature, em SQLite na memória.
- **Unit** para os serviços e as regras de estado (`tests/Unit/`); **Feature** para os fluxos HTTP (`tests/Feature/`), incluindo as respostas JSON das telas que salvam em segundo plano.
- Regras RN-03 e RN-11 a RN-20 têm cobertura obrigatória, com tempo simulado e asserções exatas em centavos.
- Pagamentos simultâneos para a última vaga têm teste próprio na suíte `Concurrency`, que exige MySQL (RNF-05).
- O `DemoSeederTest` confere a massa de demonstração: uma reserva em cada estado, todas as espécies, partilhas que fecham em `P` e nenhuma reserva futura acima das vagas.
- A política completa está no [CONTRIBUTING.md](../CONTRIBUTING.md#testes).

## 16. Decisões de arquitetura

| Decisão | Motivo |
|---|---|
| Monólito Blade, sem SPA nem API separada | Equipe pequena, prazo curto e interações simples; reduz a superfície a manter (D-02) |
| Trocas em segundo plano pelas mesmas rotas web | O editor e o resumo da reserva ficam fluidos sem criar uma API; JSON quando pedido, redirect quando não |
| Camada de serviços fora dos controllers | Regras financeiras e de estados testáveis em isolamento (RNF-10, RNF-11) |
| Estado da reserva só muda pelo serviço do ciclo de vida | Fonte única de verdade; auditoria completa (RNF-12) |
| Valores em centavos inteiros | Evita erro de arredondamento; a soma sempre fecha (RN-20) |
| Bloqueio pessimista no pagamento | Garante zero excesso de vagas sob concorrência (RNF-05) |
| Ração por tipo de pet, na própria linha da diária | Pets diferentes não comem a mesma ração; a cotação lê a ração da diária do pet |
| Regras de integridade também no banco | Última barreira contra gravações fora da aplicação; só no MySQL/PostgreSQL |
| Policies por recurso, sem papéis persistidos | Conta única: tutor e anfitrião são papéis por ação, não por cadastro (D-01) |
| Sem painel administrativo | Fora do escopo; anúncios indevidos são removidos direto no banco (ERS §2.5) |
| Parâmetros em `config/hospedapet.php` | Ajuste sem alterar código, refletido também nos textos das páginas |
| Massa de demonstração apenas sob demanda | O banco começa vazio; a demonstração é criada de propósito antes da apresentação |

## 17. Estado atual e pendências

**Estado atual.** O MVP está completo: conta e perfil, pets (cães, gatos, pássaros, coelhos, porquinhos-da-índia, hamsters e tartarugas), anúncios por etapas, busca, reserva com cotação em tempo real, pagamento simulado, cancelamento, interrupção, liberação, carteira, mensagens, notificações, avaliações, páginas institucionais e páginas de erro em português. Toda a suíte passa em SQLite.

**Pendências e limitações conhecidas.**

- As regras do banco (gatilhos e `CHECK`) e o teste de concorrência só são exercitados em MySQL; antes da apresentação, rodar `php artisan migrate` e a suíte `Concurrency` no servidor MySQL.
- Os calendários tratam cada noite de meio-dia a meio-dia; horários diferentes são conferidos pela solicitação, que explica o conflito no resumo.
- Uma noite com uma vaga livre continua selecionável para reservas de dois pets; a cotação informa a falta de vaga.
- Pagamento real, saque, SMS/push, painel administrativo, reagendamento e app nativo seguem fora do escopo do MVP.
