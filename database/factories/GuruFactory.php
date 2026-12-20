<?php

namespace Database\Factories;

use App\Models\Guru;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<Guru>
 */
class GuruFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<Guru>
     */
    protected $model = Guru::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama_guru = fake()->firstName();
        $tanggal_lahir = fake()->date('d/m/Y');
        $password = strtok($nama_guru, ' ').substr($tanggal_lahir, -4);
        $email = strtok($nama_guru, ' ').'@gmail.com';

        return [
            'nip' => fake()->numerify('##################'),
            'nama_guru' => $nama_guru,
            'jenis_kelamin' => fake()->randomElement(['Laki-laki', 'Perempuan']),
            'tempat_lahir' => fake()->streetName(),
            'tanggal_lahir' => $tanggal_lahir,
            'alamat' => fake()->address(),
            'telepon' => fake()->numerify('###############'),
            'agama' => 'Islam',
            'pendidikan' => fake()->randomElement(['SMA', 'SMP', 'SMA/SMAK', 'SMP/SMPK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3']),
            'email' => $email,
            'password' => Hash::make($password),
            'remember_token' => Str::random(10),
            'level' => 'guru',
        ];
    }
}
