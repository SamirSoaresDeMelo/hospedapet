## O que muda

<!-- Uma ou duas frases. -->

## Por quê

<!-- Tarefa do Jira e requisito/regra da ERS. Ex.: HP-34 · RF-17, RN-03 -->

## Como testar

1.
2.

## Prints (mudanças de interface)

<!-- Celular e desktop, quando houver tela nova ou alterada. -->

## Checklist

- [ ] Commits atômicos, cada um estável, no formato `type(scope): summary`
- [ ] Testes para as ações e regras de negócio alteradas; suíte passando
- [ ] `./vendor/bin/pint --test` passando
- [ ] Textos de interface em pt-BR via `lang/pt_BR`; código em inglês
- [ ] Sem código comentado, `dd()`/`dump()` ou comentários desnecessários
- [ ] README/docs atualizados, se o setup ou o comportamento mudou