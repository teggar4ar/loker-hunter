import { Button, Stack, TextField } from '@mui/material';
import { Form, Head } from '@inertiajs/react';
import { route } from 'ziggy-js';
import PasswordInput from '@/components/password-input';
type Props = {
    passwordRules: string;
};
export default function Setup({ passwordRules }: Props) {
    return (
        <>
            <Head title="Buat akun" />
            <Form
                action={route('setup.store')}
                method="post"
                resetOnSuccess={['code', 'password']}
            >
                {({ processing, errors }) => (
                    <Stack spacing={2.5}>
                        <TextField
                            id="code"
                            type="text"
                            name="code"
                            label="Kode setup"
                            required
                            autoFocus
                            autoComplete="one-time-code"
                            placeholder="Kode setup"
                            error={Boolean(errors.code)}
                            helperText={errors.code}
                            fullWidth
                        />
                        <TextField
                            id="username"
                            type="text"
                            name="username"
                            label="Username"
                            required
                            autoComplete="username"
                            placeholder="Masukkan username"
                            error={Boolean(errors.username)}
                            helperText={errors.username}
                            fullWidth
                        />
                        <PasswordInput
                            id="password"
                            name="password"
                            label="Password"
                            required
                            autoComplete="new-password"
                            placeholder="Masukkan password"
                            passwordRules={passwordRules}
                            error={Boolean(errors.password)}
                            helperText={
                                errors.password ??
                                'Minimal 12 karakter: huruf besar, kecil, angka, dan simbol.'
                            }
                        />
                        <Button
                            type="submit"
                            variant="contained"
                            disabled={processing}
                            data-test="setup-button"
                        >
                            Buat akun
                        </Button>
                    </Stack>
                )}
            </Form>
        </>
    );
}
Setup.layout = {
    title: 'Buat akun',
    description:
        'Masukkan kode setup, username, dan password untuk membuat akun.',
};
