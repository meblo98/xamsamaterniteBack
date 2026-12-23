<?php

return [
    'community_visits' => filter_var(env('FEATURE_COMMUNITY_VISITS', false), FILTER_VALIDATE_BOOL),
];
