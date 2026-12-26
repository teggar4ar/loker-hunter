import '@fontsource-variable/inter';
import { createInertiaApp } from '@inertiajs/react';
import { CssBaseline } from '@mui/material';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import AppTheme from '@/theme/AppTheme';
import { brand } from '@/theme/themePrimitives';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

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
            <AppTheme>
                <CssBaseline />
                {app}
            </AppTheme>
        );
    },
    progress: {
        color: brand[400],
    },
});
