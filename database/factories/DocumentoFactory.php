<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Documento;
use App\Models\TipoDocumento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Documento>
 */
final class DocumentoFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Documento::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $ano = $this->faker->numberBetween(2020, 2025);
        $possuiValidade = $this->faker->boolean();

        return [
            'cliente_id' => Cliente::factory(),
            'tipo_documento_id' => TipoDocumento::factory(),
            'ano_referencia' => $ano,
            'nome_arquivo' => $this->faker->word().'.pdf',
            'caminho_arquivo' => $this->faker->filePath(),
            'data_emissao' => $this->faker->dateTimeBetween("-{$ano} years", "{$ano}-12-31")->format('Y-m-d'),
            'data_validade' => $possuiValidade ? $this->faker->dateTimeBetween("{$ano}-01-01", '+5 years')->format('Y-m-d') : null,
            'status' => $this->faker->randomElement(['valido', 'vencido', 'a_vencer', 'ausente']),
            'metadata' => json_encode(['importado' => $this->faker->boolean()]),
        ];
    }

    /**
     * Associate with a specific cliente.
     */
    public function forCliente(Cliente $cliente): static
    {
        return $this->state(fn (array $attributes): array => [
            'cliente_id' => $cliente->id,
        ]);
    }

    /**
     * Associate with a specific tipo documento.
     */
    public function forTipoDocumento(TipoDocumento $tipoDocumento): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo_documento_id' => $tipoDocumento->id,
        ]);
    }

    /**
     * Set status as valid.
     */
    public function valido(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'valido',
            'data_validade' => $this->faker->dateTimeBetween('+1 month', '+1 year')->format('Y-m-d'),
        ]);
    }

    /**
     * Set status as expired.
     */
    public function vencido(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'vencido',
            'data_validade' => $this->faker->dateTimeBetween('-1 year', '-1 day')->format('Y-m-d'),
        ]);
    }

    /**
     * Set status as pending.
     */
    public function aVencer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'a_vencer',
            'data_validade' => $this->faker->dateTimeBetween('-1 month', '+1 month')->format('Y-m-d'),
        ]);
    }

    /**
     * Set status as absent.
     */
    public function ausente(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ausente',
            'data_validade' => null,
        ]);
    }
}
