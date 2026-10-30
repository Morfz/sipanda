<?php

namespace Database\Factories;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nip' => fake()->unique()->numerify('19##########01####'),
            'full_name' => fake()->name(),
            'position' => fake()->randomElement(['Petugas Pengamanan P2U', 'Staff Administrasi', 'Komandan Jaga', 'Petugas Pembinaan']),
            'unit' => fake()->randomElement(['KPLP', 'Kamtib', 'Binadik', 'Giatja', 'Tata Usaha']),
            'phone_number' => fake()->optional()->numerify('081#########'),
            'photo_path' => null,
            'is_active' => true,
        ];
    }
}
