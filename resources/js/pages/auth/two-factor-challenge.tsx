import { Button, Stack, TextField, Typography } from '@mui/material';
import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { route } from 'ziggy-js';
import { OTP_MAX_LENGTH, sanitizeOtp } from '@/hooks/use-two-factor-auth';
export default function TwoFactorChallenge() {
    const [showRecoveryInput, setShowRecoveryInput] = useState<boolean>(false);
    const [code, setCode] = useState<string>('');
    const authConfigContent = useMemo<{
        title: string;
        description: string;
        toggleText: string;
    }>(() => {
        if (showRecoveryInput) {
            return {
                title: 'Kode pemulihan',
                description:
                    'Konfirmasi akses ke akun Anda dengan memasukkan salah satu kode pemulihan darurat.',
                toggleText: 'masuk menggunakan kode autentikasi',
            };
        }
        return {
            title: 'Kode autentikasi',
            description:
                'Masukkan kode autentikasi dari aplikasi autentikator Anda.',
            toggleText: 'masuk menggunakan kode pemulihan',
        };
    }, [showRecoveryInput]);
    setLayoutProps({
        title: authConfigContent.title,
        description: authConfigContent.description,
    });
    const toggleRecoveryMode = (clearErrors: () => void): void => {
        setShowRecoveryInput(!showRecoveryInput);
        clearErrors();
        setCode('');
    };
    return (
        <>
            <Head title="Verifikasi dua faktor" />
            <Form
                action={route('two-factor.login.store')}
                method="post"
                resetOnError
                resetOnSuccess={!showRecoveryInput}
            >
                {({ errors, processing, clearErrors }) => (
                    <Stack spacing={2.5}>
                        {showRecoveryInput ? (
                            <TextField
                                id="recovery_code"
                                name="recovery_code"
                                type="text"
                                label="Kode pemulihan"
                                placeholder="Masukkan kode pemulihan"
                                autoFocus
                                required
                                error={Boolean(
                                    errors.code ?? errors.recovery_code,
                                )}
                                helperText={errors.code ?? errors.recovery_code}
                                fullWidth
                            />
                        ) : (
                            <TextField
                                id="code"
                                name="code"
                                label="Kode autentikasi"
                                placeholder="000000"
                                value={code}
                                onChange={(event) =>
                                    setCode(sanitizeOtp(event.target.value))
                                }
                                disabled={processing}
                                autoFocus
                                error={Boolean(errors.code)}
                                helperText={errors.code}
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
                        )}
                        <Button
                            type="submit"
                            variant="contained"
                            size="large"
                            fullWidth
                            disabled={processing}
                        >
                            Lanjutkan
                        </Button>
                        <Typography
                            variant="body2"
                            color="text.secondary"
                            sx={{ textAlign: 'center' }}
                        >
                            atau Anda dapat{' '}
                            <Button
                                type="button"
                                variant="text"
                                size="small"
                                onClick={() => toggleRecoveryMode(clearErrors)}
                            >
                                {authConfigContent.toggleText}
                            </Button>
                        </Typography>
                    </Stack>
                )}
            </Form>
        </>
    );
}
