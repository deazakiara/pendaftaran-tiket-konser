<?php

test('the login page returns a successful response', function () {
    $this->get('/masuk')->assertStatus(200);
});

test('guests are sent to the login page', function () {
    $this->get('/')->assertRedirect('/masuk');
});
