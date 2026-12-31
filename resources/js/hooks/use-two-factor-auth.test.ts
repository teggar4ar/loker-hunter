import { describe, expect, it, vi } from 'vitest';
import { loadRecoveryCodes, sanitizeOtp } from '@/hooks/use-two-factor-auth';

vi.mock('@inertiajs/react', () => ({
    router: { visit: vi.fn() },
    useHttp: () => ({ get: vi.fn() }),
}));

vi.mock('ziggy-js', () => ({
    route: (name: string) => `/${name}`,
}));

describe('sanitizeOtp', () => {
    it('keeps only digits and caps at OTP length', () => {
        expect(sanitizeOtp('12a34567')).toBe('123456');
        expect(sanitizeOtp('a-1')).toBe('1');
    });
});

describe('loadRecoveryCodes', () => {
    it('returns recovery codes when the request succeeds', async () => {
        const get = vi.fn(() => Promise.resolve(['ABCD-1234']));
        const onConfirmRequired = vi.fn();

        await expect(
            loadRecoveryCodes(get, onConfirmRequired),
        ).resolves.toEqual(['ABCD-1234']);
        expect(get).toHaveBeenCalledWith('/two-factor.recovery-codes');
        expect(onConfirmRequired).not.toHaveBeenCalled();
    });

    it('asks for password confirmation on a 423 response', async () => {
        const error = Object.assign(new Error('Request failed'), {
            response: { status: 423 },
        });
        const get = vi.fn(() => Promise.reject(error));
        const onConfirmRequired = vi.fn();

        await expect(
            loadRecoveryCodes(get, onConfirmRequired),
        ).resolves.toBeNull();
        expect(onConfirmRequired).toHaveBeenCalledOnce();
    });

    it('rethrows other failures', async () => {
        const get = vi.fn(() => Promise.reject(new Error('network')));

        await expect(loadRecoveryCodes(get, vi.fn())).rejects.toThrow(
            'network',
        );
    });
});
