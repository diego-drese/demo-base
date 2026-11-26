<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Example\Models\Contact;
use Illuminate\Database\Seeder;

/** 60 contatos de mentira para ver a tela e o painel no dev (EXEMPLO): `make seed-example`. */
final class ExampleSeeder extends Seeder
{
    public function run(): void
    {
        Contact::factory()->count(60)->create();
    }
}
