# Guia de contribuição

Regras que todo código do HospedaPet segue. Na dúvida, prefira o que deixa o histórico limpo e o código fácil de revisar.

## Sumário

1. [Idioma](#idioma)
2. [Branches](#branches)
3. [Commits](#commits)
4. [Pull requests](#pull-requests)
5. [Nomenclatura](#nomenclatura)
6. [Comentários](#comentários)
7. [Testes](#testes)
8. [Glossário de domínio](#glossário-de-domínio)
9. [Definição de pronto](#definição-de-pronto)

---

## Idioma

| O quê | Idioma |
|---|---|
| Código: classes, métodos, variáveis, rotas, tabelas, colunas, enums, arquivos | **Inglês** |
| Commits, nomes de branch, títulos de PR | **Inglês** |
| Mensagens de log e exceções internas | **Inglês** |
| Tudo que o usuário vê: telas, botões, validações, e-mails, notificações | **Português (pt-BR)** |
| Descrição de PR e comentários de revisão | Português ou inglês |

- Nenhum texto de interface fica escrito direto no código ou no Blade: use `__('…')` com os arquivos em `lang/pt_BR/`.
- As mensagens de validação ficam traduzidas em `lang/pt_BR/validation.php`, incluindo os nomes dos atributos.
- Datas são exibidas em `dd/mm/aaaa`, valores em `R$ 1.234,56` e o fuso é `America/Sao_Paulo`.

```php
// ✗
return back()->with('error', 'Não há vagas disponíveis');

// ✓
return back()->with('error', __('bookings.no_capacity'));
```

---

## Branches

O fluxo é o GitHub Flow: só existe a `main` e branches curtas que saem dela.

- **`main`** é protegida: sempre estável e executável. Nada entra sem PR aprovado e CI verde.
- **Uma branch por tarefa do Jira** (que corresponde a um pacote da EAP).
- **Formato:** `<tipo>/<CHAVE-JIRA>-<descricao-curta>`

| Tipo | Uso | Exemplo |
|---|---|---|
| `feature/` | funcionalidade nova | `feature/HP-34-booking-capacity-check` |
| `fix/` | correção de defeito | `fix/HP-58-refund-rounding` |
| `refactor/` | mudança interna sem alterar comportamento | `refactor/HP-41-extract-pricing-service` |
| `test/` | só testes | `test/HP-62-settlement-scenarios` |
| `docs/` | documentação | `docs/HP-12-readme-setup` |
| `chore/` | configuração, dependências, CI | `chore/HP-07-ci-pint` |

- A descrição vai em inglês, `kebab-case`, com no máximo ~5 palavras.
- Branches duram no máximo alguns dias. Se a tarefa for maior, divida em PRs menores.
- Atualize a branch com `git rebase origin/main`. Não faça merge da `main` para dentro da branch.

---

## Commits

### Commits atômicos

**Cada commit é uma unidade pequena, completa e estável.** Depois de qualquer commit do histórico:

- a aplicação sobe e os testes passam;
- a mudança faz sentido sozinha e pode ser revertida sozinha;
- não há código pela metade, quebrado ou "a terminar no próximo commit".

Uma funcionalidade vira **uma sequência** desses commits, nunca um commit gigante com tudo e nunca vários commits quebrados.

**✓ Bom: a funcionalidade "verificação de vagas no pagamento" em commits estáveis**

```
feat(listings): add capacity column to listings
feat(booking): add CapacityService to count occupied slots in a period
test(booking): cover capacity limits with overlapping bookings
feat(booking): lock listing and check capacity when confirming payment
test(booking): ensure concurrent payments never exceed capacity
feat(booking): show pt-BR message when no slots are left
```

Cada linha funciona sozinha. A migration vem com o model ajustado; o serviço vem com os seus testes; a regra no pagamento só entra quando o serviço já existe.

**✗ Ruim: um commit com tudo**

```
feat: booking payment, capacity, wallet, emails and dashboard
```

**✗ Ruim: pedaços que não funcionam sozinhos**

```
wip
add method
fix
fix tests
now it works
```

**Regras práticas**

- O que depende um do outro vai no mesmo commit: migration + model + factory; serviço + seus testes; rota + controller + view mínima.
- O que é independente vai em commits separados: refatoração em um commit, comportamento novo em outro, formatação em outro.
- Use `git add -p` para escolher exatamente o que entra em cada commit.
- Ajustes depois da revisão: `git commit --fixup <sha>` e, antes do merge, `git rebase -i --autosquash origin/main`. Assim o histórico final não carrega commits do tipo "fix review".
- Nunca faça commit de código comentado, `dd()`, `dump()`, arquivos `.env` ou credenciais.

### Formato (Conventional Commits)

```
<type>(<scope>): <summary>

<body opcional: o porquê da mudança>

Refs: <CHAVE-JIRA>
```

- **type:** `feat`, `fix`, `refactor`, `test`, `docs`, `style`, `perf`, `chore`, `build`, `ci`
- **scope:** o módulo, de preferência um destes: `auth`, `account`, `pets`, `listings`, `search`, `booking`, `payment`, `wallet`, `notifications`, `mail`, `messages`, `reviews`, `scheduler`, `ui`, `db`, `docs`
- **summary:** em inglês, no imperativo ("add", não "added"), minúsculo, sem ponto final, até 72 caracteres
- **body:** explica o **porquê** quando ele não é óbvio, sem repetir o que o diff mostra
- **Mudança incompatível:** use `!` (`feat(booking)!: …`) e um rodapé `BREAKING CHANGE:`

```
fix(wallet): give rounding remainder to the platform

Tutor and host amounts are rounded half-up; assigning the remainder to
the platform guarantees that the three parts always add up to the
amount paid (RN-20).

Refs: HP-58
```

---

## Pull requests

- **Um PR por tarefa do Jira.** Se ficar grande, divida a tarefa.
- **PRs pequenos:** como referência, até ~400 linhas alteradas, sem contar arquivos gerados e lockfiles. Acima disso, justifique na descrição.
- **Título** no mesmo formato de commit: `feat(booking): check capacity on payment (HP-34)`.
- **Descrição** pelo modelo `.github/pull_request_template.md`: o quê, por quê, como testar, prints de tela e checklist.
- **Para entrar na `main`:**
  - CI verde (`php artisan test` e `pint --test`);
  - pelo menos **1 aprovação** de outro integrante;
  - nenhuma conversa de revisão em aberto;
  - branch atualizada com a `main`.
- **Merge:** use **Rebase and merge**, para manter os commits atômicos no histórico. Não use *Squash and merge*, que juntaria tudo em um commit só.
- Quem abre o PR faz o merge depois da aprovação e apaga a branch.
- Use PR em **Draft** para pedir opinião antes de terminar.
- Na revisão, aponte problemas de regra de negócio, legibilidade, testes e segurança. Preferências pessoais de estilo ficam a cargo do Pint.

---

## Nomenclatura

O estilo segue a PSR-12, aplicada pelo **Laravel Pint** (`./vendor/bin/pint`). Rode antes de cada commit.

| Elemento | Convenção | Exemplo |
|---|---|---|
| Classes | PascalCase, singular | `Booking`, `Listing`, `WalletEntry` |
| Controllers | `<Recurso>Controller`, métodos REST | `BookingController@store` |
| Ações fora do REST | controller invocável, um por ação | `ConfirmBookingPaymentController` |
| Serviços (regras) | `<Assunto>Service` | `PricingService`, `CapacityService`, `SettlementService` |
| Form Requests | `<Verbo><Recurso>Request` | `StoreListingRequest`, `CancelBookingRequest` |
| Policies | `<Model>Policy` | `BookingPolicy` |
| Enums | PascalCase, *backed enum* | `BookingStatus::Confirmed` → `'confirmed'` |
| Notifications | evento no passado | `BookingConfirmed`, `PaymentReleased` |
| Comandos agendados | verbo + objeto | `ExpirePendingBookings` → `bookings:expire-pending` |
| Métodos | camelCase, começando com verbo | `confirmPayment()`, `calculateRefund()` |
| Booleanos | `is`/`has`/`can` | `isAvailable()`, `$hasOwnFood` |
| Variáveis | camelCase, nome completo | `$occupiedSlots`, não `$os` |
| Tabelas | snake_case, plural | `bookings`, `wallet_entries` |
| Colunas | snake_case | `daily_rate_cents`, `starts_at` |
| Dinheiro | inteiro em centavos, sufixo `_cents` | `price_cents`, `refund_cents` |
| Datas/horas | sufixo `_at` | `accepted_at`, `returned_at` |
| Chaves estrangeiras | `<model>_id` | `listing_id`, `pet_owner_id` |
| Rotas nomeadas | `recurso.acao` | `bookings.confirm-payment` |
| Views Blade | `kebab-case`, pasta por módulo | `bookings/show.blade.php` |
| Componentes Blade | `kebab-case` | `<x-booking-status-badge>` |
| Chaves de tradução | `arquivo.chave_snake` | `__('bookings.no_capacity')` |

**Onde fica cada coisa**

- **Controller:** recebe a request, chama um serviço e retorna a resposta. Sem regra de negócio.
- **Regras de negócio:** em `app/Services`, que é onde se testa.
- **Valores de regra** (taxa, prazos, percentuais): em `config/hospedapet.php`, lidos com `config('hospedapet.service_fee_percent')`. Nunca números mágicos no código.
- **Alpine.js:** só para interação local (abrir modal, alternar campos, somar valores na tela). Regra de negócio nunca fica só no front.

---

## Comentários

**Código bom não precisa de comentário para dizer o que faz.** Comente apenas o **porquê** quando ele não fica claro pelo código.

✓ **Quando comentar**
- Referência a uma regra de negócio que não é óbvia, com o ID da ERS:
  ```php
  // RN-15: host-initiated interruption only takes effect after the tutor accepts.
  ```
- Uma decisão contraintuitiva ou um *workaround*, com o motivo.
- PHPDoc apenas quando o tipo não se expressa em PHP (ex.: `@return Collection<int, Booking>`).

✗ **Nunca**
- Comentar o que o código já diz:
  ```php
  // gets the booking
  $booking = Booking::find($id);
  ```
- Deixar código comentado: o Git guarda o histórico.
- Deixar `TODO` sem chave do Jira: use `// TODO(HP-71): …` ou abra uma tarefa.
- Usar cabeçalhos decorativos, assinaturas de autor ou PHPDoc que só repete a assinatura.

Se um trecho precisa de comentário para ser entendido, primeiro tente renomear ou extrair um método.

---

## Testes

### Obrigatório

Toda **ação central** e toda **regra de negócio** tem teste automatizado no mesmo PR que a introduz ou altera.

| Área | O que precisa estar coberto |
|---|---|
| Estados da reserva | Todas as transições válidas e a rejeição das inválidas |
| Prazos (RN-11, RN-12) | Expiração em 48 h e 24 h e no início da estadia, com tempo simulado |
| Capacidade (RN-03) | Sobreposição de períodos, indisponibilidade e pagamentos concorrentes para a última vaga |
| Preços (RN-04 a RN-07, RN-24) | Diárias, ração, taxa de 5% e valores congelados |
| Cancelamento e interrupção (RN-13 a RN-16) | Os cenários de 100%, 50%, sem reembolso e proporcional + 15%, conferidos ao centavo |
| Liquidação (RN-17 a RN-20) | Liberação manual e automática; soma tutor + anfitrião + plataforma = valor pago |
| Autorização | Usuário não acessa nem altera reserva, anúncio, pet ou mensagem de outra pessoa |
| Ações HTTP principais | Cadastro, anúncio, busca, solicitação, aceite, pagamento, cancelamento, avaliação |

### Como escrever

- **Unit tests** para serviços (`tests/Unit/Services/…`); **feature tests** para fluxos HTTP (`tests/Feature/…`).
- O nome do teste descreve a regra, em inglês:
  ```php
  public function test_tutor_gets_half_refund_when_cancelling_less_than_12_hours_before_start(): void
  ```
- Use factories e estados (`Booking::factory()->confirmed()->create()`), nunca IDs fixos.
- Para tempo, use `$this->travelTo(...)` e nunca `sleep`.
- Para dinheiro, faça asserções exatas em centavos (`assertSame(23625, $refund)`), nunca com `float`.
- Notificações e e-mails: use `Notification::fake()` e confirme o envio para quem deve receber.
- Não teste o framework (ex.: se o Eloquent salva). Teste o **nosso** comportamento.
- Um teste quebrado nunca é ignorado ou apagado para o CI passar: corrija o código ou o teste no mesmo PR.

---

## Glossário de domínio

Termos do negócio (pt-BR, como na ERS) e os nomes usados no código:

| Domínio (pt-BR) | Código (en) |
|---|---|
| Usuário | `User` |
| Tutor (quem contrata) | `pet owner`: `pet_owner_id` |
| Anfitrião (quem hospeda) | `host`: `host_id` |
| Pet / espécie / porte | `Pet` / `species` / `size` (`small`, `medium`, `large`) |
| Anúncio | `Listing` |
| Vagas | `capacity` |
| Diária (por espécie × porte) | `ListingRate`: `daily_rate_cents` |
| Ração oferecida | `ListingFood` |
| Indisponibilidade | `UnavailablePeriod` |
| Reserva | `Booking` |
| Pets da reserva | `BookingPet` |
| Remédios | `medication_instructions` |
| Petshop | `pet_shop_*` (informativo) |
| Evento da reserva | `BookingEvent` |
| Valor base / preço ao tutor | `base_amount_cents` / `price_cents` |
| Taxa de serviço | `service fee` |
| Carteira / lançamento | `wallet` / `WalletEntry` |
| Reembolso / repasse / liberação | `refund` / `payout` / `release` |
| Interrupção | `interruption` |
| Avaliação / reputação | `Review` / `rating` |
| Mensagem | `Message` |

Estados da reserva (`BookingStatus`): `requested`, `accepted`, `confirmed`, `in_progress`, `completed`, `interrupted`, `declined`, `expired`, `cancelled`.

O modelo de dados da ERS (§7) usa nomes em português para facilitar a leitura do documento. No código, valem os nomes desta tabela.

---

## Definição de pronto

Uma tarefa só vai para "Concluído" no Jira quando:

- [ ] cumpre os critérios de aceitação do requisito na ERS;
- [ ] tem testes para as ações e regras que toca, e a suíte inteira passa;
- [ ] `pint --test` passa;
- [ ] todos os textos de interface estão em pt-BR e vêm de `lang/pt_BR`;
- [ ] os commits são atômicos e seguem o formato acima;
- [ ] o PR foi aprovado e o merge foi feito com Rebase and merge;
- [ ] a documentação (README ou docs) foi atualizada, se o comportamento ou o setup mudou.