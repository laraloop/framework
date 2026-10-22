import { createInertiaApp, usePage } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
function Host() {
    const { hostMarker, csrfToken, authenticated } = usePage<{
        hostMarker: string;
        csrfToken: string;
        authenticated: boolean;
    }>().props;
    return (
        <main>
            <h1>{hostMarker}</h1>
            <p>This page uses the host's own Inertia middleware and entry.</p>
            <a href="/admin/posts">Open administration</a>
            {authenticated && (
                <form method="post" action="/logout">
                    <input type="hidden" name="_token" value={csrfToken} />
                    <button type="submit">Sign out</button>
                </form>
            )}
        </main>
    );
}
void createInertiaApp({
    resolve: () => Host,
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
});
