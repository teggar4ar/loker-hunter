import LockOutlined from '@mui/icons-material/LockOutlined';
import Refresh from '@mui/icons-material/Refresh';
import Visibility from '@mui/icons-material/Visibility';
import VisibilityOff from '@mui/icons-material/VisibilityOff';
import {
    Alert,
    Box,
    Button,
    Card,
    CardContent,
    List,
    ListItem,
    ListItemText,
    Skeleton,
    Stack,
    Typography,
} from '@mui/material';
import { Form } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { route } from 'ziggy-js';
import AlertError from '@/components/alert-error';

type Props = {
    recoveryCodesList: string[];
    fetchRecoveryCodes: () => Promise<void>;
    errors: string[];
};

export default function TwoFactorRecoveryCodes({
    recoveryCodesList,
    fetchRecoveryCodes,
    errors,
}: Props) {
    const [codesAreVisible, setCodesAreVisible] = useState<boolean>(false);
    const codesSectionRef = useRef<HTMLDivElement | null>(null);
    const canRegenerateCodes = recoveryCodesList.length > 0 && codesAreVisible;

    const toggleCodesVisibility = useCallback(async () => {
        const nextVisible = !codesAreVisible;

        if (nextVisible && !recoveryCodesList.length) {
            await fetchRecoveryCodes();
        }

        setCodesAreVisible(nextVisible);
    }, [codesAreVisible, recoveryCodesList.length, fetchRecoveryCodes]);

    useEffect(() => {
        if (codesAreVisible) {
            codesSectionRef.current?.scrollIntoView({
                behavior: 'smooth',
                block: 'nearest',
            });
        }
    }, [codesAreVisible]);

    return (
        <Card variant="outlined">
            <CardContent>
                <Stack spacing={1}>
                    <Stack
                        direction="row"
                        spacing={1}
                        sx={{ alignItems: 'center' }}
                    >
                        <LockOutlined fontSize="small" aria-hidden="true" />
                        <Typography variant="subtitle1" component="h3">
                            Kode pemulihan 2FA
                        </Typography>
                    </Stack>
                    <Typography variant="body2" color="text.secondary">
                        Kode pemulihan memungkinkan Anda mengakses kembali akun
                        jika perangkat 2FA hilang. Simpan kode di pengelola
                        password yang aman.
                    </Typography>
                </Stack>

                <Stack
                    direction={{ xs: 'column', sm: 'row' }}
                    spacing={2}
                    sx={{
                        mt: 2,
                        justifyContent: 'space-between',
                        alignItems: { xs: 'stretch', sm: 'center' },
                    }}
                >
                    <Button
                        variant="contained"
                        onClick={() => {
                            void toggleCodesVisibility();
                        }}
                        aria-expanded={codesAreVisible}
                        aria-controls="recovery-codes-section"
                        startIcon={
                            codesAreVisible ? <VisibilityOff /> : <Visibility />
                        }
                        sx={{ alignSelf: { xs: 'flex-start', sm: 'auto' } }}
                    >
                        {codesAreVisible
                            ? 'Sembunyikan kode pemulihan'
                            : 'Lihat kode pemulihan'}
                    </Button>

                    {canRegenerateCodes ? (
                        <Form
                            action={route(
                                'two-factor.regenerate-recovery-codes',
                            )}
                            method="post"
                            options={{ preserveScroll: true }}
                            onSuccess={() => {
                                void fetchRecoveryCodes();
                            }}
                        >
                            {({ processing }) => (
                                <Button
                                    variant="outlined"
                                    type="submit"
                                    disabled={processing}
                                    startIcon={<Refresh />}
                                    aria-describedby="regenerate-warning"
                                >
                                    Buat ulang kode
                                </Button>
                            )}
                        </Form>
                    ) : null}
                </Stack>

                {codesAreVisible ? (
                    <Box id="recovery-codes-section" sx={{ mt: 2 }}>
                        {errors?.length ? (
                            <AlertError errors={errors} />
                        ) : (
                            <>
                                <Box
                                    ref={codesSectionRef}
                                    sx={{
                                        p: 2,
                                        borderRadius: 1,
                                        bgcolor: 'grey.100',
                                        fontFamily: 'monospace',
                                        fontSize: 14,
                                        overflowX: 'auto',
                                    }}
                                    role="list"
                                    aria-label="Kode pemulihan"
                                >
                                    {recoveryCodesList.length ? (
                                        <List dense disablePadding>
                                            {recoveryCodesList.map(
                                                (code, index) => (
                                                    <ListItem
                                                        key={index}
                                                        disableGutters
                                                        role="listitem"
                                                    >
                                                        <ListItemText
                                                            primary={code}
                                                            slotProps={{
                                                                primary: {
                                                                    sx: {
                                                                        fontFamily:
                                                                            'monospace',
                                                                    },
                                                                },
                                                            }}
                                                        />
                                                    </ListItem>
                                                ),
                                            )}
                                        </List>
                                    ) : (
                                        <Stack
                                            spacing={1}
                                            aria-label="Memuat kode pemulihan"
                                        >
                                            {Array.from(
                                                { length: 8 },
                                                (_, index) => (
                                                    <Skeleton
                                                        key={index}
                                                        variant="text"
                                                        width="50%"
                                                    />
                                                ),
                                            )}
                                        </Stack>
                                    )}
                                </Box>
                                <Alert
                                    severity="info"
                                    sx={{ mt: 2 }}
                                    id="regenerate-warning"
                                >
                                    Setiap kode pemulihan hanya dapat dipakai
                                    sekali untuk mengakses akun dan akan dihapus
                                    setelah digunakan. Jika butuh lebih banyak,
                                    klik Buat ulang kode di atas.
                                </Alert>
                            </>
                        )}
                    </Box>
                ) : null}
            </CardContent>
        </Card>
    );
}
