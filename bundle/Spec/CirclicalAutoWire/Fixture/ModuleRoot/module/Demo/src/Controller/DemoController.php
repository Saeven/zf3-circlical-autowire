<?php

namespace Spec\CirclicalAutoWire\Fixture\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use CirclicalAutoWire\Annotations\Route;

/**
 * Lives inside a fake application's module/ folder, to exercise Module::onBootstrap scanning
 */
class DemoController extends AbstractActionController
{
    /**
     * @Route("/demo", name="demo")
     */
    public function indexAction()
    {
    }
}
