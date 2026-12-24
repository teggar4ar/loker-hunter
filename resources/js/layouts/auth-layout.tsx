import { Link } from '@inertiajs/react';
import { Box, Card, CardContent, Container, Typography } from '@mui/material';
import { route } from 'ziggy-js';
import type { AuthLayoutProps } from '@/types';

export default function AuthLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <Box
            component="main"
            sx={{
                minHeight: '100vh',
                display: 'flex',
                alignItems: 'center',
                bgcolor: 'grey.50',
                py: 6,
            }}
        >
            <Container maxWidth="xs">
                <Box sx={{ mb: 3, textAlign: 'center' }}>
                    <Link
                        href={route('home')}
                        style={{ color: 'inherit', textDecoration: 'none' }}
                    >
                        <Typography variant="h6" component="span">
                            Loker Hunter
                        </Typography>
                    </Link>
                </Box>
                <Card>
                    <CardContent sx={{ p: 4 }}>
                        <Typography
                            variant="h5"
                            component="h1"
                            align="center"
                            gutterBottom
                        >
                            {title}
                        </Typography>
                        {description ? (
                            <Typography
                                variant="body2"
                                color="text.secondary"
                                align="center"
                                sx={{ mb: 3 }}
                            >
                                {description}
                            </Typography>
                        ) : null}
                        {children}
                    </CardContent>
                </Card>
            </Container>
        </Box>
    );
}
