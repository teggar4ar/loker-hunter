<?php

namespace App\View\Components;

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Component;
use Inertia\Ssr\Response as SsrResponse;
use Inertia\Ssr\SsrState;

class InertiaApp extends Component
{
    public ?SsrResponse $response;

    public string $pageJson;

    public function __construct(public string $id = 'app')
    {
        $state = app(SsrState::class);
        $this->response = $state->dispatch();
        $this->pageJson = json_encode($state->page, JSON_HEX_TAG) ?: '{}';
    }

    public function render(): HtmlString
    {
        if ($this->response !== null) {
            return new HtmlString($this->response->body);
        }

        $nonce = Vite::cspNonce();
        $nonceAttribute = $nonce === null ? '' : ' nonce="'.e($nonce).'"';
        $id = e($this->id);

        return new HtmlString('<script data-page="'.$id.'" type="application/json"'.$nonceAttribute.'>'.$this->pageJson.'</script><div id="'.$id.'"></div>');
    }
}
