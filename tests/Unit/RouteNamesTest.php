<?php
use PHPUnit\Framework\TestCase;

/**
 * Uma rota (arquivo .php na raiz ou em admin/) não pode ter o nome de uma
 * pasta: no Apache, /lang com a pasta lang/ vira 301 para /lang/ e 403.
 * Aconteceu com /assets e /lang em produção; o servidor local não mostra.
 */
final class RouteNamesTest extends TestCase
{
    public function testNoRouteSharesItsNameWithADirectory(): void
    {
        $clashes = [];
        foreach (array_merge(glob(ROOT_PATH . '/*.php'), glob(ROOT_PATH . '/admin/*.php')) as $file) {
            $route = substr($file, 0, -4);
            if (is_dir($route)) {
                $clashes[] = substr($route, strlen(ROOT_PATH) + 1);
            }
        }
        self::assertSame([], $clashes, 'Rotas com nome de pasta: ' . implode(', ', $clashes));
    }
}
