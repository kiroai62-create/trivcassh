<?php

namespace App\Services\Ai;

use RuntimeException;

/** No configured provider could answer (none active, all failing, or budgets exhausted). */
class AiUnavailableException extends RuntimeException {}
