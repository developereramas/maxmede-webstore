<?php

namespace App\Services;

use RuntimeException;

/** Host / sesi data usaha Accurate tidak berlaku lagi: host perlu diambil ulang dari api-token.do. */
class AccurateHostException extends RuntimeException {}
