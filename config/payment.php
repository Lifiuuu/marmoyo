<?php

return [
    // Public user-testing builds can simulate payment confirmations in any environment.
    'simulation_enabled' => (bool) env('PAYMENT_SIMULATION_ENABLED', true),
];
