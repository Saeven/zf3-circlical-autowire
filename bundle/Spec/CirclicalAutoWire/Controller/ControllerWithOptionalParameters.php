<?php

namespace Spec\CirclicalAutoWire\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\Router\Http\TreeRouteStack;

/**
 * Parameters the container can't provide should fall back to their defaults
 */
class ControllerWithOptionalParameters extends AbstractActionController
{
    public $untyped;
    public $limit;
    public $router;

    public function __construct($untyped = 'fallback', int $limit = 5, ?TreeRouteStack $router = null)
    {
        $this->untyped = $untyped;
        $this->limit = $limit;
        $this->router = $router;
    }
}
