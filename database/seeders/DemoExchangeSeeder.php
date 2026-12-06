<?php

namespace Database\Seeders;

use App\Models\Exchange;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoExchangeSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $organizer = User::query()->where('is_organizer', true)->orderBy('id')->first();

        if (! $organizer) {
            $this->command?->warn('Create an organizer with secretsanta:organizer first.');

            return;
        }

        $exchange = Exchange::query()->firstOrCreate(['owner_id' => $organizer->id, 'name' => 'Practice gift exchange']);

        if ($exchange->wasRecentlyCreated) {
            $exchange->participants()->createMany([
                ['name' => 'Morgan'],
                ['name' => 'Robin'],
                ['name' => 'Taylor'],
            ]);
        }
    }
}
