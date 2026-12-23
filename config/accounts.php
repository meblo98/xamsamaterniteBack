<?php

return [
    'invitation_ttl_minutes' => max(5, (int) env('ACCOUNT_INVITATION_TTL_MINUTES', 1440)),
];
