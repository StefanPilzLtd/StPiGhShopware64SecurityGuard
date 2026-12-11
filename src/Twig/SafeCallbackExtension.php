<?php declare(strict_types=1);

namespace StPiGh\Shopware64SecurityGuard\Twig;

use Twig\Error\RuntimeError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** PHP function names, array callables and invokable objects are never accepted as callbacks. */
final class SafeCallbackExtension extends AbstractExtension
{
    public function getTokenParsers(): array
    {
        return class_exists('Shopware\\Core\\Framework\\Adapter\\Twig\\TokenParser\\FeatureFlagCallTokenParser') ? [new SafeFeatureTokenParser()] : [];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('map', [$this, 'map']),
            new TwigFilter('filter', [$this, 'filter']),
            new TwigFilter('reduce', [$this, 'reduce']),
            new TwigFilter('sort', [$this, 'sort']),
        ];
    }

    public function map(iterable $values, $callback): array
    {
        $callback = $this->closure($callback);
        $result = [];
        foreach ($values as $key => $value) {
            $result[$key] = $callback($value, $key);
        }

        return $result;
    }

    public function filter(iterable $values, $callback): iterable
    {
        $callback = $this->closure($callback);
        if (is_array($values)) {
            return array_filter($values, $callback, ARRAY_FILTER_USE_BOTH);
        }

        return new \CallbackFilterIterator(new \IteratorIterator($values), $callback);
    }

    public function reduce(iterable $values, $callback, $initial = null)
    {
        $callback = $this->closure($callback);
        $array = is_array($values) ? $values : iterator_to_array($values);

        return array_reduce($array, $callback, $initial);
    }

    public function sort(iterable $values, $callback = null): array
    {
        $array = is_array($values) ? $values : iterator_to_array($values);
        if ($callback === null) {
            asort($array);
        } else {
            uasort($array, $this->closure($callback));
        }

        return $array;
    }

    private function closure($callback): \Closure
    {
        if (!$callback instanceof \Closure) {
            throw new RuntimeError('StPiGhShopware64SecurityGuard permits only Twig arrow closures in callback filters.');
        }

        return $callback;
    }
}
