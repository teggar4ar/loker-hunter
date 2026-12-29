import { useHttp } from '@inertiajs/react';
import { useCallback, useState } from 'react';
import { route } from 'ziggy-js';

export type UseTwoFactorAuthReturn = {
    qrCodeSvg: string | null;
    manualSetupKey: string | null;
    recoveryCodesList: string[];
    hasSetupData: boolean;
    errors: string[];
    clearSetupData: () => void;
    clearTwoFactorAuthData: () => void;
    fetchSetupData: () => Promise<void>;
    fetchRecoveryCodes: () => Promise<void>;
};

export const OTP_MAX_LENGTH = 6;

export const sanitizeOtp = (value: string): string =>
    value.replace(/\D/g, '').slice(0, OTP_MAX_LENGTH);

export const useTwoFactorAuth = (): UseTwoFactorAuthReturn => {
    const { get } = useHttp();

    const [qrCodeSvg, setQrCodeSvg] = useState<string | null>(null);
    const [manualSetupKey, setManualSetupKey] = useState<string | null>(null);
    const [recoveryCodesList, setRecoveryCodesList] = useState<string[]>([]);
    const [errors, setErrors] = useState<string[]>([]);

    const hasSetupData = qrCodeSvg !== null && manualSetupKey !== null;

    const clearSetupData = useCallback((): void => {
        setManualSetupKey(null);
        setQrCodeSvg(null);
        setErrors([]);
    }, []);

    const clearTwoFactorAuthData = useCallback((): void => {
        setManualSetupKey(null);
        setQrCodeSvg(null);
        setErrors([]);
        setRecoveryCodesList([]);
    }, []);

    const fetchQrCode = useCallback(async (): Promise<void> => {
        try {
            const { svg } = (await get(route('two-factor.qr-code'))) as {
                svg: string;
                url: string;
            };

            setQrCodeSvg(svg);
        } catch {
            setErrors((previous) => [...previous, 'Gagal mengambil kode QR']);
            setQrCodeSvg(null);
        }
    }, [get]);

    const fetchSetupKey = useCallback(async (): Promise<void> => {
        try {
            const { secretKey } = (await get(
                route('two-factor.secret-key'),
            )) as { secretKey: string };

            setManualSetupKey(secretKey);
        } catch {
            setErrors((previous) => [
                ...previous,
                'Gagal mengambil kunci penyiapan',
            ]);
            setManualSetupKey(null);
        }
    }, [get]);

    const fetchRecoveryCodes = useCallback(async (): Promise<void> => {
        try {
            setErrors([]);
            const codes = (await get(
                route('two-factor.recovery-codes'),
            )) as string[];
            setRecoveryCodesList(codes);
        } catch {
            setErrors((previous) => [
                ...previous,
                'Gagal mengambil kode pemulihan',
            ]);
            setRecoveryCodesList([]);
        }
    }, [get]);

    const fetchSetupData = useCallback(async (): Promise<void> => {
        setErrors([]);
        await Promise.all([fetchQrCode(), fetchSetupKey()]);
    }, [fetchQrCode, fetchSetupKey]);

    return {
        qrCodeSvg,
        manualSetupKey,
        recoveryCodesList,
        hasSetupData,
        errors,
        clearSetupData,
        clearTwoFactorAuthData,
        fetchSetupData,
        fetchRecoveryCodes,
    };
};
