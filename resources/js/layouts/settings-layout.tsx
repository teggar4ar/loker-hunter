import {
    Box,
    List,
    ListItem,
    ListItemButton,
    ListItemText,
    Paper,
    Typography,
} from '@mui/material';
import { router, usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import { route } from 'ziggy-js';

export default function SettingsLayout({ children }: PropsWithChildren) {
    const currentPath = usePage().url.split('?')[0];
    const operationalPath = route(
        'settings.operational.edit',
        undefined,
        false,
    );
    const securityPath = route('security.edit', undefined, false);

    return (
        <Box>
            <Typography variant="h5" component="h1" gutterBottom>
                Pengaturan
            </Typography>
            <Box
                sx={{
                    display: 'grid',
                    gap: 3,
                    alignItems: 'start',
                    gridTemplateColumns: {
                        xs: '1fr',
                        md: '220px minmax(0, 1fr)',
                    },
                }}
            >
                <Paper
                    variant="outlined"
                    component="nav"
                    aria-label="Bagian pengaturan"
                    sx={{ p: 1 }}
                >
                    <List disablePadding>
                        <ListItem disablePadding>
                            <ListItemButton
                                onClick={() => router.visit(operationalPath)}
                                selected={currentPath === operationalPath}
                                aria-current={
                                    currentPath === operationalPath
                                        ? 'page'
                                        : undefined
                                }
                            >
                                <ListItemText primary="Operasional" />
                            </ListItemButton>
                        </ListItem>
                        <ListItem disablePadding>
                            <ListItemButton
                                onClick={() => router.visit(securityPath)}
                                selected={currentPath === securityPath}
                                aria-current={
                                    currentPath === securityPath
                                        ? 'page'
                                        : undefined
                                }
                            >
                                <ListItemText primary="Keamanan" />
                            </ListItemButton>
                        </ListItem>
                    </List>
                </Paper>
                <Box sx={{ minWidth: 0 }}>{children}</Box>
            </Box>
        </Box>
    );
}
