<?php

namespace Spec\CirclicalAutoWire\Controller;

use Laminas\Mvc\Controller\AbstractActionController;

/**
 * Nothing tells the factory what to inject here
 */
class ControllerWithUntypedParameter extends AbstractActionController
{
    public function __construct($mystery)
    {
    }
}
