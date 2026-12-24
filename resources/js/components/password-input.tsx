import Visibility from '@mui/icons-material/Visibility';
import VisibilityOff from '@mui/icons-material/VisibilityOff';
import {
    IconButton,
    InputAdornment,
    TextField,
    type TextFieldProps,
} from '@mui/material';
import type { Ref } from 'react';
import { useState } from 'react';

type Props = Omit<TextFieldProps, 'type' | 'slotProps'> & {
    inputRef?: Ref<HTMLInputElement>;
    passwordRules?: string;
};

export default function PasswordInput({
    inputRef,
    passwordRules,
    ...props
}: Props) {
    const [showPassword, setShowPassword] = useState(false);

    return (
        <TextField
            {...props}
            inputRef={inputRef}
            type={showPassword ? 'text' : 'password'}
            slotProps={{
                htmlInput: passwordRules
                    ? { passwordrules: passwordRules }
                    : undefined,
                input: {
                    endAdornment: (
                        <InputAdornment position="end">
                            <IconButton
                                aria-label={
                                    showPassword
                                        ? 'Hide password'
                                        : 'Show password'
                                }
                                onClick={() =>
                                    setShowPassword((previous) => !previous)
                                }
                                edge="end"
                                tabIndex={-1}
                            >
                                {showPassword ? (
                                    <VisibilityOff fontSize="small" />
                                ) : (
                                    <Visibility fontSize="small" />
                                )}
                            </IconButton>
                        </InputAdornment>
                    ),
                },
            }}
        />
    );
}
