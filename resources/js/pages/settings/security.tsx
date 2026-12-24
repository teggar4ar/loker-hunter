import { Box, Button, Paper, Stack, Typography } from '@mui/material';
import { Form, Head } from '@inertiajs/react';
import { useRef } from 'react';
import { route } from 'ziggy-js';
import Heading from '@/components/heading';
import ManageTwoFactor from '@/components/manage-two-factor';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import PasswordInput from '@/components/password-input';

type Props = {
    passwordRules: string;
} & ManageTwoFactorProps;

export default function Security(props: Props) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <>
            <Head title="Security settings" />

            <Typography variant="h5" component="h1" gutterBottom>
                Settings
            </Typography>

            <Paper variant="outlined" sx={{ p: 3 }}>
                <Stack spacing={2.5}>
                    <Heading
                        title="Update password"
                        description="Ensure your account is using a long, random password to stay secure"
                    />

                    <Form
                        action={route('user-password.update')}
                        method="put"
                        options={{ preserveScroll: true }}
                        resetOnError={[
                            'password',
                            'password_confirmation',
                            'current_password',
                        ]}
                        resetOnSuccess
                        onError={(errors) => {
                            if (errors.password) {
                                passwordInput.current?.focus();
                            }

                            if (errors.current_password) {
                                currentPasswordInput.current?.focus();
                            }
                        }}
                    >
                        {({ errors, processing }) => (
                            <Stack spacing={2.5}>
                                <PasswordInput
                                    id="current_password"
                                    name="current_password"
                                    label="Current password"
                                    inputRef={currentPasswordInput}
                                    autoComplete="current-password"
                                    placeholder="Current password"
                                    error={Boolean(errors.current_password)}
                                    helperText={errors.current_password}
                                />

                                <PasswordInput
                                    id="password"
                                    name="password"
                                    label="New password"
                                    inputRef={passwordInput}
                                    autoComplete="new-password"
                                    placeholder="New password"
                                    passwordRules={props.passwordRules}
                                    error={Boolean(errors.password)}
                                    helperText={errors.password}
                                />

                                <PasswordInput
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    label="Confirm password"
                                    autoComplete="new-password"
                                    placeholder="Confirm password"
                                    passwordRules={props.passwordRules}
                                    error={Boolean(
                                        errors.password_confirmation,
                                    )}
                                    helperText={errors.password_confirmation}
                                />

                                <Box>
                                    <Button
                                        type="submit"
                                        variant="contained"
                                        disabled={processing}
                                        data-test="update-password-button"
                                    >
                                        Save
                                    </Button>
                                </Box>
                            </Stack>
                        )}
                    </Form>
                </Stack>
            </Paper>

            <ManageTwoFactor
                canManageTwoFactor={props.canManageTwoFactor}
                requiresConfirmation={props.requiresConfirmation}
                twoFactorEnabled={props.twoFactorEnabled}
            />
        </>
    );
}
