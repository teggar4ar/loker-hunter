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
};

export default function Login({ status }: Props) {
    return (
        <>
            <Head title="Log in" />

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
                        <FormControl fullWidth error={Boolean(errors.username)}>
                            <FormLabel htmlFor="username">Username</FormLabel>
                            <OutlinedInput
                                id="username"
                                type="text"
                                name="username"
                                required
                                autoFocus
                                autoComplete="username"
                                placeholder="username"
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
                            placeholder="Password"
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
                            Log in
                        </Button>
                    </Stack>
                )}
            </Form>
        </>
    );
}

Login.layout = {
    title: 'Log in to your account',
    description: 'Enter your username and password below to log in',
};
