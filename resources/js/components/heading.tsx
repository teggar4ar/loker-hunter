import { Typography } from '@mui/material';

export default function Heading({
    title,
    description,
}: {
    title: string;
    description?: string;
}) {
    return (
        <header>
            <Typography variant="h6" component="h2" gutterBottom>
                {title}
            </Typography>
            {description ? (
                <Typography variant="body2" color="text.secondary">
                    {description}
                </Typography>
            ) : null}
        </header>
    );
}
