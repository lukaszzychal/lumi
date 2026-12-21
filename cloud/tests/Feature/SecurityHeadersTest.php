<?php

use Illuminate\Testing\TestResponse;

// The headers must not depend on a matched route: redirects, 404 pages and responses outside the web group
// are scanned too (securityheaders.com checks the bare address, which answers with a redirect).

function expectSecurityHeaders(TestResponse $response): void
{
    $response
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    expect($response->headers->get('Permissions-Policy'))->toContain('camera=()')
        ->and($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
}

it('sends security headers on the redirect a guest gets from the home page', function () {
    $response = $this->get('/')->assertRedirect('/logowanie');

    expectSecurityHeaders($response);
});

it('sends security headers on a 404 page', function () {
    $response = $this->get('/nie-ma-takiej-strony')->assertNotFound();

    expectSecurityHeaders($response);
});

it('sends security headers outside the web group (health check)', function () {
    expectSecurityHeaders($this->get('/up')->assertOk());
});

it('keeps the nonce in the CSP of a regular page', function () {
    $response = $this->get('/logowanie')->assertOk();

    expectSecurityHeaders($response);
    expect($response->headers->get('Content-Security-Policy'))->toMatch("/script-src 'self' 'nonce-[A-Za-z0-9]+'/");
});
