<?php

namespace App\Controllers;

use Core\Http\Controller;
use Core\Auth\Auth;
use Core\Security\Security;

class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        $this->view('auth/login');
    }

    public function login(): void
    {
        if (Security::isBot()) {
            $this->redirect('/login');
            return;
        }

        $email = $this->request->post('email', '');

        if (Security::isLoginBlocked($email)) {
            $this->view('auth/login', ['error' => 'Too many failed attempts. Please wait 15 minutes.']);
            return;
        }

        $errors = $this->validate([
            'email'    => 'required|email',
            'password' => 'required|min:6',
        ]);

        if (!empty($errors)) {
            $this->view('auth/login', ['errors' => $errors]);
            return;
        }

        $password = $this->request->post('password');

        if (Auth::attempt($email, $password)) {
            $this->redirect('/dashboard');
        } else {
            Security::recordFailedLogin($email);
            $this->view('auth/login', ['error' => 'Invalid email or password.']);
        }
    }

    public function showRegister(): void
    {
        $this->view('auth/register');
    }

    public function register(): void
    {
        if (Security::isBot()) {
            $this->redirect('/register');
            return;
        }

        $errors = $this->validate([
            'name'     => 'required|min:2',
            'email'    => 'required|email',
            'password' => 'required|min:8',
        ]);

        if (!empty($errors)) {
            $this->view('auth/register', ['errors' => $errors]);
            return;
        }

        $pwErrors = Security::validatePassword($this->request->post('password'));
        if (!empty($pwErrors)) {
            $this->view('auth/register', ['errors' => ['password' => implode(' ', $pwErrors)]]);
            return;
        }

        $success = Auth::register([
            'name'  => $this->request->post('name'),
            'email' => $this->request->post('email'),
            'password' => $this->request->post('password'),
        ]);

        if ($success) {
            $this->redirect('/login');
        } else {
            $this->view('auth/register', ['error' => 'Email already in use.']);
        }
    }

    public function logout(): void
    {
        Auth::logout();
        $this->redirect('/login');
    }
}
