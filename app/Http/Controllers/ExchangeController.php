<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExchangeRequest;
use App\Http\Requests\StoreParticipantRequest;
use App\Models\Exchange;
use App\Models\Participant;
use App\Services\ExchangeQueries;
use App\Services\ExchangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExchangeController extends Controller
{
    public function __construct(
        private readonly ExchangeQueries $queries,
        private readonly ExchangeService $exchanges,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('dashboard', $this->queries->dashboard(
            $request->user(),
            $request->session()->get('invitation_token'),
        ));
    }

    public function store(StoreExchangeRequest $request): RedirectResponse
    {
        $exchange = $this->exchanges->create($request->user(), $request->validated('name'));

        return to_route('exchanges.show', $exchange);
    }

    public function show(Request $request, Exchange $exchange): Response
    {
        return Inertia::render('exchange', [
            ...$this->queries->detail($request->user(), $exchange),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function addParticipant(StoreParticipantRequest $request, Exchange $exchange): RedirectResponse
    {
        $this->exchanges->addParticipant($exchange, $request->validated('name'));

        return back();
    }

    public function removeParticipant(Exchange $exchange, Participant $participant): RedirectResponse
    {
        Gate::authorize('manage', $exchange);
        $this->exchanges->removeParticipant($exchange, $participant);

        return back();
    }

    public function draw(Exchange $exchange): RedirectResponse
    {
        Gate::authorize('manage', $exchange);
        $this->exchanges->draw($exchange);

        return back();
    }
}
