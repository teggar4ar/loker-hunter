import { Link, router, usePage } from '@inertiajs/react';
import MenuIcon from '@mui/icons-material/Menu';
import {
    AppBar,
    Box,
    Button,
    Chip,
    Container,
    Drawer,
    IconButton,
    List,
    ListItemButton,
    ListItemText,
    Toolbar,
    Typography,
} from '@mui/material';
import { useState, type ComponentProps, type PropsWithChildren } from 'react';
import { route } from 'ziggy-js';

const drawerWidth = 240;

function NavLink({ href, ...props }: ComponentProps<'a'>) {
    return (
        <Link
            href={href ?? ''}
            {...(props as unknown as ComponentProps<typeof Link>)}
        />
    );
}

type NavContentProps = {
    currentPath: string;
    username?: string;
    onNavigate?: () => void;
    onLogout: () => void;
};

function NavContent({
    currentPath,
    username,
    onNavigate,
    onLogout,
}: NavContentProps) {
    return (
        <Box
            sx={{
                display: 'flex',
                flexDirection: 'column',
                height: '100%',
                p: 1,
            }}
        >
            <Typography variant="h6" component="div" sx={{ px: 1, py: 1.5 }}>
                Loker Hunter
            </Typography>
            <List
                component="nav"
                aria-label="Navigasi utama"
                sx={{ flexGrow: 1 }}
            >
                <ListItemButton
                    component={NavLink}
                    href={route('home')}
                    selected={currentPath === '/'}
                    aria-current={currentPath === '/' ? 'page' : undefined}
                    onClick={onNavigate}
                >
                    <ListItemText primary="Daftar" />
                </ListItemButton>
                <ListItemButton disabled>
                    <ListItemText primary="Profil" />
                    <Chip label="Segera" />
                </ListItemButton>
                <ListItemButton disabled>
                    <ListItemText primary="Sumber" />
                    <Chip label="Segera" />
                </ListItemButton>
                <ListItemButton
                    component={NavLink}
                    href={route('settings.index')}
                    selected={
                        currentPath === '/settings' ||
                        currentPath.startsWith('/settings/')
                    }
                    aria-current={
                        currentPath === '/settings' ||
                        currentPath.startsWith('/settings/')
                            ? 'page'
                            : undefined
                    }
                    onClick={onNavigate}
                >
                    <ListItemText primary="Pengaturan" />
                </ListItemButton>
            </List>
            <Box
                sx={{
                    borderTop: 1,
                    borderColor: 'divider',
                    p: 1,
                }}
            >
                {username ? (
                    <Typography
                        variant="body2"
                        color="text.secondary"
                        sx={{ px: 1, pb: 1 }}
                    >
                        {username}
                    </Typography>
                ) : null}
                <Button variant="outlined" fullWidth onClick={onLogout}>
                    Keluar
                </Button>
            </Box>
        </Box>
    );
}

export default function AppLayout({ children }: PropsWithChildren) {
    const page = usePage();
    const { auth } = page.props;
    const [open, setOpen] = useState(false);
    const currentPath = page.url.split('?')[0] ?? '/';
    const logout = (): void => {
        router.post(route('logout'));
        setOpen(false);
    };

    return (
        <Box
            sx={{
                display: 'flex',
                minHeight: '100vh',
                bgcolor: 'background.default',
            }}
        >
            <Drawer
                variant="permanent"
                sx={{
                    display: { xs: 'none', md: 'block' },
                    width: drawerWidth,
                    flexShrink: 0,
                    '& .MuiDrawer-paper': {
                        width: drawerWidth,
                        boxSizing: 'border-box',
                    },
                }}
            >
                <NavContent
                    currentPath={currentPath}
                    username={auth.user?.username}
                    onLogout={logout}
                />
            </Drawer>
            {open ? (
                <Drawer
                    variant="temporary"
                    open
                    onClose={() => setOpen(false)}
                    slotProps={{
                        paper: {
                            sx: {
                                width: drawerWidth,
                                boxSizing: 'border-box',
                            },
                        },
                    }}
                >
                    <NavContent
                        currentPath={currentPath}
                        username={auth.user?.username}
                        onNavigate={() => setOpen(false)}
                        onLogout={logout}
                    />
                </Drawer>
            ) : null}
            <Box sx={{ flexGrow: 1, minWidth: 0 }}>
                <AppBar
                    position="sticky"
                    color="inherit"
                    elevation={0}
                    sx={{
                        display: { xs: 'flex', md: 'none' },
                        borderBottom: 1,
                        borderColor: 'divider',
                    }}
                >
                    <Toolbar variant="dense" disableGutters sx={{ px: 1 }}>
                        <IconButton
                            edge="start"
                            aria-label="Buka navigasi"
                            onClick={() => setOpen(true)}
                        >
                            <MenuIcon fontSize="small" />
                        </IconButton>
                        <Typography
                            variant="h6"
                            component="span"
                            sx={{ ml: 1 }}
                        >
                            Loker Hunter
                        </Typography>
                    </Toolbar>
                </AppBar>
                <Container
                    component="main"
                    maxWidth="lg"
                    sx={{ py: 4, minWidth: 0 }}
                >
                    {children}
                </Container>
            </Box>
        </Box>
    );
}
