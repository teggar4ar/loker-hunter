import {
    Alert,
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

                        <FormControl fullWidth error={Boolean(errors.username)}>
                            <FormLabel htmlFor="username">Username</FormLabel>
                            <OutlinedInput
                                id="username"
                                type="text"
                                name="username"
                                required
                                autoFocus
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
                            autoComplete="current-password"
                            placeholder="Masukkan password"
                            error={Boolean(errors.password)}
                            helperText={errors.password}
                        />

                        <Button
                            type="submit"
                            variant="contained"
                            size="large"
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
