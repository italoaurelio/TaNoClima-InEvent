<?php

namespace App\Controllers;

use App\Repositories\UserRepository;
use App\Http\Request;
use App\Http\Response;
use App\Http\Auth;

class AuthController
{
    public function __construct(private UserRepository $userRepository) {}

    public function register () :void
    {
        $body = Request::body(); // Pega o body

        // Carregar Dados

        $name = trim($body['name'] ?? '');
        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? ''; // Sem trim, se o cara colocar espaço, faz parte da senha

        $errors = []; // Vamos ver onde tem erro
        
        // Validar dados

        if ($name === '') {
            $errors['name'] = "Nome é obrigatório!";
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Email inválido";
        }

        if (strlen($password) < 8) {
            $errors['password'] = "Senha deve ter no mínimo 8 caracteres";
        }

        if ($errors !== []) {
            Response::json(['errors' => $errors], 422);
            return;
        }

        if ($this->userRepository->findByEmail($email) !== null) { // Aqui vamos deixar pra fazer depois, por que essa depende de banco
            Response::json(['errors' => ['email' => 'E-mail já cadastrado']], 409); // Então se der erro antes, o usuário não espera por algo que não tem sentido pra ele
            return;
        }

        // Agora com dados validados, criar usuário 

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $id = $this->userRepository->create($name, $email, $hash);
        // O repositório foi configurado para voltar erro se der erro, então se foi, só continuar, não precisa verificar
    
        $_SESSION['user_id'] = $id;
        Response::json([
            'id' => $id,
            'name' => $name,
            'email' => $email
        ], 201); // 201 é padrão de criação bem sucedida
    }

    public function login() :void
    {
        $body = Request::body();

        $email = trim($body['email'] ?? '');
        $password = $body['password'] ?? '';

        $errors = [];
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = "Email inválido";
        }

        $emailExists = $this->userRepository->findByEmail($email);

        if (!$emailExists || !password_verify($password, $emailExists['password_hash'])) {
            $errors['credencials'] = "Credenciais inválidas";   
        }

        if ($errors !== []) {
            Response::json(['errors' => $errors], 401); // Credencial errada
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $emailExists['id'];
        Response::json([
            'message' => "Logado com sucesso"
        ], 200);
    }

    public function logout() :void
    {
        session_destroy();
        Response::json([ 
            'message' => "Deslogado com sucesso"
        ], 200);
    }

    public function showMe() :void
    {
        $userId = Auth::requireUser();
        $user = $this->userRepository->findById($userId);
        if (!$user) {
            Response::json([
                'error' => 'Sessão inválida'
            ], 401); // Não autênticado
            return;
        }

        Response::json([
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['name']
        ], 200);
    }
}