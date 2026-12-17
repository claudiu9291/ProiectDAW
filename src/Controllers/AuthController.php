<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Exceptions\ValidationException;
use App\Models\Role;
use App\Repositories\PdoLookupRepository;
use App\Security\CsrfProtection;
use App\Security\ImageCaptcha;

/**
 * Scenarii: înregistrare, autentificare (ambele cu CAPTCHA), deconectare.
 */
final class AuthController extends Controller
{
    public function loginForm(Request $request): Response
    {
        if ($this->auth->check()) {
            return $this->redirect('/');
        }
        return $this->render('auth/login', [
            'title' => 'Autentificare',
            'description' => 'Intră în contul tău AgroLocal pentru a cumpăra de la fermieri sau pentru a-ți gestiona produsele.',
            'noindex' => true,
            'next' => $this->safeNext($request, ''),
        ]);
    }

    public function login(Request $request): Response
    {
        $email = $request->string('email');
        $next = $this->safeNext($request, '');
        $back = '/autentificare' . ($next !== '' ? '?next=' . rawurlencode($next) : '');

        if (!$this->captcha()->verify($request->string(ImageCaptcha::FIELD))) {
            $this->log('CAPTCHA_FAILED', ['form' => 'login', 'email' => $email], 'WARNING');
            return $this->backWithInput($request, $back, 'Codul de verificare (CAPTCHA) este greșit sau a expirat.');
        }

        $user = $this->auth->attempt($email, (string) $request->input('password', ''));
        if ($user === null) {
            $this->log('LOGIN_FAILED', ['email' => $email], 'WARNING');
            return $this->backWithInput($request, $back, 'Email sau parolă incorectă.');
        }

        $this->auth->login($user);
        $this->container->get(CsrfProtection::class)->rotate();
        $this->logger->withContext(['user' => $user->email]);
        $this->log('LOGIN_SUCCESS', ['role' => $user->role->value]);
        $this->flash('success', "Bine ai revenit, {$user->name}!");

        $default = match ($user->role) {
            Role::Admin => '/admin',
            Role::Farmer => '/fermier/produse',
            Role::Customer => '/produse',
        };
        return $this->redirect($next !== '' ? $next : $default);
    }

    public function registerForm(Request $request): Response
    {
        if ($this->auth->check()) {
            return $this->redirect('/');
        }
        return $this->render('auth/register', [
            'title' => 'Creează un cont',
            'description' => 'Creează un cont AgroLocal de client sau de fermier.',
            'noindex' => true,
            'localities' => $this->container->get(PdoLookupRepository::class)->localities(),
        ]);
    }

    public function register(Request $request): Response
    {
        if (!$this->captcha()->verify($request->string(ImageCaptcha::FIELD))) {
            $this->log('CAPTCHA_FAILED', ['form' => 'register', 'email' => $request->string('email')], 'WARNING');
            return $this->backWithInput($request, '/inregistrare', 'Codul de verificare (CAPTCHA) este greșit sau a expirat.');
        }

        $role = $request->string('role') === Role::Farmer->value ? Role::Farmer : Role::Customer;
        $localityId = $request->int('locality_id');
        $lookup = $this->container->get(PdoLookupRepository::class);
        $localityId = ($localityId > 0 && $lookup->localityExists($localityId)) ? $localityId : null;

        try {
            $userId = $this->auth->register(
                $request->string('name'),
                $request->string('email'),
                (string) $request->input('password', ''),
                (string) $request->input('password_confirmation', ''),
                $role,
                $role === Role::Farmer ? $request->string('farm_name') : null,
                $localityId
            );
        } catch (ValidationException $e) {
            $this->log('REGISTER_FAILED', ['email' => $request->string('email'), 'fields' => array_keys($e->getErrors())], 'WARNING');
            return $this->backWithInput($request, '/inregistrare', implode(' ', $e->getErrors()));
        }

        $user = $this->container->get(\App\Contracts\UserRepositoryInterface::class)->findById($userId);
        if ($user !== null) {
            $this->auth->login($user);
            $this->container->get(CsrfProtection::class)->rotate();
            $this->logger->withContext(['user' => $user->email]);
        }
        $this->log('REGISTER', ['user_id' => $userId, 'role' => $role->value]);
        $this->flash('success', 'Contul a fost creat. Bine ai venit pe AgroLocal!');

        return $this->redirect($role === Role::Farmer ? '/produse/adauga' : '/produse');
    }

    public function logout(Request $request): Response
    {
        $this->log('LOGOUT');
        $this->auth->logout();
        $this->flash('info', 'Te-ai deconectat cu succes.');
        return $this->redirect('/');
    }


    /** Imaginea CAPTCHA (un cod nou la fiecare încărcare). */
    public function captchaImage(Request $request): Response
    {
        $captcha = $this->captcha();
        return new Response($captcha->render($captcha->generate()), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'no-store, max-age=0',
        ]);
    }

    private function captcha(): ImageCaptcha
    {
        return $this->container->get(ImageCaptcha::class);
    }
}
