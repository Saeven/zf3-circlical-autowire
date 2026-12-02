<?php

namespace Spec\CirclicalAutoWire;

use CirclicalAutoWire\Module;
use CirclicalAutoWire\Service\RouterService;
use PhpSpec\Exception\Example\FailureException;
use PhpSpec\ObjectBehavior;
use Spec\CirclicalAutoWire\Fixture\Controller\DemoController;
use Prophecy\Argument;
use Psr\Container\ContainerInterface;
use Laminas\EventManager\EventManager;
use Laminas\ModuleManager\Listener\ConfigListener;
use Laminas\ModuleManager\ModuleEvent;
use Laminas\ModuleManager\ModuleManager;
use Laminas\Mvc\Application;
use Laminas\Mvc\MvcEvent;
use Laminas\Router\Http\TreeRouteStack;

use function getcwd;

class ModuleSpec extends ObjectBehavior
{
    function it_is_initializable()
    {
        $this->shouldHaveType(Module::class);
    }

    function it_returns_its_config()
    {
        $this->getConfig()->shouldBeArray();
    }

    function it_binds_its_events(ModuleManager $moduleManager, EventManager $eventManager)
    {
        $eventManager->attach(ModuleEvent::EVENT_LOAD_MODULE, Argument::type('array'))->shouldBeCalled();
        $eventManager->attach(ModuleEvent::EVENT_MERGE_CONFIG, Argument::type('array'))->shouldBeCalled();
        $moduleManager->getEventManager()->willReturn($eventManager);
        $this->init($moduleManager);
    }

    function it_merges_config(ModuleEvent $event, ConfigListener $configListener)
    {
        $event->getConfigListener()->willReturn($configListener);
        $configListener->getMergedConfig(false)->willReturn(include __DIR__ . '/../../../config/module.config.php');
        $this->configMerge($event);
    }

    function it_freaks_out_if_autowire_config_is_missing(ModuleEvent $event, ConfigListener $configListener)
    {
        $event->getConfigListener()->willReturn($configListener);
        $config = include __DIR__ . '/../../../config/module.config.php';
        unset($config['circlical']);
        $configListener->getMergedConfig(false)->willReturn($config);
        $this->shouldThrow(\Exception::class)->during('configMerge', [$event]);
    }

    function it_sets_routes_in_production_mode_during_config_merge(ModuleEvent $event, ConfigListener $configListener)
    {
        $event->getConfigListener()->willReturn($configListener);
        $config = include __DIR__ . '/../../../config/module.config.php';
        $config['circlical']['autowire']['compile_to'] = __DIR__ . '/compiled_routes.php';
        $configListener->getMergedConfig(false)->willReturn($config);
        $configListener->setMergedConfig(Argument::type('array'))->shouldBeCalled();
        $this->configMerge($event);
    }

    function it_listens_for_loading_modules(ModuleEvent $event1, ModuleEvent $event2)
    {
        $event1->getModuleName()->willReturn('A');
        $event2->getModuleName()->willReturn('B');
        $this->moduleLoaded($event1);
        $this->moduleLoaded($event2);
    }

    function it_merges_with_existing_routes_in_production_mode_during_config_merge(ModuleEvent $event, ConfigListener $configListener)
    {
        $event->getConfigListener()->willReturn($configListener);
        $config = include __DIR__ . '/../../../config/module.config.php';
        $config['circlical']['autowire']['compile_to'] = __DIR__ . '/compiled_routes.php';
        $config['router']['routes'] = [];
        $configListener->getMergedConfig(false)->willReturn($config);
        $configListener->setMergedConfig(Argument::type('array'))->shouldBeCalled();
        $this->configMerge($event);
    }

    function it_scans_modules_during_bootstrap_in_dev_mode_only(MvcEvent $mvcEvent, Application $application, ContainerInterface $container, ModuleManager $moduleManager, ModuleEvent $event, ConfigListener $configListener)
    {
        $mvcEvent->getApplication()->willReturn($application);
        $application->getServiceManager()->willReturn($container);

        Module::overrideIsConsole(false);

        $container->get('config')->willReturn([
            'circlical' => [
                'autowire' => [
                    'production_mode' => false,
                    'compile_to' => __DIR__ . '/compiled_routes.php',
                ],
            ],
        ]);

        $container->get(RouterService::class)->willReturn(new RouterService(new TreeRouteStack(), false));
        $container->get(ModuleManager::class)->willReturn($moduleManager);
        $moduleManager->getEvent()->willReturn($event);
        $event->getConfigListener()->willReturn($configListener);

        $this->onBootstrap($mvcEvent);
    }

    function it_compiles_routes_from_loaded_modules_during_bootstrap(MvcEvent $mvcEvent, Application $application, ContainerInterface $container, ModuleEvent $demoModule, ModuleEvent $missingModule)
    {
        require_once __DIR__ . '/Fixture/ModuleRoot/module/Demo/src/Controller/DemoController.php';

        $compileTo = tempnam(sys_get_temp_dir(), 'autowire');
        $mvcEvent->getApplication()->willReturn($application);
        $application->getServiceManager()->willReturn($container);

        Module::overrideIsConsole(false);

        $container->get('config')->willReturn([
            'circlical' => [
                'autowire' => [
                    'production_mode' => false,
                    'compile_to' => $compileTo,
                ],
            ],
        ]);
        $container->get(RouterService::class)->willReturn(new RouterService(new TreeRouteStack()));

        // Demo exists under module/, Missing does not and must be skipped
        $demoModule->getModuleName()->willReturn('Demo');
        $missingModule->getModuleName()->willReturn('Missing');
        $this->moduleLoaded($demoModule);
        $this->moduleLoaded($missingModule);

        $cwd = getcwd();
        chdir(__DIR__ . '/Fixture/ModuleRoot');
        try {
            $this->onBootstrap($mvcEvent);
        } finally {
            chdir($cwd);
        }

        $compiled = include $compileTo;
        unlink($compileTo);

        if (($compiled['demo']['options']['defaults']['controller'] ?? null) !== DemoController::class) {
            throw new FailureException('Expected the Demo module controller route to be compiled, got: ' . var_export($compiled, true));
        }
    }

    function it_skips_compiling_in_prod_mode(MvcEvent $mvcEvent, Application $application, ContainerInterface $container)
    {
        $mvcEvent->getApplication()->willReturn($application);
        $application->getServiceManager()->willReturn($container);

        Module::overrideIsConsole(false);

        $container->get('config')->willReturn([
            'circlical' => [
                'autowire' => [
                    'production_mode' => true,
                    'compile_to' => __DIR__ . '/compiled_routes.php',
                ],
            ],
        ]);

        $container->get(RouterService::class)->shouldNotBeCalled();

        $this->onBootstrap($mvcEvent);
    }

    function it_can_properly_scan_controllers()
    {
        $controllers = $this->scanForControllers([__DIR__ . '/Controller']);
        $controllers->shouldHaveCount(12);
    }
}
