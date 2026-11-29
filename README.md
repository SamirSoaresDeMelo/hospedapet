# HospedaPet

Marketplace web de hospedagem domiciliar para pets. Qualquer pessoa pode anunciar que hospeda animais em casa e, com a mesma conta, contratar a hospedagem oferecida por outras pessoas.

Projeto acadêmico da disciplina de Gerência de Projetos de Software, desenvolvido pela **Equipe LifeTech**. O objetivo é entregar um MVP funcional, sem operação comercial e sem movimentação financeira real.

> **Status:** em desenvolvimento. Congelamento de funcionalidades em 15/11/2026, encerramento em 27/11/2026 e apresentação em 04/12/2026.

---

## Sumário

- [Funcionalidades](#funcionalidades)
- [Regras de negócio principais](#regras-de-negócio-principais)
- [Stack](#stack)
- [Arquitetura](#arquitetura)
- [Como rodar localmente](#como-rodar-localmente)
- [Rotinas agendadas e e-mails](#rotinas-agendadas-e-e-mails)
- [Testes](#testes)
- [Documentação do projeto](#documentação-do-projeto)
- [Equipe](#equipe)
- [Como contribuir](#como-contribuir)

---

## Funcionalidades

**Conta e perfil**
- Conta única: o mesmo usuário atua como tutor e/ou anfitrião
- Cadastro, login, redefinição de senha por e-mail, consentimento LGPD e exclusão de conta com anonimização
- Cadastro de pets (espécie, porte, raça, idade, necessidades especiais)

**Anúncios (anfitrião)**
- Anúncio com endereço, fotos e número de vagas (pets simultâneos)
- Diária por espécie × porte
- Ração oferecida, com valor adicional e compatibilidade por espécie × porte
- Calendário de indisponibilidade; publicar, pausar e arquivar

**Busca e reserva (tutor)**
- Busca por cidade/bairro, período, espécie, porte, quantidade de pets, preço e ração compatível
- Solicitação de reserva com escolha de ração por pet, instruções de remédios e petshop (informativo)
- Pagamento simulado, cancelamento, interrupção e confirmação de devolução do pet

**Núcleo e comunicação**
- Máquina de estados da reserva com histórico de eventos
- Controle de capacidade por vagas, sem excesso mesmo com pagamentos simultâneos
- Carteira simulada com saldo e extrato; taxa de serviço de 5%
- Painel de reservas (visões de tutor e de anfitrião), mensagens por reserva, notificações internas e por e-mail
- Avaliação pós-estadia e reputação do anfitrião

Fora do escopo do MVP: pagamento real, saque, SMS/push, painel administrativo, reagendamento, app nativo. A lista completa está na Declaração do Escopo.

---

## Regras de negócio principais

O detalhamento (RN-01 a RN-24) está na **Especificação de Requisitos de Software (ERS)**. Resumo das regras que mais afetam o código:

| Regra | Resumo |
|---|---|
| Ciclo da reserva | `requested → accepted → confirmed → in_progress → completed`, com saídas para `declined`, `expired`, `cancelled` e `interrupted` |
| Prazos | O anfitrião responde em até 48 h; o tutor paga em até 24 h após o aceite; ambos os prazos vencem no início da estadia |
| Capacidade | A soma de pets em reservas confirmadas ou em andamento nunca excede as vagas do anúncio, verificada na mesma transação do pagamento |
| Valores | Valor base `V` = diárias + ração; preço ao tutor `P = V × 1,05`; valores congelados na solicitação |
| Cancelamento | Pelo anfitrião: 100% de reembolso. Pelo tutor: 100% com 12 h ou mais de antecedência, 50% com menos |
| Interrupção | Pelo tutor: imediata, sem reembolso. Pelo anfitrião: exige aceite do tutor; reembolso da parte restante + 15% da parte cumprida |
| Liberação | Após o fim da estadia, o tutor confirma a devolução do pet; sem confirmação, a liberação é automática em 3 dias |
| Dinheiro | Valores sempre em **centavos (inteiros)**. Tutor e anfitrião são arredondados; a plataforma recebe a diferença, então a soma sempre fecha |

Os parâmetros (taxa, prazos, percentuais) ficam em `config/hospedapet.php`, nunca fixos no código.

---

## Stack

| Camada | Tecnologia |
|---|---|
| Back-end | PHP 8.2+, Laravel 11+ |
| Front-end | Blade + Alpine.js, assets com Vite |
| Banco de dados | MySQL 8 (InnoDB) |
| Rotinas | Agendador do Laravel (`schedule:run` a cada minuto) |
| E-mail | Notificações do Laravel (canal `mail`) via SMTP |
| Testes | PHPUnit (`php artisan test`) |
| Estilo de código | Laravel Pint (PSR-12) |

---

## Arquitetura

Aplicação monolítica MVC. Controllers ficam finos e as regras de negócio ficam em classes de serviço testáveis.

```
app/
├── Enums/            # BookingStatus, PetSpecies, PetSize, WalletEntryType…
├── Http/
│   ├── Controllers/  # orquestram request → serviço → resposta
│   └── Requests/     # validação (Form Requests)
├── Models/           # Eloquent
├── Notifications/    # notificações internas e e-mails
├── Policies/         # autorização por recurso
├── Services/         # regras de negócio (estados, capacidade, preços, liquidação)
└── Console/Commands/ # rotinas agendadas (expirações, conclusão, liberação)
config/hospedapet.php # parâmetros de negócio
lang/pt_BR/           # todos os textos da interface
resources/views/      # Blade, organizado por módulo
docs/                 # documentos do projeto (TAP, Escopo, ERS, EAP, Cronograma)
```

Os nomes de domínio em inglês estão no [glossário do CONTRIBUTING](CONTRIBUTING.md#glossário-de-domínio).

---

## Como rodar localmente

**Pré-requisitos:** PHP 8.2+, Composer, Node.js 20+, MySQL 8.

```bash
git clone <url-do-repositorio> hospedapet
cd hospedapet

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Configure o banco no `.env`:

```dotenv
APP_LOCALE=pt_BR
APP_TIMEZONE=America/Sao_Paulo

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hospedapet
DB_USERNAME=root
DB_PASSWORD=
```

Crie as tabelas com os dados fictícios de demonstração e suba a aplicação:

```bash
php artisan migrate --seed
php artisan storage:link

npm run dev          # em um terminal
php artisan serve    # em outro terminal
```

Acesse `http://localhost:8000`.

A foto de perfil aceita até 5 MB. O PHP vem limitado a 2 MB por arquivo, então ajuste o `php.ini` e reinicie o servidor:

```ini
upload_max_filesize = 5M
post_max_size = 8M
```

---

## Rotinas agendadas e e-mails

As transições por tempo (expirar solicitações e aceites, iniciar e concluir estadias, liberar pagamentos) dependem do agendador:

```bash
php artisan schedule:work   # desenvolvimento
```

Em produção, configure o cron:

```cron
* * * * * cd /caminho/do/projeto && php artisan schedule:run >> /dev/null 2>&1
```

Para e-mails em desenvolvimento, use `MAIL_MAILER=log`, que grava os e-mails em `storage/logs`, ou um SMTP de testes (Mailpit, Mailtrap). Uma falha no envio de e-mail nunca desfaz a operação nem a notificação interna.

---

## Testes

```bash
php artisan test            # toda a suíte
php artisan test --filter=Booking
./vendor/bin/pint --test    # verificação de estilo
```

As regras de estados, capacidade e liquidação ficam na suíte unitária, com tempo simulado (RNF-11): `php artisan test --testsuite=Unit`. As regras ainda sem implementação aparecem como pendentes (`todo`).

A suíte roda em SQLite na memória. O teste de confirmações simultâneas para a última vaga (RNF-05) precisa de MySQL, em um banco cujo nome termine em `_test`, que é recriado a cada execução. No PowerShell:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='hospedapet_test'
php artisan test --testsuite=Concurrency
$env:DB_CONNECTION=$null; $env:DB_DATABASE=$null
```

Ações centrais e regras de negócio têm testes obrigatórios. Veja a [política de testes](CONTRIBUTING.md#testes).

---

## Documentação do projeto

Documentos de gerência estão no `drive` compartilhado.

As tarefas estão no Jira, com um épico por ramo da EAP. Cada branch, commit e PR referencia a chave da tarefa.

---

## Equipe

| Integrante | Papel |
|---|---|
| Henrique Cardoso de Souza | Gerente do projeto / Tech Lead |
| Samir Soares de Melo | Desenvolvimento back-end |
| Pedro Lucas Barbosa Fernandes | Desenvolvimento front-end / UX |
| Davi Alexandre Neves da Silveira | Banco de dados e qualidade (DBA / QA) |

Patrocinadora: Janine Fabiana Prates Teixeira Oliveira.

---

## Como contribuir

Leia o [CONTRIBUTING.md](CONTRIBUTING.md) antes do primeiro commit. Ele define idioma, branches, commits atômicos, PRs, nomenclatura, comentários e testes.