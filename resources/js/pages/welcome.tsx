import { Paper, Stack, Typography } from '@mui/material';
import { Head } from '@inertiajs/react';

export default function Welcome() {
    return (
        <>
            <Head title="Daftar" />
            <Paper variant="outlined" sx={{ p: 4 }}>
                <Stack spacing={2}>
                    <Typography variant="h5" component="h1">
                        Daftar Lowongan
                    </Typography>
                    <Typography variant="body1" color="text.secondary">
                        Halaman utama daftar lowongan.
                    </Typography>
                </Stack>
            </Paper>
        </>
    );
}
