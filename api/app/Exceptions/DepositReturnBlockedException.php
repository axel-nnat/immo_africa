<?php

namespace App\Exceptions;

use RuntimeException;

class DepositReturnBlockedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('La restitution de la caution est suspendue tant que le litige est ouvert.');
    }
}
