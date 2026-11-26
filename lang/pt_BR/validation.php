<?php

return [
    'accepted' => 'É preciso aceitar :attribute.',
    'boolean' => 'O campo :attribute é inválido.',
    'confirmed' => 'A confirmação de :attribute não confere.',
    'current_password' => 'A senha está incorreta.',
    'digits_between' => 'O campo :attribute deve ter de :min a :max dígitos.',
    'email' => 'Informe um e-mail válido.',
    'image' => 'O campo :attribute deve ser uma imagem.',
    'lowercase' => 'O campo :attribute deve estar em letras minúsculas.',
    'max' => [
        'file' => 'O arquivo em :attribute deve ter no máximo :max KB.',
        'string' => 'O campo :attribute deve ter no máximo :max caracteres.',
    ],
    'mimes' => 'O campo :attribute deve ser um arquivo do tipo: :values.',
    'min' => [
        'string' => 'O campo :attribute deve ter no mínimo :min caracteres.',
    ],
    'password' => [
        'letters' => 'A senha deve conter ao menos uma letra.',
        'mixed' => 'A senha deve conter letras maiúsculas e minúsculas.',
        'numbers' => 'A senha deve conter ao menos um número.',
        'symbols' => 'A senha deve conter ao menos um símbolo.',
        'uncompromised' => 'Esta senha apareceu em um vazamento de dados. Escolha outra.',
    ],
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser um texto.',
    'unique' => 'Este :attribute já está em uso.',
    'uploaded' => 'Não foi possível enviar o arquivo em :attribute. Verifique o tamanho.',

    'custom' => [
        'terms' => ['accepted' => 'É preciso aceitar os termos de uso e a política de privacidade.'],
    ],

    'attributes' => [
        'name' => 'nome',
        'email' => 'e-mail',
        'password' => 'senha',
        'current_password' => 'senha atual',
        'phone' => 'telefone',
        'city' => 'cidade',
        'neighborhood' => 'bairro',
        'photo' => 'foto',
        'terms' => 'os termos',
    ],
];
