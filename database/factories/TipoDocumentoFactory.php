<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TipoDocumento>
 */
final class TipoDocumentoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'codigo' => $this->faker->unique()->word(),
            'nome' => $this->faker->words(3, true),
            'obrigatorio' => $this->faker->boolean(),
            'possui_validade' => $this->faker->boolean(),
            'dias_alerta' => $this->faker->numberBetween(15, 60),
            'aliases' => [$this->faker->word(), $this->faker->word()],
            'ativo' => true,
        ];
    }
}
