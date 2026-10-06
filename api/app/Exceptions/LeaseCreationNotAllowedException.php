<?php

namespace App\Exceptions;

use App\Models\Application;
use Exception;

class LeaseCreationNotAllowedException extends Exception
{
    public function __construct(public readonly Application $application)
    {
        parent::__construct(sprintf(
            "Impossible de créer le bail pour la candidature #%d : elle doit être au statut 'accepted' (statut actuel : %s).",
            $application->getKey(),
            $application->status->value
        ));
    }
}
