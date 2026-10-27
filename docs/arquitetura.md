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
9. [Banco de dados: MySQL](#9-banco-de-dados-mysql)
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

O HospedaPet é uma **aplicação web monolítica**, renderizada no servidor, com interações leves no navegador. Não há API separada, aplicativo nativo nem integração com serviços financeiros ou de mapas (ERS §2.1).

```mermaid
flowchart LR
    B[Navegador<br/>Blade + Alpine.js] -->|HTTP| W[Laravel<br/>rotas, middleware, controllers]
    W --> S[Services<br/>regras de negócio]
    S --> M[Models Eloquent]
    M --> D[(MySQL 8<br/>InnoDB)]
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
| Front-end | Blade + Alpine.js | Renderização no servidor; Alpine só para interação local |
| Assets | Vite, Tailwind CSS | `npm run dev` / `npm run build` |
| Banco de dados | MySQL 8, motor InnoDB | Transações e bloqueio de linha |
| Rotinas | Agendador do Laravel | `schedule:run` a cada minuto, via cron |
| Notificações | Laravel Notifications | Canais `database` e `mail` |
| Autenticação | Laravel Breeze (Blade), sessão nativa | Sem API tokens no MVP |
| Testes | Pest sobre PHPUnit | `php artisan test` |
| Estilo | Laravel Pint (PSR-12) | `./vendor/bin/pint` |

## 3. Camadas e responsabilidades

A aplicação segue o MVC do Laravel, com uma camada de serviços entre os controllers e os models. A regra de dependência é de cima para baixo: uma camada só conhece as de baixo.

| Camada | Responsabilidade | Não deve |
|---|---|---|
| **Rotas** (`routes/`) | Mapear URL e verbo para um controller, com os middleware | Conter lógica |
| **Controllers** | Receber a request já validada, chamar um serviço, devolver a resposta (view ou redirect) | Conter regra de negócio ou consulta complexa |
| **Form Requests** | Validar a entrada e autorizar o acesso básico à ação | Conter regra de negócio |
| **Policies** | Decidir se o usuário pode agir sobre aquele recurso | Alterar dados |
| **Services** | Concentrar as regras de negócio, os cálculos e as transições de estado | Conhecer HTTP (`Request`, `redirect`) |
| **Models** | Representar as tabelas, relações, casts e escopos de consulta | Orquestrar fluxos |
| **Enums** | Valores fixos do domínio (estados, espécie, porte, tipos de lançamento) | |
| **Notifications** | Montar e enviar avisos internos e e-mails | Decidir quando enviar |
| **Commands** | Ponto de entrada das rotinas agendadas; delegam a um serviço | Conter a regra |
| **Views Blade** | Apresentação | Conter regra de negócio |

Princípio central (RNF-10): **regras financeiras e de estados ficam em classes de serviço testáveis**, nunca em controllers, views ou models.

## 4. Estrutura de pastas

```
app/
├── Console/Commands/   # rotinas agendadas (expirar, iniciar, concluir, liberar)
├── Enums/              # BookingStatus, PetSpecies, PetSize, WalletEntryType…
├── Http/
│   ├── Controllers/    # finos: request → serviço → resposta
│   └── Requests/       # Form Requests (validação)
├── Models/             # Eloquent
├── Notifications/      # eventos da reserva e redefinição de senha
├── Policies/           # autorização por recurso
├── Providers/
└── Services/           # regras de negócio
config/hospedapet.php   # parâmetros de negócio
database/
├── migrations/         # versionadas
├── factories/
└── seeders/            # massa de dados fictícios da demonstração
lang/pt_BR/             # todos os textos da interface
resources/
├── css/ js/            # entradas do Vite e Alpine
└── views/              # Blade, uma pasta por módulo
routes/web.php
tests/
├── Feature/            # fluxos HTTP
└── Unit/Services/      # regras de negócio
docs/                   # este documento
```

As convenções de nome (classes, tabelas, colunas, rotas, chaves de tradução) estão no [CONTRIBUTING.md](../CONTRIBUTING.md#nomenclatura). O glossário domínio (pt-BR) → código (inglês) está na [mesma página](../CONTRIBUTING.md#glossário-de-domínio).

## 5. Ciclo de uma requisição

Exemplo: o tutor confirma o pagamento de uma reserva aceita (RF-17).

```mermaid
sequenceDiagram
    participant T as Tutor (navegador)
    participant R as Rota + middleware
    participant C as Controller
    participant P as Policy / Form Request
    participant S as Services
    participant DB as MySQL

    T->>R: POST /bookings/{id}/pay
    R->>R: auth, verified, CSRF
    R->>C: despacha
    C->>P: autoriza (BookingPolicy) e valida
    P-->>C: ok
    C->>S: confirmar pagamento
    S->>DB: BEGIN
    S->>DB: SELECT … FOR UPDATE (anúncio)
    S->>S: checar capacidade (RN-03)
    S->>DB: atualizar estado, lançar na carteira, registrar evento
    S->>DB: COMMIT
    S-->>C: resultado
    C-->>T: redirect + mensagem pt-BR
```

Notificações e e-mails são disparados **depois** do commit. Uma falha de envio nunca desfaz a operação (RF-30).

## 6. Camada de serviços

Os serviços recebem dados já validados, executam a regra e lançam exceções de domínio quando a operação é inválida. Os controllers traduzem essas exceções em mensagens para o usuário.

| Serviço | Responsabilidade | Regras / requisitos |
|---|---|---|
| Ciclo de vida da reserva | Única porta de entrada para mudar o estado de uma reserva; aceita só as transições da ERS §3.2; registra cada transição em `booking_events` | RF-22, RNF-12 (EAP 1.5.1) |
| `CapacityService` | Conta as vagas ocupadas em um período e informa se há espaço | RN-03 (EAP 1.5.2) |
| `PricingService` | Calcula diárias, valor base `V` e preço ao tutor `P`, e congela os valores | RN-04 a RN-07, RN-24 (EAP 1.5.3) |
| `SettlementService` | Calcula reembolso, repasse e taxa; lança na carteira; garante `tutor + anfitrião + plataforma = P` | RN-13 a RN-20 (EAP 1.5.5 a 1.5.7) |

**Fonte única de verdade para o estado:** nenhuma tela, rotina ou controller altera `bookings.status` diretamente. Tudo passa pelo serviço do ciclo de vida. Isso evita estados inconsistentes entre tutor e anfitrião, que é o principal risco desse pacote.

```mermaid
stateDiagram-v2
    [*] --> requested
    requested --> accepted: anfitrião aceita (≤ 48 h)
    requested --> declined: anfitrião recusa
    requested --> cancelled: tutor desiste
    requested --> expired: 48 h sem resposta
    accepted --> confirmed: tutor paga (≤ 24 h, com vaga)
    accepted --> cancelled: desistência
    accepted --> expired: 24 h sem pagamento
    confirmed --> cancelled: cancelamento antes do início
    confirmed --> in_progress: chegou a data/hora de entrada
    in_progress --> completed: chegou a data/hora de saída
    in_progress --> interrupted: tutor interrompe, ou anfitrião com aceite
    completed --> [*]: pagamento liberado
    interrupted --> [*]: pagamento liberado
```

Os nomes dos serviços e do ciclo de vida acima seguem o CONTRIBUTING e a EAP; classes ainda não implementadas podem receber ajustes de nome na revisão do PR que as introduzir.

## 7. Autorização e validação

- **Autenticação:** sessão nativa do Laravel (Breeze). Páginas restritas redirecionam ao login (RF-02).
- **Autorização:** uma **Policy por recurso** (`BookingPolicy`, `ListingPolicy`, `PetPolicy`, `MessagePolicy`). Toda ação sobre reserva, anúncio, pet e mensagem é autorizada (RNF-04).
- **Sem papéis persistidos:** quem é tutor ou anfitrião de uma reserva sai dos campos da própria reserva (`pet_owner_id`, `host_id`), e o dono de um anúncio sai de `listings.user_id`. As Policies comparam o usuário autenticado com esses campos.
- **Validação:** sempre no servidor, em **Form Requests** (`StoreListingRequest`, `CancelBookingRequest`…), com mensagens em pt-BR.
- **Segurança:** CSRF em todos os formulários, senhas com hash nativo, upload restrito a imagens de até 5 MB (RNF-04).

## 8. Front-end: Blade + Alpine.js

- As páginas são **Blade renderizadas no servidor**, organizadas por módulo em `resources/views/<modulo>/`. Componentes reutilizáveis ficam em `resources/views/components/` (`<x-…>`).
- **Alpine.js** cuida só de interação local: abrir modal, alternar campos, somar valores na tela. É iniciado em `resources/js/app.js`.
- **Regra de negócio nunca fica só no front.** Um valor mostrado pelo Alpine (por exemplo, o resumo de preço) é sempre recalculado e validado pelo servidor.
- Layout **responsivo** de 360 px a 1920 px, sem rolagem horizontal (RNF-01). Estilo com Tailwind.
- Ações irreversíveis (pagamento, cancelamento, interrupção) passam por tela de confirmação que mostra os valores envolvidos (RNF-02).
- Nenhum texto de interface fica escrito direto no Blade: usa-se `__('chave')` com os arquivos em `lang/pt_BR/` (ver [Localização](#13-localização)).

## 9. Banco de dados: MySQL

- **MySQL 8 com InnoDB**, pela necessidade de transações e de bloqueio de linha.
- O esquema é criado apenas por **migrations versionadas**; os dados de demonstração vêm de **seeders** e **factories**, todos fictícios (RNF-03). O modelo conceitual está na ERS §7.
- **Dinheiro em centavos, como inteiros** (`price_cents`, `refund_cents`). Nunca `float`. Tutor e anfitrião são arredondados ao centavo (meio para cima) e a plataforma recebe a diferença, de modo que a soma das partes sempre feche em `P` (RN-20, RNF-06).
- **Valores congelados:** diárias, ração e taxa são copiados para a reserva na solicitação (RN-24).
- **Auditoria:** cada mudança de estado grava um registro em `booking_events` com data/hora, ator (usuário ou sistema), estado anterior, novo estado e motivo (RNF-12).
- **Carteira imutável:** lançamentos em `wallet_entries` nunca são alterados. Correções entram como lançamento de estorno (RNF-06).
- **Arquivar em vez de excluir:** pet ou anúncio vinculado a reservas é arquivado, não removido (RN-23).

**Concorrência na última vaga (RNF-05).** O pagamento é confirmado em uma transação que trava a linha do anúncio e só então confere a capacidade:

```php
DB::transaction(function () use ($booking) {
    $listing = Listing::whereKey($booking->listing_id)->lockForUpdate()->first();

    // RN-03 / RN-12: sem vaga, o pagamento é recusado e a reserva continua Aceita
    $capacity->assertAvailable($listing, $booking);

    $lifecycle->confirm($booking);
});
```

Dois pagamentos simultâneos para a última vaga serializam no lock: o segundo enxerga a vaga já ocupada e é recusado. Esse cenário tem teste obrigatório.

## 10. Rotinas agendadas

As transições por tempo não dependem de ação do usuário (RF-29, RN-17):

| Rotina | Efeito | Regra |
|---|---|---|
| Expirar solicitações | `requested` → `expired` após 48 h ou ao chegar o início | RN-11 |
| Expirar aceites | `accepted` → `expired` após 24 h ou ao chegar o início | RN-12 |
| Iniciar estadias | `confirmed` → `in_progress` na data/hora de entrada | RN-17 |
| Concluir estadias | `in_progress` → `completed` na data/hora de saída | RN-17 |
| Liberar pagamentos | Libera automaticamente 3 dias após o fim ou a interrupção, marcando a devolução como presumida | RN-18 |

Como funcionam:

- Cada rotina é um **Command** (`app/Console/Commands/`) que só chama o serviço do ciclo de vida. A regra de transição não mora no comando.
- O agendador roda **a cada minuto**. Em desenvolvimento use `php artisan schedule:work`; em produção, um cron com `php artisan schedule:run` por minuto.
- As rotinas são **idempotentes**: reexecutar não gera efeito duplicado, porque cada comando só seleciona reservas que ainda estão no estado de origem e a transição é validada pelo serviço (RNF-07).
- Meta: transições efetivadas em até 5 minutos após o horário previsto.
- Cada transição gera evento na reserva (RF-22) e notificação (RF-26).
- Sem o agendador rodando, **nenhuma** transição automática acontece. É uma dependência do ambiente.
- Nos testes, o tempo é simulado com `$this->travelTo(...)`, nunca com `sleep`.

## 11. Notificações e e-mail

- Cada evento da reserva dispara uma classe em `app/Notifications/`, nomeada no passado (`BookingConfirmed`, `PaymentReleased`).
- Canais: **`database`** (avisos internos, com contador de não lidas) e **`mail`** (SMTP configurado no ambiente). A redefinição de senha também sai por e-mail.
- Os e-mails usam **templates Blade próprios**, responsivos, com a identidade visual do HospedaPet e link para a reserva. Não levam endereço completo nem dados além do necessário (RNF-03).
- Mensagens novas do chat notificam **apenas internamente**.
- **Falha de envio não desfaz a operação nem a notificação interna.** Em desenvolvimento, `MAIL_MAILER=log` grava o e-mail em `storage/logs`.

## 12. Arquivos enviados

Fotos de anúncios (1 a 10, JPG/PNG/WebP, até 5 MB) e de pets ficam no disco `public` do Laravel. É preciso rodar `php artisan storage:link` uma vez por ambiente.

## 13. Localização

Atende ao RNF-13.

| Item | Definição |
|---|---|
| Idioma da interface | Português do Brasil (`APP_LOCALE=pt_BR`), via `lang/pt_BR/` |
| Textos | Sempre `__('arquivo.chave')`; nunca texto fixo no código ou no Blade |
| Validações | Mensagens e nomes de atributos traduzidos em `lang/pt_BR/validation.php` |
| Moeda | Reais, exibida como `R$ 1.234,56`; armazenada em centavos |
| Datas | Exibidas como `dd/mm/aaaa` |
| Fuso horário | `America/Sao_Paulo` |
| Código | Em inglês (classes, tabelas, colunas, rotas, commits) |

## 14. Configuração de negócio

Os parâmetros que a ERS fixa ficam em `config/hospedapet.php` e são lidos com `config('hospedapet.…')`, para serem ajustados sem mexer no código (ERS §4.1). Não há "números mágicos" no código.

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

## 15. Testes

- **Pest** sobre PHPUnit, com `RefreshDatabase` nos testes de Feature.
- **Unit** para os serviços (`tests/Unit/Services/`); **Feature** para os fluxos HTTP (`tests/Feature/`).
- Regras RN-03 e RN-11 a RN-20 têm cobertura obrigatória, com tempo simulado e asserções exatas em centavos.
- Pagamentos simultâneos para a última vaga têm teste próprio (RNF-05).
- A política completa está no [CONTRIBUTING.md](../CONTRIBUTING.md#testes). A integração contínua roda `php artisan test` e `pint --test` (EAP 1.2.6).

## 16. Decisões de arquitetura

| Decisão | Motivo |
|---|---|
| Monólito Blade, sem SPA nem API separada | Equipe pequena, prazo curto e interações simples; reduz a superfície a manter (D-02) |
| Camada de serviços fora dos controllers | Regras financeiras e de estados testáveis em isolamento (RNF-10, RNF-11) |
| Estado da reserva só muda pelo serviço do ciclo de vida | Fonte única de verdade; auditoria completa (RNF-12) |
| Valores em centavos inteiros | Evita erro de arredondamento; a soma sempre fecha (RN-20) |
| Bloqueio pessimista no pagamento | Garante zero excesso de vagas sob concorrência (RNF-05) |
| Policies por recurso, sem papéis persistidos | Conta única: tutor e anfitrião são papéis por ação, não por cadastro (D-01) |
| Sem painel administrativo | Fora do escopo; anúncios indevidos são removidos direto no banco (ERS §2.5) |
| Parâmetros em `config/hospedapet.php` | Ajuste sem alterar código |
| Alpine.js apenas para interação local | Regra de negócio nunca depende do navegador |

## 17. Estado atual e pendências

Hoje o repositório contém apenas o esqueleto do Laravel 13 com Breeze (autenticação, perfil e layouts). Tudo o que este documento descreve além disso é o **desenho a seguir** nos próximos pacotes. Pontos a ajustar na base atual:

- `config/app.php` ainda tem `'timezone' => 'UTC'`; deve passar a `America/Sao_Paulo` (RNF-13).
- `APP_LOCALE` está `en` no `.env.example`; deve ser `pt_BR`, e a pasta `lang/pt_BR/` precisa ser criada.
- `config/hospedapet.php` ainda não existe.
- Faltam `app/Services`, `app/Enums`, `app/Policies`, `app/Notifications` e `app/Console/Commands`.
- O `.env.example` usa SQLite por padrão; a ERS define MySQL 8.
- O modelo de dados (EAP 1.2.9) e o ciclo de vida da reserva (EAP 1.5.1) ainda serão implementados.
