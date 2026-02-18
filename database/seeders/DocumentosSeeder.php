<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DocumentosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Tipos de documentos padrão
        $tipos = [
            [
                'codigo' => 'cnpj',
                'nome' => 'CNPJ',
                'obrigatorio' => true,
                'possui_validade' => false,
                'dias_alerta' => 30,
                'aliases' => ['cnpj', 'cadastro nacional pessoa juridica'],
                'ativo' => true,
            ],
            [
                'codigo' => 'crt',
                'nome' => 'Certificado de Responsável Técnico',
                'obrigatorio' => true,
                'possui_validade' => true,
                'dias_alerta' => 30,
                'aliases' => ['crt', 'certificado responsavel tecnico'],
                'ativo' => true,
            ],
            [
                'codigo' => 'vigilancia_sanitaria',
                'nome' => 'Vigilância Sanitária',
                'obrigatorio' => true,
                'possui_validade' => true,
                'dias_alerta' => 60,
                'aliases' => ['vigilancia', 'sanitaria', 'alvara'],
                'ativo' => true,
            ],
            [
                'codigo' => 'afe',
                'nome' => 'Autorização de Funcionamento de Empresa',
                'obrigatorio' => true,
                'possui_validade' => true,
                'dias_alerta' => 45,
                'aliases' => ['afe', 'autorizacao funcionamento'],
                'ativo' => true,
            ],
            [
                'codigo' => 'contrato_social',
                'nome' => 'Contrato Social',
                'obrigatorio' => true,
                'possui_validade' => false,
                'dias_alerta' => 30,
                'aliases' => ['contrato social', 'estatuto'],
                'ativo' => true,
            ],
        ];

        foreach ($tipos as $tipo) {
            \App\Models\TipoDocumento::updateOrCreate(
                ['codigo' => $tipo['codigo']],
                $tipo
            );
        }

        // Vendedoras de exemplo
        // $vendedoras = [
        //     [
        //         'nome' => 'Maria Silva',
        //         'email' => 'maria.silva@empresa.com',
        //         'ativo' => true,
        //     ],
        //     [
        //         'nome' => 'João Santos',
        //         'email' => 'joao.santos@empresa.com',
        //         'ativo' => true,
        //     ],
        //     [
        //         'nome' => 'Ana Oliveira',
        //         'email' => 'ana.oliveira@empresa.com',
        //         'ativo' => true,
        //     ],
        // ];

        // foreach ($vendedoras as $vendedora) {
        //     \App\Models\Vendedora::updateOrCreate(
        //         ['email' => $vendedora['email']],
        //         $vendedora
        //     );
        // }

        // Clientes de exemplo
        // $vendedora = \App\Models\Vendedora::first();
        // if ($vendedora) {
        //     $clientes = [
        //         [
        //             'vendedora_id' => $vendedora->id,
        //             'nome' => 'Cliente A Ltda',
        //             'codigo' => 'CLI001',
        //             'pasta_raiz' => '/mnt/rede/documentos/'.$vendedora->nome.'/Cliente A Ltda',
        //             'ativo' => true,
        //         ],
        //         [
        //             'vendedora_id' => $vendedora->id,
        //             'nome' => 'Cliente B S/A',
        //             'codigo' => 'CLI002',
        //             'pasta_raiz' => '/mnt/rede/documentos/'.$vendedora->nome.'/Cliente B S/A',
        //             'ativo' => true,
        //         ],
        //     ];

        //     foreach ($clientes as $cliente) {
        //         \App\Models\Cliente::updateOrCreate(
        //             ['codigo' => $cliente['codigo']],
        //             $cliente
        //         );
        //     }
        // }

        $this->command->info('Dados iniciais criados com sucesso!');
    }
}
