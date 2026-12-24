import ShieldOutlined from '@mui/icons-material/ShieldOutlined';
import { Alert, Box, Button, Stack, Typography } from '@mui/material';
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
                    title="Two-factor authentication"
                    description="Manage your two-factor authentication settings"
                />

                {twoFactorEnabled ? (
                    <>
                        <Alert severity="success">
                            You will be prompted for a secure, random pin during
                            login, which you can retrieve from the
                            TOTP-supported application on your phone.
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
                            When you enable two-factor authentication, you will
                            be prompted for a secure pin during login. This pin
                            can be retrieved from a TOTP-supported application
                            on your phone.
                        </Typography>

                        {hasSetupData ? (
                            <Box>
                                <Button
                                    variant="contained"
                                    startIcon={<ShieldOutlined />}
                                    onClick={() => setShowSetupModal(true)}
                                >
                                    Continue setup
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
                                            Enable 2FA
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
