import Check from '@mui/icons-material/Check';
import ContentCopy from '@mui/icons-material/ContentCopy';
import QrCodeScanner from '@mui/icons-material/QrCodeScanner';
import {
    Box,
    Button,
    CircularProgress,
    Dialog,
    DialogActions,
    DialogContent,
    DialogTitle,
    IconButton,
    InputAdornment,
    Stack,
    TextField,
    Typography,
} from '@mui/material';
import { Form } from '@inertiajs/react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { route } from 'ziggy-js';
import AlertError from '@/components/alert-error';
import { useClipboard } from '@/hooks/use-clipboard';
import { OTP_MAX_LENGTH, sanitizeOtp } from '@/hooks/use-two-factor-auth';

function TwoFactorSetupStep({
    qrCodeSvg,
    manualSetupKey,
    buttonText,
    onNextStep,
    errors,
}: {
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    buttonText: string;
    onNextStep: () => void;
    errors: string[];
}) {
    const [copiedText, copy] = useClipboard();
    const copied = copiedText === manualSetupKey;

    return (
        <Stack spacing={2.5} sx={{ alignItems: 'center', width: '100%' }}>
            {errors?.length ? (
                <AlertError errors={errors} />
            ) : (
                <>
                    <Box
                        sx={{
                            width: 256,
                            maxWidth: '100%',
                            aspectRatio: '1 / 1',
                            border: 1,
                            borderColor: 'divider',
                            borderRadius: 2,
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            p: 2.5,
                            bgcolor: 'white',
                        }}
                    >
                        {qrCodeSvg ? (
                            <Box
                                // eslint-disable-next-line no-restricted-syntax -- Fortify QR SVG is trusted markup
                                dangerouslySetInnerHTML={{ __html: qrCodeSvg }}
                                sx={{
                                    width: '100%',
                                    height: '100%',
                                    '& svg': { width: '100%', height: '100%' },
                                }}
                            />
                        ) : (
                            <CircularProgress size={24} />
                        )}
                    </Box>

                    <Button variant="contained" fullWidth onClick={onNextStep}>
                        {buttonText}
                    </Button>

                    <Typography variant="body2" color="text.secondary">
                        atau, masukkan kode secara manual
                    </Typography>

                    <TextField
                        id="setup_key"
                        label="Kunci penyiapan"
                        size="small"
                        fullWidth
                        value={manualSetupKey ?? ''}
                        slotProps={{
                            input: {
                                readOnly: true,
                                endAdornment: manualSetupKey ? (
                                    <InputAdornment position="end">
                                        <IconButton
                                            aria-label="Salin kunci penyiapan"
                                            onClick={() =>
                                                void copy(manualSetupKey)
                                            }
                                            edge="end"
                                            size="small"
                                        >
                                            {copied ? (
                                                <Check fontSize="small" />
                                            ) : (
                                                <ContentCopy fontSize="small" />
                                            )}
                                        </IconButton>
                                    </InputAdornment>
                                ) : (
                                    <InputAdornment position="end">
                                        <CircularProgress size={16} />
                                    </InputAdornment>
                                ),
                            },
                        }}
                    />
                </>
            )}
        </Stack>
    );
}

export function TwoFactorVerificationStep({
    onClose,
    onBack,
}: {
    onClose: () => void;
    onBack: () => void;
}) {
    const [code, setCode] = useState<string>('');

    return (
        <Form
            action={route('two-factor.confirm')}
            method="post"
            onSuccess={() => onClose()}
            resetOnError
            resetOnSuccess
            style={{ width: '100%' }}
        >
            {({ processing, errors }) => {
                const error = (
                    errors as {
                        confirmTwoFactorAuthentication?: { code?: string };
                    }
                )?.confirmTwoFactorAuthentication?.code;

                return (
                    <Stack spacing={2.5} sx={{ width: '100%' }}>
                        <TextField
                            id="otp"
                            name="code"
                            label="Kode autentikasi"
                            value={code}
                            onChange={(event) =>
                                setCode(sanitizeOtp(event.target.value))
                            }
                            disabled={processing}
                            autoFocus
                            error={Boolean(error)}
                            helperText={error}
                            fullWidth
                            slotProps={{
                                htmlInput: {
                                    inputMode: 'numeric',
                                    pattern: '[0-9]*',
                                    maxLength: OTP_MAX_LENGTH,
                                    autoComplete: 'one-time-code',
                                },
                            }}
                        />

                        <Stack direction="row" spacing={2}>
                            <Button
                                type="button"
                                variant="outlined"
                                sx={{ flex: 1 }}
                                onClick={onBack}
                                disabled={processing}
                            >
                                Kembali
                            </Button>
                            <Button
                                type="submit"
                                variant="contained"
                                sx={{ flex: 1 }}
                                disabled={
                                    processing || code.length < OTP_MAX_LENGTH
                                }
                            >
                                Konfirmasi
                            </Button>
                        </Stack>
                    </Stack>
                );
            }}
        </Form>
    );
}

