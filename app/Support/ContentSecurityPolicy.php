<?php

namespace App\Support;

use Illuminate\Support\Facades\Vite;
use Spatie\Csp\Directive;
use Spatie\Csp\Keyword;
use Spatie\Csp\Policy;
use Spatie\Csp\Preset;

class ContentSecurityPolicy implements Preset
{
    public function configure(Policy $policy): void
    {
        $hot = app()->isLocal() && Vite::isRunningHot();
        $hotHttpOrigin = $hot ? ['http://localhost:5173'] : [];
        $hotConnectOrigins = $hot ? ['http://localhost:5173', 'ws://localhost:5173'] : [];

        $policy
            ->add(Directive::DEFAULT, Keyword::SELF)
            ->add(Directive::SCRIPT, [Keyword::SELF, ...$hotHttpOrigin])
            ->addNonce(Directive::SCRIPT)
            ->add(Directive::STYLE, [Keyword::SELF, Keyword::UNSAFE_INLINE, ...$hotHttpOrigin])
            ->add(Directive::IMG, [Keyword::SELF, 'data:', ...$hotHttpOrigin])
            ->add(Directive::FONT, [Keyword::SELF, ...$hotHttpOrigin])
            ->add(Directive::CONNECT, [Keyword::SELF, ...$hotConnectOrigins])
            ->add(Directive::OBJECT, Keyword::NONE)
            ->add(Directive::BASE, Keyword::SELF)
            ->add(Directive::FORM_ACTION, Keyword::SELF)
            ->add(Directive::FRAME_ANCESTORS, Keyword::NONE);
    }
}
