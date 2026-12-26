import { Link, router, usePage } from '@inertiajs/react';
import {
    AppBar,
    Box,
    Button,
    Container,
    Toolbar,
    Typography,
} from '@mui/material';
import type { PropsWithChildren } from 'react';
import { route } from 'ziggy-js';

export default function AppLayout({ children }: PropsWithChildren) {
    const { auth } = usePage().props;

    const logout = (): void => {
        router.post(route('logout'));
    };

    return (
        <Box sx={{ minHeight: '100vh', bgcolor: 'background.default' }}>
            <AppBar position="static" color="inherit" elevation={1}>
                <Toolbar>
                    <Link href={route('dashboard')}>
                        <Typography
                            variant="h6"
                            color="inherit"
                            sx={{ textDecoration: 'none' }}
                        >
                            Loker Hunter
                        </Typography>
                    </Link>
                    <Box sx={{ flexGrow: 1 }} />
                    <Button onClick={() => router.visit(route('dashboard'))}>
                        Dashboard
                    </Button>
                    <Button
                        onClick={() => router.visit(route('security.edit'))}
                    >
                        Settings
                    </Button>
                    {auth.user ? (
                        <Typography
                            variant="body2"
                            color="text.secondary"
                            sx={{ mx: 2 }}
                        >
                            {auth.user.username}
                        </Typography>
                    ) : null}
                    <Button variant="outlined" onClick={logout}>
                        Log out
                    </Button>
                </Toolbar>
            </AppBar>
            <Container component="main" maxWidth="lg" sx={{ py: 4 }}>
                {children}
            </Container>
        </Box>
    );
}
