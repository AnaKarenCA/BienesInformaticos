<?php

/** Base común de los módulos internos del inventario. */
class InventoryController extends Controller
{
  public function __construct()
  {
    parent::__construct();
    // Bee devuelve false cuando no existe sesión autenticada; normaliza ese
    // valor al tipo aceptado por el contexto compartido.
    $user = get_user();
    $user = is_array($user) ? $user : null;
    $this->addInventoryContext($user);
    $this->setEngine('twig');
    $this->addToData('csrf', (new Csrf())->get_token());
    $this->addToData('active_tab_token', BeeTabSession::currentToken());
    $currentUser = get_user();
    $this->addToData('current_user', is_array($currentUser) ? $currentUser : null);
    $this->addToData('flash_html', Flasher::flash());
  }

  protected function renderInventory(string $view, array $data = []): void
  {
    foreach ($data as $key => $value) $this->addToData($key, $value);
    $this->setView($view);
    $this->render();
  }

  protected function can(string $permission): void
  {
    $this->requirePermission($permission);
  }
}
