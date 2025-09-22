<?php
namespace App\Exceptions;

use Exception;

class SilencedException extends Exception
{
    // This is used for exceptions we don't want reported to Sentry
}