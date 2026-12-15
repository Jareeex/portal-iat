<?php

test('the SPA fallback serves the current frontend build', function () {
    $response = $this->get('/login')->assertOk();
    $html = $response->streamedContent();

    expect($html)->toContain('<div id="root"></div>');

    preg_match('/<script\b[^>]*\bsrc="([^"]+)"[^>]*>/', $html, $script);
    preg_match('/<link\b[^>]*\brel="stylesheet"[^>]*\bhref="([^"]+)"/', $html, $stylesheet);

    expect($script[1] ?? null)->toBeString()->toStartWith('/frontend/assets/');
    expect($stylesheet[1] ?? null)->toBeString()->toStartWith('/frontend/assets/');

    $this->get($script[1])->assertOk();
    $this->get($stylesheet[1])->assertOk();
});
test('example', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
});
