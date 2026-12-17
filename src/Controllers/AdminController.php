<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\OrderRepositoryInterface;
use App\Contracts\ProductRepositoryInterface;
use App\Contracts\UserRepositoryInterface;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\NotFoundException;
use App\Exceptions\ValidationException;
use App\Models\Role;

/**
 * Panou de administrare: statistici, utilizatori și roluri, toate comenzile.
 */
final class AdminController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $orders = $this->container->get(OrderRepositoryInterface::class);
        $users = $this->container->get(UserRepositoryInterface::class);

        return $this->render('admin/dashboard', [
            'title' => 'Panou de administrare',
            'noindex' => true,
            'stats' => [
                'users' => $users->count(),
                'products' => $this->container->get(ProductRepositoryInterface::class)->count(),
                'orders' => $orders->count(),
                'revenue' => $orders->revenue(),
            ],
            'users' => $users->all(),
            'orders' => $orders->latest(20),
            'roles' => Role::cases(),
        ]);
    }

    public function changeRole(Request $request, string $id): Response
    {
        $admin = $this->auth->requirePermission('user.manage');
        $users = $this->container->get(UserRepositoryInterface::class);
        $target = $users->findById((int) $id);
        if ($target === null) {
            throw new NotFoundException('Utilizatorul nu există.');
        }

        $role = Role::tryFrom($request->string('role'));
        if ($role === null) {
            throw new ValidationException('Rol invalid.');
        }
        if ($target->id === $admin->id && $role !== Role::Admin) {
            $this->flash('danger', 'Nu îți poți retrage singur drepturile de administrator.');
            return $this->redirect('/admin');
        }

        $users->updateRole($target->id, $role);
        $this->log('ROLE_CHANGED', ['user_id' => $target->id, 'email' => $target->email, 'from' => $target->role->value, 'to' => $role->value]);
        if ($role === Role::Farmer && !$users->hasFarmerProfile($target->id)) {
            $users->createFarmerProfile($target->id, 'Ferma ' . $target->name, null);
        }

        $this->flash('success', "Rolul utilizatorului {$target->name} a fost schimbat în {$role->label()}.");
        return $this->redirect('/admin');
    }


}
