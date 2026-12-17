<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\OrderRepositoryInterface;
use App\Core\Request;
use App\Core\Response;

/**
 * Scenariu: istoricul comenzilor utilizatorului autentificat.
 */
final class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $this->auth->requirePermission('order.view_own');
        $orders = $this->container->get(OrderRepositoryInterface::class)->findByUser($user->id);

        return $this->render('orders/index', [
            'title' => 'Comenzile mele',
            'noindex' => true,
            'orders' => $orders,
        ]);
    }
}
