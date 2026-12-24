import {
    Alert,
    Button,
    Checkbox,
    FormControlLabel,
    Stack,
    TextField,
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
                        <TextField
                            id="email"
                            type="email"
                            name="email"
                            label="Email address"
                            required
                            autoFocus
                            autoComplete="email"
                            placeholder="email@example.com"
                            error={Boolean(errors.email)}
                            helperText={errors.email}
                        />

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

                        <FormControlLabel
                            control={<Checkbox id="remember" name="remember" />}
                            label="Remember me"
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
    description: 'Enter your email and password below to log in',
};
