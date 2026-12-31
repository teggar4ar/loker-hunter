import { Box, Button, Stack } from '@mui/material';
import { Form } from '@inertiajs/react';
import { useRef } from 'react';
import { route } from 'ziggy-js';
import Heading from '@/components/heading';
import PasswordInput from '@/components/password-input';

type Props = {
    passwordRules: string;
};

export default function UpdatePasswordForm({ passwordRules }: Props) {
    const passwordInput = useRef<HTMLInputElement>(null);
    const currentPasswordInput = useRef<HTMLInputElement>(null);

    return (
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
                            passwordRules={passwordRules}
                            error={Boolean(errors.password)}
                            helperText={errors.password}
                        />

                        <PasswordInput
                            id="password_confirmation"
                            name="password_confirmation"
                            label="Konfirmasi password"
                            autoComplete="new-password"
                            placeholder="Masukkan ulang password baru"
                            passwordRules={passwordRules}
                            error={Boolean(errors.password_confirmation)}
                            helperText={errors.password_confirmation}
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
    );
}
