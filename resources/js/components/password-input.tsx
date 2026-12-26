import Visibility from '@mui/icons-material/Visibility';
import VisibilityOff from '@mui/icons-material/VisibilityOff';
import {
    FormControl,
    FormHelperText,
    FormLabel,
    IconButton,
    InputAdornment,
    OutlinedInput,
} from '@mui/material';
import type { ReactNode, Ref } from 'react';
import { useState } from 'react';

type Props = {
    id: string;
    name: string;
    label: string;
    placeholder?: string;
    autoComplete?: string;
    autoFocus?: boolean;
    required?: boolean;
    error?: boolean;
    helperText?: ReactNode;
    inputRef?: Ref<HTMLInputElement>;
    passwordRules?: string;
};

export default function PasswordInput({
    id,
    name,
    label,
    placeholder,
    autoComplete,
    autoFocus,
    required,
    error,
    helperText,
    inputRef,
    passwordRules,
}: Props) {
    const [showPassword, setShowPassword] = useState(false);

    return (
        <FormControl fullWidth error={error}>
            <FormLabel htmlFor={id}>{label}</FormLabel>
            <OutlinedInput
                id={id}
                name={name}
                inputRef={inputRef}
                type={showPassword ? 'text' : 'password'}
                placeholder={placeholder}
                autoComplete={autoComplete}
                autoFocus={autoFocus}
                error={error}
                required={required}
                inputProps={
                    passwordRules ? { passwordrules: passwordRules } : undefined
                }
                endAdornment={
                    <InputAdornment position="end">
                        <IconButton
                            aria-label={
                                showPassword ? 'Hide password' : 'Show password'
                            }
                            onClick={() =>
                                setShowPassword((previous) => !previous)
                            }
                            edge="end"
                            tabIndex={-1}
                            size="small"
                        >
                            {showPassword ? (
                                <VisibilityOff fontSize="small" />
                            ) : (
                                <Visibility fontSize="small" />
                            )}
                        </IconButton>
                    </InputAdornment>
                }
            />
            {helperText ? <FormHelperText>{helperText}</FormHelperText> : null}
        </FormControl>
    );
}
