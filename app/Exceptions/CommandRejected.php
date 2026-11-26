<?php

namespace App\Exceptions;

use RuntimeException;

/** Thrown when the dashboard cannot safely queue an equipment command. The message is shown to the user. */
class CommandRejected extends RuntimeException
{
}
