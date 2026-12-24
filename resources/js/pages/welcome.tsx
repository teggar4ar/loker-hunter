import {
    Box,
    Button,
    Container,
    Paper,
    Stack,
    Typography,
} from '@mui/material';
import { Head, router, usePage } from '@inertiajs/react';
import { route } from 'ziggy-js';

export default function Welcome() {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Welcome" />
            <Container maxWidth="md" sx={{ py: 8 }}>
                <Paper variant="outlined" sx={{ p: 4 }}>
                    <Stack spacing={2} sx={{ alignItems: 'flex-start' }}>
                        <Typography variant="h3" component="h1">
                            Loker Hunter
                        </Typography>
                        <Typography variant="body1" color="text.secondary">
                            Personal job collection and matching dashboard.
                        </Typography>
                        <Box>
                            {auth.user ? (
                                <Button
                                    onClick={() =>
                                        router.visit(route('dashboard'))
                                    }
                                    variant="contained"
                                    size="large"
                                >
                                    Dashboard
                                </Button>
                            ) : (
                                <Button
                                    onClick={() => router.visit(route('login'))}
                                    variant="contained"
                                    size="large"
                                >
                                    Log in
                                </Button>
                            )}
                        </Box>
                    </Stack>
                </Paper>
            </Container>
        </>
    );
}
