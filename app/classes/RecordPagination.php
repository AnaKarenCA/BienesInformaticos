<?php

/**
 * Metadatos homogéneos para los listados operativos.
 *
 * La clase no ejecuta consultas: cada modelo conserva su SQL y entrega los
 * datos ya acotados con LIMIT/OFFSET. Así se evita que una vista paginada
 * cargue primero todo el conjunto en memoria.
 */
class RecordPagination
{
  public const PER_PAGE = 50;

  public static function normalizePage(int $requested, int $total, int $perPage = self::PER_PAGE): array
  {
    $perPage = max(1, $perPage);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $requested), $pages);
    return [
      'page' => $page,
      'pages' => $pages,
      'per_page' => $perPage,
      'offset' => ($page - 1) * $perPage,
      'total' => $total,
      'from' => $total ? (($page - 1) * $perPage) + 1 : 0,
      'to' => $total ? min($page * $perPage, $total) : 0,
    ];
  }

  /** Páginas visibles: primera, última, vecinas y separadores. */
  public static function links(int $page, int $pages): array
  {
    $numbers = [1, $pages];
    for ($item = max(1, $page - 2); $item <= min($pages, $page + 2); $item++) $numbers[] = $item;
    $numbers = array_values(array_unique($numbers));
    sort($numbers);
    $links = [];
    $previous = 0;
    foreach ($numbers as $number) {
      if ($previous && $number > $previous + 1) $links[] = ['ellipsis' => true];
      $links[] = ['page' => $number, 'active' => $number === $page];
      $previous = $number;
    }
    return $links;
  }
}
