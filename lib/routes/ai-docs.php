<?php
declare(strict_types=1);

// Tailored CV and cover letter for a job offer.
return [
    ['GET', '/app/prizpusobit', 'AiDocs@index', ['auth' => 'user']],
    ['POST', '/app/prizpusobit', 'AiDocs@create', ['auth' => 'user']],
    ['GET', '/app/prizpusobit/{id}', 'AiDocs@show', ['auth' => 'user']],
    ['POST', '/app/prizpusobit/{id}', 'AiDocs@update', ['auth' => 'user']],
    ['POST', '/app/prizpusobit/{id}/smazat', 'AiDocs@delete', ['auth' => 'user']],
];
