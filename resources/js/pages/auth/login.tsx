import { Alert, Button, Stack, TextField } from '@mui/material';
import { Form, Head } from '@inertiajs/react';
import { route } from 'ziggy-js';
import PasswordInput from '@/components/password-input';
type Props = {
    status?: string;
    next?: string;
};
export default function Login({ status, next }: Props) {
    return (
        <>
            <Head title="Masuk" />
            {status ? (
                <Alert severity="success" sx={{ mb: 2 }}>
                    {status}
                </Alert>
            ) : null}
            <Form
                action={route('login.store')}
                method="post"
                resetOnSuccess={['password']}
            >
                {({ processing, errors }) => (
                    <Stack spacing={2.5}>
                        {next ? (
                            <input type="hidden" name="next" value={next} />
                        ) : null}
                        <TextField
                            id="username"
                            type="text"
                            name="username"
                            label="Username"
                            required
                            autoFocus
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
                            autoComplete="current-password"
                            placeholder="Masukkan password"
                            error={Boolean(errors.password)}
                            helperText={errors.password}
                        />
                        <Button
                            type="submit"
                            variant="contained"
                            disabled={processing}
                            data-test="login-button"
                        >
                            Masuk
                        </Button>
                    </Stack>
                )}
            </Form>
        </>
    );
}
Login.layout = {
    title: 'Masuk ke akun Anda',
    description: 'Masukkan username dan password untuk melanjutkan.',
};
