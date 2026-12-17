<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Session;
use App\Exceptions\AuthenticationException;
use App\Exceptions\AuthorizationException;
use App\Exceptions\ValidationException;
use App\Models\Role;
use App\Security\AuthService;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryUserRepository;

final class AuthServiceTest extends TestCase
{
    private InMemoryUserRepository $users;
    private AuthService $auth;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->users = new InMemoryUserRepository();
        $this->auth = new AuthService($this->users, new Session());
    }

    public function testRegisterStoresBcryptHashNotPlainPassword(): void
    {
        $id = $this->auth->register('Maria Popa', 'Maria@Example.ro', 'Parola123', 'Parola123', Role::Customer);
        $user = $this->users->findById($id);

        $this->assertNotNull($user);
        $this->assertSame('maria@example.ro', $user->email);
        $this->assertNotSame('Parola123', $user->passwordHash);
        $this->assertTrue(password_verify('Parola123', $user->passwordHash));
    }

    public function testWeakPasswordIsRejected(): void
    {
        try {
            $this->auth->register('Ion Ionescu', 'ion@example.ro', 'parola', 'parola', Role::Customer);
            $this->fail('Parola slabă trebuia respinsă.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('password', $e->getErrors());
        }
    }

    public function testDuplicateEmailIsRejected(): void
    {
        $this->auth->register('Ion Ionescu', 'ion@example.ro', 'Parola123', 'Parola123', Role::Customer);

        $this->expectException(ValidationException::class);
        $this->auth->register('Alt Ion', 'ION@example.ro', 'Parola456', 'Parola456', Role::Customer);
    }

    public function testAdminRoleCannotBeSelfAssignedAtRegistration(): void
    {
        $this->expectException(ValidationException::class);
        $this->auth->register('Hacker', 'h@example.ro', 'Parola123', 'Parola123', Role::Admin);
    }

    public function testFarmerRegistrationCreatesFarmProfile(): void
    {
        $id = $this->auth->register('Ana Voinea', 'ana@example.ro', 'Parola123', 'Parola123', Role::Farmer, 'Livada Voinești');
        $this->assertTrue($this->users->hasFarmerProfile($id));
    }

    public function testLoginWithCorrectAndIncorrectCredentials(): void
    {
        $this->auth->register('Maria Popa', 'maria@example.ro', 'Parola123', 'Parola123', Role::Customer);

        $this->assertNull($this->auth->attempt('maria@example.ro', 'gresit123'));
        $user = $this->auth->attempt('maria@example.ro', 'Parola123');
        $this->assertNotNull($user);

        $this->auth->login($user);
        $this->assertTrue($this->auth->check());
        $this->assertSame($user->id, $_SESSION['_user_id']);

        $this->auth->logout();
        $this->assertFalse($this->auth->check());
    }

    public function testRequireRoleEnforcesAuthorization(): void
    {
        $id = $this->auth->register('Maria Popa', 'maria@example.ro', 'Parola123', 'Parola123', Role::Customer);
        $this->auth->login($this->users->findById($id));

        $this->assertSame($id, $this->auth->requireRole(Role::Customer)->id);
        $this->expectException(AuthorizationException::class);
        $this->auth->requireRole(Role::Admin);
    }

    public function testGuestIsAskedToAuthenticate(): void
    {
        $this->expectException(AuthenticationException::class);
        $this->auth->requireUser();
    }
}
