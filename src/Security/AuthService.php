<?php
declare(strict_types=1);

namespace App\Security;

use App\Contracts\UserRepositoryInterface;
use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Exceptions\ValidationException;
use App\Models\Role;
use App\Models\User;

/**
 * Autentificare (parole bcrypt prin password_hash) și autorizare pe roluri.
 */
final class AuthService
{
    private const SESSION_KEY = '_user_id';

    private ?User $cachedUser = null;
    private bool $resolved = false;

    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly Session $session
    ) {
    }

    /**
     * @return int id-ul utilizatorului creat
     * @throws ValidationException
     */
    public function register(
        string $name,
        string $email,
        string $password,
        string $passwordConfirmation,
        Role $role,
        ?string $farmName = null,
        ?int $localityId = null
    ): int {
        $name = InputSanitizer::singleLine($name);
        $email = strtolower(trim($email));
        $errors = [];

        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors['name'] = 'Numele trebuie să aibă între 3 și 120 de caractere.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Adresa de email nu este validă.';
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = 'Există deja un cont cu această adresă de email.';
        }
        if (!self::isStrongPassword($password)) {
            $errors['password'] = 'Parola trebuie să aibă minimum 8 caractere, cel puțin o literă și o cifră.';
        } elseif (!hash_equals($password, $passwordConfirmation)) {
            $errors['password_confirmation'] = 'Parolele nu coincid.';
        }
        if ($role === Role::Admin) {
            $errors['role'] = 'Rolul de administrator nu poate fi ales la înregistrare.';
        }
        $farmName = $farmName !== null ? InputSanitizer::singleLine($farmName) : null;
        if ($role === Role::Farmer && ($farmName === null || mb_strlen($farmName) < 3 || mb_strlen($farmName) > 120)) {
            $errors['farm_name'] = 'Numele fermei trebuie să aibă între 3 și 120 de caractere.';
        }

        if ($errors !== []) {
            throw new ValidationException('Formularul conține erori.', $errors);
        }

        $userId = $this->users->create($name, $email, password_hash($password, PASSWORD_DEFAULT), $role);
        if ($role === Role::Farmer) {
            $this->users->createFarmerProfile($userId, (string) $farmName, $localityId);
        }
        return $userId;
    }

    /** Verifică credențialele; mesajul de eroare este generic (nu dezvăluie dacă emailul există). */
    public function attempt(string $email, string $password): ?User
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));
        if ($user === null || !password_verify($password, $user->passwordHash)) {
            return null;
        }
        if (password_needs_rehash($user->passwordHash, PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash($user->id, password_hash($password, PASSWORD_DEFAULT));
        }
        return $user;
    }

    public function login(User $user): void
    {
        $this->session->regenerate(); // previne session fixation
        $this->session->set(self::SESSION_KEY, $user->id);
        $this->cachedUser = $user;
        $this->resolved = true;
    }

    public function logout(): void
    {
        $this->session->invalidate();
        $this->cachedUser = null;
        $this->resolved = true;
    }

    public function user(): ?User
    {
        if (!$this->resolved) {
            $id = $this->session->get(self::SESSION_KEY);
            $this->cachedUser = is_int($id) ? $this->users->findById($id) : null;
            $this->resolved = true;
        }
        return $this->cachedUser;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    /** @throws AuthenticationException */
    public function requireUser(): User
    {
        $user = $this->user();
        if ($user === null) {
            throw new AuthenticationException();
        }
        return $user;
    }

    /**
     * @throws AuthenticationException|AuthorizationException
     */
    public function requireRole(Role ...$roles): User
    {
        $user = $this->requireUser();
        if (!$user->hasRole(...$roles)) {
            throw new AuthorizationException('Această pagină este disponibilă doar pentru: '
                . implode(', ', array_map(static fn (Role $r): string => $r->label(), $roles)) . '.');
        }
        return $user;
    }

    /** @throws AuthenticationException|AuthorizationException */
    public function requirePermission(string $permission): User
    {
        $user = $this->requireUser();
        if (!$user->can($permission)) {
            throw new AuthorizationException();
        }
        return $user;
    }

    public static function isStrongPassword(string $password): bool
    {
        return strlen($password) >= 8
            && strlen($password) <= 72 // limita bcrypt
            && preg_match('/[A-Za-z]/', $password) === 1
            && preg_match('/\d/', $password) === 1;
    }
}
