<?php

declare(strict_types=1);

namespace CirclicalAutoWire\Factory\Controller;

use Exception;
use Laminas\EventManager\EventManager;
use Laminas\Form\FormElementManager;
use Laminas\ServiceManager\Exception\ServiceNotCreatedException;
use Laminas\ServiceManager\Factory\AbstractFactoryInterface;
use Laminas\Validator\ValidatorPluginManager;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;
use ReflectionParameter;
use ReflectionUnionType;

use function preg_match;
use function sprintf;
use function substr;

final class ReflectionFactory implements AbstractFactoryInterface
{
    /**
     * These aliases work to substitute class names with SM types that are buried in ZF.
     *
     * @var array
     */
    private static array $aliases = [
        ValidatorPluginManager::class => 'ValidatorManager',
        FormElementManager::class => 'FormElementManager',
        /* using strings since they're not required by package composer */
        'ZfcTwig\View\TwigRenderer' => 'TemplateRenderer',
        'Laminas\Mvc\I18n\Translator' => 'MvcTranslator',
    ];

    /**
     * @inheritDoc
     */
    public function canCreate(ContainerInterface $container, $requestedName)
    {
        return substr($requestedName, -10) === 'Controller';
    }

    /**
     * @return object
     * @inheritDoc
     * @throws ReflectionException
     * @throws ServiceNotCreatedException
     */
    public function __invoke(ContainerInterface $container, $requestedName, ?array $options = null)
    {
        $class = new ReflectionClass($requestedName);
        $constructor = $class->getConstructor();

        if (!$constructor || !$constructor->getParameters()) {
            return new $requestedName();
        }

        $parameterInstances = [];
        foreach ($constructor->getParameters() as $parameter) {
            $parameterInstances[] = $this->resolveParameter($container, $requestedName, $parameter);
        }

        return $class->newInstanceArgs($parameterInstances);
    }

    /**
     * Resolve one constructor parameter. Class types are fetched from the container (for union types, the first one
     * that resolves wins); if nothing resolves, the parameter's default value is used when it has one.
     *
     * @return mixed
     * @throws ReflectionException
     * @throws ServiceNotCreatedException
     */
    private function resolveParameter(ContainerInterface $container, string $requestedName, ReflectionParameter $parameter)
    {
        $type = $parameter->getType();
        if ($parameter->getName() === 'config' && $type instanceof ReflectionNamedType && $type->getName() === 'array') {
            return $container->get('config');
        }

        $failure = null;
        $candidates = $type instanceof ReflectionUnionType ? $type->getTypes() : [$type];
        foreach ($candidates as $candidate) {
            // Skips untyped parameters, builtins (string, int, ...) and intersection types
            if (!$candidate instanceof ReflectionNamedType || $candidate->isBuiltin()) {
                continue;
            }

            try {
                return $this->fetch($container, $candidate->getName());
            } catch (Exception $exception) {
                $failure = $exception;
            }
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        throw new ServiceNotCreatedException(
            sprintf(
                "%s couldn't satisfy parameter $%s of %s::__construct(): %s",
                self::class,
                $parameter->getName(),
                $requestedName,
                $failure ? $failure->getMessage() : 'it has no class type to resolve and no default value'
            ),
            0,
            $failure
        );
    }

    /**
     * @return mixed
     * @throws NotFoundExceptionInterface
     * @throws ContainerExceptionInterface
     */
    private function fetch(ContainerInterface $container, string $className)
    {
        $className = self::$aliases[$className] ?? $className;

        if (preg_match("/([[:alpha:]]+)\\\\Form\\\\/u", $className)) {
            return $container->get('FormElementManager')->get($className);
        }

        if ($className === EventManager::class) {
            return $container->get('Application')->getEventManager();
        }

        return $container->get($className);
    }
}
