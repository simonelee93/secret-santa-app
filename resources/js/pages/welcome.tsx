import { Head, Link, usePage } from '@inertiajs/react';
import { Gift } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <main className="grid min-h-screen place-items-center bg-background p-6 text-foreground">
            <Head title="SecretSanta" />
            <section className="flex w-full max-w-md flex-col items-start gap-5 rounded-2xl border bg-card p-8 shadow-sm">
                <Gift aria-hidden="true" className="size-9" />
                <h1 className="text-3xl font-semibold">SecretSanta</h1>
                <p className="text-muted-foreground">
                    Organize a gift exchange, draw names, and share wishlists
                    with the person buying your gift.
                </p>
                <Button asChild>
                    <Link href={auth.user ? dashboard() : login()}>
                        {auth.user ? 'Open dashboard' : 'Log in'}
                    </Link>
                </Button>
                {!auth.user && (
                    <p className="text-sm text-muted-foreground">
                        Joining an exchange? Open the link in your invitation
                        email.
                    </p>
                )}
            </section>
        </main>
    );
}
