<?php

namespace Spec\CirclicalAutoWire\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Spec\CirclicalAutoWire\Model\DummyObject;

/**
 * Its dependency is never registered in the container
 */
class ControllerWithUnresolvableParameter extends AbstractActionController
{
    public function __construct(DummyObject $dummyObject)
    {
    }
}
