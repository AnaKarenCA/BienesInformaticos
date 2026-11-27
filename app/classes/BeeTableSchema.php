<?php

/**
 * Adaptador de compatibilidad para el nombre histórico BeeTableSchema.
 * La implementación canónica vive en TableSchema para evitar duplicación.
 */
class BeeTableSchema extends TableSchema
{
  /** Mantiene el método público utilizado por integraciones antiguas. */
  public function getQuery()
  {
    return $this->get_sql();
  }
}
