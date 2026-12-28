import {
    Alert,
    Box,
    Button,
    Chip,
    Paper,
    Stack,
    TextField,
    Typography,
} from '@mui/material';
import { Head, router, useForm, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState, type FormEvent } from 'react';
import { route } from 'ziggy-js';
import Heading from '@/components/heading';
import SettingsLayout from '@/layouts/settings-layout';

type SettingValue = number | string;

type Definition = {
    key: string;
    label: string;
    unit: string;
    type: 'integer' | 'decimal';
    default: SettingValue;
    min: SettingValue;
    max: SettingValue;
};

type Banner = {
    key: string;
    label: string;
    message: string;
};

type Props = {
    values: Record<string, SettingValue>;
    overrides: Record<string, SettingValue>;
    definitions: Definition[];
    status: {
        banners: {
            sections: Banner[];
            profile_incomplete: boolean;
            profile_message: string | null;
        };
    };
};

type FormProps = Pick<Props, 'values' | 'overrides' | 'definitions'>;

export function keysToSync(
    definitions: Definition[],
    previous: Record<string, SettingValue>,
    next: Record<string, SettingValue>,
    recentlySuccessful: boolean,
): string[] {
    return definitions
        .map((definition) => definition.key)
        .filter((key) => recentlySuccessful || previous[key] !== next[key]);
}

function buildFormData(
    definitions: Definition[],
    values: Record<string, SettingValue>,
): Record<string, string> {
    return Object.fromEntries(
        definitions.map((definition) => [
            definition.key,
            String(values[definition.key] ?? ''),
        ]),
    );
}

export default function Operational(props: Props) {
    const flashStatus = usePage().props.flash?.status ?? null;

    return (
        <SettingsLayout>
            <Head title="Operasional - Pengaturan" />

            <Stack spacing={3}>
                {flashStatus ? (
                    <Alert severity="success">{flashStatus}</Alert>
                ) : null}

                <Stack spacing={2}>
                    {props.status.banners.sections.map((banner) => (
                        <Alert key={banner.key} severity="warning">
                            {banner.message}
                        </Alert>
                    ))}
                    {props.status.banners.profile_incomplete &&
                    props.status.banners.profile_message ? (
                        <Alert severity="warning">
                            {props.status.banners.profile_message}
                        </Alert>
                    ) : null}
                </Stack>

                <OperationalForm
                    values={props.values}
                    overrides={props.overrides}
                    definitions={props.definitions}
                />
            </Stack>
        </SettingsLayout>
    );
}

function OperationalForm({ values, overrides, definitions }: FormProps) {
    const initialData = useMemo(
        () => buildFormData(definitions, values),
        [definitions, values],
    );
    const { data, setData, put, processing, recentlySuccessful } =
        useForm<Record<string, string>>(initialData);
    const errors = usePage().props.errors ?? {};
    const [resettingKey, setResettingKey] = useState<string | null>(null);
    const isResetting = resettingKey !== null;
    const previousValues = useRef(values);

    useEffect(() => {
        const previous = previousValues.current;
        previousValues.current = values;
        const changedKeys = keysToSync(
            definitions,
            previous,
            values,
            recentlySuccessful,
        );

        if (changedKeys.length === 0) {
            return;
        }

        setData((current) => {
            const next = { ...current };

            for (const key of changedKeys) {
                next[key] = String(values[key] ?? '');
            }

            return next;
        });
    }, [definitions, recentlySuccessful, setData, values]);

    const submit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        put(route('settings.operational.update'), { preserveScroll: true });
    };

    const resetSetting = (key: string): void => {
        setResettingKey(key);
        router.delete(route('settings.operational.reset', { key }), {
            preserveScroll: true,
            onFinish: () => setResettingKey(null),
        });
    };

    return (
        <Paper variant="outlined" sx={{ p: 2 }}>
            <Heading
                title="Operasional"
                description="Atur batas operasional pengumpulan dan biaya."
            />
            <Box component="form" onSubmit={submit} noValidate sx={{ mt: 2 }}>
                <Stack spacing={3}>
                    {definitions.map((definition) => {
                        const value = data[definition.key] ?? '';
                        const error = errors[definition.key];
                        const isOverride = Object.prototype.hasOwnProperty.call(
                            overrides,
                            definition.key,
                        );
                        const inputId = `setting-${definition.key}`;

                        return (
                            <Box key={definition.key}>
                                <Stack
                                    direction="row"
                                    spacing={1}
                                    sx={{
                                        alignItems: 'center',
                                        mb: 1,
                                    }}
                                >
                                    <Typography
                                        variant="caption"
                                        component="label"
                                        htmlFor={inputId}
                                        sx={{
                                            display: 'block',
                                            fontWeight: 500,
                                        }}
                                    >
                                        {definition.label}
                                    </Typography>
                                    {isOverride ? (
                                        <Chip size="small" label="Override" />
                                    ) : null}
                                </Stack>
                                <Stack
                                    direction={{ xs: 'column', sm: 'row' }}
                                    spacing={2}
                                    sx={{
                                        alignItems: {
                                            xs: 'stretch',
                                            sm: 'flex-start',
                                        },
                                    }}
                                >
                                    <TextField
                                        id={inputId}
                                        name={definition.key}
                                        value={value}
                                        onChange={(event) =>
                                            setData(
                                                definition.key,
                                                event.target.value,
                                            )
                                        }
                                        error={Boolean(error)}
                                        helperText={
                                            error ??
                                            `Satuan: ${definition.unit} · Rentang: ${definition.min}–${definition.max} · Default: ${definition.default}`
                                        }
                                        fullWidth
                                    />
                                    <Button
                                        type="button"
                                        variant="outlined"
                                        onClick={() =>
                                            resetSetting(definition.key)
                                        }
                                        disabled={
                                            !isOverride ||
                                            processing ||
                                            isResetting
                                        }
                                        data-test={`reset-${definition.key}`}
                                        sx={{ whiteSpace: 'nowrap' }}
                                    >
                                        Reset ke default
                                    </Button>
                                </Stack>
                            </Box>
                        );
                    })}
                    <Box>
                        <Button
                            type="submit"
                            variant="contained"
                            disabled={processing || isResetting}
                            data-test="save-operational"
                        >
                            Simpan
                        </Button>
                    </Box>
                </Stack>
            </Box>
        </Paper>
    );
}
