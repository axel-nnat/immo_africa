<?php

namespace App\Exceptions;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Exception;

class InvalidApplicationTransitionException extends Exception
{
    public function __construct(
        public readonly Application $application,
        public readonly ApplicationStatus $from,
        public readonly ApplicationStatus $to,
        string $reason = ''
    ) {
        $message = sprintf(
            'Transition refusée pour la candidature #%d : %s → %s.%s',
            $application->getKey(),
            $from->value,
            $to->value,
            $reason !== '' ? ' ' . $reason : ''
        );

        parent::__construct($message);
    }
}
