import {
    Button,
    FormControl,
    FormHelperText,
    FormLabel,
    OutlinedInput,
    Stack,
    Typography,
} from '@mui/material';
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
                            <FormControl
                                fullWidth
                                error={Boolean(
                                    errors.code ?? errors.recovery_code,
                                )}
                            >
                                <FormLabel htmlFor="recovery_code">
                                    Recovery code
                                </FormLabel>
                                <OutlinedInput
                                    id="recovery_code"
                                    name="recovery_code"
                                    type="text"
                                    placeholder="Enter recovery code"
                                    autoFocus
                                    required
                                    error={Boolean(
                                        errors.code ?? errors.recovery_code,
                                    )}
                                />
                                {(errors.code ?? errors.recovery_code) ? (
                                    <FormHelperText>
                                        {errors.code ?? errors.recovery_code}
                                    </FormHelperText>
                                ) : null}
                            </FormControl>
                        ) : (
                            <FormControl fullWidth error={Boolean(errors.code)}>
                                <FormLabel htmlFor="code">
                                    Authentication code
                                </FormLabel>
                                <OutlinedInput
                                    id="code"
                                    name="code"
                                    placeholder="000000"
                                    value={code}
                                    onChange={(event) =>
                                        setCode(sanitizeOtp(event.target.value))
                                    }
                                    disabled={processing}
                                    autoFocus
                                    error={Boolean(errors.code)}
                                    slotProps={{
                                        input: {
                                            inputMode: 'numeric',
                                            pattern: '[0-9]*',
                                            maxLength: OTP_MAX_LENGTH,
                                            autoComplete: 'one-time-code',
                                        },
                                    }}
                                />
                                {errors.code ? (
                                    <FormHelperText>
                                        {errors.code}
                                    </FormHelperText>
                                ) : null}
                            </FormControl>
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
