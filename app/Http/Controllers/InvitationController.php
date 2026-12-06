<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendInvitationRequest;
use App\Models\Exchange;
use App\Models\Invitation;
use App\Models\Participant;
use App\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class InvitationController extends Controller
{
    public function __construct(private readonly InvitationService $invitations) {}

    public function send(SendInvitationRequest $request, Exchange $exchange, Participant $participant): RedirectResponse
    {
        try {
            $this->invitations->send($exchange, $participant, $request->validated('email'));
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return back()->withErrors(['email' => 'The invitation could not be emailed. Check the mail configuration and try again.']);
        }

        return back()->with('status', 'Invitation sent.');
    }

    public function open(Request $request, string $token): RedirectResponse
    {
        abort_if(Invitation::fromToken($token) === null, 404);
        $request->session()->put('invitation_token', $token);

        return to_route($request->user() ? 'dashboard' : 'register')->header('Referrer-Policy', 'no-referrer');
    }

    public function accept(Request $request): RedirectResponse
    {
        $exchangeId = $this->invitations->accept(
            $request->session()->get('invitation_token'),
            $request->user(),
        );

        $request->session()->forget('invitation_token');

        return to_route('exchanges.show', $exchangeId);
    }
}
