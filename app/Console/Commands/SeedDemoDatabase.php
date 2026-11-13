<?php

namespace App\Console\Commands;

use Database\Seeders\DemoDatabaseSeeder;
use Illuminate\Console\Command;

class SeedDemoDatabase extends Command
{
    protected $signature = 'demo:seed';

    protected $description = 'Gera dados fictícios da API para demonstração e testes integrais.';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Este comando só pode ser executado nos ambientes local ou testing.');

            return self::FAILURE;
        }

        $seeder = app(DemoDatabaseSeeder::class);
        $seeder->setCommand($this);
        $seeder->run();
        $this->info('Seed de demonstração concluído.');

        return self::SUCCESS;
    }
}
