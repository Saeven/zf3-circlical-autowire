<?php

namespace Spec\CirclicalAutoWire\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use CirclicalAutoWire\Annotations\Route;

/**
 * Hangs a route under icecream/nowhere; icecream exists, but nowhere does not
 */
class MissingMiddleParentController extends AbstractActionController
{
    /**
     * @Route("/lost", parent="icecream/nowhere", name="lost")
     */
    public function lostAction()
    {
    }
}
