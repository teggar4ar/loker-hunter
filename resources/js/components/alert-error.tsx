import { Alert, AlertTitle, Box } from '@mui/material';

export default function AlertError({
    errors,
    title,
}: {
    errors: string[];
    title?: string;
}) {
    return (
        <Alert severity="error">
            <AlertTitle>{title || 'Something went wrong.'}</AlertTitle>
            <Box component="ul" sx={{ m: 0, pl: 2 }}>
                {Array.from(new Set(errors)).map((error, index) => (
                    <li key={index}>{error}</li>
                ))}
            </Box>
        </Alert>
    );
}
