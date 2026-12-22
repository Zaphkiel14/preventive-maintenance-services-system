<?php

namespace App\Services;

use RuntimeException;

/** Thrown when a sync is asked for while another one holds the lock. Its message is safe to show to a user. */
class ImsSyncAlreadyRunning extends RuntimeException {}
