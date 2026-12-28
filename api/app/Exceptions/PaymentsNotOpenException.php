<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

class PaymentsNotOpenException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Le paiement en ligne n’est pas encore ouvert.');
    }
}
