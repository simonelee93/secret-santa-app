<?php

namespace App\Services;

use App\Models\Exchange;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Random\Randomizer;

class ExchangeService
{
    public function create(User $organizer, string $name): Exchange
    {
        return Exchange::create(['name' => $name, 'owner_id' => $organizer->id]);
    }

    public function addParticipant(Exchange $exchange, string $name): void
    {
        DB::transaction(function () use ($exchange, $name) {
            $this->lockUndrawnExchange($exchange);
            $exchange->participants()->create(['name' => $name]);
        }, 5);
    }

    public function removeParticipant(Exchange $exchange, Participant $participant): void
    {
        DB::transaction(function () use ($exchange, $participant) {
            $this->lockUndrawnExchange($exchange);
            $exchange->participants()->whereKey($participant->id)->delete();
        }, 5);
    }

    public function draw(Exchange $exchange): void
    {
        DB::transaction(function () use ($exchange) {
            $timestamp = now();
            $started = Exchange::query()->whereKey($exchange->id)->whereNull('drawn_at')->update(['drawn_at' => $timestamp]);

            if (! $started) {
                return;
            }

            $participants = $exchange->participants()->orderBy('id')->pluck('id')->all();
            if (count($participants) < 2) {
                throw ValidationException::withMessages(['draw' => 'Add at least two participants before running the draw.']);
            }

            $randomizer = new Randomizer;
            do {
                $recipients = $randomizer->shuffleArray($participants);
            } while (array_intersect_assoc($participants, $recipients) !== []);

            foreach ($participants as $index => $participant) {
                $exchange->assignments()->insert([
                    'exchange_id' => $exchange->id,
                    'giver_id' => $participant,
                    'recipient_id' => $recipients[$index],
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }
        }, 5);
    }

    private function lockUndrawnExchange(Exchange $exchange): void
    {
        // Take the write lock before reading the roster, including on SQLite.
        $changed = Exchange::query()->whereKey($exchange->id)->whereNull('drawn_at')->update(['updated_at' => now()]);

        if (! $changed) {
            throw ValidationException::withMessages(['roster' => 'The roster is locked after the draw.']);
        }
    }
}
