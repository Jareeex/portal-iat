<?php

return [
    // Nilai minimum lulus (persen). Ubah lewat .env: TKC_PASS_PERCENT=75
    'pass_percent' => (float) env('TKC_PASS_PERCENT', 75),
];
