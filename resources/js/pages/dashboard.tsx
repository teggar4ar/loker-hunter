import { Box, Paper, Typography } from '@mui/material';
import { Head } from '@inertiajs/react';

export default function Dashboard() {
    return (
        <>
            <Head title="Dashboard" />

            <Typography variant="h5" component="h1" gutterBottom>
                Dashboard
            </Typography>

            <Box
                sx={{
                    display: 'grid',
                    gap: 2,
                    gridTemplateColumns: {
                        xs: '1fr',
                        md: 'repeat(3, 1fr)',
                    },
                }}
            >
                {[1, 2, 3].map((item) => (
                    <Paper
                        key={item}
                        variant="outlined"
                        sx={{ minHeight: 140, p: 2 }}
                    />
                ))}
            </Box>

            <Paper variant="outlined" sx={{ mt: 2, minHeight: 320 }} />
        </>
    );
}
