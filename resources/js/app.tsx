import { createInertiaApp, router } from '@inertiajs/react';
import {
    Alert,
    CssBaseline,
    Snackbar,
    ThemeProvider,
    createTheme,
} from '@mui/material';
import { useEffect, useState } from 'react';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import type { FlashToast } from '@/types/ui';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

const theme = createTheme({
    palette: {
        primary: { main: '#1b1b18' },
    },
    shape: { borderRadius: 8 },
    typography: {
        fontFamily: 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
    },
});

function FlashToast() {
    const [toast, setToast] = useState<FlashToast | null>(null);

    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            const data = flash?.toast as FlashToast | undefined;

            if (data) {
                setToast(data);
            }
        });
    }, []);

    return (
        <Snackbar
            open={toast !== null}
            autoHideDuration={4000}
            onClose={() => setToast(null)}
            anchorOrigin={{ vertical: 'bottom', horizontal: 'center' }}
        >
            {toast ? (
                <Alert
                    severity={toast.type}
                    variant="filled"
                    onClose={() => setToast(null)}
                >
                    {toast.message}
                </Alert>
            ) : undefined}
        </Snackbar>
    );
}

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => {
        switch (true) {
            case name === 'welcome':
                return null;
            case name.startsWith('auth/'):
                return AuthLayout;
            default:
                return AppLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <ThemeProvider theme={theme}>
                <CssBaseline />
                {app}
                <FlashToast />
            </ThemeProvider>
        );
    },
    progress: {
        color: '#1b1b18',
    },
});
