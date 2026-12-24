import { describe, expect, it } from 'vitest';
import { OTP_MAX_LENGTH, sanitizeOtp } from './use-two-factor-auth';

describe('sanitizeOtp', () => {
    it('keeps only digits and caps at OTP length', () => {
        expect(sanitizeOtp('12a34567')).toBe('123456');
        expect(sanitizeOtp('a-1')).toBe('1');
        expect(OTP_MAX_LENGTH).toBe(6);
    });
});
