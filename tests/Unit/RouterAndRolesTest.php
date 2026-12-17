<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Router;
use App\Exceptions\MethodNotAllowedException;
use App\Exceptions\NotFoundException;
use App\Models\BioProduct;
use App\Models\Role;
use App\Models\User;
use PHPUnit\Framework\TestCase;

final class RouterAndRolesTest extends TestCase
{
    private function router(): Router
    {
        $router = new Router();
        $router->get('/', ['HomeController', 'index']);
        $router->get('/produs/{slug}', ['ProductController', 'show']);
        $router->post('/produse/{id}/stergere', ['ProductController', 'destroy'], ['roles' => [Role::Farmer]]);
        return $router;
    }

    public function testRouterMatchesStaticRoute(): void
    {
        $match = $this->router()->match('GET', '/');
        $this->assertSame(['HomeController', 'index'], $match['handler']);
    }

    public function testRouterExtractsParameters(): void
    {
        $match = $this->router()->match('GET', '/produs/miere-bio-de-salcam');
        $this->assertSame(['slug' => 'miere-bio-de-salcam'], $match['params']);
    }

    public function testRouterRejectsMaliciousParameters(): void
    {
        $this->expectException(NotFoundException::class);
        $this->router()->match('GET', "/produs/x'OR'1'='1");
    }

    public function testRouterReturnsMethodNotAllowed(): void
    {
        $this->expectException(MethodNotAllowedException::class);
        $this->router()->match('GET', '/produse/5/stergere');
    }

    public function testRouteCarriesRoleOptions(): void
    {
        $match = $this->router()->match('POST', '/produse/5/stergere');
        $this->assertSame([Role::Farmer], $match['options']['roles']);
        $this->assertSame(['id' => '5'], $match['params']);
    }

    public function testRolePermissions(): void
    {
        $this->assertTrue(Role::Customer->can('order.create'));
        $this->assertFalse(Role::Customer->can('product.create'));
        $this->assertTrue(Role::Farmer->can('product.create'));
        $this->assertFalse(Role::Farmer->can('admin.access'));
        $this->assertTrue(Role::Admin->can('user.manage'));
        $this->assertTrue(Role::Admin->can('log.view'));
        $this->assertFalse(Role::Farmer->can('log.view'));
    }

    public function testFarmerCanManageOnlyOwnProducts(): void
    {
        $product = new BioProduct('Miere de salcâm', 45.0, 10, 'RO-ECO-451');
        $product->setFarmer(2);

        $owner = new User(2, 'Gheorghe', 'fermier@agrolocal.ro', Role::Farmer);
        $otherFarmer = new User(4, 'Ana', 'livada@agrolocal.ro', Role::Farmer);
        $admin = new User(1, 'Admin', 'admin@agrolocal.ro', Role::Admin);
        $customer = new User(3, 'Maria', 'client@agrolocal.ro', Role::Customer);

        $this->assertTrue($owner->canManageProduct($product));
        $this->assertFalse($otherFarmer->canManageProduct($product));
        $this->assertTrue($admin->canManageProduct($product));
        $this->assertFalse($customer->canManageProduct($product));
    }
}