type Props = {
    isOpen: boolean;
    onClose: () => void;
    requiresConfirmation: boolean;
    twoFactorEnabled: boolean;
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    clearSetupData: () => void;
    fetchSetupData: () => Promise<void>;
    errors: string[];
};

export default function TwoFactorSetupModal({
    isOpen,
    onClose,
    requiresConfirmation,
    twoFactorEnabled,
    qrCodeSvg,
    manualSetupKey,
    clearSetupData,
    fetchSetupData,
    errors,
}: Props) {
    const [showVerificationStep, setShowVerificationStep] =
        useState<boolean>(false);

    const modalConfig = useMemo<{
        title: string;
        description: string;
        buttonText: string;
    }>(() => {
        if (twoFactorEnabled) {
            return {
                title: 'Autentikasi dua faktor aktif',
                description:
                    'Autentikasi dua faktor kini aktif. Pindai kode QR atau masukkan kunci penyiapan di aplikasi autentikator Anda.',
                buttonText: 'Tutup',
            };
        }

        if (showVerificationStep) {
            return {
                title: 'Verifikasi kode autentikasi',
                description:
                    'Masukkan 6 digit kode dari aplikasi autentikator Anda',
                buttonText: 'Lanjutkan',
            };
        }

        return {
            title: 'Aktifkan autentikasi dua faktor',
            description:
                'Untuk menyelesaikan pengaktifan autentikasi dua faktor, pindai kode QR atau masukkan kunci penyiapan di aplikasi autentikator Anda',
            buttonText: 'Lanjutkan',
        };
    }, [twoFactorEnabled, showVerificationStep]);

    const resetModalState = useCallback(() => {
        if (twoFactorEnabled) {
            clearSetupData();
        }

        setShowVerificationStep(false);
    }, [clearSetupData, twoFactorEnabled]);

    const handleClose = useCallback(() => {
        resetModalState();
        onClose();
    }, [onClose, resetModalState]);

    const handleModalNextStep = useCallback(() => {
        if (requiresConfirmation) {
            setShowVerificationStep(true);

            return;
        }

        clearSetupData();
        handleClose();
    }, [requiresConfirmation, clearSetupData, handleClose]);

    const fetchSetupDataRef = useRef(fetchSetupData);

    useEffect(() => {
        fetchSetupDataRef.current = fetchSetupData;
    }, [fetchSetupData]);

    useEffect(() => {
        if (isOpen && !qrCodeSvg) {
            void fetchSetupDataRef.current();
        }
    }, [isOpen, qrCodeSvg]);

    return (
        <Dialog
            open={isOpen}
            onClose={() => handleClose()}
            fullWidth
            maxWidth="sm"
        >
            <DialogTitle sx={{ textAlign: 'center' }}>
                <Stack sx={{ alignItems: 'center' }} spacing={1}>
                    <QrCodeScanner color="action" />
                    <span>{modalConfig.title}</span>
                </Stack>
            </DialogTitle>
            <DialogContent>
                <Stack sx={{ alignItems: 'center' }} spacing={2}>
                    <Typography
                        variant="body2"
                        color="text.secondary"
                        sx={{ textAlign: 'center' }}
                    >
                        {modalConfig.description}
                    </Typography>

                    {showVerificationStep ? (
                        <TwoFactorVerificationStep
                            onClose={handleClose}
                            onBack={() => setShowVerificationStep(false)}
                        />
                    ) : (
                        <TwoFactorSetupStep
                            qrCodeSvg={qrCodeSvg}
                            manualSetupKey={manualSetupKey}
                            buttonText={modalConfig.buttonText}
                            onNextStep={handleModalNextStep}
                            errors={errors}
                        />
                    )}
                </Stack>
            </DialogContent>
            {!showVerificationStep && twoFactorEnabled ? (
                <DialogActions>
                    <Button onClick={handleClose}>Tutup</Button>
                </DialogActions>
            ) : null}
        </Dialog>
    );
}
