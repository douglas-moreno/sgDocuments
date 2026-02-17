<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Vendedora;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Cliente>
 */
final class ClienteFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\Illuminate\Database\Eloquent\Model>
     */
    protected $model = Cliente::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendedora_id' => Vendedora::factory(),
            'nome' => $this->faker->company(),
            'codigo' => $this->faker->unique()->regexify('[A-Z]{3}[0-9]{3}'),
            'pasta_raiz' => $this->faker->word(),
            'ativo' => true,
        ];
    }

    /**
     * Indicate that the cliente is inactive.
     */
    public function inativo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ativo' => false,
        ]);
    }

    /**
     * Associate with a specific vendedora.
     */
    public function forVendedora(Vendedora $vendedora): static
    {
        return $this->state(fn (array $attributes): array => [
            'vendedora_id' => $vendedora->id,
        ]);
    }
}
