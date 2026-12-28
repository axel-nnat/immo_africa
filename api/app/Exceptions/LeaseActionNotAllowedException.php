<?php

declare(strict_types=1);

namespace App\Exceptions;

use DomainException;

/** Action refusée par l'état du bail ; le message est destiné à l'utilisateur. */
class LeaseActionNotAllowedException extends DomainException {}
