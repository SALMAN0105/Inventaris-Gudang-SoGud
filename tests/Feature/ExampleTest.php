<?php

test('guest is redirected to login from the home page', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});
