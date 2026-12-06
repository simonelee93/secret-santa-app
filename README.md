# SecretSanta

SecretSanta is an invite-only gift exchange app. Organizers build a roster, invite participants, and run a random draw. Participants add gift ideas and privately see who they’re buying for.

Built with Laravel 13, Fortify, Inertia 3, React 19, TypeScript, and SQLite.

## Local setup

Use PHP 8.5 with SQLite support, Composer 2, and Node.js 22 with npm. These are the versions used by the GitHub Actions workflow.

From the project directory, run:

```sh
touch database/database.sqlite
composer setup
php artisan secretsanta:organizer
composer run dev
```

Run `composer setup` on a fresh checkout. It installs dependencies, creates `.env` from `.env.example` if needed, generates the application key, runs migrations, and builds the frontend. The organizer command prompts for your email, name, and password.

Open [http://localhost:8000](http://localhost:8000) and sign in with the organizer account.

## Run a gift exchange

1. Create an exchange and add at least two names. You can enter the roster before anyone has an account.
2. Enter each participant’s email and send an invitation. If you want to take part, add your own name and invite the email you use to sign in as organizer.
3. Participants open their invitation, sign in or register, verify their email if needed, and click **Join exchange**. They can add wishlist items with a description, an HTTP(S) link, or both.
4. When the roster is final, click **Run draw**. The roster locks, and joined participants can open the exchange and find their match under **Your recipient**. That section also shows the recipient’s wishlist. The organizer dashboard shows the draw status.

Invitations expire after seven days. Resending creates a new link. People whose names were in the draw can still accept invitations and update wishlists afterward.

### Email delivery

The default `MAIL_MAILER=log` writes invitations, verification links, and password reset emails to `storage/logs/laravel.log`. For a local walkthrough, copy the links from the log. Use a separate browser profile or private window to try the participant flow while staying signed in as the organizer.

For real invitations, set `MAIL_MAILER=smtp` in `.env` and supply your provider’s host, port, credentials, and sender address. Set `APP_URL` to the address participants can reach and open the organizer dashboard at that address when sending invitations. Keep local `.env` values, SQLite data, and mail logs out of version control.

## Architecture

- [Web routes](routes/web.php) connect the Inertia pages to thin controllers. [Form Requests](app/Http/Requests) validate submitted input, and [exchange policies](app/Policies/ExchangePolicy.php) define organizer permissions.
- [ExchangeService](app/Services/ExchangeService.php) owns roster changes and the draw. It shuffles until nobody draws themselves, then writes the assignments in one transaction. Database uniqueness constraints enforce one giver and one recipient per participant per exchange.
- [ExchangeQueries](app/Services/ExchangeQueries.php) scopes the exchange data to the signed-in user. Organizers can manage the roster, while each participant receives only their own assignment and the relevant wishlist.
- [InvitationService](app/Services/InvitationService.php) handles issuance and acceptance. It stores token hashes and links the participant to a matching verified account when they accept.

## Checks

```sh
php artisan test
composer ci:check
```

Feature tests cover invitation expiry and reuse, draw integrity and roster locking, and assignment and wishlist privacy. The [GitHub Actions workflow](.github/workflows/tests.yml) runs the full checks on pull requests and pushes to `main`.
