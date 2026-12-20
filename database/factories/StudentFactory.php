<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        $kelas = fake()->randomElement([7, 8, 9, 10, 11, 12]);

        return [
            'nama' => fake()->name(),
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-22 years', '-13 years')->format('Y-m-d'),
            'nama_ayah' => fake()->name('male'),
            'nama_ibu' => fake()->name('female'),
            'kelas' => $kelas,
            'paket' => Student::paketForKelas($kelas),
            'tahun_ajaran' => '2025/2026',
            'status' => 'aktif',
        ];
    }

    public function kelas(int $kelas): static
    {
        return $this->state(fn () => ['kelas' => $kelas, 'paket' => Student::paketForKelas($kelas)]);
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function age(int $years): static
    {
        return $this->state(fn () => [
            'tanggal_lahir' => now()->startOfDay()->subYearsNoOverflow($years)->toDateString(),
        ]);
    }
}