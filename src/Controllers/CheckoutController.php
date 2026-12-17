<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Contracts\OrderRepositoryInterface;
use App\Contracts\PaymentGatewayInterface;
use App\Contracts\ProductRepositoryInterface;
use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Exceptions\NotFoundException;
use App\Exceptions\PaymentFailedException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

/**
 * Cumpărarea unui produs cu plată online:
 * 1. POST /checkout: comanda este creată „în așteptare”, clientul este trimis la pagina de plată Stripe;
 * 2. GET /checkout/succes: plata este verificată la Stripe (nu ne bazăm pe URL), comanda devine „plătită”
 *    și stocul scade;
 * 3. POST /stripe/webhook: Stripe confirmă plata și direct serverului (semnătură verificată), pentru cazul
 *    în care clientul închide pagina înainte de întoarcere.
 */
final class CheckoutController extends Controller
{
    private const MAX_QUANTITY = 20;

    public function create(Request $request): Response
    {
        $user = $this->auth->requirePermission('order.create');
        $product = $this->container->get(ProductRepositoryInterface::class)->findById($request->int('product_id'));
        if ($product === null) {
            throw new NotFoundException('Produsul nu există sau nu mai este disponibil.');
        }

        $back = '/produs/' . $product->getSlug();
        $quantity = $request->int('quantity');
        if ($quantity < 1 || $quantity > min(self::MAX_QUANTITY, $product->getStock())) {
            $this->flash('danger', 'Cantitatea aleasă nu este disponibilă în stoc.');
            return $this->redirect($back);
        }

        $orders = $this->orders();
        $gateway = $this->gateway();
        $unitPrice = round($product->calculateFinalPrice(), 2);
        $orderId = $orders->create($user->id, [['product_id' => (int) $product->getId(), 'quantity' => $quantity, 'unit_price' => $unitPrice]], $gateway->name());

        try {
            $session = $gateway->createCheckout(
                $orderId,
                [['name' => $product->getName(), 'unit_price' => $unitPrice, 'quantity' => $quantity]],
                $user->email,
                $this->absoluteUrl('checkout/succes'),
                $this->absoluteUrl('checkout/anulat?comanda=' . $orderId)
            );
        } catch (PaymentFailedException $e) {
            $orders->markCancelled($orderId);
            $this->log('PAYMENT_FAILED', ['order_id' => $orderId, 'error' => $e->getMessage()], 'ERROR');
            $this->flash('danger', 'Plata nu a putut fi inițiată. Încearcă din nou peste câteva minute.');
            return $this->redirect($back);
        }

        $orders->setPaymentReference($orderId, $session->id);
        $this->log('CHECKOUT_STARTED', ['order_id' => $orderId, 'product_id' => $product->getId(), 'quantity' => $quantity, 'provider' => $gateway->name()]);
        return Response::redirect($session->url, 303);
    }

    public function success(Request $request): Response
    {
        $user = $this->auth->requireUser();
        $sessionId = $request->string('session_id');
        if (!preg_match('/^[A-Za-z0-9_]{10,255}$/', $sessionId)) {
            throw new NotFoundException('Plata nu a fost găsită.');
        }

        $order = $this->orders()->findByReference($sessionId);
        if ($order === null || $order->userId !== $user->id) {
            throw new NotFoundException('Comanda nu a fost găsită.');
        }

        $session = $this->gateway()->retrieveCheckout($sessionId);
        if (!$session->paid || $session->orderId !== $order->id) {
            $this->log('PAYMENT_NOT_CONFIRMED', ['order_id' => $order->id], 'WARNING');
            $this->flash('warning', 'Plata pentru comanda ' . $order->number() . ' nu a fost încă confirmată.');
            return $this->redirect('/comenzi');
        }

        if ($this->orders()->markPaid($order->id)) {
            $this->log('PAYMENT_CONFIRMED', ['order_id' => $order->id, 'total' => $order->total(), 'source' => 'redirect']);
        }
        $this->flash('success', 'Plata a fost confirmată. Mulțumim pentru comanda ' . $order->number() . '!');
        return $this->redirect('/comenzi');
    }

    public function cancel(Request $request): Response
    {
        $user = $this->auth->requireUser();
        $order = $this->orders()->findById($request->int('comanda'));
        if ($order !== null && $order->userId === $user->id && $this->orders()->markCancelled($order->id)) {
            $this->log('PAYMENT_CANCELLED', ['order_id' => $order->id]);
            $this->flash('info', 'Plata a fost anulată; comanda ' . $order->number() . ' nu a fost taxată.');
        }
        return $this->redirect('/comenzi');
    }

    /** Notificarea trimisă de Stripe după plată; acceptată doar cu semnătura corectă. */
    public function webhook(Request $request): Response
    {
        $secret = (string) Env::get('STRIPE_WEBHOOK_SECRET', '');
        if ($secret === '') {
            return new Response('Webhook neconfigurat', 503, ['Content-Type' => 'text/plain']);
        }

        try {
            $event = Webhook::constructEvent($request->rawBody(), (string) $request->header('Stripe-Signature'), $secret);
        } catch (SignatureVerificationException | UnexpectedValueException) {
            $this->log('WEBHOOK_REJECTED', [], 'WARNING');
            return new Response('Semnătură invalidă', 400, ['Content-Type' => 'text/plain']);
        }

        if ($event->type === 'checkout.session.completed' && ($event->data->object->payment_status ?? '') === 'paid') {
            $order = $this->orders()->findByReference((string) $event->data->object->id);
            if ($order !== null && $this->orders()->markPaid($order->id)) {
                $this->log('PAYMENT_CONFIRMED', ['order_id' => $order->id, 'total' => $order->total(), 'source' => 'webhook']);
            }
        }
        return new Response('ok', 200, ['Content-Type' => 'text/plain']);
    }

    private function orders(): OrderRepositoryInterface
    {
        return $this->container->get(OrderRepositoryInterface::class);
    }

    private function gateway(): PaymentGatewayInterface
    {
        return $this->container->get(PaymentGatewayInterface::class);
    }
}
