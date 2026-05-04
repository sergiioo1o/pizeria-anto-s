<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Pedidos - Anto'S</title>
<link rel="stylesheet" href="pedidos.css">
</head>

<body>

<header>
<h1>Inicio de Sistema - Anto'S Pizzería</h1>
</header>

<section class="menu">

<h2>Menú de Pizzas</h2>

<div class="pizza">

<h3>Pepperoni</h3>
<p>Salsa de tomate, queso mozzarella y pepperoni.</p>

<button onclick="agregarPizza('Pepperoni','Personal',10)">Personal S/10</button>
<button onclick="agregarPizza('Pepperoni','Mediana',18)">Mediana S/18</button>
<button onclick="agregarPizza('Pepperoni','Grande',25)">Grande S/25</button>

</div>


<div class="pizza">

<h3>Hawaiana</h3>
<p>Jamón, queso mozzarella y piña.</p>

<button onclick="agregarPizza('Hawaiana','Personal',11)">Personal S/11</button>
<button onclick="agregarPizza('Hawaiana','Mediana',19)">Mediana S/19</button>
<button onclick="agregarPizza('Hawaiana','Grande',26)">Grande S/26</button>

</div>


<div class="pizza">

<h3>Americana</h3>
<p>Carne molida, tocino y queso mozzarella.</p>

<button onclick="agregarPizza('Americana','Personal',12)">Personal S/12</button>
<button onclick="agregarPizza('Americana','Mediana',20)">Mediana S/20</button>
<button onclick="agregarPizza('Americana','Grande',28)">Grande S/28</button>

</div>

</section>


<section class="pedidos">

<h2>Pedidos</h2>

<div id="listaPedidos"></div>

<h3>Total: S/<span id="total">0</span></h3>

<button class="cocina" onclick="enviarCocina()">Enviar a Cocina</button>

<button class="pagar" onclick="pagarPedido()">Realizar Pago</button>

</section>

<script src="sistema.js"></script>

</body>
</html>