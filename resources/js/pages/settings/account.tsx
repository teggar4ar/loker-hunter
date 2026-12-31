import { Alert, Button, Paper, Stack, TextField } from '@mui/material';
import { Form, Head, usePage } from '@inertiajs/react';
import { route } from 'ziggy-js';
import Heading from '@/components/heading';
import ManageTwoFactor from '@/components/manage-two-factor';
import type { Props as ManageTwoFactorProps } from '@/components/manage-two-factor';
import PasswordInput from '@/components/password-input';
import UpdatePasswordForm from '@/components/update-password-form';
import SettingsLayout from '@/layouts/settings-layout';

type Props = {
    username: string;
    passwordRules: string;
} & ManageTwoFactorProps;

export default function Account(props: Props) {
    const flashStatus = usePage().props.flash?.status ?? null;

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

                                    <Button
                                        type="submit"
                                        variant="contained"
                                        disabled={processing}
                                        data-test="update-username-button"
                                    >
                                        Simpan
                                    </Button>
                                </Stack>
                            )}
                        </Form>
                    </Stack>
                </Paper>

                <Paper variant="outlined" sx={{ p: 3 }}>
                    <UpdatePasswordForm passwordRules={props.passwordRules} />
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
