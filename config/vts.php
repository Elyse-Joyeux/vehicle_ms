<?php

return [
    'name' => 'Magerwa VTS',
    'token_ttl_hours' => (int) env('VTS_TOKEN_TTL_HOURS', 24),
    'records_per_page' => (int) env('VTS_RECORDS_PER_PAGE', 10),
];
