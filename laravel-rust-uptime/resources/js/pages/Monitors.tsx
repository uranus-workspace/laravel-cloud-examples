import { Form, Head } from '@inertiajs/react';

interface Check {
    status_code: number | null;
    duration_ms: number;
    ok: boolean;
    error: string | null;
    checked_at: string;
}

interface Monitor {
    id: number;
    name: string;
    url: string;
    last_check: Check | null;
    checks_last_day: number;
    uptime_last_day: number | null;
}

interface Props {
    monitors: Monitor[];
}

export default function Monitors({ monitors }: Props) {
    return (
        <>
            <Head title="Uptime" />

            <main className="mx-auto max-w-3xl p-6 text-[#1b1b18]">
                <h1 className="mb-6 text-xl font-medium">Uptime</h1>

                <Form action="/monitors" method="post" resetOnSuccess className="mb-8 flex flex-wrap items-start gap-2">
                    {({ errors, processing }) => (
                        <>
                            <div>
                                <input name="name" placeholder="Name" className="rounded border px-3 py-2" />
                                {errors.name && <p className="mt-1 text-sm text-red-700">{errors.name}</p>}
                            </div>
                            <div className="grow">
                                <input name="url" placeholder="https://example.com/up" className="w-full rounded border px-3 py-2" />
                                {errors.url && <p className="mt-1 text-sm text-red-700">{errors.url}</p>}
                            </div>
                            <button type="submit" disabled={processing} className="rounded bg-[#1b1b18] px-4 py-2 text-white">
                                Add monitor
                            </button>
                        </>
                    )}
                </Form>

                {monitors.length === 0 ? (
                    <p className="text-[#706f6c]">No monitors yet. Add a URL above and the scheduler checks it every minute.</p>
                ) : (
                    <table className="w-full text-left text-sm">
                        <thead className="text-[#706f6c]">
                            <tr>
                                <th className="py-2">Monitor</th>
                                <th>Last check</th>
                                <th>Time</th>
                                <th>Uptime (24 h)</th>
                            </tr>
                        </thead>
                        <tbody>
                            {monitors.map((monitor) => (
                                <tr key={monitor.id} className="border-t">
                                    <td className="py-2">
                                        <div className="font-medium">{monitor.name}</div>
                                        <div className="text-[#706f6c]">{monitor.url}</div>
                                    </td>
                                    <td>{describe(monitor.last_check)}</td>
                                    <td>{monitor.last_check ? `${monitor.last_check.duration_ms} ms` : ''}</td>
                                    <td>
                                        {monitor.uptime_last_day === null
                                            ? ''
                                            : `${monitor.uptime_last_day.toFixed(1)}% of ${monitor.checks_last_day}`}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                )}
            </main>
        </>
    );
}

function describe(check: Check | null): string {
    if (check === null) {
        return 'Waiting for the first check';
    }

    if (check.status_code === null) {
        return 'No answer';
    }

    return check.ok ? `Up (${check.status_code})` : `Down (${check.status_code})`;
}
