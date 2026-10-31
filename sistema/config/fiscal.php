<?php

/*
 * Emissão de NFS-e pelo Padrão Nacional (Sefin Nacional / ADN). Ambiente: 1 = produção, 2 = produção restrita (homologação).
 * A autenticação é feita por certificado digital ICP-Brasil (A1, .pfx) enviado na tela "Configuração fiscal".
 */
return [
    'versao' => '1.01', // versão do leiaute da DPS (a NFS-e nº 49 do Emissor Nacional está em 1.01)
    'ver_aplic' => 'MetodoGrisa-1.0',
    // Algoritmo da assinatura XMLDSig (digest e assinatura): sha256 ou sha1.
    'algoritmo' => env('NFSE_ALGORITMO', 'sha256'),
    'timeout' => (int) env('NFSE_TIMEOUT', 40),
    'ambientes' => [
        1 => [
            'nome' => 'Produção',
            'sefin' => env('NFSE_SEFIN_PROD', 'https://sefin.nfse.gov.br/SefinNacional'),
            'adn' => env('NFSE_ADN_PROD', 'https://adn.nfse.gov.br'),
            'consulta' => 'https://www.nfse.gov.br/ConsultaPublica',
        ],
        2 => [
            'nome' => 'Homologação (produção restrita)',
            'sefin' => env('NFSE_SEFIN_HOMOLOG', 'https://sefin.producaorestrita.nfse.gov.br/SefinNacional'),
            'adn' => env('NFSE_ADN_HOMOLOG', 'https://adn.producaorestrita.nfse.gov.br'),
            'consulta' => 'https://www.producaorestrita.nfse.gov.br/ConsultaPublica',
        ],
    ],
];
