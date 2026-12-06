import { Form, Head, Link } from '@inertiajs/react';
import type { ComponentProps } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { draw } from '@/routes/exchanges';
import {
    destroy as removeParticipant,
    invite,
    store as addParticipant,
} from '@/routes/exchanges/participants';
import {
    destroy as removeItem,
    store as addItem,
    update as updateItem,
} from '@/routes/exchanges/wishlist';

type Item = {
    id: number;
    description: string | null;
    url: string | null;
};

type Participant = {
    id: number;
    name: string;
    joined: boolean;
    invited: boolean;
    email: string | null;
};

type Props = {
    exchange: { id: number; name: string; drawn: boolean };
    participants: Participant[] | null;
    membership: { wishlist: Item[] } | null;
    recipient: { name: string; wishlist: Item[] } | null;
    status: string | null;
};

function WishlistForm({
    route,
    item,
}: {
    route: Pick<ComponentProps<typeof Form>, 'action' | 'method'>;
    item?: Item;
}) {
    const fieldId = item?.id ?? 'new';

    return (
        <Form
            {...route}
            errorBag={`wishlist-${fieldId}`}
            disableWhileProcessing
            resetOnSuccess={!item}
            className="grid justify-items-start gap-3"
        >
            {({ errors, recentlySuccessful }) => (
                <>
                    <div className="grid w-full gap-1.5">
                        <Label htmlFor={`description-${fieldId}`}>
                            Description
                        </Label>
                        <textarea
                            id={`description-${fieldId}`}
                            name="description"
                            defaultValue={item?.description ?? ''}
                            rows={2}
                            maxLength={2000}
                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        />
                        <InputError message={errors.description} />
                    </div>
                    <div className="grid w-full gap-1.5">
                        <Label htmlFor={`url-${fieldId}`}>Link</Label>
                        <Input
                            id={`url-${fieldId}`}
                            name="url"
                            type="url"
                            defaultValue={item?.url ?? ''}
                            maxLength={2048}
                            placeholder="https://example.com"
                        />
                        <InputError message={errors.url} />
                    </div>
                    <div className="flex items-center gap-3">
                        <Button variant={item ? 'outline' : 'default'}>
                            {item ? 'Save changes' : 'Add wish'}
                        </Button>
                        {recentlySuccessful && (
                            <span
                                role="status"
                                className="text-sm text-muted-foreground"
                            >
                                Saved
                            </span>
                        )}
                    </div>
                </>
            )}
        </Form>
    );
}

function Roster({
    exchange,
    participants,
}: {
    exchange: Props['exchange'];
    participants: Participant[];
}) {
    return (
        <section className="grid gap-4 rounded-xl border bg-card p-5">
            <h2 className="text-lg font-semibold">Participants</h2>
            {participants.length > 0 && (
                <ul className="divide-y rounded-lg border">
                    {participants.map((participant) => {
                        const params = {
                            exchange: exchange.id,
                            participant: participant.id,
                        };
                        return (
                            <li key={participant.id} className="grid gap-3 p-3">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <p className="font-medium">
                                            {participant.name}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {participant.joined
                                                ? 'Joined'
                                                : participant.invited
                                                  ? 'Invitation pending'
                                                  : participant.email
                                                    ? 'Invitation expired'
                                                    : 'Name added'}
                                        </p>
                                    </div>
                                    {!exchange.drawn && (
                                        <Form
                                            {...removeParticipant.form(params)}
                                            errorBag={`remove-${participant.id}`}
                                            disableWhileProcessing
                                        >
                                            {({ errors }) => (
                                                <>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        aria-label={`Remove ${participant.name}`}
                                                    >
                                                        Remove
                                                    </Button>
                                                    <InputError
                                                        message={errors.roster}
                                                    />
                                                </>
                                            )}
                                        </Form>
                                    )}
                                </div>
                                {!participant.joined && (
                                    <Form
                                        {...invite.form(params)}
                                        errorBag={`invite-${participant.id}`}
                                        disableWhileProcessing
                                        className="grid gap-2"
                                    >
                                        {({ errors }) => (
                                            <>
                                                <Label
                                                    htmlFor={`email-${participant.id}`}
                                                >
                                                    Invitation email
                                                </Label>
                                                <div className="flex flex-wrap gap-2">
                                                    <Input
                                                        id={`email-${participant.id}`}
                                                        name="email"
                                                        type="email"
                                                        required
                                                        maxLength={254}
                                                        defaultValue={
                                                            participant.email ??
                                                            ''
                                                        }
                                                        className="max-w-sm"
                                                    />
                                                    <Button variant="outline">
                                                        {participant.email
                                                            ? 'Resend invitation'
                                                            : 'Send invitation'}
                                                    </Button>
                                                </div>
                                                <InputError
                                                    message={errors.email}
                                                />
                                            </>
                                        )}
                                    </Form>
                                )}
                            </li>
                        );
                    })}
                </ul>
            )}
            {!exchange.drawn && (
                <>
                    <Form
                        {...addParticipant.form(exchange.id)}
                        errorBag="roster"
                        disableWhileProcessing
                        resetOnSuccess
                        className="grid gap-2"
                    >
                        {({ errors }) => (
                            <>
                                <Label htmlFor="participant-name">
                                    Participant name
                                </Label>
                                <div className="flex flex-wrap gap-2">
                                    <Input
                                        id="participant-name"
                                        name="name"
                                        required
                                        maxLength={120}
                                        className="max-w-sm"
                                    />
                                    <Button variant="outline">Add name</Button>
                                </div>
                                <InputError
                                    message={errors.name ?? errors.roster}
                                />
                            </>
                        )}
                    </Form>
                    <Form
                        {...draw.form(exchange.id)}
                        errorBag="draw"
                        disableWhileProcessing
                        className="grid justify-items-start gap-2 border-t pt-4"
                    >
                        {({ errors }) => (
                            <>
                                <p className="text-sm text-muted-foreground">
                                    {participants.length < 2
                                        ? 'Add at least two people to run the draw.'
                                        : 'Running the draw locks the roster and reveals each recipient privately.'}
                                </p>
                                <Button disabled={participants.length < 2}>
                                    Run draw
                                </Button>
                                <InputError message={errors.draw} />
                            </>
                        )}
                    </Form>
                </>
            )}
        </section>
    );
}

