<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Caminho base da rede de documentos
    |--------------------------------------------------------------------------
    |
    | Caminho absoluto para o diretório raiz onde estão organizadas as pastas
    | de vendedoras e clientes. Exemplo: /mnt/rede/documentos
    |
    */
    'caminho_rede' => env('DOCUMENTOS_CAMINHO_REDE', storage_path('documentos')),

    /*
    |--------------------------------------------------------------------------
    | Aliases padrão para tipos de documentos
    |--------------------------------------------------------------------------
    |
    | Mapeamento de códigos de tipos de documentos para padrões de nomes de arquivos.
    | Cada chave é o código do tipo de documento (deve corresponder ao campo 'codigo'
    | na tabela tipo_documentos). Os valores são arrays de strings ou padrões regex.
    |
    */
    'aliases_padrao' => [
        'cnpj' => [
            'cnpj',
            'cadastro nacional pessoa juridica',
            'cadastro nacional',
        ],
        'crt' => [
            'crt',
            'certificado responsavel tecnico',
            'certificado responsável técnico',
        ],
        'vigilancia_sanitaria' => [
            'vigilancia',
            'sanitaria',
            'alvara',
            'vigilancia sanitaria',
            'alvará',
        ],
        'afe' => [
            'afe',
            'autorizacao funcionamento empresa',
            'autorização funcionamento empresa',
        ],
        'contrato_social' => [
            'contrato social',
            'contrato',
            'estatuto',
        ],
        'rg' => [
            'rg',
            'identidade',
            'carteira identidade',
        ],
        'cpf' => [
            'cpf',
            'cadastro pessoa fisica',
            'cadastro pessoa física',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dias padrão para alerta de vencimento
    |--------------------------------------------------------------------------
    |
    | Número de dias para considerar um documento como "a vencer".
    | Pode ser sobrescrito por tipo de documento específico.
    |
    */
    'dias_alerta_padrao' => 30,

    /*
    |--------------------------------------------------------------------------
    | Extensões de arquivo permitidas
    |--------------------------------------------------------------------------
    |
    | Extensões de arquivo que serão consideradas durante o scan.
    |
    */
    'extensoes_permitidas' => [
        'pdf',
        'doc',
        'docx',
        'xls',
        'xlsx',
        'jpg',
        'jpeg',
        'png',
        'txt',
        'odt',
        'ods',
    ],

    /*
    |--------------------------------------------------------------------------
    | Padrão de estrutura de diretórios
    |--------------------------------------------------------------------------
    |
    | Define como as pastas estão organizadas na rede.
    | Opções: 'vendedora/cliente/ano', 'cliente/vendedora/ano', etc.
    | O sistema tentará inferir automaticamente, mas você pode definir aqui.
    |
    */
    'estrutura_pastas' => 'vendedora/cliente/ano',

    /*
    |--------------------------------------------------------------------------
    | Modo de operação
    |--------------------------------------------------------------------------
    |
    | 'leitura' - apenas leitura, não move ou renomeia arquivos
    | 'leitura_escrita' - permite atualizar metadados no sistema
    |
    */
    'modo' => 'leitura',
];
