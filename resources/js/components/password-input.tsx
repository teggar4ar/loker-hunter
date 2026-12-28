import Visibility from '@mui/icons-material/Visibility';
import VisibilityOff from '@mui/icons-material/VisibilityOff';
import { IconButton, InputAdornment, TextField } from '@mui/material';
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
        <TextField
            id={id}
            name={name}
            label={label}
            type={showPassword ? 'text' : 'password'}
            placeholder={placeholder}
            autoComplete={autoComplete}
            autoFocus={autoFocus}
            required={required}
            error={error}
            helperText={helperText}
            inputRef={inputRef}
            fullWidth
            variant="outlined"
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
                                        ? 'Sembunyikan password'
                                        : 'Tampilkan password'
                                }
                                onClick={() =>
                                    setShowPassword((previous) => !previous)
                                }
                                edge="end"
                                tabIndex={-1}
                                size="small"
                                type="button"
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
