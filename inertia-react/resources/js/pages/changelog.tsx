import { Head } from '@inertiajs/react';

type Release = {
    id: number;
    version: string;
    title: string;
    notes: string;
    released_on: string;
};

export default function Changelog({ releases }: { releases: Release[] }) {
    return (
        <>
            <Head title="Changelog" />
            <main className="mx-auto max-w-2xl px-6 py-16">
                <h1 className="text-3xl font-semibold">Changelog</h1>
                <ol className="mt-10 space-y-10">
                    {releases.map((release) => (
                        <li key={release.id}>
                            <p className="text-sm text-muted-foreground">
                                <time dateTime={release.released_on}>
                                    {release.released_on}
                                </time>{' '}
                                · v{release.version}
                            </p>
                            <h2 className="mt-1 text-xl font-medium">
                                {release.title}
                            </h2>
                            <p className="mt-2">{release.notes}</p>
                        </li>
                    ))}
                </ol>
            </main>
        </>
    );
}
