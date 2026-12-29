<?php

declare(strict_types=1);

it('keeps the public sentinel and omits internal infrastructure', function (string $path): void {
    $text = file_get_contents(base_path($path));

    expect($text)->toBeString()
        ->toContain('<!-- PORTFOLIO_STATE:START')
        ->toContain('<!-- PORTFOLIO_STATE:END -->')
        ->toContain('acsendr-billing')
        ->not->toMatch('/\b(?:\d{1,3}\.){3}\d{1,3}\/\d{1,2}\b/')
        ->not->toContain('Engineering Inventory')
        ->not->toContain('wicked-repo-inventory')
        ->not->toContain('/Github/PORTFOLIO_STATE.md')
        ->not->toContain('pfSense')
        ->not->toContain('UniFi')
        ->not->toContain('Proxmox');
})->with([
    'AGENTS.md',
    'CLAUDE.md',
    'GEMINI.md',
]);
