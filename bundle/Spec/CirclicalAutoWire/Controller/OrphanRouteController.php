<?php

namespace Spec\CirclicalAutoWire\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use CirclicalAutoWire\Annotations\Route;

/**
 * Declares a child route whose parent is never defined
 */
class OrphanRouteController extends AbstractActionController
{
    /**
     * @Route("/lost", parent="nowhere", name="lost")
     */
    public function lostAction()
    {
    }
}
