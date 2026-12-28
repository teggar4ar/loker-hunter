import { Button, Stack } from '@mui/material';
import { Form, Head } from '@inertiajs/react';
import { route } from 'ziggy-js';
import PasswordInput from '@/components/password-input';
export default function ConfirmPassword() {
    return (
        <>
            <Head title="Konfirmasi password" />
            <Form
                action={route('password.confirm.store')}
                method="post"
                resetOnSuccess={['password']}
            >
                {({ processing, errors }) => (
                    <Stack spacing={2.5}>
                        <PasswordInput
                            id="password"
                            name="password"
                            label="Password"
                            placeholder="Masukkan password"
                            autoComplete="current-password"
                            autoFocus
                            error={Boolean(errors.password)}
                            helperText={errors.password}
                        />
                        <Button
                            type="submit"
                            variant="contained"
                            size="large"
                            disabled={processing}
                            data-test="confirm-password-button"
                        >
                            Konfirmasi password
                        </Button>
                    </Stack>
                )}
            </Form>
        </>
    );
}
ConfirmPassword.layout = {
    title: 'Konfirmasi password',
    description:
        'Area ini dilindungi. Konfirmasi password Anda sebelum melanjutkan.',
};
