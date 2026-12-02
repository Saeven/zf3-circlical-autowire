<?php

namespace Spec\CirclicalAutoWire\Factory\Controller;

use CirclicalAutoWire\Factory\Controller\ReflectionFactory;
use Interop\Container\ContainerInterface;
use PhpSpec\ObjectBehavior;
use Spec\CirclicalAutoWire\Controller\AnnotatedController;
use Spec\CirclicalAutoWire\Controller\ControllerWithParameters;
use Spec\CirclicalAutoWire\Controller\ControllerWithOptionalParameters;
use Spec\CirclicalAutoWire\Controller\ControllerWithUnionParameter;
use Spec\CirclicalAutoWire\Controller\ControllerWithUnresolvableParameter;
use Spec\CirclicalAutoWire\Controller\ControllerWithUntypedParameter;
use Laminas\Router\Http\TreeRouteStack;
use Laminas\ServiceManager\Exception\ServiceNotCreatedException;
use Spec\CirclicalAutoWire\Form\DummyForm;
use Spec\CirclicalAutoWire\Model\DummyObject;
use Laminas\EventManager\EventManager;
use Laminas\Mvc\Application;
use Laminas\Form\FormElementManager;

class ReflectionFactorySpec extends ObjectBehavior
{
    function it_is_initializable()
    {
        $this->shouldHaveType(ReflectionFactory::class);
    }

    function it_can_create_classes_that_end_with_controller(ContainerInterface $interface)
    {
        $this->canCreate($interface, 'SuperController')->shouldBe(true);
    }

    function it_only_creates_controllers(ContainerInterface $interface)
    {
        $this->canCreate($interface, 'SuperFactory')->shouldBe(false);
    }

    function it_can_create_controllers_through_reflection(
        ContainerInterface $interface,
        DummyObject $dummyObject,
        FormElementManager $formManager,
        DummyForm $form,
        EventManager $eventManager,
        Application $application
    ) {
        $formManager->get(DummyForm::class)->willReturn($form);
        $interface->get(DummyObject::class)->willReturn($dummyObject);
        $interface->get('FormElementManager')->willReturn($formManager);

        $application->getEventManager()->willReturn($eventManager);
        $interface->get('Application')->willReturn($application);

        $interface->get('config')->willReturn([]);
        $this->__invoke($interface, ControllerWithParameters::class);

        $interface->get('Application')->shouldHaveBeenCalled();
        $application->getEventManager()->shouldHaveBeenCalled();
    }

    function it_creates_parameterless_controllers(ContainerInterface $interface)
    {
        $this->__invoke($interface, AnnotatedController::class);
    }

    function it_throws_when_a_constructor_dependency_cannot_be_created(ContainerInterface $interface)
    {
        $interface->get(DummyObject::class)->willThrow(new \RuntimeException('not registered'));

        $this->shouldThrow(ServiceNotCreatedException::class)
            ->during('__invoke', [$interface, ControllerWithUnresolvableParameter::class]);
    }

    function it_resolves_the_first_available_class_in_a_union_type(ContainerInterface $interface, DummyObject $dummyObject)
    {
        $interface->get(TreeRouteStack::class)->willThrow(new \RuntimeException('not registered'));
        $interface->get(DummyObject::class)->willReturn($dummyObject);

        $this->__invoke($interface, ControllerWithUnionParameter::class)
            ->dependency->shouldBe($dummyObject);
    }

    function it_falls_back_to_default_values(ContainerInterface $interface)
    {
        $interface->get(TreeRouteStack::class)->willThrow(new \RuntimeException('not registered'));

        $controller = $this->__invoke($interface, ControllerWithOptionalParameters::class);
        $controller->untyped->shouldBe('fallback');
        $controller->limit->shouldBe(5);
        $controller->router->shouldBeNull();
    }

    function it_explains_parameters_it_cannot_resolve(ContainerInterface $interface)
    {
        $this->shouldThrow(new ServiceNotCreatedException(
            ReflectionFactory::class . " couldn't satisfy parameter \$mystery of " . ControllerWithUntypedParameter::class
            . '::__construct(): it has no class type to resolve and no default value'
        ))->during('__invoke', [$interface, ControllerWithUntypedParameter::class]);
    }
}
