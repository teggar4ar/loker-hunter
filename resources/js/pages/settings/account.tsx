import { Alert, Box, Button, Paper, Stack, TextField } from '@mui/material';
import { Form, Head, usePage } from '@inertiajs/react';
import { useRef } from 'react';
import { route } from 'ziggy-js';
import Heading from '@/components/heading';
import ManageTwoFactor from '@/components/manage-two-factor';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import PasswordInput from '@/components/password-input';
import SettingsLayout from '@/layouts/settings-layout';

type Props = {
    username: string;
    passwordRules: string;
} & ManageTwoFactorProps;

export default function Account(props: Props) {
    const flashStatus = usePage().props.flash?.status ?? null;
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
        <SettingsLayout>
            <Head title="Akun - Pengaturan" />

            <Stack spacing={3}>
                {flashStatus ? (
                    <Alert severity="success">{flashStatus}</Alert>
                ) : null}

                <Paper variant="outlined" sx={{ p: 3 }}>
                    <Stack spacing={2.5}>
                        <Heading
                            title="Ubah username"
                            description="Username dipakai untuk masuk. Setelah diubah, semua sesi berakhir."
                        />

                        <Form
                            action={route('settings.account.update')}
                            method="put"
                            options={{ preserveScroll: true }}
                            resetOnError={['current_password']}
                        >
                            {({ errors, processing }) => (
                                <Stack spacing={2.5}>
                                    <TextField
                                        id="username"
                                        type="text"
                                        name="username"
                                        label="Username"
                                        defaultValue={props.username}
                                        required
                                        autoComplete="username"
                                        placeholder="Masukkan username"
                                        error={Boolean(errors.username)}
                                        helperText={errors.username}
                                        fullWidth
                                    />

                                    <PasswordInput
                                        id="username_current_password"
                                        name="current_password"
                                        label="Password saat ini"
                                        required
                                        autoComplete="current-password"
                                        placeholder="Masukkan password saat ini"
                                        error={Boolean(errors.current_password)}
                                        helperText={errors.current_password}
                                    />

                                    <Box>
                                        <Button
                                            type="submit"
                                            variant="contained"
                                            disabled={processing}
                                            data-test="update-username-button"
                                        >
                                            Simpan
                                        </Button>
                                    </Box>
                                </Stack>
                            )}
                        </Form>
                    </Stack>
                </Paper>

                <Paper variant="outlined" sx={{ p: 3 }}>
                    <Stack spacing={2.5}>
                        <Heading
                            title="Ubah password"
                            description="Pastikan akun Anda memakai password yang panjang dan acak agar tetap aman."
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
                                        label="Password saat ini"
                                        inputRef={currentPasswordInput}
                                        autoComplete="current-password"
                                        placeholder="Masukkan password saat ini"
                                        error={Boolean(errors.current_password)}
                                        helperText={errors.current_password}
                                    />

                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        label="Password baru"
                                        inputRef={passwordInput}
                                        autoComplete="new-password"
                                        placeholder="Masukkan password baru"
                                        passwordRules={props.passwordRules}
                                        error={Boolean(errors.password)}
                                        helperText={errors.password}
                                    />

                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        label="Konfirmasi password"
                                        autoComplete="new-password"
                                        placeholder="Masukkan ulang password baru"
                                        passwordRules={props.passwordRules}
                                        error={Boolean(
                                            errors.password_confirmation,
                                        )}
                                        helperText={
                                            errors.password_confirmation
                                        }
                                    />

                                    <Box>
                                        <Button
                                            type="submit"
                                            variant="contained"
                                            disabled={processing}
                                            data-test="update-password-button"
                                        >
                                            Simpan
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
            </Stack>
        </SettingsLayout>
    );
}
