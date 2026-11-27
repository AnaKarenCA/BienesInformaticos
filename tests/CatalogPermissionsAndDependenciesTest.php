<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$failures = [];

$assert = static function (bool $condition, string $message) use (&$failures): void {
  if (!$condition) $failures[] = $message;
};

$controller = file_get_contents($root . '/app/controllers/catalogosController.php');
$model = file_get_contents($root . '/app/models/CatalogoModel.php');
$registerView = file_get_contents($root . '/templates/views/bienes/registrarView.twig');

$assert(str_contains($controller, '$this->can($isUpdate ? \'catalogos-actualizar\' : \'catalogos-crear\');'), 'Las altas de catálogos deben requerir catalogos-crear.');
$assert(!str_contains($controller, "crearResguardanteEnTraspaso"), 'No debe existir un bypass de creación de catálogo por rol o módulo distinto.');
$assert(str_contains($registerView, "{% if can_create_catalogs|default(false) %}\n  {% include 'views/catalogos/_resguardante-form.twig'"), 'Las altas rápidas deben eliminar sus modales sin catalogos-crear.');

foreach ([
  'clasificacionView.twig', 'marcas-modelosView.twig', 'estados-usoView.twig',
  'ubicacionesView.twig', 'unidades-adminView.twig', 'resguardantesView.twig', 'especificosView.twig'
] as $view) {
  $content = file_get_contents($root . '/templates/views/catalogos/' . $view);
  $assert(str_contains($content, 'can_create_catalogs|default(false)'), $view . ' debe condicionar las altas con catalogos-crear.');
}

foreach (['generico', 'grupo', 'especifico', 'marca', 'modelo', 'material', 'color', 'estado', 'ubicacion'] as $tipo) {
  $assert(str_contains($model, "'{$tipo}' => ["), 'Falta una consulta de dependencias para ' . $tipo . '.');
}
$assert(str_contains($model, 'b.activo = 1') && str_contains($model, 'SUM(activo = 0)'), 'La validación debe contar bienes activos e inactivos por separado.');
$assert(str_contains($model, 'FOR UPDATE') && str_contains($model, '$pdo->beginTransaction()'), 'El cambio de estado debe validar y actualizar dentro de una transacción.');
$assert(str_contains($model, 'validarSinBienesActivos') && str_contains($model, 'No se puede desactivar'), 'La desactivación debe bloquearse con un mensaje específico.');

if ($failures) {
  fwrite(STDERR, "FALLÓ CatalogPermissionsAndDependenciesTest\n- " . implode("\n- ", $failures) . "\n");
  exit(1);
}

echo "OK CatalogPermissionsAndDependenciesTest: permisos de alta y dependencias de bienes verificados.\n";
