<?php

namespace Spec\CirclicalAutoWire\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use CirclicalAutoWire\Annotations\Route;

/**
 * Declares a route that is nested two levels deep, under icecream/eat
 */
class GrandchildRouteController extends AbstractActionController
{
    /**
     * @Route("/slowly", parent="icecream/eat", name="slowly")
     */
    public function slowlyAction()
    {
    }
}
