<?php

test('the home page shows the developer card after the contact section', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSeeInOrder([
            'Contact the association',
            'images/ali-asgor.jpg',
            'Meet the developer',
            'https://www.linkedin.com/in/iamasgor/',
            'View profile',
            'Get in touch',
        ], false);
});
