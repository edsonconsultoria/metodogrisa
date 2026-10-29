<?php

return [
    'contato' => [
        'endereco' => 'R. Vítor Konder, 125 - Centro, Florianópolis - SC, 88015-400',
        'whatsapp' => '(48) 99133-1345',
        'whatsapp_numero' => '5548991331345',
        'email' => 'metodogrisa@gmail.com',
        'email_comercial' => 'comercial@metodogrisa.com.br',
        'central' => '(48) 3018-1819',
        'horario' => '09h às 18h',
        'dias' => 'Segunda a sexta-feira',
        'instagram' => 'https://www.instagram.com/metodogrisa',
        'facebook' => 'https://www.facebook.com/metodogrisaoficial',
        'portal_aluno' => 'https://eadmetodogrisa.com.br',
    ],

    'equipe' => [
        ['nome' => 'Esp. César Grisa', 'cargo' => 'Diretor Geral', 'email' => 'comercial@metodogrisa.com.br', 'fone' => '(48) 9999-9999'],
        ['nome' => 'Esp. Juliana Paiva', 'cargo' => 'Coordenadora'],
        ['nome' => 'Dra. Leoni Berger', 'cargo' => 'Professora', 'email' => 'leoni02berger@gmail.com', 'fone' => '(48) 99960-2202'],
        ['nome' => 'Dr. Paulo Hentz', 'cargo' => 'Professor'],
        ['nome' => 'Dr. Leonardo Perfeto', 'cargo' => 'Professor'],
        ['nome' => 'Me. Beatriz Konrad', 'cargo' => 'Professora', 'email' => 'abiarkonrad@gmail.com', 'fone' => '(48) 99186-0322'],
        ['nome' => 'Me. Danielle Neves', 'cargo' => 'Professora'],
        ['nome' => 'Msc. Lair Rosa', 'cargo' => 'Professora', 'email' => 'lair.mar@gmail.com', 'fone' => '(48) 99980-1296'],
        ['nome' => 'Esp. Arlete Torri', 'cargo' => 'Professora', 'email' => 'Capparlete@gmail.com', 'fone' => '(48) 99972-2480'],
        ['nome' => 'Esp. Terezinha Grisa', 'cargo' => 'Professora', 'fone' => '(47) 99949-8168'],
        ['nome' => 'Dr. Marcos Noronha', 'cargo' => 'Professor'],
        ['nome' => 'Esp. Edson Marques', 'cargo' => 'Professor', 'email' => 'edsonconsultoria@gmail.com', 'fone' => '(48) 99680-4889'],
        ['nome' => 'Esp. Vanessa Rubio', 'cargo' => 'Professora', 'email' => 'vanesarf@gmail.com', 'fone' => '(48) 98815-0844'],
    ],

    'loja_paginas' => json_decode(file_get_contents(resource_path('content/loja_paginas.json')), true),
];
