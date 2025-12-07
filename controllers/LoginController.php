<?php 

namespace Controllers;

use Model\Usuario;
use MVC\Router;
use Classes\Email;

class LoginController {
    public static function login( Router $router){
        $alertas = [];

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $auth = new Usuario($_POST);

            $alertas = $auth->validarLogin();

            if(empty($alertas)){
                //comprobar q existe el usuario
                $usuario = Usuario::where('email', $auth->email);

                if($usuario){
                    //verificar password
                    if($usuario->comprobarPasswordAndVerificado($auth->password)){
                        //UTENTICAR USUARIO
                        session_start();
                        $fecha = date('Y-m-d');

                        $_SESSION['id'] = $usuario->id;
                        $_SESSION['nombre'] = $usuario-> nombre . " " . $usuario->apellido;
                        $_SESSION['email'] = $usuario->email;
                        $_SESSION['login'] = true;

                        //redireccionar

                        if($usuario->admin == 1){
                            $_SESSION['admin'] = $usuario->admin ?? null;

                            header("Location: /admin");
                        } else {
                            header('Location: /cita');
                        }
                    }

                } else {
                    Usuario::setAlerta('error', 'Usuario no encontrado');
                }
            }

        }

        $alertas = Usuario::getAlertas();
        
        $router->render('auth/login', [
            'alertas'=>$alertas
        ]);

    }

    public static function logout(){
        // session_start();

        $_SESSION[] = [];

        header('Location: /');
    }

    public static function olvide(Router $router){

        $alertas = [];


        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $auth = new Usuario($_POST);
            $alertas = $auth->validarEmail();

            if(empty($alertas)){
                $usuario = Usuario::where('email', $auth->email);

                if($usuario && $usuario->confirmado == 1){
                    
                    //generar un token de un solo uso
                    $usuario->crearToken();
                    $usuario->guardar();

                    //TO DO:: Enviar el email
                    $email = new Email($usuario->nombre, $usuario->email, $usuario->token);
                    $email->enviarInstrucciones();

                    //ALerta de exito
                    Usuario::setAlerta('exito', 'Revisa tu email');



                } else {
                    Usuario::setAlerta('error', 'El usuario no existe o no esta confirmado');
                }

            }
        }

        $alertas = Usuario::getAlertas();
        
        $router->render('auth/olvide', [
            'alertas'=>$alertas
        ]);

    }

    public static function recuperar(Router $router){

        $alertas = [];

        $token = s($_GET['token']);

        //buscar usuario por token

        $usuario = Usuario::where('token', $token);

        if(empty($usuario)){
            Usuario::setAlerta('error', 'Token no valido');
            $error = true;
        }

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            //leer el nuevo password y actualizar
            $password = new Usuario($_POST);
            $alertas = $password->validarPassword();

            if(empty($alertas)){
                $usuario->password = null;

                $usuario->password = $password->password;
                $usuario->hashPassword();
                $usuario->token = null;

                $resultado = $usuario->guardar();

                if($resultado){
                    header('Location: /');
                }
            }
        }

        $alertas = Usuario::getAlertas();

        $router->render('auth/recuperar',  [
            'alertas'=>$alertas,
            'error'=>$error
        ]);
    }

    public static function crear(Router $router){

        $usuario = new Usuario;

        //alertas vacias
        $alertas = [];

        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            
            $usuario->sincronizar($_POST);
            $alertas = $usuario->validarNuevaCuenta();

            //verificar alertas vacio
            if(empty($alertas)){

                //verificar q usuario no este registrado
                $resultado = $usuario->existeUsuario();

                if($resultado->num_rows){
                    $alertas = Usuario::getAlertas();
                } else {
                    //no esta registrado

                    //hashear el password
                    $usuario->hashPassword();

                    //generar un token
                    $usuario->crearToken();

                    //enviar el email
                    $email = new Email($usuario->nombre, $usuario->email, $usuario->token);

                    $email->enviarConfirmacion();

                    //crear el usuario
                    $resultado = $usuario->guardar();

                    if($resultado){
                        header('Location: /mensaje');
                    }
                    
                    // debuguear($usuario);
                }
            }

        
        }

        $router->render('auth/crear-cuenta',[
            'usuario' => $usuario,
            'alertas'=> $alertas
        ]);
    }

    public static function mensaje(Router $router){
        $router->render('auth/mensaje');
    }


    public static function confirmar(Router $router){

        $alertas = [];

        $token = s($_GET['token']);

        $usuario = Usuario::where('token', $token);

        if(empty($usuario)){
            //mostrar mensaje de error
            Usuario::setAlerta('error', 'Token no valido.');
        } else {
            //modificar usuario confirmado

            $usuario->confirmado = "1";
            $usuario->token = null;
            $usuario->guardar();
            Usuario::setAlerta('exito', 'Cuenta comprobada');
        }

        $alertas = Usuario::getAlertas();

        $router->render('auth/confirmar-cuenta', [
            'alertas'=>$alertas
        ]);
    }
}