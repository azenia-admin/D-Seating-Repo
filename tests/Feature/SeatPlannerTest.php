<?php

test('seat planner page loads successfully', function () {
    $response = $this->get(route('seat-planner.index'));

    $response->assertOk();
    $response->assertSee('Floor Plan Designer', false);
    $response->assertSee('konva-container', false);
});
