import { Form, Head, Link } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { show, store } from '@/routes/exchanges';
import { accept } from '@/routes/invitations';

type Props = {
    canCreateExchange: boolean;
    exchanges: {
        id: number;
        name: string;
        isOrganizer: boolean;
        drawn: boolean;
    }[];
    invitation: { email: string; name: string; matchesAccount: boolean } | null;
};

export default function Dashboard({
    canCreateExchange,
    exchanges,
    invitation,
}: Props) {
    return (
        <main className="flex w-full max-w-4xl flex-col gap-6 p-4 sm:p-6">
            <Head title="Gift exchanges" />
            <h1 className="text-2xl font-semibold">Gift exchanges</h1>

            {invitation && (
                <section className="grid gap-3 rounded-xl border bg-card p-5">
                    <h2 className="font-semibold">
                        Invitation to {invitation.name}
                    </h2>
                    {invitation.matchesAccount ? (
                        <Form
                            {...accept.form()}
                            disableWhileProcessing
                            className="grid justify-items-start gap-2"
                        >
                            {({ errors }) => (
                                <>
                                    <Button>Join exchange</Button>
                                    <InputError message={errors.invitation} />
                                </>
                            )}
                        </Form>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Sign in as {invitation.email}, then reopen the
                            invitation email.
                        </p>
                    )}
                </section>
            )}

            {canCreateExchange && (
                <Form
                    {...store.form()}
                    disableWhileProcessing
                    className="grid gap-3 rounded-xl border bg-card p-5"
                >
                    {({ errors }) => (
                        <>
                            <Label htmlFor="exchange-name">New exchange</Label>
                            <div className="flex flex-wrap gap-2">
                                <Input
                                    id="exchange-name"
                                    name="name"
                                    placeholder="Exchange name"
                                    required
                                    maxLength={120}
                                    className="max-w-md"
                                />
                                <Button>Create exchange</Button>
                            </div>
                            <InputError message={errors.name} />
                        </>
                    )}
                </Form>
            )}

            {exchanges.length ? (
                <ul className="grid gap-3">
                    {exchanges.map((exchange) => (
                        <li key={exchange.id}>
                            <Link
                                href={show(exchange.id)}
                                className="flex flex-wrap items-center justify-between gap-2 rounded-xl border bg-card p-5 hover:bg-accent"
                            >
                                <span className="font-semibold">
                                    {exchange.name}
                                </span>
                                <span className="text-sm text-muted-foreground">
                                    {exchange.isOrganizer
                                        ? 'Organizer'
                                        : 'Participant'}{' '}
                                    ·{' '}
                                    {exchange.drawn
                                        ? 'Names drawn'
                                        : 'Awaiting draw'}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-sm text-muted-foreground">
                    You don’t have any gift exchanges yet.
                </p>
            )}
        </main>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Gift exchanges', href: dashboard() }],
};
