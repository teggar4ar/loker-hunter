<?php

namespace App\Settings;

use App\Models\Profile;

final readonly class ConfigurationStatus
{
    public bool $llmConfigured;

    public bool $emailConfigured;

    public bool $releaseGateValidated;

    public bool $notificationsOperational;

    public bool $jobNotifications;

    public function __construct(
        public bool $profileComplete = false,
    ) {
        $this->llmConfigured = false;
        $this->emailConfigured = false;
        $this->releaseGateValidated = false;
        $this->notificationsOperational = false;
        $this->jobNotifications = false;
    }

    public static function resolve(): self
    {
        return new self(
            (bool) Profile::query()->orderBy('id')->value('is_complete'),
        );
    }

    /**
     * @return list<array{key: string, label: string, message: string}>
     */
    public function unconfiguredSectionBanners(): array
    {
        return [
            [
                'key' => 'llm',
                'label' => 'LLM',
                'message' => 'Bagian LLM belum dikonfigurasi.',
            ],
            [
                'key' => 'email',
                'label' => 'Email',
                'message' => 'Bagian email belum dikonfigurasi.',
            ],
        ];
    }

    /**
     * @return array{
     *     sections: list<array{key: string, label: string, message: string}>,
     *     profile_incomplete: bool,
     *     profile_message: string|null
     * }
     */
    public function banners(): array
    {
        return [
            'sections' => $this->unconfiguredSectionBanners(),
            'profile_incomplete' => ! $this->profileComplete,
            'profile_message' => $this->profileComplete ? null : 'Profil belum lengkap.',
        ];
    }

    /**
     * @return array{
     *     llm_configured: bool,
     *     email_configured: bool,
     *     profile_complete: bool,
     *     release_gate_validated: bool,
     *     notifications_operational: bool,
     *     job_notifications: bool,
     *     banners: array{
     *         sections: list<array{key: string, label: string, message: string}>,
     *         profile_incomplete: bool,
     *         profile_message: string|null
     *     }
     * }
     */
    public function toArray(): array
    {
        return [
            'llm_configured' => $this->llmConfigured,
            'email_configured' => $this->emailConfigured,
            'profile_complete' => $this->profileComplete,
            'release_gate_validated' => $this->releaseGateValidated,
            'notifications_operational' => $this->notificationsOperational,
            'job_notifications' => $this->jobNotifications,
            'banners' => $this->banners(),
        ];
    }
}