export default function Exchange({
    exchange,
    participants,
    membership,
    recipient,
    status,
}: Props) {
    return (
        <main className="flex w-full max-w-4xl flex-col gap-6 p-4 sm:p-6">
            <Head title={exchange.name} />
            <header className="grid gap-1">
                <Link
                    href={dashboard()}
                    className="w-fit text-sm text-muted-foreground hover:underline"
                >
                    All gift exchanges
                </Link>
                <h1 className="text-2xl font-semibold">{exchange.name}</h1>
                <p className="text-sm text-muted-foreground">
                    {exchange.drawn ? 'Names drawn' : 'Awaiting draw'}
                </p>
            </header>
            {status && (
                <p
                    role="status"
                    className="rounded-lg border bg-muted p-3 text-sm"
                >
                    {status}
                </p>
            )}
            {participants && (
                <Roster exchange={exchange} participants={participants} />
            )}
            {membership && (
                <>
                    <section className="grid gap-3 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">
                            Your recipient
                        </h2>
                        {recipient ? (
                            <>
                                <p>
                                    You’re buying a gift for{' '}
                                    <strong>{recipient.name}</strong>.
                                </p>
                                {recipient.wishlist.length ? (
                                    <ul className="grid gap-3">
                                        {recipient.wishlist.map((item) => (
                                            <li
                                                key={item.id}
                                                className="grid gap-1 rounded-lg border p-3"
                                            >
                                                {item.description && (
                                                    <p className="wrap-break-word whitespace-pre-wrap">
                                                        {item.description}
                                                    </p>
                                                )}
                                                {item.url && (
                                                    <a
                                                        href={item.url}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="w-fit underline"
                                                    >
                                                        Open wish link
                                                    </a>
                                                )}
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        {recipient.name} hasn’t added any wishes
                                        yet.
                                    </p>
                                )}
                            </>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                Your recipient will appear after the organizer
                                runs the draw.
                            </p>
                        )}
                    </section>
                    <section className="grid gap-4 rounded-xl border bg-card p-5">
                        <h2 className="text-lg font-semibold">Your wishlist</h2>
                        <p className="text-sm text-muted-foreground">
                            Add a description, a link, or both. The person
                            buying for you can see your wishes.
                        </p>
                        {membership.wishlist.map((item) => (
                            <div
                                key={item.id}
                                className="grid gap-3 rounded-lg border p-3"
                            >
                                <WishlistForm
                                    route={updateItem.form({
                                        exchange: exchange.id,
                                        item: item.id,
                                    })}
                                    item={item}
                                />
                                <Form
                                    {...removeItem.form({
                                        exchange: exchange.id,
                                        item: item.id,
                                    })}
                                    disableWhileProcessing
                                >
                                    <Button variant="ghost" size="sm">
                                        Remove wish
                                    </Button>
                                </Form>
                            </div>
                        ))}
                        <WishlistForm route={addItem.form(exchange.id)} />
                    </section>
                </>
            )}
        </main>
    );
}

Exchange.layout = {
    breadcrumbs: [{ title: 'Gift exchanges', href: dashboard() }],
};
