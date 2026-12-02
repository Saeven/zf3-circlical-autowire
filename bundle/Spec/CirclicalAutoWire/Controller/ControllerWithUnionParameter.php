<?php

namespace Spec\CirclicalAutoWire\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\Router\Http\TreeRouteStack;
use Spec\CirclicalAutoWire\Model\DummyObject;

/**
 * The factory should try each class in the union, in order
 */
class ControllerWithUnionParameter extends AbstractActionController
{
    public $dependency;

    public function __construct(TreeRouteStack|DummyObject $dependency)
    {
        $this->dependency = $dependency;
    }
}
