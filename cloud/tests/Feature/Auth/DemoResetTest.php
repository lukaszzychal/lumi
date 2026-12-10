<?php

it('refuses to wipe a non-demo installation', function () {
    config(['lumi.demo' => false]);

    $this->artisan('lumi:demo-reset')->assertExitCode(1);
});
