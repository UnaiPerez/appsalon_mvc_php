<h1 class="nombre-pagina">Recuperar password</h1>
<p class="descipcion-pagina">Coloca tu nueva password a continuacion</p>


<?php 
    include_once __DIR__ . '/../templates/alertas.php';
?>

<?php if($error) return; ?>

<form class="formulario" method="POST">

    <div class="campo">
        <label for="password">Password</label>
        <input type="password" name="password" placeholder="Tu password" id="passowrd">
    </div>

    <input type="submit" class="boton" value="Nuevo password">

</form>

<div class="acciones">
    <a href="/">¿Ya tienes una cuenta? Inicia sesion</a>
    <a href="/crear-cuenta">¿Aun no tienes cuenta? Crea una</a>
</div>