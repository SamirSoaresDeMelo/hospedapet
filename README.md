# HospedaPet

Marketplace web de hospedagem domiciliar para pets. Qualquer pessoa pode anunciar que hospeda animais em casa e, com a mesma conta, contratar a hospedagem oferecida por outras pessoas.

Projeto acadêmico da disciplina de Gerência de Projetos de Software, desenvolvido pela **Equipe LifeTech**. O objetivo é entregar um MVP funcional, sem operação comercial e sem movimentação financeira real.

> **Status:** MVP concluído, com todos os fluxos do escopo implementados e testados. Apresentação em 04/12/2026.

---

## Sumário

- [Funcionalidades](#funcionalidades)
- [Regras de negócio principais](#regras-de-negócio-principais)
- [Stack](#stack)
- [Arquitetura](#arquitetura)
- [Como rodar localmente](#como-rodar-localmente)
- [Dados de demonstração](#dados-de-demonstração)
- [Rotinas agendadas e e-mails](#rotinas-agendadas-e-e-mails)
- [Testes](#testes)
- [Documentação do projeto](#documentação-do-projeto)
- [Equipe](#equipe)
- [Como contribuir](#como-contribuir)

---

## Funcionalidades

**Conta e perfil**
- Conta única: o mesmo usuário atua como tutor e/ou anfitrião
- Cadastro e login em um modal sobre a página atual, com redefinição de senha no próprio modal
- Consentimento LGPD, edição do perfil com foto e exclusão de conta com anonimização
- Cadastro de pets em modal, com foto recortada em 1:1: cães, gatos, pássaros, coelhos, porquinhos-da-índia, hamsters e tartarugas, em três portes

**Anúncios (anfitrião)**
- Editor em etapas, salvo sem recarregar a página: dados e fotos, endereço, vagas e tipos de pet, valores, disponibilidade e publicação
- A etapa de publicação mostra o progresso, o que falta e um resumo do anúncio
- Diária por espécie × porte e, para cada tipo de pet, uma ração própria opcional com valor adicional
- Períodos de indisponibilidade; publicar, pausar e arquivar
- Um anúncio publicado sempre mantém ao menos um tipo de pet com diária; arquivar encerra as solicitações em aberto

**Busca e reserva (tutor)**
- Barra de busca que se expande, com cidade, período em calendário e espécie
- Resultados com filtros em linha (preço, espécie, porte, bairro, quantidade de pets, ração) e ordenação
- Página do anúncio com galeria em tela cheia, calendário que já desabilita as noites indisponíveis e preço que acompanha as datas escolhidas
- Solicitação de reserva com resumo de valores calculado em tempo real, escolha de ração por pet, remédios e petshop (informativo)
- Pagamento simulado, cancelamento, interrupção e confirmação de devolução do pet

**Núcleo e comunicação**
- Máquina de estados da reserva com histórico de eventos
- Controle de capacidade por vagas, sem excesso mesmo com pagamentos simultâneos
- Carteira com saldo e extrato; taxa de serviço de 5%
- Painel de reservas (visões de tutor e de anfitrião), mensagens por reserva, notificações internas e por e-mail
- Telefone e e-mail das partes visíveis entre elas somente depois do pagamento, como o endereço completo
- Avaliação pós-estadia e reputação do anúncio e do anfitrião

**Páginas institucionais**
- Central de Ajuda, Opções de cancelamento, Recursos para anfitriões, Dos nossos fundadores e Informações da empresa
- Formulário "Reporte um problema", que registra o relato no log da aplicação
- Páginas de erro (404, 403, 419, 500…) em português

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
| Ração | Opcional, definida por tipo de pet (espécie × porte), com descrição e valor por dia próprios |
| Cancelamento | Pelo anfitrião: 100% de reembolso. Pelo tutor: 100% com 12 h ou mais de antecedência, 50% com menos |
| Interrupção | Pelo tutor: imediata, sem reembolso. Pelo anfitrião: exige aceite do tutor; reembolso da parte restante + 15% da parte cumprida |
| Liberação | Após o fim da estadia, o tutor confirma a devolução do pet; sem confirmação, a liberação é automática em 3 dias |
| Privacidade | Endereço completo, telefone e e-mail só aparecem entre as partes com a reserva paga; a exclusão de conta apaga rua, número e CEP dos anúncios |
| Dinheiro | Valores sempre em **centavos (inteiros)**. Tutor e anfitrião são arredondados; a plataforma recebe a diferença, então a soma sempre fecha |

Os parâmetros (taxa, prazos, percentuais) ficam em `config/hospedapet.php`, nunca fixos no código. As páginas institucionais leem os mesmos valores, então os textos acompanham as regras.

---

## Stack

| Camada | Tecnologia |
|---|---|
| Back-end | PHP 8.3+, Laravel 13 |
| Front-end | Blade + Alpine.js 3 + Tailwind CSS 3, assets com Vite |
| Banco de dados | MySQL 8 (InnoDB); SQLite no desenvolvimento e nos testes |
| Rotinas | Agendador do Laravel (`schedule:run` a cada minuto) |
| E-mail | Notificações do Laravel (canal `mail`) via SMTP |
| Testes | Pest (`php artisan test`) |
| Estilo de código | Laravel Pint |

---

## Arquitetura

Aplicação monolítica MVC. Controllers ficam finos e as regras de negócio ficam em classes de serviço testáveis. O detalhamento está em [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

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
├── Support/          # objetos de apoio (cotação, checklist do anúncio, textos das políticas)
├── View/             # componentes e view composers do Blade
└── Console/Commands/ # rotinas agendadas (expirações, conclusão, liberação)
config/hospedapet.php # parâmetros de negócio
lang/pt_BR/           # todos os textos da interface
resources/views/      # Blade, organizado por módulo (pages/ e errors/ incluídos)
resources/js/         # componentes Alpine (editor do anúncio, galeria, calendário, cotação…)
docs/                 # documentos do projeto
```

Os nomes de domínio em inglês estão no [glossário do CONTRIBUTING](CONTRIBUTING.md#glossário-de-domínio).

---

## Como rodar localmente

**Pré-requisitos:** PHP 8.3+ (com a extensão GD), Composer, Node.js 20+ e MySQL 8, ou SQLite.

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

Para usar SQLite, basta `DB_CONNECTION=sqlite`: o banco fica em `database/database.sqlite`.

Crie as tabelas e suba a aplicação:

```bash
php artisan migrate
php artisan storage:link

npm run dev          # em um terminal
php artisan serve    # em outro terminal
```

Acesse `http://localhost:8000`. O banco começa vazio; para preenchê-lo, veja [Dados de demonstração](#dados-de-demonstração).

Fotos de perfil, de pets e de anúncios aceitam até 5 MB. O PHP vem limitado a 2 MB por arquivo, então ajuste o `php.ini` e reinicie o servidor:

```ini
upload_max_filesize = 5M
post_max_size = 8M
```

---

## Dados de demonstração

O `DatabaseSeeder` não cria nada: os dados fictícios (RNF-03) são criados somente quando pedidos.

```bash
php artisan db:seed --class=DemoSeeder
```

Para recomeçar do zero, apagando os dados locais: `php artisan migrate:fresh` e depois o comando acima. O seeder não roda em produção nem duas vezes no mesmo banco.

Todas as contas usam a senha `password`. Quatro delas percorrem o fluxo inteiro, com uma reserva em cada estado:

| Conta | Papel na demonstração |
|---|---|
| `carol@example.com` | Anfitriã: responde uma solicitação, tem uma estadia em andamento e uma a liberar |
| `bruno@example.com` | Anfitrião: tem uma reserva aceita aguardando pagamento |
| `lucia@example.com` | Tutora: paga, confirma uma devolução e avalia |
| `marcos@example.com` | Tutor: tem reservas solicitadas, confirmadas e concluídas |

Em volta delas, o seeder cria cerca de 110 anfitriões e tutores com seus pets de todas as espécies, 100 anúncios em Montes Claros e cidades vizinhas, um ano de estadias com avaliações e lançamentos na carteira, reservas futuras e mensagens. As datas são relativas ao dia em que o seeder roda, então os prazos aparecem em andamento na apresentação.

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

Para e-mails em desenvolvimento, use `MAIL_MAILER=log`, que grava os e-mails em `storage/logs`, ou um SMTP de testes (Mailpit, Mailtrap). Uma falha no envio de e-mail nunca desfaz a operação nem a notificação interna. Os relatos do formulário "Reporte um problema" também vão para `storage/logs`.

---

## Testes

```bash
php artisan test --compact          # toda a suíte
php artisan test --filter=Booking   # só os testes de um assunto
./vendor/bin/pint --test            # verificação de estilo
```

As regras de estados, capacidade e liquidação ficam na suíte unitária, com tempo simulado (RNF-11): `php artisan test --testsuite=Unit`.

A suíte roda em SQLite na memória, onde as regras de integridade do banco (gatilhos e restrições `CHECK`) não existem: elas só são criadas no MySQL. O teste de confirmações simultâneas para a última vaga (RNF-05) precisa de MySQL, em um banco cujo nome termine em `_test`, que é recriado a cada execução. No PowerShell:

```powershell
$env:DB_CONNECTION='mysql'; $env:DB_DATABASE='hospedapet_test'
php artisan test --testsuite=Concurrency
$env:DB_CONNECTION=$null; $env:DB_DATABASE=$null
```

Ações centrais e regras de negócio têm testes obrigatórios. Veja a [política de testes](CONTRIBUTING.md#testes).

---

## Documentação do projeto

Documentos de gerência (TAP, Declaração do Escopo, ERS, EAP e Cronograma) estão no `drive` compartilhado. A arquitetura do código está em [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

As tarefas estão no Jira, com um épico por ramo da EAP. Cada branch, commit e PR referencia a chave da tarefa.

---

## Equipe

| Integrante | Papel |
|---|---|
| Henrique Cardoso de Souza | Gerente do projeto / Tech Lead |
| Samir Soares de Melo | Desenvolvimento back-end |
| Pedro Lucas Barbosa Fernandes | Desenvolvimento front-end / UX |

Patrocinadora: Janine Fabiana Prates Teixeira Oliveira.

---

## Como contribuir

Leia o [CONTRIBUTING.md](CONTRIBUTING.md) antes do primeiro commit. Ele define idioma, branches, commits atômicos, PRs, nomenclatura, comentários e testes.
