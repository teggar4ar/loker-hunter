import {
    Button,
    FormControl,
    FormHelperText,
    FormLabel,
    OutlinedInput,
    Stack,
} from '@mui/material';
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
                        <FormControl fullWidth error={Boolean(errors.code)}>
                            <FormLabel htmlFor="code">Kode setup</FormLabel>
                            <OutlinedInput
                                id="code"
                                type="text"
                                name="code"
                                required
                                autoFocus
                                autoComplete="one-time-code"
                                placeholder="Kode setup"
                                error={Boolean(errors.code)}
                            />
                            {errors.code ? (
                                <FormHelperText>{errors.code}</FormHelperText>
                            ) : null}
                        </FormControl>

                        <FormControl fullWidth error={Boolean(errors.username)}>
                            <FormLabel htmlFor="username">Username</FormLabel>
                            <OutlinedInput
                                id="username"
                                type="text"
                                name="username"
                                required
                                autoComplete="username"
                                placeholder="Masukkan username"
                                error={Boolean(errors.username)}
                            />
                            {errors.username ? (
                                <FormHelperText>
                                    {errors.username}
                                </FormHelperText>
                            ) : null}
                        </FormControl>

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
                            size="large"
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
