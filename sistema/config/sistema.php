<?php

return [
    // Pasta e URL dos anexos do EAD (a mesma usada pelo portal do aluno).
    'uploads_path' => env('UPLOADS_PATH', base_path('../uploads')),
    'uploads_url' => env('UPLOADS_URL', 'https://eadmetodogrisa.com.br/uploads'),
    // Pasta pública do site (metodogrisa) onde ficam as fotos dos produtos da loja.
    'site_produtos_path' => env('SITE_PRODUTOS_PATH', base_path('../metodogrisa/public/img/produtos')),
    'site_produtos_url' => env('SITE_PRODUTOS_URL', 'https://eadmetodogrisa.com.br/metodogrisa/img/produtos'),
    'site_url' => env('SITE_URL', 'https://eadmetodogrisa.com.br/metodogrisa'),
    'portal_aluno_url' => env('PORTAL_ALUNO_URL', 'https://eadmetodogrisa.com.br/aluno'),
    'extensoes' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp3', 'mp4', 'zip', 'txt', 'csv', 'odt'],
    'por_pagina' => 25,
];
