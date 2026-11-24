<?php

/** Controlador de endpoints de la aplicación. */
class apiController extends Controller implements ControllerInterface
{
  private $version = '1.0.0';

  function __construct()
  {
    parent::__construct('endpoint');
  }

  function index()
  {
    json_output(json_build(204, [], sprintf('Bienvenido, versión de la API %s', $this->version)));
  }
}
