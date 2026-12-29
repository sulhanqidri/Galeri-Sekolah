<?php

return [
    /*
    | A short-lived token is minted only after Laravel has authorized an
    | active account with the live.manage permission.
    */
    'publish_token_ttl_seconds' => (int) env('LIVE_PUBLISH_TOKEN_TTL_SECONDS', 120),

    'whip_path' => '/__stream/webrtc/live/whip',
];
