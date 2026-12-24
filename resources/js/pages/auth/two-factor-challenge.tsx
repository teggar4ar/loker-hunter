import { Button, Stack, TextField, Typography } from '@mui/material';
import { Form, Head, setLayoutProps } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { route } from 'ziggy-js';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';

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
                title: 'Recovery code',
                description:
                    'Please confirm access to your account by entering one of your emergency recovery codes.',
                toggleText: 'login using an authentication code',
            };
        }

        return {
            title: 'Authentication code',
            description:
                'Enter the authentication code provided by your authenticator application.',
            toggleText: 'login using a recovery code',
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
            <Head title="Two-factor authentication" />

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
                                name="recovery_code"
                                type="text"
                                label="Recovery code"
                                placeholder="Enter recovery code"
                                autoFocus
                                required
                                error={Boolean(errors.recovery_code)}
                                helperText={errors.recovery_code}
                            />
                        ) : (
                            <TextField
                                name="code"
                                label="Authentication code"
                                placeholder="000000"
                                value={code}
                                onChange={(event) =>
                                    setCode(
                                        Array.from(
                                            event.target.value.replace(
                                                /\D/g,
                                                '',
                                            ),
                                        )
                                            .slice(0, OTP_MAX_LENGTH)
                                            .join(''),
                                    )
                                }
                                disabled={processing}
                                autoFocus
                                error={Boolean(errors.code)}
                                helperText={errors.code}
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
                            Continue
                        </Button>

                        <Typography
                            variant="body2"
                            color="text.secondary"
                            sx={{ textAlign: 'center' }}
                        >
                            or you can{' '}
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
