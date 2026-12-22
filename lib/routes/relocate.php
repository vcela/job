<?php
declare(strict_types=1);

return [
    ['GET', '/relokace', 'Relocate@index'],
    ['GET', '/relokace/{code}', 'Relocate@show'],
    ['GET', '/app/relokace', 'Relocate@app', ['auth' => 'user']],
];
