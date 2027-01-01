import ShieldOutlined from '@mui/icons-material/ShieldOutlined';
import { Alert, Box, Button, Chip, Stack, Typography } from '@mui/material';
import { Form } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { route } from 'ziggy-js';
import Heading from '@/components/heading';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';
import TwoFactorSetupModal from '@/components/two-factor-setup-modal';
import { useTwoFactorAuth } from '@/hooks/use-two-factor-auth';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

export default function ManageTwoFactor(props: Props) {
    const requiresConfirmation = props.requiresConfirmation ?? false;
    const twoFactorEnabled = props.twoFactorEnabled ?? false;

    const {
        qrCodeSvg,
        hasSetupData,
        manualSetupKey,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        recoveryCodesList,
        fetchRecoveryCodes,
        errors,
    } = useTwoFactorAuth();
    const [showSetupModal, setShowSetupModal] = useState<boolean>(false);
    const prevTwoFactorEnabled = useRef(twoFactorEnabled);

    useEffect(() => {
        if (prevTwoFactorEnabled.current && !twoFactorEnabled) {
            clearTwoFactorAuthData();
        }

        prevTwoFactorEnabled.current = twoFactorEnabled;
    }, [twoFactorEnabled, clearTwoFactorAuthData]);

    if (!(props.canManageTwoFactor ?? false)) {
        return null;
    }

    return (
        <Box sx={{ mt: 4 }}>
            <Stack spacing={2}>
                <Heading
                    title="Autentikasi dua faktor"
                    description="Kelola pengaturan autentikasi dua faktor akun Anda."
                />
                <Box>
                    <Chip
                        size="small"
                        label={twoFactorEnabled ? 'Aktif' : 'Belum aktif'}
                        color={twoFactorEnabled ? 'success' : 'default'}
                        variant={twoFactorEnabled ? 'filled' : 'outlined'}
                    />
                </Box>

                {twoFactorEnabled ? (
                    <>
                        <Alert severity="success">
                            Anda akan diminta memasukkan PIN acak yang aman saat
                            masuk. PIN dapat diambil dari aplikasi pendukung
                            TOTP di ponsel Anda.
                        </Alert>

                        <TwoFactorRecoveryCodes
                            recoveryCodesList={recoveryCodesList}
                            fetchRecoveryCodes={fetchRecoveryCodes}
                            errors={errors}
                        />
                    </>
                ) : (
                    <>
                        <Typography variant="body2" color="text.secondary">
                            Setelah autentikasi dua faktor aktif, Anda akan
                            diminta memasukkan PIN aman saat masuk. PIN dapat
                            diambil dari aplikasi pendukung TOTP di ponsel Anda.
                        </Typography>

                        {hasSetupData ? (
                            <Box>
                                <Button
                                    variant="contained"
                                    startIcon={<ShieldOutlined />}
                                    onClick={() => setShowSetupModal(true)}
                                >
                                    Lanjutkan penyiapan
                                </Button>
                            </Box>
                        ) : (
                            <Form
                                action={route('two-factor.enable')}
                                method="post"
                                onSuccess={() => setShowSetupModal(true)}
                            >
                                {({ processing }) => (
                                    <Box>
                                        <Button
                                            type="submit"
                                            variant="contained"
                                            startIcon={<ShieldOutlined />}
                                            disabled={processing}
                                        >
                                            Aktifkan autentikasi dua faktor
                                        </Button>
                                    </Box>
                                )}
                            </Form>
                        )}
                    </>
                )}
            </Stack>

            <TwoFactorSetupModal
                isOpen={showSetupModal}
                onClose={() => setShowSetupModal(false)}
                requiresConfirmation={requiresConfirmation}
                twoFactorEnabled={twoFactorEnabled}
                qrCodeSvg={qrCodeSvg}
                manualSetupKey={manualSetupKey}
                clearSetupData={clearSetupData}
                fetchSetupData={fetchSetupData}
                errors={errors}
            />
        </Box>
    );
}
