<?php
/**
 * Fonction de pagination générique
 * @param int $total_items Nombre total d'éléments
 * @param int $current_page Page actuelle
 * @param int $per_page Nombre d'éléments par page
 * @param string $url_base URL de base pour les liens
 * @return array Données de pagination
 */
function getPaginationData($total_items, $current_page = 1, $per_page = 20, $url_base = '?page=') {
    $total_pages = ceil($total_items / $per_page);
    $current_page = max(1, min($current_page, $total_pages));
    $offset = ($current_page - 1) * $per_page;
    
    return [
        'total_items' => $total_items,
        'current_page' => $current_page,
        'per_page' => $per_page,
        'total_pages' => $total_pages,
        'offset' => $offset,
        'url_base' => $url_base,
        'has_prev' => $current_page > 1,
        'has_next' => $current_page < $total_pages,
        'start_item' => $total_items > 0 ? $offset + 1 : 0,
        'end_item' => min($offset + $per_page, $total_items)
    ];
}

/**
 * Afficher la pagination Bootstrap 5
 * @param array $pagination_data Données de pagination
 * @return string HTML de la pagination
 */
function displayPagination($pagination_data) {
    if ($pagination_data['total_pages'] <= 1) {
        return '';
    }
    
    $current = $pagination_data['current_page'];
    $total = $pagination_data['total_pages'];
    $url = $pagination_data['url_base'];
    
    $html = '<nav aria-label="Page navigation">';
    $html .= '<ul class="pagination justify-content-center mb-0">';
    
    // Flèche précédente
    $prev_disabled = $current == 1 ? ' disabled' : '';
    $prev_page = $current > 1 ? $current - 1 : 1;
    $html .= '<li class="page-item' . $prev_disabled . '">';
    $html .= '<a class="page-link" href="' . $url . $prev_page . '" aria-label="Précédent">';
    $html .= '<i class="bi bi-chevron-left"></i>';
    $html .= '</a></li>';
    
    // Pages numérotées
    $start_page = max(1, $current - 2);
    $end_page = min($total, $current + 2);
    
    // Première page
    if ($start_page > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . '1">1</a></li>';
        if ($start_page > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }
    
    // Pages autour de la page actuelle
    for ($i = $start_page; $i <= $end_page; $i++) {
        $active = $i == $current ? ' active' : '';
        $html .= '<li class="page-item' . $active . '">';
        $html .= '<a class="page-link" href="' . $url . $i . '">' . $i . '</a>';
        $html .= '</li>';
    }
    
    // Dernière page
    if ($end_page < $total) {
        if ($end_page < $total - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $url . $total . '">' . $total . '</a></li>';
    }
    
    // Flèche suivante
    $next_disabled = $current == $total ? ' disabled' : '';
    $next_page = $current < $total ? $current + 1 : $total;
    $html .= '<li class="page-item' . $next_disabled . '">';
    $html .= '<a class="page-link" href="' . $url . $next_page . '" aria-label="Suivant">';
    $html .= '<i class="bi bi-chevron-right"></i>';
    $html .= '</a></li>';
    
    $html .= '</ul>';
    $html .= '</nav>';
    
    return $html;
}

/**
 * Afficher les informations de pagination
 * @param array $pagination_data Données de pagination
 * @return string HTML des informations
 */
function displayPaginationInfo($pagination_data) {
    $total = $pagination_data['total_items'];
    $start = $pagination_data['start_item'];
    $end = $pagination_data['end_item'];
    
    if ($total == 0) {
        return '<div class="text-muted"><i class="bi bi-info-circle"></i> Aucun élément trouvé</div>';
    }
    
    $html = '<div class="pagination-info d-flex align-items-center">';
    $html .= '<small class="text-muted">';
    $html .= '<i class="bi bi-list-check me-1"></i>';
    $html .= 'Affichage de <strong>' . $start . '</strong> à <strong>' . $end . '</strong> sur <strong>' . $total . '</strong> éléments';
    $html .= '</small>';
    $html .= '</div>';
    
    return $html;
}

/**
 * Créer l'URL pour la pagination avec les filtres
 * @param array $filters Filtres actuels
 * @param string $page_param Nom du paramètre page
 * @return string URL de base
 */
function buildPaginationUrl($filters = array(), $page_param = 'page') {
    $url = basename($_SERVER['PHP_SELF']) . '?';
    $params = array();
    
    foreach ($filters as $key => $value) {
        if ($key != $page_param && $value !== '') {
            $params[$key] = $value;
        }
    }
    
    if (!empty($params)) {
        $url .= http_build_query($params) . '&';
    }
    
    $url .= $page_param . '=';
    
    return $url;
}
?>