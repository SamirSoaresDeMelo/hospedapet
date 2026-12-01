<?php

/*
 * The error pages (RNF-13): what happened and what to do, for each status code.
 */
return [
    'back_home' => 'Voltar para o início',
    'go_back' => 'Voltar',
    'code' => 'Erro :code',
    401 => ['title' => 'Entre na sua conta', 'message' => 'Você precisa entrar na sua conta para ver esta página.'],
    403 => ['title' => 'Acesso não permitido', 'message' => 'Você não tem permissão para ver ou fazer isso.'],
    404 => ['title' => 'Página não encontrada', 'message' => 'O endereço pode estar errado, ou a página não existe mais. Que tal procurar uma hospedagem pelo início?'],
    405 => ['title' => 'Ação não permitida', 'message' => 'Esta página não aceita essa ação. Volte e tente pelo botão da página.'],
    419 => ['title' => 'A página expirou', 'message' => 'Ela ficou aberta tempo demais. Recarregue a página e tente de novo.'],
    429 => ['title' => 'Muitas tentativas', 'message' => 'Aguarde um pouco antes de tentar de novo.'],
    500 => ['title' => 'Algo deu errado', 'message' => 'Tivemos um problema do nosso lado. Tente de novo em instantes.'],
    503 => ['title' => 'Voltamos já', 'message' => 'O HospedaPet está em manutenção. Tente de novo em alguns minutos.'],
];
